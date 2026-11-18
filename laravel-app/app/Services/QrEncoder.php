<?php

namespace App\Services;

/**
 * Generador compacto de códigos QR (Modo 8-bit Byte, ECC Level L, Versiones 1-10) + renderizado PNG con GD.
 */
class QrEncoder
{
    private const DATA_CAPACITY_L = [0, 17, 32, 53, 78, 106, 134, 154, 192, 230, 271];

    private const RS_BLOCKS_L = [
        1 => [[1, 26, 19]],
        2 => [[1, 44, 34]],
        3 => [[1, 70, 55]],
        4 => [[1, 100, 80]],
        5 => [[1, 134, 108]],
        6 => [[2, 86, 68]],
        7 => [[2, 98, 78]],
        8 => [[2, 121, 97]],
        9 => [[2, 146, 116]],
        10 => [[2, 86, 68], [2, 87, 69]],
    ];

    private const ALIGNMENT_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    private static array $expTable = [];
    private static array $logTable = [];

    private static function initGalois(): void
    {
        if (!empty(self::$expTable)) {
            return;
        }
        self::$expTable = array_fill(0, 256, 0);
        self::$logTable = array_fill(0, 256, 0);
        for ($i = 0; $i < 8; $i++) {
            self::$expTable[$i] = 1 << $i;
        }
        for ($i = 8; $i < 256; $i++) {
            self::$expTable[$i] = self::$expTable[$i - 4] ^ self::$expTable[$i - 5] ^ self::$expTable[$i - 6] ^ self::$expTable[$i - 8];
        }
        for ($i = 0; $i < 255; $i++) {
            self::$logTable[self::$expTable[$i]] = $i;
        }
    }

    private static function gexp(int $n): int
    {
        while ($n < 0) {
            $n += 255;
        }
        while ($n >= 256) {
            $n -= 255;
        }
        return self::$expTable[$n];
    }

    private static function glog(int $n): int
    {
        return self::$logTable[$n];
    }

    private static function polyMultiply(array $a, array $b): array
    {
        $res = array_fill(0, count($a) + count($b) - 1, 0);
        foreach ($a as $i => $va) {
            if ($va === 0) {
                continue;
            }
            foreach ($b as $j => $vb) {
                if ($vb === 0) {
                    continue;
                }
                $res[$i + $j] ^= self::gexp(self::glog($va) + self::glog($vb));
            }
        }
        return $res;
    }

    private static function polyMod(array $dividend, array $divisor): array
    {
        $num = $dividend;
        $divLen = count($divisor);
        while (count($num) >= $divLen) {
            $lead = $num[0];
            if ($lead !== 0) {
                $factor = self::glog($lead) - self::glog($divisor[0]);
                for ($i = 0; $i < $divLen; $i++) {
                    if ($divisor[$i] !== 0) {
                        $num[$i] ^= self::gexp(self::glog($divisor[$i]) + $factor);
                    }
                }
            }
            array_shift($num);
        }
        return $num;
    }

