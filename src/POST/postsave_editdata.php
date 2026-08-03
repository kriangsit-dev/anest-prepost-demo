<?php
header('Content-Type: application/json');
require_once '../../LOGIN/db.php';
require_once '../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// ===== 0) ตั้งค่า =====
$secretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');

// ===== 1) ตรวจสอบ token =====
if (empty($_COOKIE['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่ได้เข้าสู่ระบบ']);
    exit;
}

$loggedInUserId = null;
$created_by_username = 'ไม่ทราบชื่อผู้ใช้';

try {
    $decoded = JWT::decode($_COOKIE['token'], new Key($secretKey, 'HS256'));
    $loggedInUserId      = $decoded->user_id  ?? null;
    $created_by_username = $decoded->username ?? $created_by_username;
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Token ไม่ถูกต้อง: ' . $e->getMessage()]);
    exit;
}

if ($loggedInUserId === null) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถระบุ ID ผู้ใช้งานที่เข้าสู่ระบบได้']);
    exit;
}

// ===== 2) รับข้อมูล JSON =====
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลที่ส่งมาหรือรูปแบบไม่ถูกต้อง']);
    exit;
}

// ===== 3) เตรียมข้อมูล =====
$id             = $data['id'] ?? null;       // ถ้าไม่มี -> INSERT
$post_text      = $data['post_text'] ?? '';
$ward           = $data['ward'] ?? null;     // <<< เหมือนตัวอย่าง PRE: รับจาก top-level ก่อน
$json_data_POST = $data['json_data_POST'] ?? null;

// แปลง json_data_POST เป็น array ถ้าเป็น string JSON
if (is_string($json_data_POST)) {
    $tmp = json_decode($json_data_POST, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $json_data_POST = $tmp;
    }
}

// 📌 ดึง ward จาก json_data_POST แบบตัวอย่าง PRE (ถ้า top-level ไม่ได้ส่งมา)
if (is_array($json_data_POST) && empty($ward)) {
    $ward = $json_data_POST['ward'] ?? null;
}

// ตัดคีย์ที่ไม่ต้องการเก็บลง json_data_POST
$keysToRemove = ['post_text', 'hn', 'an', 'lastname', 'last_name', 'age', 'ward'];
if (is_array($json_data_POST)) {
    foreach ($keysToRemove as $key) {
        unset($json_data_POST[$key]);
    }
}

// แปลงกลับเป็น JSON พร้อมเก็บ
$json_data_POST = json_encode($json_data_POST, JSON_UNESCAPED_UNICODE);

// ===== 4) INSERT หรือ UPDATE =====
try {
    if (empty($id)) {
        // INSERT ใหม่: created_at_post = NOW() ครั้งแรกที่สร้างเท่านั้น
        $sql = "INSERT INTO data_anes (
                    post_text,
                    ward,
                    json_data_POST,
                    updated_by_user_id,
                    created_at_post
                ) VALUES (?, ?, ?, ?, NOW())";

        $params = [
            $post_text,
            $ward,
            $json_data_POST,
            $loggedInUserId
        ];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $newId = $pdo->lastInsertId();
        echo json_encode([
            'status'  => 'success',
            'message' => "สร้างข้อมูลใหม่สำเร็จโดย $created_by_username",
            'id'      => $newId
        ]);
    } else {
        // ตรวจว่ามีเรคอร์ดนี้อยู่จริงก่อน
        $checkStmt = $pdo->prepare("SELECT id FROM data_anes WHERE id = ?");
        $checkStmt->execute([$id]);
        if (!$checkStmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูลที่ต้องการอัปเดต (ID: $id)"]);
            exit;
        }

        // UPDATE: อัปเดต post_text, ward, json_data_POST, updated_* และ set created_at_post ครั้งแรกถ้ายังเป็น NULL
        $sql = "UPDATE data_anes SET
                    post_text = ?,
                    ward = ?,
                    json_data_POST = ?,
                    updated_at = NOW(),
                    updated_by_user_id = ?,
                    created_at_post = IF(created_at_post IS NULL, NOW(), created_at_post)
                WHERE id = ?";

        $params = [
            $post_text,
            $ward,
            $json_data_POST,
            $loggedInUserId,
            $id
        ];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'status'  => 'success',
            'message' => "อัปเดตข้อมูล ID: $id สำเร็จโดย $created_by_username"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
