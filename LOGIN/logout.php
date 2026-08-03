<?php
session_start(); // ต้องเรียก session_start() ก่อนเสมอเพื่อเข้าถึง session

// ลบตัวแปร session ทั้งหมด
session_unset();

// ทำลาย session
session_destroy();

// เคลียร์คุกกี้ JWT 'token'
// ตรวจสอบว่าคุกกี้มีอยู่จริงก่อนลบ เพื่อหลีกเลี่ยง Warning (ถึงแม้ปกติจะไม่เกิด Warning ก็ตาม)
if (isset($_COOKIE['token'])) {
    setcookie('token', '', time() - 3600, '/'); // ตั้งเวลาหมดอายุของคุกกี้ในอดีตเพื่อลบ
}

// เคลียร์คุกกี้ 'remember_user' (ถ้าคุณใช้ใน login.php)
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/'); // ตั้งเวลาหมดอายุของคุกกี้ในอดีตเพื่อลบ
}

// Redirect ไปยังหน้า Login
header('Location: login.php?logout=success'); // เพิ่ม parameter 'logout=success' เพื่อใช้แสดงข้อความแจ้งเตือนที่หน้า Login
exit;
?>