<?php
header('Content-Type: application/json');

// เชื่อมต่อฐานข้อมูล
require_once '../../LOGIN/db.php';

// 🔐 JWT
require_once '../../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// ❗ แนะนำให้ใช้จาก .env ถ้ามี (คงตามเดิมของคุณไว้ก่อน)
$secretKey = getenv('JWT_SECRET_KEY') ?: ($_ENV['JWT_SECRET_KEY'] ?? '');

// ==== ตรวจ token จาก Cookie ====
if (empty($_COOKIE['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่ได้เข้าสู่ระบบ']);
    exit;
}

try {
    $decoded = JWT::decode($_COOKIE['token'], new Key($secretKey, 'HS256'));
    $created_by_user_id = $decoded->user_id ?? 1;
    $created_by_username = $decoded->username ?? 'ไม่ทราบชื่อผู้ใช้';
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Token ไม่ถูกต้อง: ' . $e->getMessage()]);
    exit;
}

// ==== รับข้อมูลจาก Frontend ====
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลที่ส่งมา']);
    exit;
}

// ฟิลด์พื้นฐาน
$hn       = $input['hn'] ?? null;
$an       = $input['an'] ?? null;
$name     = $input['name'] ?? null;
$lastname = $input['lastname'] ?? null;
$age      = $input['age'] ?? null;
$pre_text = $input['pre_text'] ?? null;

$json_data_PRE = $input['json_data_PRE'] ?? null;
if (is_string($json_data_PRE)) {
    $json_decoded = json_decode($json_data_PRE, true);
} else {
    $json_decoded = is_array($json_data_PRE) ? $json_data_PRE : [];
}

// ward (สำรองจาก payload โดยตรงด้วย)
$ward = $input['ward'] ?? ($json_decoded['ward'] ?? null);

// ลบคีย์ซ้ำซ้อนออกจาก json_data_PRE ก่อนเก็บ
$keysToRemove = ['pre_text', 'hn', 'an', 'lastname', 'last_name', 'age', 'ward', 'weight', 'height', 'first_name', 'patvisit_id', 'patregid', 'bmi'];
foreach ($keysToRemove as $k) {
    if (isset($json_decoded[$k])) unset($json_decoded[$k]);
}
$json_to_store = json_encode($json_decoded, JSON_UNESCAPED_UNICODE);

// ==== ฟิลด์ที่ต้องเพิ่มลง data_anes ตาม mapping ====
// 1) pat_type -> flag_type  (คาดว่า ENUM('I','O'))
$flag_type = $input['pat_type'] ?? null;
if (is_string($flag_type)) {
    $flag_type = strtoupper(substr(trim($flag_type), 0, 1)); // ให้เหลือ I หรือ O
    if (!in_array($flag_type, ['I', 'O'])) {
        $flag_type = null; // กันค่าผิด
    }
} else {
    $flag_type = null;
}

// 2) locationid -> locationid
$locationid  = isset($input['locationid']) ? (is_numeric($input['locationid']) ? (int)$input['locationid'] : null) : null;

// 3) patvisit_id -> patvisitid
$patvisitid  = isset($input['patvisit_id']) ? (is_numeric($input['patvisit_id']) ? (int)$input['patvisit_id'] : null) : null;

// 4) patregid -> patregid
$patregid    = isset($input['patregid']) ? (is_numeric($input['patregid']) ? (int)$input['patregid'] : null) : null;

// 5) visitdatetime -> visitdate (DATETIME)
$visitdate = null;
if (!empty($input['visitdatetime'])) {
    // รองรับทั้งรูปแบบ ISO หรือ 'YYYY-MM-DD HH:MM:SS'
    try {
        $dt = new DateTime($input['visitdatetime']);
        $visitdate = $dt->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        $visitdate = null; // ถ้า parse ไม่ได้ จะเก็บเป็น NULL
    }
}

// ==== INSERT ลงฐานข้อมูล ====
// ตรวจให้แน่ใจว่าตาราง data_anes มีคอลัมน์: 
// hn, an, name, lastname, age, ward, created_by_user_id, pre_text, json_data_PRE,
// flag_type, locationid, patvisitid, patregid, visitdate,
// created_at, updated_at
$sql = "INSERT INTO data_anes (
    hn, an, name, lastname, age, ward,
    created_by_user_id,
    pre_text,
    json_data_PRE,
    flag_type, locationid, patvisitid, patregid, visitdate,
    created_at, updated_at
) VALUES (
    :hn, :an, :name, :lastname, :age, :ward,
    :created_by_user_id,
    :pre_text,
    :json_data_PRE,
    :flag_type, :locationid, :patvisitid, :patregid, :visitdate,
    NOW(), NOW()
)";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':hn' => $hn,
        ':an' => $an,
        ':name' => $name,
        ':lastname' => $lastname,
        ':age' => $age,
        ':ward' => $ward,
        ':created_by_user_id' => $created_by_user_id,
        ':pre_text' => $pre_text,
        ':json_data_PRE' => $json_to_store,

        ':flag_type' => $flag_type,
        ':locationid' => $locationid,
        ':patvisitid' => $patvisitid,
        ':patregid' => $patregid,
        ':visitdate' => $visitdate,
    ]);

    echo json_encode(['status' => 'success', 'message' => "บันทึกข้อมูลสำเร็จโดย $created_by_username"]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
