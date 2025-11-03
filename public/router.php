<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$doc = __DIR__ . $uri;

if ($uri !== '/' && file_exists($doc) && is_file($doc)) return false; // serve assets

// send all app routes to front controller
require __DIR__ . '/index.php';