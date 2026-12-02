#!/usr/bin/env python3
"""
Proxy inverso TLS ligero (solo librería estándar de Python 3) para LabKeep en Linux.
Permite acceder a LabKeep por HTTPS desde dispositivos en la red local (Wi-Fi)
para que los navegadores habiliten `navigator.mediaDevices.getUserMedia`
(escáner QR y captura de fotos con cámara en vivo).
"""

import argparse
import asyncio
import os
import signal
import ssl
import sys

MAX_HEADER_BYTES = 65536
HEADER_TIMEOUT = 15.0
STREAM_CHUNK = 65536


def rewrite_http_head(raw_head: bytes, client_ip: str, proxy_secret: str) -> bytes:
    """Reescribe cabeceras HTTP para reenviar la IP real y forzar cierre limpio por petición."""
    lines = raw_head.split(b"\r\n")
    if not lines:
        return raw_head

    request_line = lines[0]
    filtered_headers = []
    skip_prefixes = (
        b"x-forwarded-for:",
        b"x-forwarded-proto:",
        b"x-labkeep-proxy-secret:",
        b"connection:",
        b"proxy-connection:",
    )

    for header in lines[1:]:
        lower = header.lower()
        if any(lower.startswith(prefix) for prefix in skip_prefixes):
            continue
        if header:
            filtered_headers.append(header)

    filtered_headers.append(f"X-Forwarded-For: {client_ip}".encode("ascii", errors="ignore"))
    filtered_headers.append(b"X-Forwarded-Proto: https")
    if proxy_secret:
        filtered_headers.append(
            f"X-LabKeep-Proxy-Secret: {proxy_secret}".encode("ascii", errors="ignore")
        )
    filtered_headers.append(b"Connection: close")

    return b"\r\n".join([request_line, *filtered_headers]) + b"\r\n\r\n"


async def pipe_stream(reader: asyncio.StreamReader, writer: asyncio.StreamWriter) -> None:
    try:
        while True:
            chunk = await reader.read(STREAM_CHUNK)
            if not chunk:
                break
            writer.write(chunk)
            await writer.drain()
    except (ConnectionResetError, BrokenPipeError, asyncio.CancelledError, OSError):
        pass
    finally:
        try:
            if writer.can_write_eof():
                writer.write_eof()
        except OSError:
            pass


async def handle_client(
    client_reader: asyncio.StreamReader,
    client_writer: asyncio.StreamWriter,
    target_host: str,
    target_port: int,
    proxy_secret: str,
) -> None:
    peer = client_writer.get_extra_info("peername")
    client_ip = peer[0] if isinstance(peer, tuple) and peer else "127.0.0.1"
    if client_ip.startswith("::ffff:"):
        client_ip = client_ip[7:]

    upstream_writer = None
    try:
        buf = bytearray()
        delimiter = b"\r\n\r\n"
        while delimiter not in buf:
            chunk = await asyncio.wait_for(client_reader.read(4096), timeout=HEADER_TIMEOUT)
            if not chunk:
                return
            buf.extend(chunk)
            if len(buf) > MAX_HEADER_BYTES:
                client_writer.write(b"HTTP/1.1 431 Request Header Fields Too Large\r\nConnection: close\r\n\r\n")
                await client_writer.drain()
                return

        split_idx = buf.index(delimiter)
        raw_head = bytes(buf[:split_idx])
        remaining_body = bytes(buf[split_idx + 4 :])

        rewritten_head = rewrite_http_head(raw_head, client_ip, proxy_secret)

        upstream_reader, upstream_writer = await asyncio.wait_for(
            asyncio.open_connection(target_host, target_port),
            timeout=10.0,
        )

        upstream_writer.write(rewritten_head)
        if remaining_body:
            upstream_writer.write(remaining_body)
        await upstream_writer.drain()

        c2u = asyncio.create_task(pipe_stream(client_reader, upstream_writer))
        u2c = asyncio.create_task(pipe_stream(upstream_reader, client_writer))
        done, _ = await asyncio.wait({c2u, u2c}, return_when=asyncio.FIRST_COMPLETED)
        if u2c in done:
            # El servidor Laravel ya envió la respuesta completa (Connection: close);
            # cancelar c2u evita esperar indefinidamente en sockets keep-alive del navegador.
            c2u.cancel()
            await asyncio.gather(c2u, return_exceptions=True)
        else:
            try:
                await asyncio.wait_for(u2c, timeout=10.0)
            except asyncio.TimeoutError:
                u2c.cancel()
                await asyncio.gather(u2c, return_exceptions=True)
    except (asyncio.TimeoutError, ConnectionError, OSError, ssl.SSLError):
        pass
    finally:
        for writer in (upstream_writer, client_writer):
            if writer is not None:
                try:
                    writer.close()
                    await writer.wait_closed()
                except OSError:
                    pass


async def run_proxy(args: argparse.Namespace) -> None:
    ssl_ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    ssl_ctx.minimum_version = ssl.TLSVersion.TLSv1_2
    ssl_ctx.load_cert_chain(certfile=args.cert, keyfile=args.key)

    proxy_secret = os.environ.get("LABKEEP_TRUSTED_PROXY_SECRET", "")

    server = await asyncio.start_server(
        lambda r, w: handle_client(r, w, args.target_host, args.target_port, proxy_secret),
        host=args.listen_host,
        port=args.listen_port,
        ssl=ssl_ctx,
        reuse_address=True,
    )

    stop_event = asyncio.Event()
    loop = asyncio.get_running_loop()
    for sig in (signal.SIGINT, signal.SIGTERM):
        try:
            loop.add_signal_handler(sig, stop_event.set)
        except NotImplementedError:
            pass

    async with server:
        await stop_event.wait()


def main() -> int:
    parser = argparse.ArgumentParser(description="Proxy HTTPS local para LabKeep Linux")
    parser.add_argument("--listen-host", default="0.0.0.0")
    parser.add_argument("--listen-port", type=int, default=5443)
    parser.add_argument("--target-host", default="127.0.0.1")
    parser.add_argument("--target-port", type=int, default=5000)
    parser.add_argument("--cert", required=True)
    parser.add_argument("--key", required=True)
    args = parser.parse_args()

    try:
        asyncio.run(run_proxy(args))
        return 0
    except KeyboardInterrupt:
        return 0
    except Exception as exc:
        print(f"[ERROR HTTPS Proxy] {exc}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
