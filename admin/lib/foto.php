<?php
// Foto unggahan: dibaca ulang dan disimpan sebagai JPG baru, jadi data lokasi dan isi lain dari berkas asli tidak ikut.
declare(strict_types=1);

function simpan_foto(array $f): string
{
    if (!function_exists('imagecreatetruecolor')) throw new Masalah('Hosting belum mengaktifkan ekstensi GD di PHP. Aktifkan lewat cPanel, menu Select PHP Version.', 503);
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new Masalah('Foto gagal diunggah. Coba lagi, atau pakai berkas yang lebih kecil.');
    $i = @getimagesize($f['tmp_name']);
    $buka = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$i[2] ?? 0] ?? null;
    if (!$buka || !function_exists($buka)) throw new Masalah('Pakai foto JPG, PNG, atau WebP.');
    if ($i[0] * $i[1] > 40000000) throw new Masalah('Foto terlalu besar. Kecilkan dulu sampai lebar 2500 piksel.');
    if (min($i[0], $i[1]) < 300) throw new Masalah('Foto terlalu kecil. Sisi pendeknya minimal 300 piksel, sebaiknya 1000.');
    @ini_set('memory_limit', '384M');
    $g = @$buka($f['tmp_name']);
    if (!$g) throw new Masalah('Foto tidak bisa dibaca. Simpan ulang sebagai JPG lalu coba lagi.');
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $putar = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($f['tmp_name'])['Orientation'] ?? 1] ?? 0;
        if ($putar) $g = imagerotate($g, $putar, 0);
    }
    $l = imagesx($g);
    $t = imagesy($g);
    $k = min(1, 1800 / max($l, $t));
    $b = imagecreatetruecolor((int) round($l * $k), (int) round($t * $k));
    imagefill($b, 0, 0, imagecolorallocate($b, 255, 255, 255));
    imagecopyresampled($b, $g, 0, 0, 0, 0, imagesx($b), imagesy($b), $l, $t);
    imageinterlace($b, true);
    $dir = akar() . '/unggahan';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) throw new Masalah('Folder unggahan tidak bisa dibuat di hosting.', 503);
    $n = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo((string) $f['name'], PATHINFO_FILENAME))), '-');
    $n = 'unggahan/' . (substr($n, 0, 40) ?: 'foto') . '-' . bin2hex(random_bytes(4)) . '.jpg';
    if (!imagejpeg($b, akar() . "/$n", 80)) throw new Masalah('Foto tidak bisa disimpan di hosting.', 500);
    @chmod(akar() . "/$n", 0644);
    versi_ringan($b, akar() . '/' . substr($n, 0, -4));
    return $n;
}

/** Versi kecil (-640) dan WebP supaya halaman cepat. Kalau gagal, .htaccess memakai foto aslinya. */
function versi_ringan($b, string $dasar): void
{
    $webp = function_exists('imagewebp');
    if ($webp) @imagewebp($b, "$dasar.webp", 74);
    if (imagesx($b) > 640) {
        $t = (int) round(imagesy($b) * 640 / imagesx($b));
        $k = imagecreatetruecolor(640, $t);
        imagecopyresampled($k, $b, 0, 0, 0, 0, 640, $t, imagesx($b), imagesy($b));
        @imagejpeg($k, "$dasar-640.jpg", 78);
        if ($webp) @imagewebp($k, "$dasar-640.webp", 74);
    }
    // Versi yang rusak atau malah lebih besar dari JPG-nya dibuang
    foreach (['', '-640'] as $x) if (is_file("$dasar$x.webp") && (filesize("$dasar$x.webp") < 100 || filesize("$dasar$x.webp") >= (int) @filesize("$dasar$x.jpg"))) @unlink("$dasar$x.webp");
}

function foto_benar($p): string
{
    if (!is_string($p) || !preg_match('~^(img|unggahan)/[a-z0-9-]+\.(jpg|png)$~', $p) || !is_file(akar() . "/$p")) throw new Masalah('Ada foto yang tidak ditemukan. Pilih ulang fotonya.');
    return $p;
}

function daftar_foto(): array
{
    $isi = json_encode(baca('isi', ISI_KOSONG), JSON_UNESCAPED_SLASHES);
    $d = [];
    foreach (glob(akar() . '/unggahan/*.jpg') ?: [] as $f) if (substr($f, -8) !== '-640.jpg') $d[filemtime($f) . $f] = ['f' => 'unggahan/' . basename($f), 'dipakai' => strpos((string) $isi, 'unggahan/' . basename($f)) !== false];
    krsort($d);
    return array_values($d);
}

function hapus_foto($p): void
{
    $p = foto_benar($p);
    foreach (daftar_foto() as $f) if ($f['f'] === $p) {
        if ($f['dipakai']) throw new Masalah('Foto ini masih dipakai di website. Ganti dulu di sana.');
        $dasar = akar() . '/' . substr($p, 0, -4);
        foreach (['.jpg', '.webp', '-640.jpg', '-640.webp'] as $x) if (is_file($dasar . $x)) @unlink($dasar . $x);
        return;
    }
    throw new Masalah('Foto bawaan website tidak bisa dihapus.');
}
