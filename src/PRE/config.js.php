<?php
// config.js.php (hardened safe client config)
// - Sends only internal paths (e.g., /api/pat.php) to the browser
// - If .env holds full URLs, they are intentionally NOT exposed to the client
// - Warns only when no env is set at all (not when a full URL is present)
declare(strict_types=1);
header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$projectRoot = dirname(__DIR__, 1);

// Try autoload (optional)
$autoload1 = $projectRoot . '/vendor/autoload.php';
$autoload2 = __DIR__ . '/vendor/autoload.php';
if (is_file($autoload1)) {
  require_once $autoload1;
} elseif (is_file($autoload2)) {
  require_once $autoload2;
}

// Load env (prefer Dotenv if available)
$env = [];
if (class_exists('Dotenv\Dotenv')) {
  try {
    Dotenv\Dotenv::createImmutable($projectRoot)->safeLoad();
    $env = $_ENV;
  } catch (Throwable $e) {
    // silent
  }
}
if (!$env) {
  foreach ([$projectRoot.'/.env', __DIR__.'/.env', __DIR__.'/../../.env'] as $p) {
    if (is_file($p)) {
      $tmp = @parse_ini_file($p, false, INI_SCANNER_RAW);
      if (is_array($tmp)) { $env = $tmp; break; }
    }
  }
}

// Helper: keep only internal path beginning with "/"
$toInternalPath = function (?string $v, string $fallback) {
  $v = trim((string)$v);
  if ($v === '') return $fallback;
  // Do not leak full URLs to client
  if (preg_match('~^https?://~i', $v)) return $fallback;
  if ($v[0] !== '/') $v = '/' . $v;
  return $v;
};

$raw = [
  'API_URL_PAT'       => $env['API_URL_PAT']       ?? null,
  'API_URL_LOCATION'  => $env['API_URL_LOCATION']  ?? null,
  'API_URL_LAB'       => $env['API_URL_LAB']       ?? null,
  'API_URL_VITAL'     => $env['API_URL_VITAL']     ?? null,
  'API_URL_PRE'       => $env['API_URL_PRE']       ?? null,
  'API_URL_USER'      => $env['API_URL_USER']      ?? null,
  'API_URL_DOCTOR'    => $env['API_URL_DOCTOR']    ?? null, // <-- added
];

$cfg = [
  'API_URL_PAT'       => $toInternalPath($raw['API_URL_PAT'],       '/api/pat.php'),
  'API_URL_LOCATION'  => $toInternalPath($raw['API_URL_LOCATION'],  '/api/location.php'),
  'API_URL_LAB'       => $toInternalPath($raw['API_URL_LAB'],       '/api/lab.php'),
  'API_URL_VITAL'     => $toInternalPath($raw['API_URL_VITAL'],     '/api/vital.php'),
  'API_URL_PRE'       => $toInternalPath($raw['API_URL_PRE'],       '/api/pre.php'),
  'API_URL_USER'      => $toInternalPath($raw['API_URL_USER'],      '/api/user.php'),
  'API_URL_DOCTOR'    => $toInternalPath($raw['API_URL_DOCTOR'],    '/api/doctor.php'), // <-- added
];

echo 'window.CONFIG = ' . json_encode($cfg, JSON_UNESCAPED_SLASHES) . ';';

$defaults = [
  '/api/pat.php',
  '/api/location.php',
  '/api/lab.php',
  '/api/vital.php',
  '/api/pre.php',
  '/api/user.php',
  '/api/doctor.php', // <-- added
];

$usedFallback = [];
foreach ($cfg as $k => $v) {
  $isDefault = in_array($v, $defaults, true);
  $hadEnv    = isset($raw[$k]) && trim((string)$raw[$k]) !== '';
  // Warn only if truly missing from env (not when env had a full URL that we intentionally hide)
  if ($isDefault && !$hadEnv) $usedFallback[] = $k;
}
if ($usedFallback) {
  echo "\nconsole.warn('CONFIG is using default internal paths for: " . implode(', ', $usedFallback) . "');";
}
