<?php

namespace {
    if (!function_exists('env')) {
        function env(string $key, mixed $default = null): mixed
        {
            static $loaded = false;
            static $vars = [];

            if (!$loaded) {
                $loaded = true;
                $envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
                if (is_file($envFile)) {
                    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, '#')) {
                            continue;
                        }
                        $pos = strpos($line, '=');
                        if ($pos === false) {
                            continue;
                        }
                        $k = trim(substr($line, 0, $pos));
                        $v = trim(substr($line, $pos + 1));
                        if ((str_starts_with($v, '"') && str_ends_with($v, '"')) || (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                            $v = substr($v, 1, -1);
                        }
                        $vars[$k] = $v;
                        if (getenv($k) === false && !array_key_exists($k, $_ENV)) {
                            $_ENV[$k] = $v;
                        }
                    }
                }
            }

            $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
            if ($val === false || $val === null) {
                $val = $vars[$key] ?? null;
            }
            if ($val === null) {
                return $default;
            }
            $lower = strtolower((string) $val);
            return match ($lower) {
                'true', '(true)' => true,
                'false', '(false)' => false,
                'empty', '(empty)' => '',
                'null', '(null)' => null,
                default => $val,
            };
        }
    }

    if (!function_exists('base_path')) {
        function base_path(string $path = ''): string
        {
            $base = dirname(__DIR__, 2);
            return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
        }
    }

    if (!function_exists('app_path')) {
        function app_path(string $path = ''): string
        {
            return base_path('app' . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : ''));
        }
    }

    if (!function_exists('config_path')) {
        function config_path(string $path = ''): string
        {
            return base_path('config' . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : ''));
        }
    }

    if (!function_exists('storage_path')) {
        function storage_path(string $path = ''): string
        {
            return base_path('storage' . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : ''));
        }
    }

    if (!function_exists('resource_path')) {
        function resource_path(string $path = ''): string
        {
            return base_path('resources' . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : ''));
        }
    }

    if (!function_exists('public_path')) {
        function public_path(string $path = ''): string
        {
            return base_path('public' . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : ''));
        }
    }

    if (!function_exists('config')) {
        function config(?string $key = null, mixed $default = null): mixed
        {
            static $cache = [];
            if ($key === null) {
                return $cache;
            }
            $segments = explode('.', $key);
            $file = array_shift($segments);
            if (!isset($cache[$file])) {
                $path = config_path($file . '.php');
                $cache[$file] = is_file($path) ? require $path : [];
            }
            $value = $cache[$file];
            foreach ($segments as $seg) {
                if (!is_array($value) || !array_key_exists($seg, $value)) {
                    return $default;
                }
                $value = $value[$seg];
            }
            return $value;
        }
    }

    if (!function_exists('e')) {
        function e(mixed $value): string
        {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }
    }

    if (!function_exists('csrf_token')) {
        function csrf_token(): string
        {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                @session_start();
            }
            if (empty($_SESSION['_token'])) {
                $_SESSION['_token'] = bin2hex(random_bytes(16));
            }
            return $_SESSION['_token'];
        }
    }

    if (!function_exists('response')) {
        function response(string $content = '', int $status = 200, array $headers = []): \Illuminate\Http\ResponseFactory
        {
            return new \Illuminate\Http\ResponseFactory($content, $status, $headers);
        }
    }

    if (!function_exists('view')) {
        function view(string $name, array $data = []): \Illuminate\Http\Response
        {
            $html = \Illuminate\Support\Facades\View::render($name, $data);
            return new \Illuminate\Http\Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }
    }
}

namespace Illuminate\Http {
    class UploadedFile
    {
        public function __construct(private array $info) {}

