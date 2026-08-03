<?php
header('Content-Type: application/json');
include __DIR__ . '/../LOGIN/db.php';

if (!isset($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุ ID']);
    exit;
}

$id = intval($_GET['id']);
if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID ไม่ถูกต้อง']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, json_data_POST, ward FROM data_anes WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล']);
        exit;
    }

    $postData = [];

    if (!empty($row['json_data_POST'])) {
        $decoded = json_decode($row['json_data_POST'], true);

        if (!is_array($decoded)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูล POST JSON ไม่ถูกต้อง']);
            exit;
        }

        // ✅ ถ้า json_data_POST ซ้อนอยู่ภายใน key "json_data_POST" อีกชั้น
        if (isset($decoded['json_data_POST']) && is_array($decoded['json_data_POST'])) {
            $postData = $decoded['json_data_POST'];
        } else {
            $postData = $decoded;
        }
    }

    // เพิ่ม id และ ward เข้าไป
    $postData['id'] = $row['id'];
    $postData['ward'] = $row['ward'] ?? null;

    echo json_encode(['status' => 'success', 'data' => $postData]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
