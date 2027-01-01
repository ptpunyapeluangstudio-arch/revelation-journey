<?php
// Memasang perubahan dari dashboard ke halaman, dan memeriksa isian sebelum disimpan.
// Setiap teks dikenali dari teks bawaannya. Kalau teks bawaan di berkas html diubah, perubahan dashboard untuk teks itu lepas.
declare(strict_types=1);

const TUJUAN = ['holyland' => 'Holyland', 'turkiye' => 'Turkiye', 'eropa' => 'Eropa'];
const STATUS = ['buka' => 'Pendaftaran dibuka', 'terbatas' => 'Kursi terbatas', 'penuh' => 'Penuh'];
const GRUP_FAQ = ['Jadwal dan pendaftaran', 'Tujuan dan perjalanan', 'Persiapan'];
const SOSIAL = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];
const WA_AWAL = '6288213509165';

function situs(): array
{
    static $s = null;
    if ($s === null) $s = json_decode((string) @file_get_contents(__DIR__ . '/../data/situs.json'), true) ?: ['en' => [], 'galeri' => [], 'daftar' => []];
    return $s;
}

function sumber(string $hal): string
{
    return (string) file_get_contents(akar() . "/$hal.html");
}

function kunci_teks(string $t): string
{
    return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** [sebelum isi utama, isi utama, sesudahnya] */
function belah(string $html): array
{
    $a = strpos($html, '<main id="isi">');
    $z = strpos($html, '</main>');
    if ($a === false || $z === false) throw new Masalah('Halaman tidak dikenal.', 500);
    return [substr($html, 0, $a), substr($html, $a, $z - $a), substr($html, $z)];
}

function potong(string $html): array
{
    return preg_split('~(<script\b.*?</script>|<style\b.*?</style>|<svg\b.*?</svg>|<!--.*?-->|<[^>]+>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
}

function terap(string $html, array $teks, array $foto): string
{
    if (!$teks && !$foto) return $html;
    $p = potong($html);
    foreach ($p as $i => $s) {
        if ($i % 2 === 0) {
            $baru = $teks[kunci_teks($s)]['id'] ?? '';
            if ($baru !== '') $p[$i] = preg_replace_callback('/^(\s*)(.*?)(\s*)$/su', function ($m) use ($baru) { return $m[1] . h($baru) . $m[3]; }, $s);
        } elseif ($s[1] !== '!' && strncmp($s, '<svg', 4) && strncmp($s, '<script', 7)) {
            $s = preg_replace_callback('/ alt="([^"]+)"/', function ($m) use ($teks) {
                $b = $teks[kunci_teks($m[1])]['id'] ?? '';
                return $b !== '' ? ' alt="' . h($b) . '"' : $m[0];
            }, $s);
            $p[$i] = preg_replace_callback('~((?:src|srcset|href)="|url\(|, )(img/[a-z0-9-]+?)(-640)?(\.(?:jpg|png))(?:\?v=\d+)?~', function ($m) use ($foto) {
                $f = $foto[$m[2] . $m[4]] ?? '';
                return $f !== '' ? $m[1] . ($m[3] ? str_replace('.jpg', '-640.jpg', $f) : $f) : $m[0];
            }, $s);
        }
    }
    return implode('', $p);
}

/** Menerjemahkan seluruh halaman untuk alamat ?lang=en, supaya Google membaca versi Inggrisnya. */
function terjemah(string $html, array $en): string
{
    $t = function (string $s) use ($en) {
        $k = kunci_teks($s);
        return $en[$k] ?? preg_replace('/^Wahyu (?=\d)/u', 'Revelation ', $k);
    };
    $p = potong($html);
    foreach ($p as $i => $s) {
        if ($i % 2 === 0) {
            if (trim($s) === '') continue;
            $b = ($p[$i - 1] ?? '') === '<title>' ? implode(' | ', array_map($t, explode(' | ', $s))) : $t($s);
            if ($b !== kunci_teks($s)) $p[$i] = preg_replace_callback('/^(\s*)(.*?)(\s*)$/su', function ($m) use ($b) { return $m[1] . h($b) . $m[3]; }, $s);
        } elseif ($s[1] !== '!' && strncmp($s, '<svg', 4) && strncmp($s, '<script', 7)) {
            $p[$i] = preg_replace_callback('/ (alt|placeholder|aria-label|data-wa)="([^"]+)"/', function ($m) use ($t) { return " $m[1]=\"" . h($t($m[2])) . '"'; }, $s);
            if (preg_match('~^<meta (name="description"|property="og:(title|description)")~', $s)) $p[$i] = preg_replace_callback('/content="([^"]*)"/', function ($m) use ($t) { return 'content="' . h(implode(' | ', array_map($t, explode(' | ', $m[1])))) . '"'; }, $s);
        }
    }
    $html = implode('', $p);
    $html = preg_replace('~(<html lang=")id"~', '$1en"', $html, 1);
    $html = preg_replace('~(<link rel="canonical" href="[^"?]*)"~', '$1?lang=en"', $html, 1);
    $html = preg_replace('~(<meta property="og:url" content="[^"?]*)"~', '$1?lang=en"', $html, 1);
    return str_replace('content="id_ID"', 'content="en_US"', $html);
}

/** Data terstruktur untuk mesin pencari (schema.org), dari isi yang memang tampil di halaman. */
function data_google(string $hal, string $html, array $s, string $bhs): string
{
    $dasar = 'https://revelation-journey.com/';
    $q = $bhs === 'en' ? '?lang=en' : '';
    $wa = !empty($s['wa']) ? $s['wa'] : WA_AWAL;
    $org = ['@type' => 'TravelAgency', '@id' => $dasar . '#rj', 'name' => 'Revelation Journey', 'url' => $dasar, 'logo' => $dasar . 'img/logo.png', 'image' => $dasar . 'img/og.jpg', 'telephone' => "+$wa", 'founder' => ['@type' => 'Person', 'name' => 'Ps Ralf Dolf']];
    if (!empty($s['email'])) $org['email'] = $s['email'];
    if (!empty($s['alamat'])) $org['address'] = $s['alamat'];
    $sos = array_values(array_filter(array_intersect_key($s, SOSIAL)));
    if ($sos) $org['sameAs'] = $sos;
    $g = [];
    if ($hal === 'index') {
        $g[] = $org;
        $g[] = ['@type' => 'WebSite', 'name' => 'Revelation Journey', 'url' => $dasar, 'inLanguage' => ['id', 'en'], 'publisher' => ['@id' => $dasar . '#rj']];
    } else {
        preg_match('~<nav class="remah".*?<a [^>]*>(.*?)</a>.*<span>(.*?)</span></nav>~s', $html, $m);
        if ($m) $g[] = ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => kunci_teks($m[1]), 'item' => $dasar . $q],
            ['@type' => 'ListItem', 'position' => 2, 'name' => kunci_teks($m[2]), 'item' => "$dasar$hal.html$q"]]];
        if ($hal === 'kontak' || $hal === 'tentang') $g[] = $org;
    }
    if ($hal === 'faq' && preg_match_all('~<summary>(.*?)</summary><p>(.*?)</p>~s', belah($html)[1], $m, PREG_SET_ORDER)) {
        $g[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($x) {
            return ['@type' => 'Question', 'name' => kunci_teks(strip_tags($x[1])), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => kunci_teks(strip_tags($x[2]))]];
        }, $m)];
    }
    return $g ? '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . "</script>\n" : '';
}

