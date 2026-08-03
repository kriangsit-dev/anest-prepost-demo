<?php
header('Content-Type: application/json');
require_once '../../LOGIN/db.php';
require_once '../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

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
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลที่ส่งมาหรือรูปแบบไม่ถูกต้อง']);
    exit;
}

// ===== 3) เตรียมข้อมูล =====
$id             = $data['id'] ?? null; // ถ้าไม่มี -> INSERT
$post_text      = $data['post_text'] ?? '';
$ward           = $data['ward'] ?? ''; // จะบันทึกลงคอลัมน์ ward
$json_data_POST = $data['json_data_POST'] ?? null;

// ถ้า json_data_POST เป็น string ให้แปลงเป็น array เพื่อตรวจ ward และลบคีย์
if (is_string($json_data_POST)) {
    $tmp = json_decode($json_data_POST, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $json_data_POST = $tmp;
    }
}

// ถ้ายังไม่ได้ ward จาก top-level ให้ลองดึงจาก json_data_POST (รองรับทั้ง ward และ wardDropdown)
if (is_array($json_data_POST) && $ward === '') {
    if (!empty($json_data_POST['ward'])) {
        $ward = $json_data_POST['ward'];
    } elseif (!empty($json_data_POST['wardDropdown'])) {
        $ward = $json_data_POST['wardDropdown'];
    }
}

// ลบคีย์ที่ไม่ต้องการเก็บใน json_data_POST ก่อนเซฟลง DB
$keysToRemove = ['post_text', 'hn', 'an', 'lastname', 'last_name', 'age', 'ward', 'wardDropdown'];
if (is_array($json_data_POST)) {
    foreach ($keysToRemove as $key) {
        unset($json_data_POST[$key]);
    }
}

// แปลงกลับเป็น JSON สำหรับเก็บใน DB
$json_data_POST = is_array($json_data_POST)
    ? json_encode($json_data_POST, JSON_UNESCAPED_UNICODE)
    : (is_string($json_data_POST) ? $json_data_POST : null);

// ===== 4) INSERT หรือ UPDATE =====
try {
    if (empty($id)) {
        // INSERT ใหม่: ใส่ created_at_post = NOW() ครั้งแรกที่สร้างเท่านั้น
        $sql = "INSERT INTO data_anes (
                    post_text, ward, json_data_POST, updated_by_user_id, created_at_post
                ) VALUES (?, ?, ?, ?, NOW())";
        $params = [$post_text, $ward, $json_data_POST, $loggedInUserId];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $newId = $pdo->lastInsertId();
        echo json_encode([
            'status'  => 'success',
            'message' => "สร้างข้อมูลใหม่สำเร็จโดย $created_by_username",
            'id'      => $newId
        ]);
    } else {
        // UPDATE: อัปเดตปกติ + เซ็ต created_at_post ครั้งแรกถ้ายังเป็น NULL
        $checkStmt = $pdo->prepare("SELECT id FROM data_anes WHERE id = ?");
        $checkStmt->execute([$id]);
        if (!$checkStmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูลที่ต้องการอัปเดต (ID: $id)"]);
            exit;
        }

        $sql = "UPDATE data_anes SET
                    post_text = ?,
                    ward = ?,
                    json_data_POST = ?,
                    updated_at = NOW(),
                    updated_by_user_id = ?,
                    created_at_post = IF(created_at_post IS NULL, NOW(), created_at_post)
                WHERE id = ?";
        $params = [$post_text, $ward, $json_data_POST, $loggedInUserId, $id];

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
