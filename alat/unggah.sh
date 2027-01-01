#!/usr/bin/env bash
# Mengunggah situs ke hosting klien lewat FTP terenkripsi (FTPS).
# Dijalankan .github/workflows/unggah.yml. Log Actions di repo publik bisa dibaca
# siapa saja, jadi jangan mencetak isi hosting atau data login di sini.
set -euo pipefail
DOMAIN="${DOMAIN:-https://revelation-journey.com}"
INDEKS=tidak   # ganti menjadi "ya" saat peluncuran resmi agar Google boleh mengindeks
# Sidik jari SHA1 satu sertifikat FTP kedaluwarsa yang diterima sementara atas izin pemilik.
# Kosongkan setelah hosting memperbarui sertifikatnya.
SIDIK="${SIDIK_UJI:-AC:FC:2C:12:A9:84:CE:2F:3A:76:37:1F:F0:E8:6E:8B:89:D5:D6:1A}"
PAGES=https://ptpunyapeluangstudio-arch.github.io/revelation-journey

gagal(){ echo "::error::$1"; exit 1; }
KOSONG=""; for n in FTP_SERVER FTP_USERNAME FTP_PASSWORD; do [ -n "${!n:-}" ] || KOSONG="$KOSONG $n"; done
if [ -n "$KOSONG" ]; then
  echo "::warning::Belum diunggah. Secret yang masih kosong:$KOSONG. FTP_DIR: $([ -n "${FTP_DIR:-}" ] && echo terisi || echo kosong)"; exit 0