/** Semua teks dan foto yang bisa diubah di satu halaman, dikelompokkan per bagian. */
function slot(string $hal): array
{
    $jenis = ['h1' => 'Judul', 'h2' => 'Judul', 'h3' => 'Judul kecil', 'i' => 'Lanjutan judul', 'p' => 'Paragraf', 'a' => 'Tombol atau tautan', 'button' => 'Tombol', 'small' => 'Teks kecil', 'dt' => 'Label', 'dd' => 'Isi', 'li' => 'Butir daftar', 'summary' => 'Judul lipatan', 'option' => 'Pilihan', 'label' => 'Label isian', 'cite' => 'Sumber', 'figcaption' => 'Keterangan foto'];
    $grup = [];
    $n = -1;
    $lihat = [];
    $html = '';
    if ($hal === 'bersama') {
        [$a, , $z] = belah(sumber('index'));
        $bagian = [['Menu atas', substr($a, (int) strpos($a, '<nav id="nav">'))], ['Bagian bawah (footer)', substr($z, 0, (int) strpos($z, '<details'))]];
    } else {
        [, $html] = belah(sumber($hal));
        // Pertanyaan FAQ punya halaman sendiri di dashboard
        $m = preg_replace(['~<details name="faq".*?</details>~s', '~<dialog.*?</dialog>~s'], '', $html);
        $bagian = array_map(function ($s) { return ['', $s]; }, preg_split('~(?=<section\b)~', $m));
    }
    foreach ($bagian as [$judul, $s]) {
        $isi = [];
        $kini = 'p';
        $tj = '';
        foreach (potong($s) as $i => $x) {
            if ($i % 2) {
                if (preg_match('~^<([a-z0-9]+)~', $x, $m) && !in_array($m[1], ['br', 'img', 'svg', 'input', 'b'], true)) $kini = $m[1];
                if (preg_match('~^</(h2|h1)>~', $x) && $judul === '') $judul = trim($tj);
                if (strncmp($x, '<svg', 4) && preg_match_all('~(?:src|srcset)="(img/[a-z0-9-]+\.(?:jpg|png))|url\((img/[a-z0-9-]+\.jpg)\)~', $x, $f, PREG_SET_ORDER)) {
                    foreach ($f as $y) {
                        $y = $y[2] ?? $y[1];
                        if (in_array($y, ['img/logo.png', 'img/icon.png'], true) || isset($lihat[$y])) continue;
                        $lihat[$y] = 1;
                        $isi[] = ['foto' => $y, 'label' => $y === 'img/hero-hp.jpg' ? 'Foto untuk HP' : 'Foto'];
                    }
                }
                if (preg_match('~^<img\b.* alt="([^"]+)"~', $x, $m)) $x = $m[1] and $label = 'Keterangan foto untuk Google';
                else continue;
            } else {
                $label = $jenis[$kini] ?? 'Teks';
                if ($judul === '') $tj .= ' ' . kunci_teks($x);
            }
            $t = kunci_teks($x);
            if (!preg_match('/\p{L}/u', $t) || isset($lihat["t$t"])) continue;
            $lihat["t$t"] = 1;
            $isi[] = ['teks' => $t, 'label' => $label];
        }
        // Kartu yang dibuat app.js
        foreach (situs()['daftar'] as $id => $d) if (strpos($s, "id=\"$id\"") !== false) foreach ($d['isi'] as $k) {
            $y = isset($k['foto']) ? "img/{$k['foto']}.jpg" : '';
            if ($y && !isset($lihat[$y])) {
                $lihat[$y] = 1;
                $isi[] = ['foto' => $y, 'label' => 'Foto ' . $k['teks'][0]];
            }
            foreach ($k['teks'] as $t) if (!isset($lihat["t$t"])) {
                $lihat["t$t"] = 1;
                $isi[] = ['teks' => $t, 'label' => 'Kartu'];
            }
        }
        if ($isi) $grup[] = ['judul' => trim((string) preg_replace('/\s+/', ' ', $judul)) ?: 'Bagian lain', 'isi' => $isi];
    }
    return $grup;
}

