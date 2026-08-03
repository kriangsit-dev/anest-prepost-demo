<?php
declare(strict_types=1);

if (!function_exists('pdo')) {
    function pdo(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) { 
            return $pdo; // ใช้ตัวเดิม (singleton)
        }

        // ===== ENV / Defaults =====
        // ค่า default ตรงกับที่ตั้งไว้ใน docker-compose.yml สำหรับโหมด demo
        // ตอนนำไปใช้งานจริงให้กำหนดผ่าน environment variable ทุกตัว
        $env = function (string $key, string $fallback): string {
            $v = getenv($key);
            if ($v === false || $v === '') $v = $_ENV[$key] ?? $_SERVER[$key] ?? '';
            return $v !== '' ? (string)$v : $fallback;
        };

        $host     = $env('MYSQL_HOST',     '127.0.0.1');
        $port     = $env('MYSQL_PORT',     '3306');
        $dbname   = $env('MYSQL_DATABASE', 'anest_demo');
        $user     = $env('MYSQL_USER',     'anest');
        $pass     = $env('MYSQL_PASSWORD', 'anest_demo_pw');
        $charset  = 'utf8mb4';

        $connectTimeout = (int)(getenv('MYSQL_CONNECT_TIMEOUT') ?: 5);
        $retries        = (int)(getenv('MYSQL_CONNECT_RETRIES') ?: 5);
        $tz             = getenv('MYSQL_TIME_ZONE') ?: '+07:00'; // Asia/Bangkok

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
            PDO::ATTR_TIMEOUT            => $connectTimeout, // อาจถูกละเลย แต่ไม่เป็นไร
            // หมายเหตุ: MYSQL_ATTR_INIT_COMMAND รับ 1 คำสั่งเดียว ไม่แนะนำใส่หลายคำสั่งคั่น ;
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ];

        $attempt = 0;
        $last    = null;

        do {
            try {
                $pdo = new PDO($dsn, $user, $pass, $options);

                // ตั้ง session ให้ไม่ค้าง connection นานเกินและ timezone ถูกต้อง
                try { $pdo->exec("SET time_zone = '{$tz}'"); } catch (Throwable $e) {}
                try { $pdo->exec("SET SESSION wait_timeout = 30"); } catch (Throwable $e) {}
                try { $pdo->exec("SET SESSION interactive_timeout = 300"); } catch (Throwable $e) {}

                // ปิดอัตโนมัติเมื่อจบ request
                register_shutdown_function(function () use (&$pdo) { $pdo = null; });

                return $pdo;
            } catch (PDOException $e) {
                $last = $e;
                $attempt++;
                // backoff: 0.2, 0.4, 0.8, ...
                usleep((int)(200000 * (2 ** ($attempt - 1))));
            }
        } while ($attempt <= $retries);

        // ไม่ echo/exit ที่นี่ เพื่อไม่ให้เพจอื่นพัง ให้โยน exception ออกไปแทน
        throw new PDOException(
            'Database connection failed: ' . ($last ? $last->getMessage() : 'unknown error'),
            (int)($last ? $last->getCode() : 0),
            $last
        );
    }
}

// ===== สร้างทั้ง return และตัวแปร $pdo (เพื่อความเข้ากันได้ย้อนหลัง) =====
try {
    /** @var PDO $pdo */
    $pdo = pdo();           // ให้ไฟล์ที่ include แบบเก่าใช้ $pdo ได้เลย
    return $pdo;            // ให้ไฟล์ใหม่ใช้รูปแบบ: $pdo = require 'db.php';
} catch (PDOException $e) {
    // ปล่อยให้ไฟล์ที่เรียกจับเองได้ด้วย try/catch ของมัน
    throw $e;
}
