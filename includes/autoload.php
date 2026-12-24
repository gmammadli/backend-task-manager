<?php
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});
date_default_timezone_set('Asia/Baku');