fi
rapi(){ printf %s "$1" | tr -d '\r\n' | sed 's/^ *//; s/ *$//'; }
FTP_SERVER=$(rapi "$FTP_SERVER" | sed -E 's#^[a-z]+://##; s#/.*$##; s#:20[0-9]{2}$##')
FTP_USERNAME=$(rapi "$FTP_USERNAME"); FOLDER=$(rapi "${FTP_DIR:-}"); FOLDER="${FOLDER:-public_html}"
case "$FTP_SERVER$FTP_USERNAME$FOLDER" in *[\"\\\;\ ]*) gagal "FTP_SERVER, FTP_USERNAME, atau FTP_DIR berisi spasi atau tanda yang tidak didukung.";; esac

cd "$(dirname "$0")/.."
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; S="$T/situs"; mkdir "$S"
cp -r ./*.html ./*.css ./*.js robots.txt sitemap.xml img font admin "$S/"
node alat/data.js "$S"
rm -f "$S/admin/kunci.php"
if [ -n "${ADMIN_KEY:-}" ]; then
  K=$(printf %s "$ADMIN_KEY" | tr -d '\r\n' | sed 's/^ *//; s/ *$//')
  [ ${#K} -ge 16 ] || gagal "ADMIN_KEY terlalu pendek. Pakai minimal 16 huruf dan angka acak."
  K="$K" php -r 'echo "<?php\nreturn ", var_export(password_hash(getenv("K"), PASSWORD_BCRYPT), true), ";\n";' > "$S/admin/kunci.php"
fi
sed -i "s#$PAGES#$DOMAIN#g" "$S"/*.html
# Nomor versi css dan js mengikuti isinya, jadi peramban boleh menyimpannya lama
for f in style.css bahasa.js app.js; do sed -i "s#$f?v=[0-9a-z]*#$f?v=$(md5sum < "$S/$f" | cut -c1-8)#g" "$S"/*.html; done
[ "$INDEKS" = ya ] && sed -i '/<meta name="robots" content="noindex/d' "$S"/*.html
echo revelation-journey > "$S/rj-situs.txt"

export LFTP_PASSWORD="$FTP_PASSWORD"
ftp(){ lftp -c "set cmd:fail-exit yes; set net:max-retries 3; set net:timeout 30; set net:reconnect-interval-base 5;
${SIDIK:+set ssl:verify-certificate/$SIDIK no;} set ftp:ssl-force yes; set ftp:ssl-protect-data yes;
open --env-password -u \"$FTP_USERNAME\" \"ftp://$FTP_SERVER\"; $1"; }

ftp "cls -1 > $T/akar" 2>"$T/galat" || {
  if grep -qi certificate "$T/galat"; then
    H="${FTP_SERVER%%:*}"; PORT="${FTP_SERVER##*:}"; [ "$PORT" != "$H" ] || PORT=21
    J=$([[ "$H" =~ ^[0-9.]+$ ]] && echo "alamat IP" || echo "nama")
    timeout 25 openssl s_client -starttls ftp -connect "$H:$PORT" -servername "$H" </dev/null >"$T/tls" 2>/dev/null || true
    V=$(grep -m1 -i 'verify return code' "$T/tls" | sed 's/.*code: //' || true)
    N=$(openssl x509 -noout -checkhost "$H" <"$T/tls" 2>/dev/null | grep -q 'does match' && echo cocok || echo "tidak cocok")
    X=$(openssl x509 -noout -enddate -issuer -fingerprint -sha1 <"$T/tls" 2>/dev/null | tr '\n' ';' || true)
    gagal "Sertifikat server FTP ditolak (kode ${V:-tidak diketahui}; FTP_SERVER berisi $J, $N dengan sertifikat; $X)."
  fi
  grep -qiE "login|530" "$T/galat" && gagal "Login FTP ditolak. Periksa FTP_USERNAME dan FTP_PASSWORD."
  gagal "Tidak bisa tersambung ke server FTP. Periksa FTP_SERVER."; }
ftp "cd \"$FOLDER\"; cls -1a > $T/isi" 2>/dev/null || {
  grep -qE '^public_html/?$' "$T/akar" && gagal "Folder di FTP_DIR tidak ditemukan. Akun ini membuka folder utama hosting, jadi isi FTP_DIR dengan Document Root domain, misalnya public_html."
  gagal "Folder di FTP_DIR tidak ditemukan. Bila akun FTP langsung membuka folder domain, isi FTP_DIR dengan titik."; }
grep -qE '^public_html/?$' "$T/isi" && gagal "FTP_DIR menunjuk folder utama hosting, bukan folder domain. Isi dengan Document Root domain, misalnya public_html."

LAMA=$(grep -xE '(index|default|home)\.(html?|php)' "$T/isi" || true)
if ! grep -qx rj-situs.txt "$T/isi" && [ -n "$LAMA" ]; then
  [ "${TIMPA:-}" = true ] || gagal "Folder tujuan sudah berisi halaman lain, jadi tidak ada yang diubah. Pastikan foldernya benar, lalu jalankan manual dengan pilihan timpa."
  # berkas lama tidak dihapus, hanya diganti nama
  P=""; for f in $LAMA; do P="$P mv $f lama-$f;"; done; ftp "cd \"$FOLDER\"; $P"
fi

# Foto dan font hanya dikirim bila ukurannya berubah; halaman, css, dan js selalu dikirim, html paling akhir.
# Setelah itu ukuran tiap berkas dicocokkan, karena server FTP kadang memotong berkas tanpa memberi galat.
(cd "$S" && find . -type f -printf '%s %P\n' | sort -k2) > "$T/lokal"
DIR=$(cd "$S" && find . -mindepth 1 -type d -printf "%P/ " )
kurang(){ ftp "cd \"$FOLDER\"; cls -1 --size --block-size=1 -a . $DIR > $T/jauh" 2>/dev/null || : > "$T/jauh"
  awk 'NR==FNR{n=$2;sub(/^\.\//,"",n);u[n]=$1;next} u[$2]!=$1{print $2}' "$T/jauh" "$T/lokal"; }
kirim(){ local P="cd \"$FOLDER\"; lcd $S;" f; for f in $1; do P="$P put -O $(dirname "$f") $f;"; done; ftp "$P" >/dev/null 2>&1 || true; }
ftp "cd \"$FOLDER\"; mkdir -pf $DIR" >/dev/null 2>&1 || true
ANTRE="$(kurang | grep -E '^(img|font)/' || true) $(cd "$S"; ls -- *.css *.js robots.txt sitemap.xml rj-situs.txt; find admin -type f; ls -- *.html)"
for _ in 1 2 3 4 5; do kirim "$ANTRE"; ANTRE=$(kurang); [ -n "$ANTRE" ] || break; done
[ -z "$ANTRE" ] || gagal "Sebagian berkas belum terunggah utuh. Jalankan ulang."
echo "Unggahan selesai."

# .htaccess: blok kita ditaruh di atas isi lama. Isi lama disimpan di hosting sebagai .htaccess-sebelum-rj.
# Bila beranda tidak lagi tampil normal setelahnya, isi semula dikembalikan.
# ?asli=1 melewati dashboard dan menampilkan berkas html apa adanya.
normal(){
  curl -fsSL -m 30 "$DOMAIN/?asli=1&cek=$RANDOM" 2>/dev/null | cmp -s - "$S/index.html" || return 1
  local h; for h in "" faq.html; do curl -fsSL -m 30 "$DOMAIN/$h?cek=$RANDOM" 2>/dev/null > "$T/web" && grep -q '<main id="isi">' "$T/web" && grep -q '</body></html>' "$T/web" || return 1; done
}
pasang(){ ftp "cd \"$FOLDER\"; put $1 -o .htaccess; get .htaccess -o $T/balik.$2" >/dev/null 2>&1 && cmp -s "$1" "$T/balik.$2"; }
aturan(){
  local ADA=tidak; : > "$T/ht-lama"
  if grep -qx .htaccess "$T/isi"; then ADA=ya; ftp "cd \"$FOLDER\"; get .htaccess -o $T/ht" >/dev/null 2>&1 || { echo "::warning::.htaccess tidak terbaca, aturan dilewati."; return; }; cp "$T/ht" "$T/ht-lama"; fi
  { cat <<'HT'
# MULAI Revelation Journey (diatur alat/unggah.sh, jangan diubah di sini)
ErrorDocument 404 /404.html
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteCond %{HTTP:X-Forwarded-Proto} !=https
RewriteCond %{REQUEST_URI} !^/\.well-known/
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
RewriteCond %{HTTP_HOST} ^www\.(.+)$ [NC]
RewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^((?:img|unggahan)/.+)-640\.jpg$ $1.jpg
RewriteCond %{HTTP_ACCEPT} image/avif
RewriteCond %{REQUEST_FILENAME} ^(.+)\.(jpg|png)$
RewriteCond %1.avif -f
RewriteRule ^((?:img|unggahan)/.+)\.(jpg|png)$ $1.avif [L]
RewriteCond %{HTTP_ACCEPT} image/webp
RewriteCond %{REQUEST_FILENAME} ^(.+)\.(jpg|png)$
RewriteCond %1.webp -f
RewriteRule ^((?:img|unggahan)/.+)\.(jpg|png)$ $1.webp [L]
RewriteCond %{QUERY_STRING} !(^|&)asli=1
RewriteRule ^$ admin/halaman.php?h=index [L,QSA]
RewriteCond %{QUERY_STRING} !(^|&)asli=1
RewriteRule ^(index|tentang|holyland|turkiye|eropa|galeri|faq|panduan|kontak|privasi)\.html$ admin/halaman.php?h=$1 [L,QSA]
</IfModule>
AddType image/avif .avif
AddType image/webp .webp
AddType font/woff2 .woff2
<IfModule mod_deflate.c>
AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript application/json application/xml image/svg+xml
</IfModule>
<IfModule mod_headers.c>
Header set X-Content-Type-Options nosniff
<FilesMatch "\.(css|js|woff2)$">
Header set Cache-Control "public, max-age=31536000, immutable"
</FilesMatch>
<FilesMatch "\.(jpg|png|avif|webp)$">
Header set Cache-Control "public, max-age=2592000"
Header append Vary Accept
</FilesMatch>
</IfModule>
HT
    echo "${ATURAN_UJI:-# SELESAI Revelation Journey}"; [ -z "${ATURAN_UJI:-}" ] || echo "# SELESAI Revelation Journey"
    sed '/^# MULAI Revelation Journey/,/^# SELESAI Revelation Journey/d' "$T/ht-lama"; } > "$T/ht-baru"
  cmp -s "$T/ht-lama" "$T/ht-baru" && return
  normal || { echo "::warning::Beranda belum normal, aturan .htaccess dilewati."; return; }
  if [ $ADA = ya ] && ! grep -qx .htaccess-sebelum-rj "$T/isi"; then
    ftp "cd \"$FOLDER\"; put $T/ht-lama -o .htaccess-sebelum-rj" >/dev/null 2>&1 || { echo "::warning::Cadangan .htaccess gagal dibuat, aturan dilewati."; return; }
  fi
  if pasang "$T/ht-baru" 1 && sleep 3 && normal; then echo "::notice::Aturan .htaccess terpasang."; return; fi
  if [ $ADA = ya ]; then pasang "$T/ht-lama" 2 || pasang "$T/ht-lama" 3 || gagal ".htaccess gagal dikembalikan. Salin .htaccess-sebelum-rj menjadi .htaccess lewat cPanel."
  else ftp "cd \"$FOLDER\"; rm .htaccess" >/dev/null 2>&1 || gagal ".htaccess gagal dibatalkan. Hapus .htaccess lewat cPanel."; fi
  echo "::warning::Aturan .htaccess membuat situs bermasalah, jadi isi semula dikembalikan."
}
aturan
if ! curl -fsSL -m 30 "$DOMAIN/?asli=1" 2>/dev/null | cmp -s - "$S/index.html"; then
  echo "::warning::Berkas sudah terunggah, tetapi $DOMAIN belum menampilkannya. Periksa DNS, SSL, cache, atau folder tujuan."; exit 0
fi
# Dicoba sampai tiga kali, karena hosting kadang menolak permintaan yang beruntun.
BEDA=""; JML=0
cocok(){ KODE=$(curl -sS -m 30 -o "$T/web" -w '%{http_code}' "$DOMAIN/$1?asli=1&cek=$RANDOM" 2>/dev/null) || true; cmp -s "$T/web" "$S/$1"; }
while read -r _ f; do
  case "$f" in *.php) continue;; esac
  JML=$((JML+1)); cocok "$f" || { sleep 4; cocok "$f"; } || { sleep 10; cocok "$f"; } || BEDA="$BEDA $f (kode $KODE)"
done < "$T/lokal"
kode(){ curl -sS -o /dev/null -m 20 -w '%{http_code} %{redirect_url}' "$1" 2>/dev/null || true; }
PHPV=$(curl -sS -m 20 "$DOMAIN/admin/" 2>/dev/null | grep -oE 'Kode pemasangan belum ada|Buat akun pertama|Masuk ke dashboard|Dashboard belum siap' | tail -1 || true)
echo "::notice::$DOMAIN: $JML berkas diperiksa, berbeda:${BEDA:- tidak ada}. Alamat salah: $(kode "$DOMAIN/tidak-ada-xyz"), halaman 404 kita: $(curl -sS -m 20 "$DOMAIN/tidak-ada-xyz" 2>/dev/null | cmp -s - "$S/404.html" && echo ya || echo tidak). http: $(kode "${DOMAIN/https:/http:}/"). www: $(kode "${DOMAIN/\/\////www.}/"). Dashboard: ${PHPV:-tidak terbuka}, foto ringkas: $(curl -sS -m 20 -o /dev/null -H "Accept: image/avif" -w "%{content_type}" "$DOMAIN/img/hero.jpg?cek=$RANDOM" 2>/dev/null || true), kompresi: $(curl -sS -m 20 -D- -o /dev/null -H "Accept-Encoding: gzip, br" "$DOMAIN/" 2>/dev/null | tr -d "\r" | sed -n "s/^content-encoding: //Ip"), sitemap: $(kode "$DOMAIN/sitemap.xml"), halaman lewat dashboard: $(curl -sS -m 20 "$DOMAIN/" 2>/dev/null | grep -q "window.RJ=" && echo ya || echo tidak)."
