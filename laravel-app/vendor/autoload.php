<?php

// Si Composer fue instalado con dependencias reales, utilizarlo primero.
$composerAutoload = __DIR__ . '/composer/autoload_real.php';
if (is_file($composerAutoload)) {
    return require __DIR__ . '/autoload_composer.php';
}

require_once dirname(__DIR__) . '/app/Support/Framework.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
