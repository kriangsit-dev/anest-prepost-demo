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
    $stmt = $pdo->prepare("SELECT id, json_data_PRE, ward FROM data_anes WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล']);
        exit;
    }

    $decoded = [];
    if (!empty($row['json_data_PRE'])) {
        $decoded = json_decode($row['json_data_PRE'], true);
        if (!is_array($decoded)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูล JSON ไม่ถูกต้อง']);
            exit;
        }
    }

    // เพิ่ม id และ ward เข้า object
    $decoded['id'] = $row['id'];
    $decoded['ward'] = $row['ward'] ?? null;

    // 🔽 เพิ่มรายการ Lab date field หากยังไม่มี
    $lab_dates = ['CBC_date', 'PLT_date', 'INR_date', 'Na_date', 'K_date', 'Cl_date', 'HCO3_date', 'BUN_date', 'Cr_date'];
    foreach ($lab_dates as $field) {
        if (!isset($decoded[$field])) {
            $decoded[$field] = null; // หรือให้เป็น "" ก็ได้
        }
    }

    echo json_encode(['status' => 'success', 'data' => $decoded]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
