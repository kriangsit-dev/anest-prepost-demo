<?php
/**
 * generate_seed.php — สร้างข้อมูลตัวอย่างสำหรับโหมด demo
 *
 * ข้อมูลทั้งหมดที่สคริปต์นี้สร้างเป็นข้อมูลสังเคราะห์ ไม่ใช่ข้อมูลผู้ป่วยจริง
 * ชื่อ นามสกุล HN AN และเลขบัตรประชาชน ถูกสุ่มขึ้นจากรายการคำทั่วไป
 *
 * วิธีใช้:
 *   php db/seed/generate_seed.php > db/init/02-seed.sql
 */

declare(strict_types=1);
mt_srand(20260803); // fix seed ให้ผลลัพธ์เหมือนเดิมทุกครั้งที่รัน

// ---------------------------------------------------------------- helpers
function q(?string $v): string
{
    if ($v === null) return 'NULL';
    return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $v) . "'";
}
function pick(array $a)
{
    return $a[mt_rand(0, count($a) - 1)];
}
function chk(bool $on): string
{
    return $on ? '( X )' : '(  )';
}

// ---------------------------------------------------------------- ชุดข้อมูล
$firstNames = ['สมชาย','วิภาดา','ประเสริฐ','จันทร์เพ็ญ','อนุชา','กมลวรรณ','ธีรพงษ์','ศิริพร',
               'ณัฐวุฒิ','พรทิพย์','สุรชัย','อรุณี','ชัยวัฒน์','เบญจมาศ','ภาณุพงศ์','ดวงใจ',
               'วีระศักดิ์','นภาพร','ธนากร','ปิยะนุช','เอกชัย','รัตนา','กิตติศักดิ์','มาลี'];
$lastNames  = ['ใจดี','ศรีสุข','บุญมา','ทองคำ','แสงจันทร์','พงษ์ไพบูลย์','วัฒนกุล','อินทรีย์',
               'สุวรรณชาติ','เกษมสุข','ชูเกียรติ','มีสุข','ปัญญาดี','รักไทย','สถาพร','วงศ์สกุล',
               'ธรรมรักษ์','เจริญพร','นาคสุข','พูนทรัพย์','อรุณรุ่ง','สีทอง','แก้วมณี','ยิ่งยง'];

$wards = [
    ['หอผู้ป่วยศัลยกรรมชาย 1',              1101, 'I'],
    ['หอผู้ป่วยศัลยกรรมหญิง 2',             1102, 'I'],
    ['หอผู้ป่วยอายุรกรรมชาย 1',             1201, 'I'],
    ['หอผู้ป่วยอายุรกรรมหญิง 1',            1202, 'I'],
    ['หอผู้ป่วยวิกฤตศัลยกรรม (SICU)',       1301, 'I'],
    ['หอผู้ป่วยออร์โธปิดิกส์',               1401, 'I'],
    ['ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)',      2101, 'O'],
    ['คลินิกวิสัญญีและระงับปวด',             2102, 'O'],
];

$doctors = ['นพ.ธนวัฒน์ ศรีสุวรรณ','พญ.กัลยา ประเสริฐศิลป์','นพ.วรพล จันทรวงศ์',
            'พญ.สุนิสา ภักดีวงศ์','นพ.ชนินทร์ พัฒนกุล','พญ.อรอนงค์ ทองแท้'];

$diagnoses = [
    ['Acute appendicitis',                'Appendectomy',                    'Surgery'],
    ['Cholelithiasis with cholecystitis', 'Laparoscopic cholecystectomy',    'Surgery'],
    ['Closed fracture right femur',       'ORIF right femur',                'Orthopedic'],
    ['Inguinal hernia, right',            'Herniorrhaphy',                   'Surgery'],
    ['Myoma uteri',                       'Total abdominal hysterectomy',    'OB-GYN'],
    ['Chronic tonsillitis',               'Tonsillectomy',                   'EENT'],
    ['Benign prostatic hyperplasia',      'TURP',                            'UroSx'],
    ['Osteoarthritis both knees',         'Total knee arthroplasty',         'Orthopedic'],
    ['Thyroid nodule',                    'Hemithyroidectomy',               'Surgery'],
    ['Cataract, right eye',               'Phacoemulsification with IOL',    'EENT'],
];