function faq_awal(): array
{
    $en = situs()['en'];
    $beranda = [];
    preg_match_all('~<summary>(.*?)</summary>~s', belah(sumber('index'))[1], $m);
    foreach ($m[1] as $t) $beranda[kunci_teks($t)] = true;
    $d = [];
    foreach (array_slice(explode('<div class="grup">', belah(sumber('faq'))[1]), 1) as $g => $s) {
        preg_match_all('~<summary>(.*?)</summary><p>(.*?)</p>~s', $s, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            [$t, $j] = [kunci_teks($x[1]), kunci_teks($x[2])];
            $d[] = ['t' => $t, 't_en' => $en[$t] ?? '', 'j' => $j, 'j_en' => $en[$j] ?? '', 'grup' => (string) min($g, 2), 'beranda' => isset($beranda[$t]), 'tampil' => true];
        }
    }
    return $d;
}

function galeri_awal(): array
{
    $en = situs()['en'];
    $k = ['Holyland' => 'holyland', 'Turkiye' => 'turkiye', 'Roma' => 'eropa', 'Yunani' => 'eropa'];
    return array_map(function ($g) use ($en, $k) {
        return ['foto' => "img/{$g[0]}.jpg", 'n' => $g[1], 'n_en' => $en[$g[1]] ?? '', 'g' => $g[2], 'k' => $k[$g[2]] ?? 'lain', 'tampil' => true];
    }, situs()['galeri']);
}