        public function isValid(): bool
        {
            return ($this->info['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                && !empty($this->info['tmp_name'])
                && (is_uploaded_file($this->info['tmp_name']) || is_file($this->info['tmp_name']));
        }

        public function getClientOriginalName(): string
        {
            return (string) ($this->info['name'] ?? '');
        }

        public function getClientOriginalExtension(): string
        {
            return strtolower((string) pathinfo($this->getClientOriginalName(), PATHINFO_EXTENSION));
        }

        public function getRealPath(): string
        {
            return (string) ($this->info['tmp_name'] ?? '');
        }

        public function getPathname(): string
        {
            return $this->getRealPath();
        }

        public function getSize(): int
        {
            return (int) ($this->info['size'] ?? 0);
        }

        public function move(string $directory, ?string $name = null): string
        {
            if (!is_dir($directory)) {
                @mkdir($directory, 0775, true);
            }
            $targetName = $name ?: $this->getClientOriginalName();
            $destination = rtrim($directory, '\\/') . DIRECTORY_SEPARATOR . $targetName;
            $tmp = $this->getRealPath();
            if (is_uploaded_file($tmp)) {
                if (!@move_uploaded_file($tmp, $destination)) {
                    throw new \RuntimeException('No se pudo mover el archivo subido.');
                }
            } else {
                if (!@rename($tmp, $destination) && !@copy($tmp, $destination)) {
                    throw new \RuntimeException('No se pudo guardar el archivo.');
                }
            }
            return $destination;
        }
    }

    class Request
    {
        private static ?self $instance = null;
        private array $headers = [];
        private array $query = [];
        private array $body = [];
        private array $jsonPayload = [];
        private array $files = [];
        private array $cookies = [];
        private string $rawContent = '';
        private string $method = 'GET';
        private string $path = '/';
        public array $attributes = [];

        public static function capture(): self
        {
            $req = new self();
            $req->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            $qPos = strpos($uri, '?');
            $rawPath = $qPos !== false ? substr($uri, 0, $qPos) : $uri;
            $rawPath = rawurldecode($rawPath);
            $req->path = '/' . ltrim($rawPath, '/');

            foreach ($_SERVER as $k => $v) {
                if (str_starts_with($k, 'HTTP_')) {
                    $name = strtolower(str_replace('_', '-', substr($k, 5)));
                    $req->headers[$name] = (string) $v;
                } elseif (in_array($k, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                    $name = strtolower(str_replace('_', '-', $k));
                    $req->headers[$name] = (string) $v;
                }
            }
            if (function_exists('getallheaders')) {
                foreach ((array) @getallheaders() as $k => $v) {
                    $req->headers[strtolower((string) $k)] = (string) $v;
                }
            }

            $req->query = $_GET;
            $req->body = $_POST;
            $req->cookies = $_COOKIE;

            foreach ($_FILES as $key => $info) {
                if (isset($info['name']) && !is_array($info['name'])) {
                    $req->files[$key] = new UploadedFile($info);
                }
            }

            $raw = file_get_contents('php://input');
            $req->rawContent = is_string($raw) ? $raw : '';
            if ($req->rawContent !== '') {
                $decoded = json_decode($req->rawContent, true);
                if (is_array($decoded)) {
                    $req->jsonPayload = $decoded;
                }
            }

            self::$instance = $req;
            return $req;
        }

        public static function current(): self
        {
            return self::$instance ?? self::capture();
        }

        public function method(): string
        {
            return $this->method;
        }

        public function isMethod(string $method): bool
        {
            return $this->method === strtoupper($method);
        }

        public function path(): string
        {
            return $this->path === '/' ? '/' : ltrim($this->path, '/');
        }

        public function getPathInfo(): string
        {
            return $this->path;
        }

        public function header(string $key, ?string $default = null): ?string
        {
            $norm = strtolower($key);
            return $this->headers[$norm] ?? $default;
        }

        public function headers(): array
        {
            return $this->headers;
        }

        public function cookie(string $key, ?string $default = null): ?string
        {
            return $this->cookies[$key] ?? $default;
        }

        public function query(?string $key = null, mixed $default = null): mixed
        {
            if ($key === null) {
                return $this->query;
            }
            return $this->query[$key] ?? $default;
        }

        public function post(?string $key = null, mixed $default = null): mixed
        {
            if ($key === null) {
                return $this->body;
            }
            return $this->body[$key] ?? $default;
        }

        public function isJson(): bool
        {
            $ct = strtolower((string) $this->header('content-type', ''));
            return str_contains($ct, 'application/json') || str_contains($ct, '+json');
        }

        public function json(?string $key = null, mixed $default = null): mixed
        {
            if ($key === null) {
                return $this->jsonPayload;
            }
            return $this->jsonPayload[$key] ?? $default;
        }

        public function all(): array
        {
            return array_merge($this->query, $this->body, $this->jsonPayload);
        }

        public function input(?string $key = null, mixed $default = null): mixed
        {
            $all = $this->all();
            if ($key === null) {
                return $all;
            }
            return $all[$key] ?? $default;
        }

        public function hasFile(string $key): bool
        {
            return isset($this->files[$key]) && $this->files[$key]->isValid();
        }

        public function file(string $key): ?UploadedFile
        {
            return $this->files[$key] ?? null;
        }

        public function ip(): string
        {
            $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $proxySecret = (string) (getenv('LABKEEP_TRUSTED_PROXY_SECRET') ?: '');
            if ($proxySecret !== '' && in_array($remote, ['127.0.0.1', '::1'], true)) {
                $headerSecret = (string) ($_SERVER['HTTP_X_LABKEEP_PROXY_SECRET'] ?? '');
                if ($headerSecret !== '' && hash_equals($proxySecret, $headerSecret)) {
                    $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
                    if ($forwarded !== '') {
                        $clientIp = trim(explode(',', $forwarded)[0]);
                        if (filter_var($clientIp, FILTER_VALIDATE_IP) !== false) {
                            return $clientIp;
                        }
                    }
                }
            }
            return $remote;
        }

        public function getHttpHost(): string
        {
            return (string) ($this->header('host') ?? $_SERVER['HTTP_HOST'] ?? 'localhost:5000');
        }

        public function getHost(): string
        {
            $host = $this->getHttpHost();
            return explode(':', $host)[0];
        }

        public function getPort(): int
        {
            $host = $this->getHttpHost();
            if (str_contains($host, ':')) {
                return (int) explode(':', $host)[1];
            }
            return (int) ($_SERVER['SERVER_PORT'] ?? 5000);
        }
    }

    class Response
    {
        protected string $content;
        protected int $status;
        protected array $headers = [];
        protected array $cookies = [];

        public function __construct(string $content = '', int $status = 200, array $headers = [])
        {
            $this->content = $content;
            $this->status = $status;
            foreach ($headers as $k => $v) {
                $this->headers[$k] = $v;
            }
        }

        public function header(string $key, string $value): static
        {
            $this->headers[$key] = $value;
            return $this;
        }

        public function withHeaders(array $headers): static
        {
            foreach ($headers as $k => $v) {
                $this->headers[$k] = $v;
            }
            return $this;
        }

        public function cookie(
            string $name,
            string $value,
            int $minutes = 0,
            string $path = '/',
            ?string $domain = null,
            bool $secure = false,
            bool $httpOnly = true
        ): static {
            $this->cookies[] = [
                'name' => $name,
                'value' => $value,
                'expires' => $minutes > 0 ? time() + ($minutes * 60) : 0,
                'path' => $path,
                'domain' => $domain ?? '',
                'secure' => $secure,
                'httponly' => $httpOnly,
            ];
            return $this;
        }

        public function getStatusCode(): int
        {
            return $this->status;
        }

        public function getContent(): string
        {
            return $this->content;
        }

        public function send(): void
        {
            if (!headers_sent()) {
                http_response_code($this->status);
                foreach ($this->headers as $k => $v) {
                    header("{$k}: {$v}");
                }
                foreach ($this->cookies as $c) {
                    setcookie($c['name'], $c['value'], [
                        'expires' => $c['expires'],
                        'path' => $c['path'],
                        'domain' => $c['domain'],
                        'secure' => $c['secure'],
                        'httponly' => $c['httponly'],
                        'samesite' => 'Lax',
                    ]);
                }
            }
            echo $this->content;
        }
    }

    class JsonResponse extends Response
    {
        public function __construct(mixed $data = [], int $status = 200, array $headers = [], int $options = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        {
            $json = json_encode($data, $options);
            if ($json === false) {
                $json = '{"status":"error","message":"JSON encoding error"}';
                $status = 500;
            }
            $headers = array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers);
            parent::__construct($json, $status, $headers);
        }
    }

    class BinaryFileResponse extends Response
    {
        public function __construct(private string $filePath, int $status = 200, array $headers = [], bool $isAttachment = false, ?string $downloadName = null)
        {
            if ($isAttachment) {
                $fname = $downloadName ?: basename($filePath);
                $headers['Content-Disposition'] = 'attachment; filename="' . str_replace('"', '', $fname) . '"';
            }
            if (!isset($headers['Content-Length']) && is_file($filePath)) {
                $headers['Content-Length'] = (string) filesize($filePath);
            }
            parent::__construct('', $status, $headers);
        }

        public function send(): void
        {
            if (!headers_sent()) {
                http_response_code($this->status);
                foreach ($this->headers as $k => $v) {
                    header("{$k}: {$v}");
                }
            }
            if (is_file($this->filePath)) {
                readfile($this->filePath);
            }
        }
    }

    class ResponseFactory
    {
        public function __construct(
            private string $content = '',
            private int $status = 200,
            private array $headers = []
        ) {}

        public function make(string $content = '', int $status = 200, array $headers = []): Response
        {
            return new Response($content, $status, $headers);
        }

        public function json(mixed $data = [], int $status = 200, array $headers = []): JsonResponse
        {
            return new JsonResponse($data, $status, $headers);
        }

        public function file(string $path, array $headers = []): BinaryFileResponse
        {
            return new BinaryFileResponse($path, 200, $headers, false);
        }

        public function download(string $path, ?string $name = null, array $headers = []): BinaryFileResponse
        {
            return new BinaryFileResponse($path, 200, $headers, true, $name);
        }

        public function __call(string $name, array $args): Response
        {
            $resp = new Response($this->content, $this->status, $this->headers);
            return $resp->{$name}(...$args);
        }
    }
}

namespace Illuminate\Support\Facades {
    use Illuminate\Http\Request;
    use Illuminate\Http\Response;

    class RouteGroupBuilder
    {
        private string $prefix = '';
        private array $middleware = [];

        public function prefix(string $prefix): self
        {
            $this->prefix = '/' . trim($prefix, '/');
            return $this;
        }

        public function middleware(string|array $middleware): self
        {
            $this->middleware = array_merge($this->middleware, (array) $middleware);
            return $this;
        }

        public function group(\Closure $callback): void
        {
            Route::pushGroup($this->prefix, $this->middleware, $callback);
        }
    }

    class Route
    {
        private static array $routes = [];
        private static array $groupStack = [];

        public static function prefix(string $prefix): RouteGroupBuilder
        {
            return (new RouteGroupBuilder())->prefix($prefix);
        }

        public static function middleware(string|array $middleware): RouteGroupBuilder
        {
            return (new RouteGroupBuilder())->middleware($middleware);
        }

        public static function pushGroup(string $prefix, array $middleware, \Closure $callback): void
        {
            self::$groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
            $callback();
            array_pop(self::$groupStack);
        }

        public static function get(string $uri, mixed $action): void
        {
            self::add(['GET', 'HEAD'], $uri, $action);
        }

        public static function post(string $uri, mixed $action): void
        {
            self::add(['POST'], $uri, $action);
        }

        public static function put(string $uri, mixed $action): void
        {
            self::add(['PUT'], $uri, $action);
        }

        public static function patch(string $uri, mixed $action): void
        {
            self::add(['PATCH'], $uri, $action);
        }

        public static function delete(string $uri, mixed $action): void
        {
            self::add(['DELETE'], $uri, $action);
        }

        public static function match(array $methods, string $uri, mixed $action): void
        {
            self::add(array_map('strtoupper', $methods), $uri, $action);
        }

        public static function any(string $uri, mixed $action): void
        {
            self::add(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
        }

        private static function add(array $methods, string $uri, mixed $action): void
        {
            $fullPrefix = '';
            $middlewares = [];
            foreach (self::$groupStack as $grp) {
                if ($grp['prefix'] !== '' && $grp['prefix'] !== '/') {
                    $fullPrefix .= $grp['prefix'];
                }
                $middlewares = array_merge($middlewares, $grp['middleware']);
            }
            $cleanUri = '/' . trim($uri, '/');
            if ($cleanUri === '/') {
                $fullUri = $fullPrefix !== '' ? $fullPrefix : '/';
            } else {
                $fullUri = $fullPrefix . $cleanUri;
            }
            self::$routes[] = [
                'methods' => $methods,
                'uri' => $fullUri,
                'action' => $action,
                'middleware' => $middlewares,
            ];
        }

        public static function getRoutes(): array
        {
            return self::$routes;
        }

        public static function dispatch(Request $request): ?Response
        {
            $method = $request->method();
            $path = $request->getPathInfo();
            if ($path !== '/' && str_ends_with($path, '/')) {
                $path = rtrim($path, '/');
            }

            foreach (self::$routes as $route) {
                if (!in_array($method, $route['methods'], true)) {
                    continue;
                }
                $pattern = self::compilePattern($route['uri']);
                if (preg_match($pattern, $path, $matches)) {
                    $params = [];
                    foreach ($matches as $k => $v) {
                        if (is_string($k)) {
                            $params[$k] = $v;
                        }
                    }
                    return self::invokeAction($route['action'], $request, $params);
                }
            }
            return null;
        }

        private static function compilePattern(string $uri): string
        {
            $escaped = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\??\}/', function ($m) {
                $name = $m[1];
                if ($name === 'any' || $name === 'path') {
                    return '(?<' . $name . '>.*)';
                }
                return '(?<' . $name . '>[^/]+)';
            }, $uri);
            return '#^' . $escaped . '$#u';
        }

        private static function invokeAction(mixed $action, Request $request, array $params): Response
        {
            if (is_array($action) && count($action) === 2) {
                [$class, $method] = $action;
                $instance = new $class();
                $ref = new \ReflectionMethod($instance, $method);
                $args = [];
                foreach ($ref->getParameters() as $param) {
                    $pType = $param->getType();
                    if ($pType instanceof \ReflectionNamedType && $pType->getName() === Request::class) {
                        $args[] = $request;
                    } elseif (array_key_exists($param->getName(), $params)) {
                        $val = $params[$param->getName()];
                        if ($pType instanceof \ReflectionNamedType && $pType->getName() === 'int') {
                            $val = (int) $val;
                        }
                        $args[] = $val;
                    } elseif (!empty($params)) {
                        $val = array_shift($params);
                        if ($pType instanceof \ReflectionNamedType && $pType->getName() === 'int') {
                            $val = (int) $val;
                        }
                        $args[] = $val;
                    } elseif ($param->isDefaultValueAvailable()) {
                        $args[] = $param->getDefaultValue();
                    }
                }
                $res = $ref->invokeArgs($instance, $args);
            } elseif ($action instanceof \Closure) {
                $res = $action($request, ...array_values($params));
            } else {
                $res = '';
            }

            if ($res instanceof Response) {
                return $res;
            }
            if (is_array($res)) {
                return new \Illuminate\Http\JsonResponse($res);
            }
            return new Response((string) $res);
        }
    }

