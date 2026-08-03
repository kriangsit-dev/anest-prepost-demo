<?php
// auth_guard.php - โหลด Composer, .env และ db.php ใช้ร่วมกันทุกหน้า
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// << สำคัญ: AUTH อยู่ใต้รากโปรเจกต์ ดังนั้นต้องชี้ขึ้นไปห้า vendor/.env/LOGIN >>
require_once __DIR__ . '/../vendor/autoload.php';

// โหลด .env จาก "รากโปรเจกต์"
if (class_exists('Dotenv\Dotenv')) {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}

// แนบ db.php ถ้ามี
$loginDb = __DIR__ . '/../LOGIN/db.php';
if (file_exists($loginDb)) {
    require_once $loginDb;
}