$underlying = ['No', 'Hypertension', 'Diabetes mellitus type 2', 'Hypertension, Dyslipidemia',
               'Asthma', 'Chronic kidney disease stage 3'];
$asaClasses = ['ASA I', 'ASA II', 'ASA III'];

// ---------------------------------------------------------------- pre_text
function buildPreText(array $p): string
{
    $bar = str_repeat('-', 56);
    $svc = $p['service'];
    $services = ['Surgery','Orthopedic','OB-GYN','EENT','UroSx'];
    $svcLine = '';
    foreach ($services as $s) {
        $svcLine .= '  ' . chk($s === $svc) . ' ' . $s;
    }

    $t  = "$bar\n";
    $t .= "                          ข้อมูลผู้ป่วย\n";
    $t .= "$bar\n";
    $t .= sprintf("NAME:  %-12s LASTNAME:   %-14s\n", $p['name'], $p['lastname']);
    $t .= sprintf("AGE: %-5s |     HN: %-16s |     AN: %s\n", $p['age'], $p['hn'], $p['an'] ?? '');
    $t .= "WARD: {$p['ward']}\n";
    $t .= "สถานที่ประเมินผู้ป่วย :\n";
    $t .= '  ' . chk($p['place'] === 'PAC') . " PAC วันที่: {$p['visitdate']}   "
        . chk($p['place'] === 'OR') . ' OR   ' . chk($p['place'] === 'WARD') . " WARD\n";
    $t .= "ประเภทคนไข้ :\n";
    $t .= '  ' . chk($p['elective']) . ' Elective   ' . chk(!$p['elective']) . " Emergency   (  ) ODS   (  ) SMC\n";
    $t .= "Service :\n";
    $t .= $svcLine . "\n";
    $t .= "Diagnosis : {$p['diagnosis']}\n";
    $t .= "แพทย์เจ้าของคนไข้ : {$p['doctor']}\n";
    $t .= "Operation : {$p['operation']}\n";
    $t .= "Date of operation : {$p['opdate']}\n";
    $t .= "$bar\n";
    $t .= "                    Patient history\n";
    $t .= "$bar\n";
    $t .= "Underlying disease :\n";
    $t .= '  ' . chk($p['underlying'] === 'No') . ' No   '
        . chk($p['underlying'] !== 'No') . " Yes : {$p['underlying']}\n";
    $t .= "Current medication : {$p['medication']}\n";
    $t .= "Allergy : {$p['allergy']}\n";
    $t .= "Previous anesthesia : {$p['prevAnes']}\n";
    $t .= "$bar\n";
    $t .= "                 Physical examination\n";
    $t .= "$bar\n";
    $t .= sprintf("Weight: %s kg   Height: %s cm   BMI: %s\n", $p['weight'], $p['height'], $p['bmi']);
    $t .= sprintf("BP: %s mmHg   PR: %s /min   RR: %s /min   Temp: %s C\n",
                  $p['bp'], $p['pr'], $p['rr'], $p['temp']);
    $t .= "Heart : Normal S1 S2, no murmur\n";
    $t .= "Lung  : Clear, equal breath sound both lungs\n";
    $t .= "$bar\n";
    $t .= "                  Airway evaluation\n";
    $t .= "$bar\n";
    $t .= "Mallampati class : {$p['mallampati']}\n";
    $t .= "Thyromental distance : {$p['tmd']} cm\n";
    $t .= "Mouth opening : {$p['mouth']} cm\n";
    $t .= "Neck movement : " . ($p['neckFull'] ? 'Full range' : 'Limited') . "\n";
    $t .= "Loose tooth : " . ($p['looseTooth'] ? 'Yes' : 'No') . "\n";
    $t .= "$bar\n";
    $t .= "              Investigation & Assessment\n";
    $t .= "$bar\n";
    $t .= sprintf("Hb: %s g/dL   Hct: %s %%   WBC: %s   Plt: %s\n",
                  $p['hb'], $p['hct'], $p['wbc'], $p['plt']);
    $t .= sprintf("BUN: %s   Cr: %s   Na: %s   K: %s\n", $p['bun'], $p['cr'], $p['na'], $p['k']);
    $t .= "ASA physical status : {$p['asa']}\n";
    $t .= "Plan of anesthesia : {$p['plan']}\n";
    $t .= "$bar\n";
    $t .= "                  Patient preparation\n";
    $t .= "$bar\n";
    $t .= "NPO : " . chk(true) . " Yes\n";
    $t .= "Consent form : " . chk(true) . " Signed\n";
    $t .= "Premedication : {$p['premed']}\n";
    $t .= "ผู้ประเมิน : {$p['assessor']}\n";

    return $t;
}