    private static function errorCorrectPoly(int $ecLen): array
    {
        $poly = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $poly = self::polyMultiply($poly, [1, self::gexp($i)]);
        }
        return $poly;
    }

    public static function encodeMatrix(string $text): ?array
    {
        self::initGalois();
        $len = strlen($text);
        $version = 1;
        while ($version <= 10 && self::DATA_CAPACITY_L[$version] < $len) {
            $version++;
        }
        if ($version > 10) {
            return null;
        }

        $blocks = [];
        foreach (self::RS_BLOCKS_L[$version] as [$count, $total, $dataCount]) {
            for ($i = 0; $i < $count; $i++) {
                $blocks[] = [$total, $dataCount];
            }
        }

        $totalDataBytes = 0;
        foreach ($blocks as [$t, $d]) {
            $totalDataBytes += $d;
        }

        $bits = [];
        $pushBits = function (int $val, int $width) use (&$bits): void {
            for ($i = $width - 1; $i >= 0; $i--) {
                $bits[] = ($val >> $i) & 1;
            }
        };

        $pushBits(4, 4); // 8-bit byte mode
        $pushBits($len, $version <= 9 ? 8 : 16);
        for ($i = 0; $i < $len; $i++) {
            $pushBits(ord($text[$i]), 8);
        }

        $maxBits = $totalDataBytes * 8;
        $term = min(4, $maxBits - count($bits));
        for ($i = 0; $i < $term; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($bits) < $maxBits) {
            $pushBits($padBytes[$padIdx % 2], 8);
            $padIdx++;
        }

        $dataBytes = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $b = 0;
            for ($j = 0; $j < 8; $j++) {
                $b = ($b << 1) | $bits[$i + $j];
            }
            $dataBytes[] = $b;
        }

        $dcData = [];
        $ecData = [];
        $offset = 0;
        $maxDc = 0;
        $maxEc = 0;
        foreach ($blocks as [$total, $dcCount]) {
            $ecCount = $total - $dcCount;
            $maxDc = max($maxDc, $dcCount);
            $maxEc = max($maxEc, $ecCount);
            $slice = array_slice($dataBytes, $offset, $dcCount);
            $offset += $dcCount;
            $dcData[] = $slice;

            $rsPoly = self::errorCorrectPoly($ecCount);
            $padded = array_merge($slice, array_fill(0, $ecCount, 0));
            $rem = self::polyMod($padded, $rsPoly);
            while (count($rem) < $ecCount) {
                array_unshift($rem, 0);
            }
            $ecData[] = $rem;
        }

        $codewords = [];
        for ($i = 0; $i < $maxDc; $i++) {
            foreach ($dcData as $blk) {
                if (isset($blk[$i])) {
                    $codewords[] = $blk[$i];
                }
            }
        }
        for ($i = 0; $i < $maxEc; $i++) {
            foreach ($ecData as $blk) {
                if (isset($blk[$i])) {
                    $codewords[] = $blk[$i];
                }
            }
        }

        // Probar máscara 0..7 y elegir menor penalización
        $size = 4 * $version + 17;
        $bestMask = 0;
        $bestMatrix = null;
        $bestScore = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $matrix = self::buildMatrix($version, $size, $codewords, $mask);
            $score = self::penaltyScore($matrix, $size);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $matrix;
            }
        }

        return $bestMatrix;
    }

    private static function buildMatrix(int $version, int $size, array $codewords, int $mask): array
    {
        $m = array_fill(0, $size, array_fill(0, $size, null));

        $placeFinder = function (int $row, int $col) use (&$m, $size): void {
            for ($r = -1; $r <= 7; $r++) {
                if ($row + $r < 0 || $row + $r >= $size) {
                    continue;
                }
                for ($c = -1; $c <= 7; $c++) {
                    if ($col + $c < 0 || $col + $c >= $size) {
                        continue;
                    }
                    $dark = ($r >= 0 && $r <= 6 && ($c === 0 || $c === 6))
                        || ($c >= 0 && $c <= 6 && ($r === 0 || $r === 6))
                        || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $m[$row + $r][$col + $c] = $dark;
                }
            }
        };

        $placeFinder(0, 0);
        $placeFinder($size - 7, 0);
        $placeFinder(0, $size - 7);

        $align = self::ALIGNMENT_POSITIONS[$version] ?? [];
        foreach ($align as $ar) {
            foreach ($align as $ac) {
                if ($m[$ar][$ac] !== null) {
                    continue;
                }
                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $m[$ar + $r][$ac + $c] = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0));
                    }
                }
            }
        }

        for ($i = 8; $i < $size - 8; $i++) {
            if ($m[$i][6] === null) {
                $m[$i][6] = ($i % 2 === 0);
            }
            if ($m[6][$i] === null) {
                $m[6][$i] = ($i % 2 === 0);
            }
        }

        // Format info (ECC L = 0b01)
        $formatData = (1 << 3) | $mask;
        $d = $formatData << 10;
        $g15 = 0x537;
        while (self::bitLength($d) >= 11) {
            $d ^= $g15 << (self::bitLength($d) - 11);
        }
        $formatBits = (($formatData << 10) | $d) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            $bit = (($formatBits >> $i) & 1) === 1;
            if ($i < 6) {
                $m[$i][8] = $bit;
            } elseif ($i < 8) {
                $m[$i + 1][8] = $bit;
            } else {
                $m[$size - 15 + $i][8] = $bit;
            }

            if ($i < 8) {
                $m[8][$size - $i - 1] = $bit;
            } elseif ($i < 9) {
                $m[8][15 - $i] = $bit;
            } else {
                $m[8][15 - $i - 1] = $bit;
            }
        }
        $m[$size - 8][8] = true;

        if ($version >= 7) {
            $g18 = 0x1F25;
            $v = $version << 12;
            while (self::bitLength($v) >= 13) {
                $v ^= $g18 << (self::bitLength($v) - 13);
            }
            $vInfo = ($version << 12) | $v;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($vInfo >> $i) & 1) === 1;
                $m[(int) floor($i / 3)][($i % 3) + $size - 11] = $bit;
                $m[($i % 3) + $size - 11][(int) floor($i / 3)] = $bit;
            }
        }

        // Map data bits
        $inc = -1;
        $row = $size - 1;
        $bitIdx = 7;
        $byteIdx = 0;
        $totalBytes = count($codewords);

        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            while (true) {
                for ($c = 0; $c < 2; $c++) {
                    if ($m[$row][$col - $c] === null) {
                        $dark = false;
                        if ($byteIdx < $totalBytes) {
                            $dark = (($codewords[$byteIdx] >> $bitIdx) & 1) === 1;
                        }
                        if (self::maskBit($mask, $row, $col - $c)) {
                            $dark = !$dark;
                        }
                        $m[$row][$col - $c] = $dark;
                        $bitIdx--;
                        if ($bitIdx < 0) {
                            $byteIdx++;
                            $bitIdx = 7;
                        }
                    }
                }
                $row += $inc;
                if ($row < 0 || $row >= $size) {
                    $row -= $inc;
                    $inc = -$inc;
                    break;
                }
            }
        }

        return $m;
    }

    private static function bitLength(int $n): int
    {
        $len = 0;
        while ($n > 0) {
            $len++;
            $n >>= 1;
        }
        return $len;
    }

    private static function maskBit(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => ($r + $c) % 2 === 0,
            1 => $r % 2 === 0,
            2 => $c % 3 === 0,
            3 => ($r + $c) % 3 === 0,
            4 => (((int) floor($r / 2)) + ((int) floor($c / 3))) % 2 === 0,
            5 => (($r * $c) % 2 + ($r * $c) % 3) === 0,
            6 => ((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0,
            7 => ((($r * $c) % 3 + ($r + $c) % 2) % 2) === 0,
            default => false,
        };
    }

    private static function penaltyScore(array $m, int $size): int
    {
        $score = 0;
        for ($r = 0; $r < $size; $r++) {
            $run = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $m[$r][$c - 1]) {
                    $run++;
                    if ($run === 5) {
                        $score += 3;
                    } elseif ($run > 5) {
                        $score += 1;
                    }
                } else {
                    $run = 1;
                }
            }
        }
        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($m[$r][$c] === $m[$r - 1][$c]) {
                    $run++;
                    if ($run === 5) {
                        $score += 3;
                    } elseif ($run > 5) {
                        $score += 1;
                    }
                } else {
                    $run = 1;
                }
            }
        }
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $b = $m[$r][$c];
                if ($m[$r][$c + 1] === $b && $m[$r + 1][$c] === $b && $m[$r + 1][$c + 1] === $b) {
                    $score += 3;
                }
            }
        }
        return $score;
    }

    public static function renderPngBytes(string $text, int $boxSize = 10, int $border = 4): ?string
    {
        if (!function_exists('imagecreate')) {
            return null;
        }
        $matrix = self::encodeMatrix($text);
        if ($matrix === null) {
            return null;
        }

        $count = count($matrix);
        $imgSize = ($count + ($border * 2)) * $boxSize;
        $img = imagecreate($imgSize, $imgSize);
        if ($img === false) {
            return null;
        }
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $border) * $boxSize;
                    $y1 = ($r + $border) * $boxSize;
                    imagefilledrectangle($img, $x1, $y1, $x1 + $boxSize - 1, $y1 + $boxSize - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);
        return $png !== '' ? $png : null;
    }
}
