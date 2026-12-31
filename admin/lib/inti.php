<?php
// Penyimpanan, akun, dan fungsi kecil. Dibuat agar jalan di PHP 7.4 ke atas, tanpa database.
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

const NAMA_COOKIE = 'rj_admin';
const LAMA_SESI = 14 * 86400;
const HALAMAN = ['index' => 'Beranda', 'tentang' => 'Tentang', 'holyland' => 'Holyland', 'turkiye' => 'Turkiye', 'eropa' => 'Eropa', 'galeri' => 'Galeri', 'faq' => 'FAQ', 'panduan' => 'Panduan', 'kontak' => 'Kontak', 'privasi' => 'Kebijakan Privasi'];
const ISI_KOSONG = ['teks' => [], 'foto' => [], 'jadwal' => [], 'galeri' => null, 'testimoni' => [], 'faq' => null, 'atur' => []];

/** Pesan untuk orang di depan layar. */
final class Masalah extends Exception
{
    public $status;
    public function __construct(string $pesan, int $status = 422)
    {
        parent::__construct($pesan);
        $this->status = $status;
    }
}

function akar(): string
{
    return dirname(__DIR__, 2);
}

/** Data disimpan di luar folder yang bisa dibuka pengunjung, jadi unggahan baru tidak menyentuhnya. */
function folder_data(string $sub = ''): string
{
    static $dasar = null;
    if ($dasar === null) {
        $a = str_replace('\\', '/', akar());
        $p = strpos($a . '/', '/public_html/');
        $dasar = getenv('RJ_DATA') ?: ($p !== false ? substr($a, 0, $p) : dirname($a)) . '/rj-data';
    }
    $f = $dasar . ($sub ? "/$sub" : '');
    if (!is_dir($f) && !@mkdir($f, 0750, true) && !is_dir($f)) throw new Masalah('Folder data tidak bisa dibuat di hosting. Hubungi pembuat website.', 503);
    return $f;
}

function baca(string $berkas, array $bawaan = []): array
{
    $f = folder_data() . "/$berkas.json";
    if (!is_file($f)) return $bawaan;
    $d = json_decode((string) file_get_contents($f), true);
    if (!is_array($d)) throw new Masalah('Berkas data rusak. Pulihkan dari cadangan.', 503);
    return $d + $bawaan;
}

/** Baca, ubah, lalu simpan dalam satu kunci, supaya dua orang yang menyimpan bersamaan tidak saling menimpa. */
function ubah(string $berkas, array $bawaan, callable $fungsi)
{
    $kunci = fopen(folder_data() . "/$berkas.lock", 'c');
    if (!$kunci || !flock($kunci, LOCK_EX)) throw new Masalah('Data sedang dipakai. Coba lagi.', 503);
    try {
        $d = baca($berkas, $bawaan);
        $hasil = $fungsi($d);
        $f = folder_data() . "/$berkas.json";
        $teks = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($teks === false || file_put_contents("$f.baru", $teks) !== strlen($teks) || !rename("$f.baru", $f)) throw new Masalah('Data gagal disimpan. Ruang hosting mungkin penuh.', 500);
        @chmod($f, 0600);
        return $hasil;
    } finally {
        flock($kunci, LOCK_UN);
        fclose($kunci);
    }
}

