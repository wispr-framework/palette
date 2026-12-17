<?php

declare(strict_types=1);

$packageRoot = dirname(__DIR__);
$autoload = $packageRoot . '/vendor/autoload.php';

if (is_file($autoload)) {
    require $autoload;
} else {
    $workshop = dirname($packageRoot, 2);
    require $workshop . '/src/helpers.php';
    spl_autoload_register(static function (string $class) use ($packageRoot): void {
        $prefix = 'Wispr\\Palette\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $file = $packageRoot . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}
