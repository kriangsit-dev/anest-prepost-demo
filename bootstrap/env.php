<?php
require_once __DIR__ . '/../vendor/autoload.php';

$dotenvFile = __DIR__ . '/../.env';
if (is_file($dotenvFile)) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}