// ---------- Memeriksa isian ----------
function tanggal($v): string
{
    $v = is_string($v) ? trim($v) : '';
    if ($v === '') return '';
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) throw new Masalah('Tanggal tidak benar: ' . $v);
    return $v;
}

function pilihan($v, array $boleh): string
{
    $v = is_int($v) ? (string) $v : $v;
    if (!is_string($v) || !array_key_exists($v, $boleh)) throw new Masalah('Pilihan tidak dikenal.');
    return $v;
}

function periksa(string $bagian, $isi, array $lama)
{
    if (!is_array($isi)) throw new Masalah('Isian tidak lengkap.');
    $baris = array_values(array_filter($isi, 'is_array'));
    if ($bagian !== 'atur' && $bagian !== 'halaman' && count($baris) > 200) throw new Masalah('Terlalu banyak data.');
    switch ($bagian) {
        case 'jadwal':
            return array_map(function ($x) {
                $j = ['tujuan' => pilihan($x['tujuan'] ?? '', TUJUAN), 'judul' => bersih($x['judul'] ?? '', 100), 'judul_en' => bersih($x['judul_en'] ?? '', 100),
                    'mulai' => tanggal($x['mulai'] ?? ''), 'selesai' => tanggal($x['selesai'] ?? ''), 'harga' => bersih($x['harga'] ?? '', 60), 'harga_en' => bersih($x['harga_en'] ?? '', 60),
                    'status' => pilihan($x['status'] ?? '', STATUS), 'tampil' => !empty($x['tampil'])];
                foreach (['ket', 'rute', 'termasuk', 'tidak'] as $k) foreach ([$k, $k . '_en'] as $q) $j[$q] = bersih($x[$q] ?? '', 4000, true);
                if ($j['judul'] === '') throw new Masalah('Nama trip wajib diisi.');
                if ($j['mulai'] === '') throw new Masalah("Tanggal berangkat untuk {$j['judul']} wajib diisi.");
                if ($j['selesai'] !== '' && $j['selesai'] < $j['mulai']) throw new Masalah("Tanggal pulang {$j['judul']} lebih awal dari tanggal berangkat.");
                return $j;
            }, $baris);
        case 'galeri':
            return array_map(function ($x) {
                $g = ['foto' => foto_benar($x['foto'] ?? ''), 'n' => bersih($x['n'] ?? '', 80), 'n_en' => bersih($x['n_en'] ?? '', 80), 'g' => bersih($x['g'] ?? '', 30), 'k' => pilihan($x['k'] ?? '', TUJUAN + ['lain' => 1]), 'tampil' => !empty($x['tampil'])];
                if ($g['n'] === '') throw new Masalah('Nama tempat pada foto galeri wajib diisi.');
                return $g;
            }, $baris);
        case 'testimoni':
            return array_map(function ($x) {
                $t = ['cerita' => bersih($x['cerita'] ?? '', 900), 'cerita_en' => bersih($x['cerita_en'] ?? '', 900), 'nama' => bersih($x['nama'] ?? '', 80), 'kota' => bersih($x['kota'] ?? '', 80), 'trip' => bersih($x['trip'] ?? '', 80), 'tampil' => !empty($x['tampil'])];
                if ($t['cerita'] === '' || $t['nama'] === '') throw new Masalah('Cerita dan nama peserta wajib diisi.');
                return $t;
            }, $baris);
        case 'faq':
            return array_map(function ($x) {
                $f = ['t' => bersih($x['t'] ?? '', 200), 't_en' => bersih($x['t_en'] ?? '', 200), 'j' => bersih($x['j'] ?? '', 1500), 'j_en' => bersih($x['j_en'] ?? '', 1500), 'grup' => pilihan($x['grup'] ?? '', GRUP_FAQ), 'beranda' => !empty($x['beranda']), 'tampil' => !empty($x['tampil'])];
                if ($f['t'] === '' || $f['j'] === '') throw new Masalah('Pertanyaan dan jawaban wajib diisi.');
                return $f;
            }, $baris);
        case 'atur':
            $wa = preg_replace('/\D/', '', is_string($isi['wa'] ?? null) ? $isi['wa'] : '');
            $wa = $wa !== '' && $wa[0] === '0' ? '62' . substr($wa, 1) : $wa;
            if (strlen($wa) < 9 || strlen($wa) > 15) throw new Masalah('Nomor WhatsApp tidak benar. Contoh: 0882-1350-9165.');
            $a = ['wa' => $wa, 'email' => trim((string) ($isi['email'] ?? '')) === '' ? '' : email($isi['email']), 'alamat' => bersih($isi['alamat'] ?? '', 250), 'indeks' => !empty($isi['indeks'])];
            foreach (SOSIAL as $k => $n) {
                $u = is_string($isi[$k] ?? null) ? trim($isi[$k]) : '';
                if ($u !== '' && (!preg_match('~^https://[^\s"<>]{4,200}$~', $u) || !filter_var($u, FILTER_VALIDATE_URL))) throw new Masalah("Alamat $n harus lengkap, diawali https://");
                $a[$k] = $u;
            }
            return $a;
    }
    throw new Masalah('Bagian tidak dikenal.', 400);
}

