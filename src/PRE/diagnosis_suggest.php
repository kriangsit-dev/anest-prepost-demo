<?php
/**
 * diagnosis_suggest.php — autocomplete ช่อง Diagnosis ในฟอร์ม Pre Anesthetic
 *
 * ดึงคำที่เคยบันทึกไว้จาก json_data_PRE ของเคสก่อนหน้า มาผสมกับรายการตั้งต้น
 * ใช้ prepared statement ทั้งหมด และต้องเข้าสู่ระบบก่อนจึงเรียกได้
 */

declare(strict_types=1);

require_once __DIR__ . '/../../AUTH/auth.php';
require_auth_json();   // ตอบ 401 เป็น JSON ถ้ายังไม่ได้เข้าสู่ระบบ

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$q = trim((string)($_GET['q'] ?? ''));
if ($q === '' || mb_strlen($q) < 2) {
    echo json_encode([], JSON_UNESCAPED_UNICODE);
    exit;
}

/** รายการตั้งต้นที่พบบ่อย ใช้เสริมเมื่อฐานข้อมูลยังมีข้อมูลสะสมไม่มาก */
const COMMON_DIAGNOSES = [
    'Acute appendicitis',
    'Acute cholecystitis',
    'Benign prostatic hyperplasia',
    'Cataract, left eye',
    'Cataract, right eye',
    'Cholelithiasis with cholecystitis',
    'Chronic tonsillitis',
    'Closed fracture left femur',
    'Closed fracture right femur',
    'Inguinal hernia, left',
    'Inguinal hernia, right',
    'Myoma uteri',
    'Osteoarthritis both knees',
    'Thyroid nodule',
];

$results = [];

try {
    require_once __DIR__ . '/../../LOGIN/db.php';

    // ดึงค่า diagnosis ที่เก็บอยู่ใน JSON ของเคสก่อนหน้า
    $sql = "SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(`json_data_PRE`, '$.diagnosis')) AS dx
              FROM `data_anes`
             WHERE `json_data_PRE` IS NOT NULL
               AND JSON_VALID(`json_data_PRE`)
               AND JSON_UNQUOTE(JSON_EXTRACT(`json_data_PRE`, '$.diagnosis')) LIKE :kw
             ORDER BY dx ASC
             LIMIT 10";

    $stmt = pdo()->prepare($sql);
    $stmt->execute([':kw' => $q . '%']);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $dx) {
        if (is_string($dx) && $dx !== '' && $dx !== 'null') {
            $results[] = $dx;
        }
    }
} catch (Throwable $e) {
    error_log('diagnosis_suggest: ' . $e->getMessage());
    // ไม่โยน error ให้ผู้ใช้ — ตกไปใช้รายการตั้งต้นแทน
}

// เติมจากรายการตั้งต้นให้ครบ 10 รายการ
if (count($results) < 10) {
    foreach (COMMON_DIAGNOSES as $dx) {
        if (count($results) >= 10) break;
        if (stripos($dx, $q) === 0 && !in_array($dx, $results, true)) {
            $results[] = $dx;
        }
    }
}

echo json_encode(array_values($results), JSON_UNESCAPED_UNICODE);
