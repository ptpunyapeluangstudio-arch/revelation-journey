#!/usr/bin/env bash
# Mengunggah situs ke hosting klien lewat FTP terenkripsi (FTPS).
# Dijalankan .github/workflows/unggah.yml. Log Actions di repo publik bisa dibaca
# siapa saja, jadi jangan mencetak isi hosting atau data login di sini.
set -euo pipefail
DOMAIN="${DOMAIN:-https://revelation-journey.com}"
INDEKS=tidak   # ganti menjadi "ya" saat peluncuran resmi agar Google boleh mengindeks
PAGES=https://ptpunyapeluangstudio-arch.github.io/revelation-journey

gagal(){ echo "::error::$1"; exit 1; }
KOSONG=""; for n in FTP_HOST FTP_USER FTP_PASS; do [ -n "${!n:-}" ] || KOSONG="$KOSONG $n"; done
if [ -n "$KOSONG" ]; then
  echo "::warning::Belum diunggah. Secret yang masih kosong:$KOSONG. Terisi di tab Variables (salah tempat): ${SALAH_TEMPAT:-tidak ada}. FTP_FOLDER: $([ -n "${FTP_FOLDER:-}" ] && echo terisi || echo kosong)"; exit 0
fi
FTP_HOST="${FTP_HOST#ftp://}"; FTP_HOST="${FTP_HOST%/}"
FOLDER="${FTP_FOLDER:-public_html}"
case "$FTP_HOST$FTP_USER$FOLDER" in *[\"\\\;\ ]*) gagal "FTP_HOST, FTP_USER, atau FTP_FOLDER berisi spasi atau tanda yang tidak didukung.";; esac

cd "$(dirname "$0")/.."
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; S="$T/situs"; mkdir "$S"
cp -r ./*.html ./*.css ./*.js img font "$S/"
sed -i "s#$PAGES#$DOMAIN#g" "$S"/*.html
[ "$INDEKS" = ya ] && sed -i '/<meta name="robots" content="noindex/d' "$S"/*.html
echo revelation-journey > "$S/rj-situs.txt"

export LFTP_PASSWORD="$FTP_PASS"
ftp(){ lftp -c "set cmd:fail-exit yes; set net:max-retries 3; set net:timeout 30; set net:reconnect-interval-base 5;
set ftp:ssl-force yes; set ftp:ssl-protect-data yes;
open --env-password -u \"$FTP_USER\" \"ftp://$FTP_HOST\"; $1"; }

ftp "cls -1 > $T/akar" 2>"$T/galat" || {
  grep -qi certificate "$T/galat" && gagal "Sertifikat server FTP tidak cocok. Isi FTP_HOST dengan nama server dari hosting, bukan ftp.domain."
  grep -qiE "login|530" "$T/galat" && gagal "Login FTP ditolak. Periksa FTP_USER dan FTP_PASS."
  gagal "Tidak bisa tersambung ke server FTP. Periksa FTP_HOST."; }
ftp "cd \"$FOLDER\"; cls -1a > $T/isi" 2>/dev/null || gagal "Folder tujuan tidak ditemukan. Isi variable FTP_FOLDER dengan folder domain ini."

LAMA=$(grep -xE '(index|default|home)\.(html?|php)' "$T/isi" || true)
if ! grep -qx rj-situs.txt "$T/isi" && [ -n "$LAMA" ]; then
  [ "${TIMPA:-}" = true ] || gagal "Folder tujuan sudah berisi halaman lain, jadi tidak ada yang diubah. Pastikan foldernya benar, lalu jalankan manual dengan pilihan timpa."
  # berkas lama tidak dihapus, hanya diganti nama
  P=""; for f in $LAMA; do P="$P mv $f lama-$f;"; done; ftp "cd \"$FOLDER\"; $P"
fi
if ! grep -qx .htaccess "$T/isi"; then echo 'ErrorDocument 404 /404.html' > "$S/.htaccess"; fi

# Foto dan font hanya dikirim bila ukurannya berubah; halaman, css, dan js selalu dikirim, html paling akhir.
# Setelah itu ukuran tiap berkas dicocokkan, karena server FTP kadang memotong berkas tanpa memberi galat.
(cd "$S" && find . -type f -printf '%s %P\n' | sort -k2) > "$T/lokal"
kurang(){ ftp "cd \"$FOLDER\"; cls -1 --size --block-size=1 -a . img/ font/ > $T/jauh" 2>/dev/null || : > "$T/jauh"
  awk 'NR==FNR{n=$2;sub(/^\.\//,"",n);u[n]=$1;next} u[$2]!=$1{print $2}' "$T/jauh" "$T/lokal"; }
kirim(){ local P="cd \"$FOLDER\"; lcd $S;" f; for f in $1; do P="$P put -O $(dirname "$f") $f;"; done; ftp "$P" >/dev/null 2>&1 || true; }
ftp "cd \"$FOLDER\"; mkdir -pf img font" >/dev/null 2>&1 || true
ANTRE="$(kurang | grep -E '^(img|font)/' || true) $(cd "$S"; ls -- *.css *.js rj-situs.txt; [ ! -f .htaccess ] || echo .htaccess; ls -- *.html)"
for _ in 1 2 3 4 5; do kirim "$ANTRE"; ANTRE=$(kurang); [ -n "$ANTRE" ] || break; done
[ -z "$ANTRE" ] || gagal "Sebagian berkas belum terunggah utuh. Jalankan ulang."
echo "Unggahan selesai."
if curl -fsSL -m 30 "$DOMAIN/" 2>/dev/null | cmp -s - "$S/index.html"; then echo "::notice::$DOMAIN sudah menampilkan versi terbaru."
else echo "::warning::Berkas sudah terunggah, tetapi $DOMAIN belum menampilkannya. Periksa DNS, SSL, cache, atau folder tujuan."; fi
