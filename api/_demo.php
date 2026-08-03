<?php
/**
 * _demo.php — ชั้นข้อมูลจำลองสำหรับโหมด demo
 *
 * เมื่อ environment variable DEMO_MODE=1 ไฟล์ api/*.php จะตอบจากที่นี่
 * แทนการยิง cURL ออกไปยัง API ของโรงพยาบาล ทำให้ระบบสาธิตได้ครบทุกฟีเจอร์
 * โดยไม่ต้องอยู่ในเครือข่ายของโรงพยาบาล
 *
 * ข้อมูลที่สร้างจากไฟล์นี้เป็นข้อมูลสังเคราะห์ทั้งหมด และเป็น deterministic
 * (HN เดิมจะได้ผลลัพธ์เดิมเสมอ) เพื่อให้การสาธิตทำซ้ำได้
 */

declare(strict_types=1);

// =====================================================================
//  Helpers
// =====================================================================

function demo_enabled(): bool
{
    $v = getenv('DEMO_MODE');
    if ($v === false || $v === '') {
        $v = $_ENV['DEMO_MODE'] ?? $_SERVER['DEMO_MODE'] ?? '0';
    }
    return trim((string)$v) === '1';
}

/** ส่ง JSON กลับแล้วจบการทำงานทันที */
function demo_json(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Demo-Mode: 1');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * อ่าน payload จาก request — รองรับทั้ง JSON body, form post และ query string
 * และรองรับทั้งแบบห่อด้วยคีย์ "data" และแบบไม่ห่อ
 */
function demo_payload(): array
{
    $raw = file_get_contents('php://input');
    $body = [];

    if (is_string($raw) && $raw !== '') {
        $j = json_decode($raw, true);
        if (is_array($j)) $body = $j;
    }
    if (!$body && !empty($_POST)) $body = $_POST;
    if (!$body && !empty($_GET))  $body = $_GET;

    if (isset($body['data']) && is_array($body['data'])) {
        return $body['data'] + $body;
    }
    return $body;
}

/** ดึงค่าแรกที่เจอจากหลายชื่อคีย์ที่เป็นไปได้ */
function demo_pick(array $src, array $keys, $default = null)
{
    foreach ($keys as $k) {
        if (isset($src[$k]) && $src[$k] !== '') return $src[$k];
    }
    return $default;
}

/** สร้างตัวเลขสุ่มแบบคงที่จาก HN — HN เดิมได้ข้อมูลชุดเดิมเสมอ */
function demo_seeded_rand(string $key, int $min, int $max): int
{
    $h = crc32($key);
    return $min + ($h % max(1, ($max - $min + 1)));
}

// =====================================================================
//  ชุดข้อมูลอ้างอิง — ต้องตรงกับ db/seed/generate_seed.php
// =====================================================================

function demo_wards(): array
{
    return [
        1101 => ['name' => 'หอผู้ป่วยศัลยกรรมชาย 1',            'type' => 'I'],
        1102 => ['name' => 'หอผู้ป่วยศัลยกรรมหญิง 2',           'type' => 'I'],
        1201 => ['name' => 'หอผู้ป่วยอายุรกรรมชาย 1',           'type' => 'I'],
        1202 => ['name' => 'หอผู้ป่วยอายุรกรรมหญิง 1',          'type' => 'I'],
        1301 => ['name' => 'หอผู้ป่วยวิกฤตศัลยกรรม (SICU)',     'type' => 'I'],
        1401 => ['name' => 'หอผู้ป่วยออร์โธปิดิกส์',             'type' => 'I'],
        2101 => ['name' => 'ห้องตรวจวิสัญญีก่อนผ่าตัด (PAC)',    'type' => 'O'],
        2102 => ['name' => 'คลินิกวิสัญญีและระงับปวด',           'type' => 'O'],
    ];
}

function demo_doctor_names(): array
{
    return [
        'นพ.ธนวัฒน์ ศรีสุวรรณ',
        'พญ.กัลยา ประเสริฐศิลป์',
        'นพ.วรพล จันทรวงศ์',
        'พญ.สุนิสา ภักดีวงศ์',
        'นพ.ชนินทร์ พัฒนกุล',
        'พญ.อรอนงค์ ทองแท้',
    ];
}

/**
 * หาข้อมูลผู้ป่วยของ HN ที่ระบุ
 * ถ้า HN นั้นมีอยู่ใน data_anes จะใช้ชื่อจริงจากฐานข้อมูล
 * ถ้าไม่มี จะสร้างข้อมูลสังเคราะห์แบบ deterministic เพื่อให้ค้นหา HN ใดก็เจอ
 */
function demo_patient(string $hn): array
{
    static $cache = [];
    if (isset($cache[$hn])) return $cache[$hn];

    $found = null;
    $dbFile = __DIR__ . '/../LOGIN/db.php';
    if (is_file($dbFile)) {
        try {
            require_once $dbFile;
            if (function_exists('pdo')) {
                $st = pdo()->prepare(
                    'SELECT hn, an, name, lastname, age, ward, flag_type, locationid,
                            patvisitid, patregid, visitdate
                       FROM data_anes WHERE hn = ? ORDER BY id DESC LIMIT 1'
                );
                $st->execute([$hn]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) $found = $row;
            }
        } catch (Throwable $e) {
            // ฐานข้อมูลไม่พร้อม — ตกไปใช้ข้อมูลสังเคราะห์
        }
    }

    $wards    = demo_wards();
    $wardIds  = array_keys($wards);

    if ($found) {
        $locationid = (int)($found['locationid'] ?: $wardIds[demo_seeded_rand($hn, 0, count($wardIds) - 1)]);
        $patient = [
            'hn'         => (string)$found['hn'],
            'an'         => (string)($found['an'] ?? ''),
            'firstname'  => (string)($found['name'] ?? ''),
            'lastname'   => (string)($found['lastname'] ?? ''),
            'age'        => (int)($found['age'] ?? 0),
            'ward'       => (string)($found['ward'] ?? ''),
            'locationid' => $locationid,
            'flag_type'  => (string)($found['flag_type'] ?: 'I'),
            'patvisitid' => (int)($found['patvisitid'] ?: demo_seeded_rand($hn . 'v', 700000, 799999)),
            'patregid'   => (int)($found['patregid'] ?: demo_seeded_rand($hn . 'r', 800000, 899999)),
            'visitdate'  => $found['visitdate'] ?: date('Y-m-d H:i:s', strtotime('-1 day')),
        ];
    } else {
        $firsts = ['สมชาย','วิภาดา','ประเสริฐ','จันทร์เพ็ญ','อนุชา','กมลวรรณ','ธีรพงษ์','ศิริพร'];
        $lasts  = ['ใจดี','ศรีสุข','บุญมา','ทองคำ','แสงจันทร์','วัฒนกุล','เกษมสุข','รักไทย'];
        $locationid = $wardIds[demo_seeded_rand($hn . 'w', 0, count($wardIds) - 1)];
        $patient = [
            'hn'         => $hn,
            'an'         => (string)demo_seeded_rand($hn . 'a', 6200000, 6299999),
            'firstname'  => $firsts[demo_seeded_rand($hn . 'f', 0, count($firsts) - 1)],
            'lastname'   => $lasts[demo_seeded_rand($hn . 'l', 0, count($lasts) - 1)],
            'age'        => demo_seeded_rand($hn . 'g', 18, 82),
            'ward'       => $wards[$locationid]['name'],
            'locationid' => $locationid,
            'flag_type'  => $wards[$locationid]['type'],
            'patvisitid' => demo_seeded_rand($hn . 'v', 700000, 799999),
            'patregid'   => demo_seeded_rand($hn . 'r', 800000, 899999),
            'visitdate'  => date('Y-m-d H:i:s', strtotime('-1 day')),
        ];
    }

    return $cache[$hn] = $patient;
}

// =====================================================================
//  Endpoint handlers
// =====================================================================

/**
 * /api/pat.php — ค้นหา visit ของผู้ป่วยจาก HN
 * frontend ใช้: json.data[] → firstname, lastname, ageday, an,
 *               locationid, startdatetime, patvisit_id, patregid
 */
function demo_handle_pat(): never
{
    $in  = demo_payload();
    $hn  = trim((string)demo_pick($in, ['hn', 'HN'], ''));
    $ptp = (string)demo_pick($in, ['pattypeid', 'pattypid', 'pat_type', 'type'], '');

    if ($hn === '') {
        demo_json(['status' => 'error', 'message' => 'กรุณาระบุ HN', 'data' => []]);
    }

    $p = demo_patient($hn);

    // pattypeid 10 = OPD (O), 20 = IPD (I)
    $wantType = $ptp === '10' ? 'O' : ($ptp === '20' ? 'I' : null);
    if ($wantType !== null && $p['flag_type'] !== $wantType) {
        // ผู้ป่วยรายนี้ไม่มี visit ของประเภทที่ถาม — ตอบ list ว่าง (ไม่ใช่ error)
        demo_json(['status' => 'success', 'data' => []]);
    }

    $wards   = demo_wards();
    $rows    = [];
    $visitTs = strtotime($p['visitdate']);

    // visit หลัก
    $rows[] = [
        'hn'            => $p['hn'],
        'an'            => $p['an'],
        'firstname'     => $p['firstname'],
        'lastname'      => $p['lastname'],
        'ageday'        => $p['age'] * 365,
        'locationid'    => $p['locationid'],
        'startdatetime' => date('Y-m-d H:i:s', $visitTs),
        'visitdatetime' => date('Y-m-d H:i:s', $visitTs),
        'patvisit_id'   => $p['patvisitid'],
        'patregid'      => $p['patregid'],
        'pat_type'      => $p['flag_type'],
        'pattypeid'     => $p['flag_type'] === 'O' ? '10' : '20',
    ];

    // visit เก่าอีกหนึ่งรายการ เพื่อให้ dropdown เลือก ward ได้มากกว่าหนึ่งตัวเลือก
    $others = array_values(array_filter(
        array_keys($wards),
        fn($id) => $wards[$id]['type'] === $p['flag_type'] && $id !== $p['locationid']
    ));
    if ($others) {
        $prevLoc = $others[demo_seeded_rand($hn . 'p', 0, count($others) - 1)];
        $prevTs  = $visitTs - 86400 * 21;
        $rows[]  = [
            'hn'            => $p['hn'],
            'an'            => $p['an'],
            'firstname'     => $p['firstname'],
            'lastname'      => $p['lastname'],
            'ageday'        => $p['age'] * 365,
            'locationid'    => $prevLoc,
            'startdatetime' => date('Y-m-d H:i:s', $prevTs),
            'visitdatetime' => date('Y-m-d H:i:s', $prevTs),
            'patvisit_id'   => $p['patvisitid'] - 137,
            'patregid'      => $p['patregid'] - 137,
            'pat_type'      => $p['flag_type'],
            'pattypeid'     => $p['flag_type'] === 'O' ? '10' : '20',
        ];
    }

    demo_json(['status' => 'success', 'data' => $rows]);
}

/**
 * /api/location.php — แปลง locationid เป็นชื่อ ward
 * frontend ใช้: json.localtion[0].detailtext
 */
function demo_handle_location(): never
{
    $in  = demo_payload();
    $loc = (int)demo_pick($in, ['localtionid', 'locationid', 'id', 'loc'], 0);

    $wards = demo_wards();

    if ($loc && isset($wards[$loc])) {
        demo_json([
            'status'    => 'success',
            'localtion' => [[
                'id'         => $loc,
                'locationid' => $loc,
                'detailtext' => $wards[$loc]['name'],
                'wardname'   => $wards[$loc]['name'],
                'pattypid'   => $wards[$loc]['type'] === 'O' ? 10 : 20,
            ]],
        ]);
    }

    // ไม่ระบุ id → คืนรายการ ward ทั้งหมด
    $all = [];
    foreach ($wards as $id => $w) {
        $all[] = [
            'id'         => $id,
            'locationid' => $id,
            'detailtext' => $w['name'],
            'wardname'   => $w['name'],
            'pattypid'   => $w['type'] === 'O' ? 10 : 20,
        ];
    }
    demo_json(['status' => 'success', 'localtion' => $all]);
}

/**
 * /api/vital.php — สัญญาณชีพล่าสุด
 * frontend ใช้: json.data[0].weight / .height
 */
function demo_handle_vital(): never
{
    $in = demo_payload();
    $hn = trim((string)demo_pick($in, ['hn', 'HN'], ''));

    if ($hn === '') {
        demo_json(['status' => 'error', 'message' => 'กรุณาระบุ HN', 'data' => []]);
    }

    $weight = demo_seeded_rand($hn . 'wt', 45, 92);
    $height = demo_seeded_rand($hn . 'ht', 148, 182);

    demo_json(['status' => 'success', 'data' => [[
        'hn'          => $hn,
        'weight'      => (string)$weight,
        'height'      => (string)$height,
        'bmi'         => number_format($weight / (($height / 100) ** 2), 1),
        'bp'          => demo_seeded_rand($hn . 'sbp', 105, 145) . '/' . demo_seeded_rand($hn . 'dbp', 65, 92),
        'pulse'       => (string)demo_seeded_rand($hn . 'pr', 62, 98),
        'respiration' => (string)demo_seeded_rand($hn . 'rr', 16, 22),
        'temperature' => number_format(demo_seeded_rand($hn . 'tp', 363, 372) / 10, 1),
        'recorddatetime' => date('Y-m-d H:i:s', strtotime('-4 hours')),
    ]]]);
}

/**
 * /api/lab.php — ผลตรวจทางห้องปฏิบัติการ
 * frontend ใช้: json.data.CBC / .PLT / .INR / .Na / .K / .Cl / .HCO3 / .BUN / .Cr
 * แต่ละรายการเป็น array ของ { valuecode, unitresult, resultdatetime, lab_no, subitemid }
 */
function demo_handle_lab(): never
{
    $in = demo_payload();
    $hn = trim((string)demo_pick($in, ['hn', 'HN'], ''));

    if ($hn === '') {
        demo_json(['status' => 'error', 'message' => 'กรุณาระบุ HN', 'data' => null]);
    }

    // ผลตรวจ 2 ครั้ง เพื่อให้ dropdown เลือกวันที่ได้
    $rounds = [
        ['ts' => strtotime('-2 days 08:30'), 'no' => 'LB' . demo_seeded_rand($hn . 'n1', 100000, 999999)],
        ['ts' => strtotime('-8 days 09:10'), 'no' => 'LB' . demo_seeded_rand($hn . 'n2', 100000, 999999)],
    ];

    $mk = function (string $value, string $unit, array $r, ?int $subitemid = null): array {
        $row = [
            'valuecode'      => $value,
            'unitresult'     => $unit,
            'resultdatetime' => date('Y-m-d H:i:s', $r['ts']),
            'lab_no'         => $r['no'],
        ];
        if ($subitemid !== null) $row['subitemid'] = $subitemid;
        return $row;
    };

    $cbc = [];
    $plt = [];
    $data = ['INR' => [], 'Na' => [], 'K' => [], 'Cl' => [], 'HCO3' => [], 'BUN' => [], 'Cr' => []];

    foreach ($rounds as $i => $r) {
        $salt = $hn . $i;
        // CBC ประกอบด้วย Hb (subitemid 33510108) และ Hct (33510109)
        $cbc[] = $mk(number_format(demo_seeded_rand($salt . 'hb', 105, 152) / 10, 1), 'g/dL', $r, 33510108);
        $cbc[] = $mk((string)demo_seeded_rand($salt . 'hct', 33, 46), '%', $r, 33510109);

        $plt[] = $mk((string)demo_seeded_rand($salt . 'plt', 180, 380), '10^3/uL', $r, 33510110);

        $data['INR'][]  = $mk(number_format(demo_seeded_rand($salt . 'inr', 90, 130) / 100, 2), '', $r);
        $data['Na'][]   = $mk((string)demo_seeded_rand($salt . 'na', 135, 145), 'mmol/L', $r);
        $data['K'][]    = $mk(number_format(demo_seeded_rand($salt . 'k', 34, 50) / 10, 1), 'mmol/L', $r);
        $data['Cl'][]   = $mk((string)demo_seeded_rand($salt . 'cl', 98, 108), 'mmol/L', $r);
        $data['HCO3'][] = $mk((string)demo_seeded_rand($salt . 'hco3', 20, 28), 'mmol/L', $r);
        $data['BUN'][]  = $mk((string)demo_seeded_rand($salt . 'bun', 8, 22), 'mg/dL', $r);
        $data['Cr'][]   = $mk(number_format(demo_seeded_rand($salt . 'cr', 6, 13) / 10, 1), 'mg/dL', $r);
    }

    demo_json(['status' => 'success', 'data' => ['CBC' => $cbc, 'PLT' => $plt] + $data]);
}

/**
 * /api/doctor.php — ชื่อแพทย์เจ้าของไข้
 * รูปแบบ response ตรงกับที่ api/doctor.php ตัวจริงประกอบให้ frontend
 */
function demo_handle_doctor(): never
{
    $in  = demo_payload();
    $key = (string)demo_pick($in, ['patvisitid', 'patregid', 'hn'], 'default');

    $names = demo_doctor_names();
    $name  = $names[demo_seeded_rand((string)$key, 0, count($names) - 1)];

    demo_json([
        'ok'               => true,
        'items'            => [['id' => 1, 'text' => $name]],
        '_upstream_status' => 200,
        '_demo'            => true,
    ]);
}

/**
 * /api/pre.php — ส่งข้อมูลกลับเข้าระบบ HIS
 * โหมด demo จะตอบสำเร็จโดยไม่ส่งข้อมูลออกนอกเครื่อง
 */
function demo_handle_pre(): never
{
    $in = demo_payload();

    $required = ['hn', 'patvisitid', 'patregid', 'textdetail', 'flag_type', 'locationid', 'visitdate'];
    $missing  = [];
    foreach ($required as $f) {
        if (!isset($in[$f]) || $in[$f] === '' || $in[$f] === null) $missing[] = $f;
    }

    if ($missing) {
        demo_json([
            'status'  => 'error',
            'Message' => 'ข้อมูลไม่ครบ: ' . implode(', ', $missing),
            'message' => 'ข้อมูลไม่ครบ: ' . implode(', ', $missing),
        ], 400);
    }

    demo_json([
        'status'  => 'success',
        'success' => true,
        'Message' => 'บันทึกเข้าระบบโรงพยาบาลเรียบร้อย (โหมดสาธิต — ไม่ได้ส่งข้อมูลออกนอกเครื่อง)',
        'message' => 'บันทึกเข้าระบบโรงพยาบาลเรียบร้อย (โหมดสาธิต)',
        'ref_no'  => 'DEMO-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT),
        '_demo'   => true,
    ]);
}

/**
 * /api/user.php — ตรวจสอบเลขบัตรประชาชนกับระบบกลาง
 */
function demo_handle_user(): never
{
    $in  = demo_payload();
    $cid = trim((string)demo_pick($in, ['cid', 'citizen_id', 'username'], ''));

    if (!preg_match('/^\d{13}$/', $cid)) {
        demo_json(['success' => false, 'message' => 'รูปแบบเลขบัตรประชาชนไม่ถูกต้อง'], 400);
    }

    demo_json([
        'success' => true,
        'message' => 'auth successful (demo)',
        'userid'  => demo_seeded_rand($cid, 10000, 19999),
        '_demo'   => true,
    ]);
}
