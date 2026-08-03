<?php
/**
 * update_status.php — บันทึกว่าเรคอร์ด Post ถูกส่งเข้าระบบ HIS แล้ว
 *
 * ต้องเข้าสู่ระบบก่อนจึงเรียกได้ และรับเฉพาะ POST เท่านั้น
 */

declare(strict_types=1);

require_once __DIR__ . '/../../AUTH/auth.php';
$user = require_auth_json();   // ตอบ 401 เป็น JSON ถ้ายังไม่ได้เข้าสู่ระบบ

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode((string)file_get_contents('php://input'), true);
$id   = isset($data['id']) && is_numeric($data['id']) ? (int)$data['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID ไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../LOGIN/db.php';

    $stmt = pdo()->prepare(
        "UPDATE `data_anes`
            SET `post_approve` = 'import success',
                `updated_by_user_id` = :uid
          WHERE `id` = :id"
    );
    $stmt->execute([':uid' => $user['user_id'] ?? null, ':id' => $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลที่ต้องการอัปเดต'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'success', 'message' => 'อัปเดตเรียบร้อยแล้ว'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('POST/update_status: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะได้'], JSON_UNESCAPED_UNICODE);
}