function h(?string $t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Teks dari formulir. Tanda < > dan kutip lurus dibuang karena teks ini juga dipasang oleh app.js. */
function bersih($v, int $maks, bool $baris = false): string
{
    $s = is_string($v) ? $v : '';
    if (!preg_match('//u', $s)) return '';
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace($baris ? '/[^\P{C}\n]/u' : '/[^\P{C}]/u', ' ', $s);
    $s = $baris ? preg_replace(['/[ \t]+/', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $s) : preg_replace('/\s+/u', ' ', $s);
    $s = str_replace(['<', '>'], '', $s);
    $s = preg_replace('/"([^"]*)"/u', '“$1”', $s);
    $s = trim(str_replace('"', '”', $s));
    if (mb_strlen($s) > $maks) throw new Masalah("Ada teks yang terlalu panjang (maksimal $maks huruf): " . mb_substr($s, 0, 40) . '…');
    return $s;
}

// ---------- Akun ----------
const AKUN_KOSONG = ['pengguna' => [], 'sesi' => [], 'gagal' => []];

function sidik_sesi(): ?string
{
    $t = $_COOKIE[NAMA_COOKIE] ?? '';
    return is_string($t) && preg_match('/^[a-f0-9]{64}$/', $t) ? hash('sha256', $t) : null;
}

function pengguna(): ?array
{
    $s = sidik_sesi();
    if (!$s) return null;
    $a = baca('akun', AKUN_KOSONG);
    $x = $a['sesi'][$s] ?? null;
    if (!$x || $x['habis'] < time()) return null;
    foreach ($a['pengguna'] as $p) if ($p['id'] === $x['id']) return $p;
    return null;
}

function pasang_cookie(string $t, int $habis): void
{
    $aman = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(NAMA_COOKIE, $t, ['expires' => $habis, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/x'), '/') . '/', 'secure' => $aman, 'httponly' => true, 'samesite' => 'Strict']);
}

/** Sepuluh kali salah dalam 15 menit, per alamat dan per akun, lalu harus menunggu. */
function batasi(array &$a, array $kunci): void
{
    foreach ($a['gagal'] as $k => $w) {
        $a['gagal'][$k] = array_values(array_filter($w, function ($x) { return $x > time() - 900; }));
        if (!$a['gagal'][$k]) unset($a['gagal'][$k]);
    }
    foreach ($kunci as $k) if (count($a['gagal'][$k] ?? []) >= 10) throw new Masalah('Terlalu banyak percobaan. Coba lagi 15 menit lagi.', 429);
}

function buka_sesi(array &$a, string $id): void
{
    $t = bin2hex(random_bytes(32));
    $a['sesi'] = array_filter($a['sesi'], function ($s) { return $s['habis'] > time(); });
    $a['sesi'][hash('sha256', $t)] = ['id' => $id, 'habis' => time() + LAMA_SESI];
    pasang_cookie($t, time() + LAMA_SESI);
}

function sandi($v): string
{
    if (!is_string($v) || mb_strlen($v) < 10) throw new Masalah('Sandi minimal 10 karakter.');
    if (strlen($v) > 72) throw new Masalah('Sandi terlalu panjang.');
    return password_hash($v, PASSWORD_BCRYPT);
}

function email($v): string
{
    $e = strtolower(bersih($v, 190));
    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) throw new Masalah('Alamat email tidak benar.');
    return $e;
}

/** Kode pemasangan ditulis alat/unggah.sh dari secret ADMIN_KEY di GitHub, hanya dalam bentuk hash. */
function hash_kunci(): ?string
{
    $f = __DIR__ . '/../kunci.php';
    $h = is_file($f) ? require $f : null;
    return is_string($h) && strlen($h) > 20 ? $h : null;
}

function masuk(array $in): void
{
    $salah = false;
    ubah('akun', AKUN_KOSONG, function (&$a) use ($in, &$salah) {
        $e = is_string($in['email'] ?? null) ? strtolower(trim($in['email'])) : '';
        $k = ['ip ' . ($_SERVER['REMOTE_ADDR'] ?? ''), 'akun ' . substr($e, 0, 190)];
        batasi($a, $k);
        $ada = null;
        foreach ($a['pengguna'] as $p) if ($p['email'] === $e) $ada = $p;
        // Tanpa akun pun pemeriksaannya sama lama, supaya orang tidak bisa menebak email mana yang terdaftar
        $cocok = password_verify(is_string($in['sandi'] ?? null) ? $in['sandi'] : '', $ada['hash'] ?? '$2y$10$BJjh5l4gyBY58agtE8iUceVqsZdBZGjoH/AHMO7WjKOvtzLaUiPpK');
        if (!$ada || !$cocok) {
            foreach ($k as $x) $a['gagal'][$x][] = time();
            $salah = true;
            return;
        }
        buka_sesi($a, $ada['id']);
    });
    if ($salah) throw new Masalah('Email atau sandi salah.', 403);
}

/** Membuat akun pertama. Sesudah itu kode yang sama dipakai untuk mengganti sandi yang lupa. */
function pasang(array $in): void
{
    $hash = hash_kunci();
    if (!$hash) throw new Masalah('Kode pemasangan belum ada. Isi dulu secret ADMIN_KEY di GitHub.', 503);
    $salah = false;
    ubah('akun', AKUN_KOSONG, function (&$a) use ($in, $hash, &$salah) {
        $k = ['pasang', 'ip ' . ($_SERVER['REMOTE_ADDR'] ?? '')];
        batasi($a, $k);
        if (!password_verify(is_string($in['kode'] ?? null) ? trim($in['kode']) : '', $hash)) {
            foreach ($k as $x) $a['gagal'][$x][] = time();
            $salah = true;
            return;
        }
        $e = email($in['email'] ?? '');
        $s = sandi($in['sandi'] ?? '');
        if (!$a['pengguna']) {
            $id = bin2hex(random_bytes(6));
            $a['pengguna'][] = ['id' => $id, 'nama' => bersih($in['nama'] ?? '', 80) ?: 'Admin', 'email' => $e, 'hash' => $s];
            buka_sesi($a, $id);
            return;
        }
        foreach ($a['pengguna'] as $i => $p) if ($p['email'] === $e) {
            $a['pengguna'][$i]['hash'] = $s;
            $a['sesi'] = array_filter($a['sesi'], function ($x) use ($p) { return $x['id'] !== $p['id']; });
            buka_sesi($a, $p['id']);
            return;
        }
        throw new Masalah('Tidak ada akun dengan email ini.');
    });
    if ($salah) throw new Masalah('Kode salah. Samakan dengan ADMIN_KEY di GitHub.', 403);
}

function akun(array $in, array $saya): array
{
    return ubah('akun', AKUN_KOSONG, function (&$a) use ($in, $saya) {
        $cari = function ($id) use (&$a) {
            foreach ($a['pengguna'] as $i => $p) if ($p['id'] === $id) return $i;
            throw new Masalah('Akun tidak ditemukan.', 404);
        };
        $keluarkan = function ($id, $kecuali = null) use (&$a) {
            foreach ($a['sesi'] as $s => $x) if ($x['id'] === $id && $s !== $kecuali) unset($a['sesi'][$s]);
        };
        switch ($in['buat'] ?? '') {
            case 'sandi':
                $i = $cari($saya['id']);
                if (!password_verify((string) ($in['lama'] ?? ''), $a['pengguna'][$i]['hash'])) throw new Masalah('Sandi sekarang salah.', 403);
                $a['pengguna'][$i]['hash'] = sandi($in['sandi'] ?? '');
                $keluarkan($saya['id'], sidik_sesi());
                return ['pesan' => 'Sandi diganti.'];
            case 'tambah':
                $e = email($in['email'] ?? '');
                foreach ($a['pengguna'] as $p) if ($p['email'] === $e) throw new Masalah('Email ini sudah punya akun.');
                $a['pengguna'][] = ['id' => bin2hex(random_bytes(6)), 'nama' => bersih($in['nama'] ?? '', 80) ?: $e, 'email' => $e, 'hash' => sandi($in['sandi'] ?? '')];
                return ['pesan' => 'Akun dibuat.', 'muat' => true];
            case 'hapus':
                if (($in['id'] ?? '') === $saya['id']) throw new Masalah('Akun yang sedang dipakai tidak bisa dihapus.');
                $i = $cari($in['id'] ?? '');
                $keluarkan($a['pengguna'][$i]['id']);
                array_splice($a['pengguna'], $i, 1);
                return ['pesan' => 'Akun dihapus.', 'muat' => true];
        }
        throw new Masalah('Permintaan tidak dikenal.', 400);
    });
}