// ---------------------------------------------------------------- post_text
function buildPostText(array $p): string
{
    $bar = str_repeat('-', 56);
    $t  = "$bar\n";
    $t .= "        เยี่ยมผู้ป่วยหลังได้รับยาระงับความรู้สึก\n";
    $t .= "$bar\n";
    $t .= sprintf("NAME:  %-12s LASTNAME:   %-14s\n", $p['name'], $p['lastname']);
    $t .= sprintf("HN: %-16s AN: %s\n", $p['hn'], $p['an'] ?? '');
    $t .= "WARD: {$p['ward']}\n";
    $t .= "Operation : {$p['operation']}\n";
    $t .= "Technique : {$p['plan']}\n";
    $t .= "$bar\n";
    $t .= "                   General concern\n";
    $t .= "$bar\n";
    $t .= 'Nausea / Vomiting : ' . chk($p['nausea']) . ' Yes   ' . chk(!$p['nausea']) . " No\n";
    $t .= 'Sore throat       : ' . chk($p['soreThroat']) . ' Yes   ' . chk(!$p['soreThroat']) . " No\n";
    $t .= 'Headache          : ' . chk(false) . ' Yes   ' . chk(true) . " No\n";
    $t .= "Pain score (0-10) : {$p['painScore']}\n";
    $t .= "$bar\n";
    $t .= "                 Major complications\n";
    $t .= "$bar\n";
    $t .= '  ' . chk(true) . " None\n";
    $t .= '  ' . chk(false) . " Reintubation    (  ) Cardiac arrest    (  ) Aspiration\n";
    $t .= "$bar\n";
    $t .= "               Post anesthetic treatment\n";
    $t .= "$bar\n";
    $t .= "Pain management : {$p['painMgmt']}\n";
    $t .= "Antiemetic : " . ($p['nausea'] ? 'Ondansetron 4 mg IV' : 'ไม่ได้ให้') . "\n";
    $t .= "Overall condition : {$p['condition']}\n";
    $t .= "ผู้เยี่ยม : {$p['assessor']}\n";

    return $t;
}

// ---------------------------------------------------------------- สร้างผู้ใช้
// รหัสผ่านของทุกบัญชี demo คือ  demo1234
$demoHash = password_hash('demo1234', PASSWORD_DEFAULT);

$users = [
    // first_name, last_name, citizen_id, userid, dob, is_active, is_approved, is_admin
    ['สมหญิง',   'ผู้ดูแลระบบ',  '1100000000001', 9001, '1985-04-12', 1, 1, 1],
    ['วิสัญญี',   'พยาบาลหนึ่ง',  '1100000000002', 9002, '1990-09-25', 1, 1, 0],
    ['ประเมิน',  'พยาบาลสอง',   '1100000000003', 9003, '1993-02-08', 1, 1, 0],
    ['รออนุมัติ', 'ผู้ใช้ใหม่',    '1100000000004', null, '1996-11-30', 1, 0, 0],
];

echo "-- =====================================================================\n";
echo "--  ข้อมูลตัวอย่างสำหรับโหมด demo\n";
echo "--  สร้างโดย db/seed/generate_seed.php — ข้อมูลสังเคราะห์ทั้งหมด\n";
echo "--  ไม่มีข้อมูลผู้ป่วยจริงหรือข้อมูลส่วนบุคคลของผู้ใด\n";
echo "--  รหัสผ่านของทุกบัญชี: demo1234\n";
echo "-- =====================================================================\n\n";
echo "SET NAMES utf8mb4;\n\n";

