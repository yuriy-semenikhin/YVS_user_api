<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class_name): void {
    if (preg_match('/^[A-Za-z_]+$/D', $class_name)) {
        $file = __DIR__ . '/' . $class_name . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
