<?php
/**
 * Router for PHP built-in development server with WordPress pretty permalinks.
 */
$root = __DIR__ . '/site';
$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if ($uri !== '/' && file_exists($root . $uri)) {
    if (is_dir($root . $uri) && file_exists($root . rtrim($uri, '/') . '/index.php')) {
        $_SERVER['SCRIPT_FILENAME'] = $root . rtrim($uri, '/') . '/index.php';
        chdir(dirname($_SERVER['SCRIPT_FILENAME']));
        require $_SERVER['SCRIPT_FILENAME'];
        return true;
    }
    if (is_file($root . $uri)) {
        if (strtolower(pathinfo($root . $uri, PATHINFO_EXTENSION)) === 'php') {
            $_SERVER['SCRIPT_FILENAME'] = $root . $uri;
            chdir(dirname($_SERVER['SCRIPT_FILENAME']));
            require $_SERVER['SCRIPT_FILENAME'];
            return true;
        }
        return false;
    }
}

$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
chdir($root);
require $root . '/index.php';