echo "INSERT INTO `users`\n";
echo "  (`first_name`,`last_name`,`citizen_id`,`userid`,`dob`,`password_hash`,`is_active`,`is_approved`,`is_admin`)\nVALUES\n";
$rows = [];
foreach ($users as $u) {
    $rows[] = sprintf('  (%s,%s,%s,%s,%s,%s,%d,%d,%d)',
        q($u[0]), q($u[1]), q($u[2]),
        $u[3] === null ? 'NULL' : (string)$u[3],
        q($u[4]), q($demoHash), $u[5], $u[6], $u[7]);
}
echo implode(",\n", $rows) . ";\n\n";

// ---------------------------------------------------------------- สร้างเคส
$total   = 24;
$rows    = [];
$baseTs  = strtotime('-1 day 09:15');

for ($i = 0; $i < $total; $i++) {
    [$wardName, $locationid, $flagType] = $wards[$i % count($wards)];
    [$dx, $op, $service] = $diagnoses[$i % count($diagnoses)];

    $createdTs = $baseTs - ($i * 7200) - mt_rand(0, 3000);
    $visitDate = date('Y-m-d', $createdTs);

    $p = [
        'name'       => pick($firstNames),
        'lastname'   => pick($lastNames),
        'age'        => (string)mt_rand(18, 82),
        'hn'         => (string)mt_rand(6200000, 6299999),
        'an'         => $flagType === 'I' ? (string)mt_rand(6200000, 6299999) : null,
        'ward'       => $wardName,
        'visitdate'  => $visitDate,
        'opdate'     => date('Y-m-d', $createdTs + 86400),
        'place'      => pick(['PAC', 'OR', 'WARD']),
        'elective'   => mt_rand(0, 4) > 0,
        'service'    => $service,
        'diagnosis'  => $dx,
        'operation'  => $op,
        'doctor'     => pick($doctors),
        'underlying' => pick($underlying),
        'medication' => pick(['ไม่มี', 'Amlodipine 5 mg OD', 'Metformin 500 mg BID', 'Simvastatin 20 mg HS']),
        'allergy'    => pick(['ปฏิเสธการแพ้ยา', 'ปฏิเสธการแพ้ยา', 'Penicillin — ผื่นคัน']),
        'prevAnes'   => pick(['ไม่เคย', 'เคย — General anesthesia ไม่มีภาวะแทรกซ้อน']),
        'weight'     => (string)mt_rand(45, 92),
        'height'     => (string)mt_rand(148, 182),
        'bp'         => mt_rand(105, 145) . '/' . mt_rand(65, 92),
        'pr'         => (string)mt_rand(62, 98),
        'rr'         => (string)mt_rand(16, 22),
        'temp'       => number_format(mt_rand(363, 372) / 10, 1),
        'mallampati' => pick(['I', 'I', 'II', 'II', 'III']),
        'tmd'        => (string)mt_rand(6, 9),
        'mouth'      => (string)mt_rand(3, 5),
        'neckFull'   => mt_rand(0, 5) > 0,
        'looseTooth' => mt_rand(0, 6) === 0,
        'hb'         => number_format(mt_rand(105, 152) / 10, 1),
        'hct'        => (string)mt_rand(33, 46),
        'wbc'        => number_format(mt_rand(52, 118) / 10, 1) . 'x10^3',
        'plt'        => (string)mt_rand(180, 380) . 'x10^3',
        'bun'        => (string)mt_rand(8, 22),
        'cr'         => number_format(mt_rand(6, 13) / 10, 1),
        'na'         => (string)mt_rand(135, 145),
        'k'          => number_format(mt_rand(34, 50) / 10, 1),
        'asa'        => pick($asaClasses),
        'plan'       => pick(['General anesthesia', 'Spinal block', 'General anesthesia with ETT', 'MAC']),
        'premed'     => pick(['ไม่ได้ให้', 'Midazolam 2 mg IV', 'Omeprazole 40 mg IV']),
        'assessor'   => pick(['วิสัญญี พยาบาลหนึ่ง', 'ประเมิน พยาบาลสอง']),
        'nausea'     => mt_rand(0, 3) === 0,
        'soreThroat' => mt_rand(0, 2) === 0,
        'painScore'  => (string)mt_rand(0, 6),
        'painMgmt'   => pick(['Paracetamol 1 g IV q 6 hr', 'Morphine 3 mg IV prn', 'PCA morphine']),
        'condition'  => pick(['ผู้ป่วยรู้สึกตัวดี สัญญาณชีพปกติ', 'ผู้ป่วยพักได้ ไม่มีภาวะแทรกซ้อน']),
    ];
    $p['bmi'] = number_format((float)$p['weight'] / (((float)$p['height'] / 100) ** 2), 1);

    $preText  = buildPreText($p);
    $postText = buildPostText($p);

    // กระจายสถานะให้ครบทุกกรณีที่หน้าจอต้องแสดง
    //  0-7   : Pre เสร็จ รอส่ง
    //  8-13  : Pre ส่งแล้ว, Post เสร็จ รอส่ง
    //  14-19 : ส่งครบทั้งสองฝั่ง
    //  20-23 : ร่าง Pre ยังไม่ยืนยัน
    if ($i < 8) {
        $preFinal = $preText;  $preWait = null; $preAppr = null;
        $postFinal = null;     $postWait = null; $postAppr = null;
    } elseif ($i < 14) {
        $preFinal = $preText;  $preWait = null; $preAppr = 'import success';
        $postFinal = $postText; $postWait = null; $postAppr = null;
    } elseif ($i < 20) {
        $preFinal = $preText;  $preWait = null; $preAppr = 'import success';
        $postFinal = $postText; $postWait = null; $postAppr = 'import success';
    } else {
        $preFinal = null;      $preWait = $preText; $preAppr = null;
        $postFinal = null;     $postWait = null;    $postAppr = null;
    }

    $jsonPre = json_encode([
        'assessment_place' => $p['place'],
        'patient_type'     => $p['elective'] ? 'Elective' : 'Emergency',
        'service'          => $p['service'],
        'diagnosis'        => $p['diagnosis'],
        'operation'        => $p['operation'],
        'surgeon'          => $p['doctor'],
        'date_of_operation'=> $p['opdate'],
        'underlying'       => $p['underlying'],
        'medication'       => $p['medication'],
        'allergy'          => $p['allergy'],
        'weight'           => $p['weight'],
        'height'           => $p['height'],
        'bmi'              => $p['bmi'],
        'bp'               => $p['bp'],
        'pr'               => $p['pr'],
        'mallampati'       => $p['mallampati'],
        'asa'              => $p['asa'],
        'plan'             => $p['plan'],
    ], JSON_UNESCAPED_UNICODE);

    $jsonPost = json_encode([
        'nausea_vomiting' => $p['nausea'] ? 'Yes' : 'No',
        'sore_throat'     => $p['soreThroat'] ? 'Yes' : 'No',
        'pain_score'      => $p['painScore'],
        'major_complication' => 'None',
        'pain_management' => $p['painMgmt'],
        'condition'       => $p['condition'],
    ], JSON_UNESCAPED_UNICODE);

    $createdBy = mt_rand(2, 3); // พยาบาลหนึ่ง / พยาบาลสอง

    $rows[] = sprintf(
        "  (%s,%s,%s,%s,%d,%s,%s,%d,%d,%d,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%d)",
        q($p['hn']), q($p['an']), q($p['name']), q($p['lastname']), (int)$p['age'], q($p['ward']),
        q($flagType), $locationid, mt_rand(700000, 799999), mt_rand(800000, 899999),
        q($visitDate . ' ' . date('H:i:s', $createdTs)),
        q($preFinal), q($preWait), q($jsonPre), q($preAppr),
        q($postFinal), q($postWait), q($jsonPost), q($postAppr),
        q(date('Y-m-d H:i:s', $createdTs)), $createdBy
    );
}

echo "INSERT INTO `data_anes`\n";
echo "  (`hn`,`an`,`name`,`lastname`,`age`,`ward`,\n";
echo "   `flag_type`,`locationid`,`patvisitid`,`patregid`,`visitdate`,\n";
echo "   `pre_text`,`pre_text_wait`,`json_data_PRE`,`pre_approve`,\n";
echo "   `post_text`,`post_text_wait`,`json_data_POST`,`post_approve`,\n";
echo "   `created_at`,`created_by_user_id`)\nVALUES\n";
echo implode(",\n", $rows) . ";\n";