/** Teks dan foto satu halaman. Isian yang kosong atau sama dengan bawaannya berarti kembali ke bawaan. */
function periksa_halaman(string $hal, array $in): array
{
    $teks = [];
    $foto = [];
    $en = situs()['en'];
    foreach (slot($hal) as $g) foreach ($g['isi'] as $s) {
        if (isset($s['foto'])) {
            $f = $in['foto'][$s['foto']] ?? '';
            if ($f && $f !== $s['foto']) $foto[$s['foto']] = foto_benar($f);
            continue;
        }
        $x = $in['teks'][$s['teks']] ?? null;
        if (!is_array($x)) continue;
        $id = bersih($x['id'] ?? '', 2000);
        $ing = bersih($x['en'] ?? '', 2000);
        $t = [];
        if ($id !== '' && $id !== bersih($s['teks'], 5000)) $t['id'] = $id;
        if ($ing !== '' && ($ing !== bersih($en[$s['teks']] ?? '', 5000) || $t)) $t['en'] = $ing;
        if ($t) $teks[$s['teks']] = $t;
    }
    foreach (['@judul' => 70, '@uraian' => 200] as $k => $m) {
        $v = bersih($in[$k] ?? '', $m);
        if ($v !== '' && $hal !== 'bersama' && $v !== seo($hal)[$k]) $teks[$k] = ['id' => $v];
    }
    return [$teks, $foto];
}

function seo(string $hal): array
{
    $s = sumber($hal);
    preg_match('~<title>(.*?)</title>~s', $s, $a);
    preg_match('~<meta name="description" content="([^"]*)"~', $s, $b);
    return ['@judul' => kunci_teks($a[1] ?? ''), '@uraian' => kunci_teks($b[1] ?? '')];
}

// ---------- Menyusun halaman ----------
function rentang(string $a, string $z, bool $en = false): string
{
    $b = $en ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
        : ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $p = function ($d) use ($b) {
        [$y, $m, $h] = explode('-', $d);
        return [(string) (int) $h, $b[(int) $m - 1], $y];
    };
    $x = $p($a);
    if ($z === '' || $z === $a) return implode(' ', $x);
    $y = $p($z);
    if ($x[2] !== $y[2]) return implode(' ', $x) . ' – ' . implode(' ', $y);
    return ($x[1] === $y[1] ? "$x[0]–$y[0] $y[1]" : "$x[0] $x[1] – $y[0] $y[1]") . " $y[2]";
}

