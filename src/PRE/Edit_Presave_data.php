<?php
header('Content-Type: application/json');
require_once '../../LOGIN/db.php';
require_once '../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');

// ตรวจสอบ token
if (empty($_COOKIE['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่ได้เข้าสู่ระบบ']);
    exit;
}

$loggedInUserId = null; // เพิ่มตัวแปรนี้เพื่อเก็บ user_id ของผู้แก้ไข
try {
    $decoded = JWT::decode($_COOKIE['token'], new Key($secretKey, 'HS256'));
    $loggedInUserId = $decoded->user_id ?? null; // ดึง user_id ของผู้ที่กำลังล็อกอิน
    $created_by_username = $decoded->username ?? 'ไม่ทราบชื่อผู้ใช้'; // อันนี้ยังคงเป็นชื่อผู้สร้าง แต่เราจะใช้ loggedInUserId สำหรับผู้แก้ไข
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Token ไม่ถูกต้อง: ' . $e->getMessage()]);
    exit;
}

// ตรวจสอบว่าได้ user_id มาหรือไม่
if ($loggedInUserId === null) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถระบุ ID ผู้ใช้งานที่เข้าสู่ระบบได้']);
    exit;
}

// รับข้อมูล JSON
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลที่ส่งมา']);
    exit;
}

// เตรียมข้อมูล
$id         = $data['id'] ?? null;
$hn         = trim($data['hn'] ?? '');
$an         = trim($data['an'] ?? '');
$name       = trim($data['name'] ?? '');
$lastname   = trim($data['lastname'] ?? '');
$age        = $data['age'] ?? null;
$ward       = $data['ward'] ?? null;
$pre_text   = $data['pre_text'] ?? null;
$json_data_PRE = $data['json_data_PRE'] ?? null;

// จัดการ json_data_PRE
if (is_string($json_data_PRE)) {
    $json_data_PRE = json_decode($json_data_PRE, true);
}
$keysToRemove = ['pre_text', 'hn', 'an', 'lastname', 'last_name', 'age', 'ward'];
if (is_array($json_data_PRE)) {
    foreach ($keysToRemove as $key) {
        unset($json_data_PRE[$key]);
    }
}
$json_data_PRE = json_encode($json_data_PRE, JSON_UNESCAPED_UNICODE);

// ✅ บังคับให้ต้องมี id เพื่ออัปเดตเท่านั้น
if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบ ID สำหรับการอัปเดตข้อมูล']);
    exit;
} 

try {
    // ตรวจสอบว่า ID นี้มีอยู่จริงหรือไม่
    $checkStmt = $pdo->prepare("SELECT id FROM data_anes WHERE id = ?");
    $checkStmt->execute([$id]);

    if (!$checkStmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูลที่ต้องการอัปเดต (ID: $id)"]);
        exit;
    }

    // 🔁 ทำการ UPDATE ข้อมูลใน ID เดิม
    // เพิ่ม updated_by_user_id = ? เข้าไปใน SET และเพิ่ม $loggedInUserId ใน array ของ params
    $sql = "UPDATE data_anes SET
        hn = ?, an = ?, name = ?, lastname = ?, age = ?, ward = ?, pre_text = ?,
        json_data_PRE = ?, updated_at = NOW(), updated_by_user_id = ?
        WHERE id = ?";
    $params = [$hn, $an, $name, $lastname, $age, $ward, $pre_text, $json_data_PRE, $loggedInUserId, $id]; // เพิ่ม $loggedInUserId ที่นี่

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['status' => 'success', 'message' => "อัปเดตข้อมูล ID: $id สำเร็จโดย $created_by_username"]); // ข้อความแจ้งเตือนยังใช้ created_by_username แต่ updated_by_user_id ถูกบันทึกแล้ว

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>