    class View
    {
        public static function render(string $name, array $data = []): string
        {
            $viewPath = self::resolvePath($name);
            if (!is_file($viewPath)) {
                throw new \RuntimeException("Vista Blade no encontrada: {$name}");
            }

            $source = file_get_contents($viewPath);
            $sections = [];
            $extends = null;

            if (preg_match('/@extends\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $source, $m)) {
                $extends = $m[1];
                $source = preg_replace('/@extends\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', '', $source, 1);
            }

            $source = preg_replace_callback(
                '/@section\(\s*[\'"]([^\'"]+)[\'"]\s*\)(.*?)@endsection/s',
                function ($m) use (&$sections, $data) {
                    $sections[$m[1]] = self::evaluate($m[2], $data, $sections);
                    return '';
                },
                $source
            );

            $output = self::evaluate($source, $data, $sections);
            if ($extends !== null) {
                $layoutPath = self::resolvePath($extends);
                if (!is_file($layoutPath)) {
                    throw new \RuntimeException("Layout Blade no encontrado: {$extends}");
                }
                $layoutSource = file_get_contents($layoutPath);
                $output = self::evaluate($layoutSource, $data, $sections);
            }

            return $output;
        }

        private static function resolvePath(string $name): string
        {
            $rel = str_replace('.', DIRECTORY_SEPARATOR, $name) . '.blade.php';
            return resource_path('views' . DIRECTORY_SEPARATOR . $rel);
        }

        private static function evaluate(string $template, array $data, array $sections): string
        {
            // Expand @include recursively
            $template = preg_replace_callback('/@include\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', function ($m) {
                $incPath = self::resolvePath($m[1]);
                return is_file($incPath) ? file_get_contents($incPath) : '';
            }, $template);

            // Strip Blade comments
            $template = preg_replace('/\{\{--.*?--\}\}/s', '', $template);

            // Replace @yield
            $template = preg_replace_callback('/@yield\(\s*[\'"]([^\'"]+)[\'"](?:\s*,\s*[\'"]([^\'"]*)[\'"])?\s*\)/', function ($m) use ($sections) {
                $key = $m[1];
                return $sections[$key] ?? ($m[2] ?? '');
            }, $template);

            // Compile Blade directives to PHP
            $compiled = $template;
            $compiled = str_replace('@csrf', '<input type="hidden" name="_token" value="<?php echo csrf_token(); ?>">', $compiled);
            $compiled = preg_replace('/\{\!\!\s*(.+?)\s*\!\!\}/s', '<?php echo $1; ?>', $compiled);
            $compiled = preg_replace('/\{\{\s*(.+?)\s*\}\}/s', '<?php echo e($1); ?>', $compiled);
            $compiled = preg_replace('/@if\s*\((.+)\)/', '<?php if ($1): ?>', $compiled);
            $compiled = preg_replace('/@elseif\s*\((.+)\)/', '<?php elseif ($1): ?>', $compiled);
            $compiled = str_replace('@else', '<?php else: ?>', $compiled);
            $compiled = str_replace('@endif', '<?php endif; ?>', $compiled);
            $compiled = preg_replace('/@foreach\s*\((.+)\)/', '<?php foreach ($1): ?>', $compiled);
            $compiled = str_replace('@endforeach', '<?php endforeach; ?>', $compiled);
            $compiled = str_replace(['@php', '@endphp'], ['<?php ', ' ?>'], $compiled);

            $cacheDir = storage_path('framework/views');
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . md5($compiled) . '.php';
            if (!is_file($cacheFile)) {
                file_put_contents($cacheFile, $compiled);
            }

            extract($data, EXTR_SKIP);
            ob_start();
            include $cacheFile;
            return (string) ob_get_clean();
        }
    }
}
