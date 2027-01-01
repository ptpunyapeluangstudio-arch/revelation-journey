<?php
// Menampilkan halaman website beserta perubahan dari dashboard.
// Kalau ada masalah apa pun, pengunjung tetap mendapat halaman bawaan.
declare(strict_types=1);
ini_set('display_errors', '0');
$bhs = ($_GET['lang'] ?? '') === 'en' ? 'en' : 'id';
$hal = isset($_GET['h']) && is_string($_GET['h']) && preg_match('/^[a-z]+$/', $_GET['h']) ? $_GET['h'] : 'index';
try {
    foreach (['inti', 'foto', 'isi'] as $f) require __DIR__ . "/lib/$f.php";
    if (!isset(HALAMAN[$hal])) $hal = 'index';
    $html = susun($hal, $bhs);
} catch (Throwable $e) {
    error_log("RJ halaman $hal: " . $e->getMessage());
    $f = dirname(__DIR__) . "/$hal.html";
    $html = (string) file_get_contents(is_file($f) ? $f : dirname(__DIR__) . '/index.html');
}
$tanda = '"' . md5($html) . '"';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header("ETag: $tanda");
if (str_replace('W/', '', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tanda) {
    http_response_code(304);
    exit;
}
echo $html;