function jadwal_html(array $jadwal, string $hal, array &$en): string
{
    $hari = date('Y-m-d');
    $ada = array_filter($jadwal, function ($j) use ($hal, $hari) { return $j['tampil'] && $j['mulai'] >= $hari && ($hal === 'semua' || $j['tujuan'] === $hal); });
    if (!$ada) return '';
    usort($ada, function ($a, $b) { return strcmp($a['mulai'], $b['mulai']); });
    $kartu = '';
    foreach ($ada as $j) {
        $tgl = rentang($j['mulai'], $j['selesai']);
        $en[$tgl] = rentang($j['mulai'], $j['selesai'], true);
        foreach (['judul', 'harga'] as $k) if ($j[$k . '_en'] !== '') $en[$j[$k]] = $j[$k . '_en'];
        $lipat = '';
        foreach (['ket' => '', 'rute' => 'Rute perjalanan', 'termasuk' => 'Termasuk', 'tidak' => 'Tidak termasuk'] as $k => $judul) {
            if ($j[$k] === '') continue;
            $a = array_values(array_filter(explode("\n", $j[$k])));
            // Terjemahan dipasangkan baris per baris
            $b = array_values(array_filter(explode("\n", $j[$k . '_en'])));
            foreach ($a as $i => $t) if (isset($b[$i])) $en[$t] = $b[$i];
            $lipat .= $k === 'ket' ? '<p>' . implode('</p><p>', array_map('h', $a)) . '</p>'
                : "<details><summary>$judul</summary><" . ($k === 'rute' ? 'ol' : 'ul') . '><li>' . implode('</li><li>', array_map('h', $a)) . '</li></' . ($k === 'rute' ? 'ol' : 'ul') . '></details>';
        }
        $wa = "Halo RJ, saya tertarik dengan {$j['judul']}, $tgl. Mohon info cara mendaftar.";
        $en[$wa] = 'Hello RJ, I am interested in ' . ($j['judul_en'] ?: $j['judul']) . ', ' . $en[$tgl] . '. Please tell me how to register.';
        $kartu .= '<div><p class="st ' . $j['status'] . '">' . STATUS[$j['status']] . '</p>' . ($hal === 'semua' ? '<small>' . TUJUAN[$j['tujuan']] . '</small>' : '') . '<h3>' . h($j['judul']) . '</h3><p class="tgl">' . h($tgl) . '</p>'
            . ($j['harga'] !== '' ? '<p class="hrg">' . h($j['harga']) . '</p>' : '') . $lipat
            . ($j['status'] === 'penuh' ? '' : '<a class="btn" data-wa="' . h($wa) . '" href="https://wa.me/' . WA_AWAL . '">Tanya dan daftar</a>') . '</div>';
    }
    return '<section class="jadwal" id="jadwal"><div class="w"><div class="jdl"><h2>Jadwal <i>Keberangkatan</i></h2><p>Tanggal dan biaya bisa berubah. Pastikan kepada tim kami sebelum mendaftar.</p></div><div class="jd">' . $kartu . "</div></div></section>\n";
}

function faq_html(array $faq): string
{
    $s = '';
    foreach (array_values($faq) as $i => $f) $s .= '<details name="faq"' . ($i ? '' : ' open') . '><summary>' . h($f['t']) . '</summary><p>' . h($f['j']) . "</p></details>\n";
    return $s;
}

function nomor(string $wa): array
{
    if (strncmp($wa, '62', 2)) return ["+$wa", "+$wa"];
    $s = rtrim(chunk_split('0' . substr($wa, 2), 4, '-'), '-');
    return [$s, '+62 ' . substr($s, 1)];
}

