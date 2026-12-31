<?php
// Dashboard: GET menampilkan halaman, POST menjalankan satu perintah dan menjawab JSON.
declare(strict_types=1);
ini_set('display_errors', '0');
foreach (['inti', 'foto', 'isi'] as $f) require __DIR__ . "/lib/$f.php";

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' blob:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

const BAGIAN = ['jadwal' => 'Jadwal & harga', 'galeri' => 'Galeri', 'testimoni' => 'Testimoni', 'faq' => 'FAQ', 'atur' => 'Pengaturan'];

function isi_sekarang(string $b): array
{
    $d = baca('isi', ISI_KOSONG);
    if ($b === 'galeri') return $d['galeri'] ?? galeri_awal();
    if ($b === 'faq') return $d['faq'] ?? faq_awal();
    if ($b === 'atur') return $d['atur'] + ['wa' => WA_AWAL, 'email' => '', 'alamat' => '', 'indeks' => false] + array_fill_keys(array_keys(SOSIAL), '');
    return $d[$b] ?? [];
}

function catat(string $kunci, $lama, array $saya): void
{
    $dir = folder_data('riwayat');
    file_put_contents("$dir/$kunci." . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.json', json_encode(['oleh' => $saya['nama'], 'isi' => $lama], JSON_UNESCAPED_UNICODE));
    $f = glob("$dir/$kunci.*.json") ?: [];
    sort($f);
    foreach (array_slice($f, 0, -20) as $x) @unlink($x);
}

function riwayat(string $kunci): array
{
    $f = glob(folder_data('riwayat') . "/$kunci.*.json") ?: [];
    rsort($f);
    return array_map(function ($x) use ($kunci) {
        $n = substr(basename($x, '.json'), strlen($kunci) + 1);
        $d = DateTime::createFromFormat('Ymd-His', substr($n, 0, 15));
        return ['id' => $n, 'waktu' => $d ? $d->format('d/m/Y H.i') : $n, 'oleh' => json_decode((string) file_get_contents($x), true)['oleh'] ?? ''];
    }, $f);
}

function perintah(array $in): array
{
    $aksi = $in['aksi'] ?? '';
    if ($aksi === 'masuk') {
        masuk($in);
        return ['ke' => './'];
    }
    if ($aksi === 'pasang') {
        pasang($in);
        return ['ke' => './'];
    }
    $saya = pengguna();
    if (!$saya) throw new Masalah('Sesi Anda sudah berakhir. Masuk lagi di tab lain, lalu simpan ulang.', 401);
    if ($aksi === 'keluar') {
        ubah('akun', AKUN_KOSONG, function (&$a) { unset($a['sesi'][sidik_sesi()]); });
        pasang_cookie('', 1);
        return ['ke' => './'];
    }
    if ($aksi === 'akun') return akun($in, $saya);
    if ($aksi === 'foto') return ['foto' => simpan_foto($_FILES['foto'] ?? [])];
    if ($aksi === 'hapus-foto') {
        hapus_foto($in['foto'] ?? '');
        return ['pesan' => 'Foto dihapus.', 'muat' => true];
    }
    $b = $in['bagian'] ?? '';
    $hal = $in['hal'] ?? '';
    if ($b === 'halaman') {
        if (!is_string($hal) || !isset((HALAMAN + ['bersama' => 1])[$hal])) throw new Masalah('Halaman tidak dikenal.', 404);
    } elseif (!is_string($b) || !isset(BAGIAN[$b])) throw new Masalah('Bagian tidak dikenal.', 400);
    $kunci = $b === 'halaman' ? "halaman-$hal" : $b;
    if ($aksi === 'simpan') {
        $kirim = is_array($in['isi'] ?? null) ? $in['isi'] : null;
        if ($kirim === null) throw new Masalah('Isian tidak lengkap.');
        $baru = $b === 'halaman' ? periksa_halaman($hal, $kirim) : periksa($b, $kirim, []);
    } elseif ($aksi === 'pulihkan') {
        $v = $in['versi'] ?? '';
        $f = folder_data('riwayat') . "/$kunci.$v.json";
        if (!is_string($v) || !preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{4}$/', $v) || !is_file($f)) throw new Masalah('Versi tidak ditemukan.', 404);
        $baru = json_decode((string) file_get_contents($f), true)['isi'] ?? null;
    } elseif ($aksi === 'bawaan' && in_array($b, ['galeri', 'faq', 'halaman'], true)) {
        $baru = $b === 'halaman' ? [[], []] : null;
    } else throw new Masalah('Permintaan tidak dikenal.', 400);
    ubah('isi', ISI_KOSONG, function (&$d) use ($b, $hal, $kunci, $baru, $saya) {
        if ($b === 'halaman') {
            catat($kunci, [$d['teks'][$hal] ?? [], $d['foto'][$hal] ?? []], $saya);
            [$d['teks'][$hal], $d['foto'][$hal]] = $baru;
        } else {
            catat($kunci, $d[$b], $saya);
            $d[$b] = $baru;
        }
        $d['akhir'] = ['waktu' => date('d/m/Y H.i'), 'oleh' => $saya['nama'], 'bagian' => $b === 'halaman' ? 'Halaman ' . ((HALAMAN + ['bersama' => 'Menu & footer'])[$hal]) : BAGIAN[$b]];
    });
    return ['pesan' => $aksi === 'simpan' ? 'Tersimpan dan sudah tampil di website.' : 'Sudah dikembalikan.', 'muat' => $aksi !== 'simpan'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        // Situs lain tidak bisa mengirim header ini, jadi tidak bisa memakai sesi orang yang sedang masuk
        if (($_SERVER['HTTP_X_DASHBOARD'] ?? '') !== '1') throw new Masalah('Permintaan ditolak.', 403);
        $json = strncmp($_SERVER['CONTENT_TYPE'] ?? '', 'application/json', 16) === 0;
        $in = $json ? json_decode((string) file_get_contents('php://input'), true) : $_POST;
        if (!$json && !$_POST) throw new Masalah('Foto terlalu besar untuk hosting ini. Kecilkan dulu.', 413);
        $hasil = perintah(is_array($in) ? $in : []);
    } catch (Masalah $e) {
        http_response_code($e->status);
        $hasil = ['salah' => $e->getMessage()];
    } catch (Throwable $e) {
        error_log("RJ dashboard: $e");
        http_response_code(500);
        $hasil = ['salah' => 'Ada masalah di server. Coba lagi sebentar lagi.'];
    }
    echo json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'ringkasan';
$menu = ['ringkasan' => 'Ringkasan', 'jadwal' => 'Jadwal & harga', 'halaman' => 'Halaman', 'galeri' => 'Galeri', 'testimoni' => 'Testimoni', 'faq' => 'FAQ', 'foto' => 'Foto unggahan', 'atur' => 'Pengaturan', 'akun' => 'Akun'];
$data = [];
$saya = null;
$galat = '';
try {
    $ada = (bool) baca('akun', AKUN_KOSONG)['pengguna'];
    $saya = pengguna();
    if (!$saya) $p = $ada && $p !== 'pasang' ? 'masuk' : 'pasang';
    elseif ($p === 'cadangan') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="revelation-journey-' . date('Y-m-d') . '.json"');
        echo json_encode(baca('isi', ISI_KOSONG), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    } elseif (!isset($menu[$p])) $p = 'ringkasan';
    if ($saya) {
        $isi = baca('isi', ISI_KOSONG);
        $data = ['p' => $p];
        if (isset(BAGIAN[$p])) $data += ['isi' => isi_sekarang($p), 'riwayat' => riwayat($p), 'tujuan' => TUJUAN, 'status' => STATUS, 'grup' => GRUP_FAQ, 'sosial' => SOSIAL, 'diubah' => ($isi[$p] ?? null) !== null];
        $hal = is_string($_GET['hal'] ?? null) && isset((HALAMAN + ['bersama' => 1])[$_GET['hal']]) ? $_GET['hal'] : null;
        if ($p === 'halaman' && $hal) {
            $grup = slot($hal);
            $en = [];
            foreach ($grup as $g) foreach ($g['isi'] as $s) if (isset($s['teks'], situs()['en'][$s['teks']])) $en[$s['teks']] = situs()['en'][$s['teks']];
            $data += ['hal' => $hal, 'judul' => (HALAMAN + ['bersama' => 'Menu & footer'])[$hal], 'grup' => $grup, 'en' => (object) $en, 'teks' => (object) ($isi['teks'][$hal] ?? []), 'foto' => (object) ($isi['foto'][$hal] ?? []), 'seo' => $hal === 'bersama' ? null : seo($hal), 'riwayat' => riwayat("halaman-$hal")];
        }
        if ($p === 'foto') $data += ['foto' => daftar_foto()];
    }
} catch (Masalah $e) {
    [$p, $galat, $saya] = ['masalah', $e->getMessage(), null];
    http_response_code($e->status);
} catch (Throwable $e) {
    error_log("RJ dashboard: $e");
    [$p, $galat, $saya] = ['masalah', 'Ada masalah di server. Coba lagi sebentar lagi.', null];
    http_response_code(500);
}
$v = function (string $f): string { return $f . '?v=' . filemtime(__DIR__ . "/$f"); };
$ikon = ['ringkasan' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z', 'jadwal' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5', 'halaman' => 'M6 3h9l4 4v14H6zM9 11h7M9 15h7', 'galeri' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6', 'testimoni' => 'M4 5h16v11H10l-5 4v-4H4z', 'faq' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.4-1 .8-1 1.700M12 16.800v.2', 'foto' => 'M12 16V4M7 9l5-5 5 5M4 16v4h16v-4', 'atur' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 9.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5zM9 19.500a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5z', 'akun' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1-5 4-7 8-7s7 2 8 7'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($menu[$p] ?? 'Masuk') ?> | Dashboard Revelation Journey</title>
<link rel="icon" type="image/png" href="../img/icon.png">
<link rel="stylesheet" href="<?= $v('admin.css') ?>">
<script src="<?= $v('admin.js') ?>" defer></script>
</head>
<body class="<?= $saya ? 'dalam' : 'luar' ?>">
<?php if ($saya): ?>
<header class="bar"><button type="button" id="buka" aria-expanded="false" aria-controls="sisi">Menu</button><b><?= h($menu[$p]) ?></b></header>
<aside id="sisi">
  <a class="merek" href="./"><img src="../img/logo.png" width="44" height="44" alt=""><span>Revelation Journey<small>Dashboard</small></span></a>
  <nav aria-label="Menu utama">
    <?php foreach ($menu as $k => $n): ?>
    <a href="./<?= $k === 'ringkasan' ? '' : "?p=$k" ?>"<?= $k === $p ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $ikon[$k] ?>"/></svg><?= h($n) ?></a>
    <?php endforeach ?>
  </nav>
  <div class="bawah"><a href="../" target="_blank" rel="noopener">Lihat website</a><button type="button" id="keluar">Keluar</button></div>
</aside>
<main id="isi">
<?php if ($p === 'ringkasan'):
    $hari = date('Y-m-d');
    $tayang = count(array_filter($isi['jadwal'], function ($j) use ($hari) { return $j['tampil'] && $j['mulai'] >= $hari; }));
    $a = isi_sekarang('atur'); ?>
  <div class="kepala"><div><h1>Halo, <?= h($saya['nama']) ?></h1><p>Ubah isi website dari sini. Perubahan langsung tampil setelah disimpan.</p></div></div>
  <ul class="angka">
    <li><a href="?p=jadwal"><b><?= $tayang ?></b>Jadwal tampil</a></li>
    <li><a href="?p=galeri"><b><?= count(array_filter(isi_sekarang('galeri'), function ($g) { return $g['tampil']; })) ?></b>Foto di galeri</a></li>
    <li><a href="?p=testimoni"><b><?= count(array_filter($isi['testimoni'], function ($g) { return $g['tampil']; })) ?></b>Testimoni tampil</a></li>
    <li><a href="?p=faq"><b><?= count(array_filter(isi_sekarang('faq'), function ($g) { return $g['tampil']; })) ?></b>Pertanyaan FAQ</a></li>
  </ul>
  <section class="kartu"><h2>Kelengkapan website</h2><ul class="cek">
    <?php foreach ([[$tayang > 0, 'Jadwal keberangkatan', 'jadwal'], [(bool) $isi['testimoni'], 'Testimoni peserta', 'testimoni'], [$a['email'] !== '', 'Email', 'atur'], [$a['alamat'] !== '', 'Alamat kantor', 'atur'], [(bool) array_filter(array_intersect_key($a, SOSIAL)), 'Media sosial', 'atur'], [$a['indeks'], 'Tampil di Google', 'atur']] as [$ok, $n, $ke]): ?>
    <li><a href="?p=<?= $ke ?>"><?= $n ?></a><span class="cap<?= $ok ? ' ya' : '' ?>"><?= $ok ? 'Sudah' : 'Belum diisi' ?></span></li>
    <?php endforeach ?>
  </ul></section>
  <?php if (isset($isi['akhir'])): ?><p class="kecil">Terakhir diubah: <?= h($isi['akhir']['bagian']) ?>, <?= h($isi['akhir']['waktu']) ?> WIB oleh <?= h($isi['akhir']['oleh']) ?>.</p><?php endif ?>
<?php elseif ($p === 'halaman' && !$hal): ?>
  <div class="kepala"><div><h1>Halaman</h1><p>Pilih halaman untuk mengubah teks dan fotonya, dalam bahasa Indonesia dan Inggris.</p></div></div>
  <ul class="pilih">
    <?php foreach (HALAMAN + ['bersama' => 'Menu & footer'] as $k => $n): $j = count($isi['teks'][$k] ?? []) + count($isi['foto'][$k] ?? []); ?>
    <li><a href="?p=halaman&amp;hal=<?= $k ?>"><b><?= h($n) ?></b><span><?= $j ? "$j perubahan" : 'Masih bawaan' ?></span></a></li>
    <?php endforeach ?>
  </ul>
<?php elseif ($p === 'akun'): ?>
  <div class="kepala"><div><h1>Akun</h1></div></div>
  <form class="kartu" data-aksi="akun"><h2>Ganti sandi</h2><input type="hidden" name="buat" value="sandi">
    <label>Sandi sekarang<input type="password" name="lama" autocomplete="current-password" required></label>
    <label>Sandi baru<input type="password" name="sandi" autocomplete="new-password" minlength="10" required><small>Minimal 10 karakter.</small></label>
    <button class="btn">Ganti sandi</button><p class="salah" role="alert" hidden></p></form>
  <section class="kartu"><h2>Yang bisa masuk</h2><ul class="cek">
    <?php foreach (baca('akun', AKUN_KOSONG)['pengguna'] as $u): ?>
    <li><span><b><?= h($u['nama']) ?></b><br><?= h($u['email']) ?></span><?php if ($u['id'] === $saya['id']): ?><span class="cap ya">Anda</span><?php else: ?><button type="button" class="hapus" data-hapus-akun="<?= h($u['id']) ?>" data-nama="<?= h($u['nama']) ?>">Hapus</button><?php endif ?></li>
    <?php endforeach ?></ul></section>
  <form class="kartu" data-aksi="akun"><h2>Tambah akun</h2><input type="hidden" name="buat" value="tambah">
    <label>Nama<input name="nama" maxlength="80" autocomplete="off" required></label><label>Email<input type="email" name="email" autocomplete="off" required></label>
    <label>Sandi<input type="password" name="sandi" autocomplete="new-password" minlength="10" required><small>Berikan langsung kepada orangnya, lalu minta diganti.</small></label>
    <button class="btn">Tambah akun</button><p class="salah" role="alert" hidden></p></form>
<?php else: ?>
  <div id="kerja"></div>
<?php endif ?>
</main>
<script type="application/json" id="data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php else: ?>
<main>
<?php if ($p === 'masuk'): ?>
  <form class="kartu gerbang" data-aksi="masuk"><img src="../img/logo.png" width="72" height="72" alt=""><h1>Masuk ke dashboard</h1>
    <label>Email<input type="email" name="email" autocomplete="username" required autofocus></label>
    <label>Sandi<input type="password" name="sandi" autocomplete="current-password" required></label>
    <button class="btn">Masuk</button><p class="salah" role="alert" hidden></p><p class="kecil"><a href="?p=pasang">Lupa sandi?</a></p></form>
<?php elseif ($p === 'pasang'): ?>
  <form class="kartu gerbang" data-aksi="pasang"><img src="../img/logo.png" width="72" height="72" alt=""><h1><?= $ada ? 'Buat sandi baru' : 'Buat akun pertama' ?></h1>
    <?php if (!hash_kunci()): ?><p>Kode pemasangan belum ada. Tambahkan secret <b>ADMIN_KEY</b> di GitHub, lalu jalankan unggahan lagi.</p><?php else: ?>
    <label>Kode pemasangan<input type="password" name="kode" autocomplete="off" required><small>Isi secret ADMIN_KEY yang Anda buat di GitHub.</small></label>
    <?php if (!$ada): ?><label>Nama<input name="nama" maxlength="80" autocomplete="name" required></label><?php endif ?>
    <label>Email<input type="email" name="email" autocomplete="username" required></label>
    <label>Sandi baru<input type="password" name="sandi" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter.</small></label>
    <button class="btn">Simpan</button><p class="salah" role="alert" hidden></p><?php endif ?>
    <?php if ($ada): ?><p class="kecil"><a href="./">Kembali</a></p><?php endif ?></form>
<?php else: ?>
  <div class="kartu gerbang"><h1>Dashboard belum siap</h1><p><?= h($galat) ?></p></div>
<?php endif ?>
</main>
<?php endif ?>
<div id="kabar" role="status" hidden></div>
</body>
</html>