function susun(string $hal, string $bhs = 'id'): string
{
    $d = baca('isi', ISI_KOSONG);
    [$a, $m, $z] = belah(sumber($hal));
    $kamus = situs()['en'];
    $en = [];
    $id = [];
    $seo = [];
    foreach ([$hal, 'bersama'] as $b) foreach ($d['teks'][$b] ?? [] as $asal => $t) {
        if ($asal[0] === '@') {
            $seo[$asal] = $t['id'];
            continue;
        }
        if (isset($t['id'])) $id[$asal] = $t['id'];
        $e = $t['en'] ?? $t['id'];
        $en[$asal] = $e;
        if (isset($t['id'])) $en[$t['id']] = $e;
    }
    $m = terap($m, $d['teks'][$hal] ?? [], $d['foto'][$hal] ?? []);
    $a = terap($a, $d['teks']['bersama'] ?? [], $d['foto'][$hal] ?? []);
    $z = terap($z, $d['teks']['bersama'] ?? [], []);

    $m = preg_replace_callback('~<!--jadwal ([a-z]+)-->\n?~', function ($x) use ($d, &$en) { return jadwal_html($d['jadwal'], $x[1], $en); }, $m);

    if ($d['faq'] !== null && ($hal === 'faq' || $hal === 'index')) {
        $f = array_filter($d['faq'], function ($x) use ($hal) { return $x['tampil'] && ($hal === 'faq' || $x['beranda']); });
        foreach ($f as $x) foreach (['t', 'j'] as $k) $en[$x[$k]] = $x[$k . '_en'] ?: ($kamus[$x[$k]] ?? $x[$k]);
        if ($hal === 'faq') {
            $i = 0;
            $m = preg_replace_callback('~(<div class="grup"><h2>.*?</h2><div class="tanya">).*?(</div></div>)~s', function ($x) use ($f, &$i) {
                $g = (string) $i++;
                $isi = array_filter($f, function ($y) use ($g) { return $y['grup'] === $g; });
                return $isi ? $x[1] . "\n" . faq_html($isi) . $x[2] : '';
            }, $m);
        } else {
            $m = preg_replace_callback('~(<div class="tanya">).*</details>~s', function ($x) use ($f) { return $x[1] . "\n" . faq_html($f); }, $m);
        }
    }

    // Judul dan uraian dari dashboard hanya berbahasa Indonesia
    if ($seo && $bhs === 'id') {
        $lama = seo($hal);
        foreach (['@judul' => ['~(<title>).*?(</title>)~s', '~(<meta property="og:title" content=")[^"]*(")~'], '@uraian' => ['~(<meta name="description" content=")[^"]*(")~', '~(<meta property="og:description" content=")[^"]*(")~']] as $k => $pola) {
            if (isset($seo[$k])) $a = preg_replace_callback($pola, function ($x) use ($seo, $k) { return $x[1] . h($seo[$k]) . $x[2]; }, $a);
        }
    }
    $s = $d['atur'];
    if (!empty($s['indeks']) && $hal !== '404') $a = preg_replace('~(<!--[^>]*noindex[^>]*-->\s*)?<meta name="robots" content="noindex">\n?~', '', $a);

    $rj = ['id' => (object) $id, 'foto' => (object) ($d['foto'][$hal] ?? [])];
    if ($d['galeri'] !== null) {
        $rj['galeri'] = [];
        $no = ['holyland' => 0, 'turkiye' => 1, 'eropa' => 2];
        foreach ($d['galeri'] as $g) if ($g['tampil']) {
            $rj['galeri'][] = [$g['foto'], $g['n'], $g['g'], $no[$g['k']] ?? ''];
            if ($g['n_en'] !== '') $en[$g['n']] = $g['n_en'];
        }
    }
    if ($hal === 'index') {
        $rj['testimoni'] = [];
        foreach ($d['testimoni'] as $t) if ($t['tampil']) {
            $rj['testimoni'][] = [$t['cerita'], $t['nama'], $t['kota'], $t['trip']];
            if ($t['cerita_en'] !== '') $en[$t['cerita']] = $t['cerita_en'];
        }
    }
    $rj['en'] = (object) $en;

    $lagi = '';
    if (!empty($s['email'])) $lagi .= '<p>Email <a href="mailto:' . h($s['email']) . '">' . h($s['email']) . '</a></p>';
    if (!empty($s['alamat'])) $lagi .= '<p>' . h($s['alamat']) . '</p>';
    $sos = [];
    foreach (SOSIAL as $k => $n) if (!empty($s[$k])) $sos[] = '<a href="' . h($s[$k]) . "\" target=\"_blank\" rel=\"noopener\">$n</a>";
    if ($sos) $lagi .= '<p class="sosial">' . implode(' ', $sos) . '</p>';
    if ($lagi) $z = preg_replace_callback('~(<p>WhatsApp <a [^>]*>[^<]*</a></p>)~', function ($x) use ($lagi) { return $x[1] . $lagi; }, $z, 1);

    $html = $a . $m . $z;
    if ($bhs === 'en') $html = terjemah($html, $en + $kamus);
    if (!empty($s['wa']) && $s['wa'] !== WA_AWAL) {
        [$lokal, $luar] = nomor($s['wa']);
        $rj += ['wa' => $s['wa'], 'no' => $lokal, 'luar' => $luar];
        $html = str_replace([WA_AWAL, '+62 882-1350-9165', '0882-1350-9165'], [$s['wa'], $luar, $lokal], $html);
    }
    $html = str_replace('</head>', data_google($hal, $html, $s, $bhs) . '</head>', $html);
    $js = '<script>window.RJ=' . json_encode($rj, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR) . "</script>\n";
    $p = strpos($html, '<script src="bahasa.js');
    if ($p === false) throw new Masalah('bahasa.js tidak ditemukan di halaman.', 500);
    return substr($html, 0, $p) . $js . substr($html, $p);
}
