# Website Revelation Journey

Situs statis tanpa proses build. `index.html` adalah beranda; halaman lain: `tentang`, `holyland`, `turkiye`, `eropa`, `galeri`, `faq`, `panduan`, `kontak`, `privasi`, dan `404`. Semua memakai `style.css`, `app.js`, dan `bahasa.js`.

- Menu atas dan footer diubah di `index.html`, lalu jalankan `python3 alat/samakan.py` untuk menyalinnya ke halaman lain.
- Bagian Tentang, trip Turkiye, dan formulir ada di beranda dan di halamannya sendiri. Ubah keduanya.

- Nomor WhatsApp: `WA` di `app.js`, serta tautan `wa.me` dan `tel:` di `index.html`.
- Kawasan, tujuh kota, empat kisah, polaroid di peta, dan kredit foto: bagian atas `app.js`.
- Tanggal keberangkatan dan harga sengaja belum ditampilkan (permintaan klien). Bila sudah siap: deret fakta di pembuka, tabel di `#turkiye`, dan FAQ di `index.html`. Urutan tujuan: Holyland, Turkiye, Eropa.
- `img/hero.jpg` adalah foto Efesus yang langitnya diganti menjadi senja. Garis pantai peta dari Natural Earth (domain publik).
- Saat website resmi tayang: hapus baris `noindex` di semua berkas `.html`.
- Saat domain `revelation-journey.com` aktif: ganti alamat GitHub Pages di `og:url` dan `og:image` (semua berkas `.html`) ke domain itu.
- `img/latar-*.jpg`: latar tiap bagian, dibuat dari foto Wikimedia yang diwarnai navy, hitam, atau marun.
- Foto galeri: daftar `GALERI` di `app.js`, berkas `img/g-*.jpg`. Teks Tentang: bagian `#tentang` di `index.html`.
- Testimoni: isi daftar `TESTIMONI` di `app.js` dengan cerita asli peserta. Selama kosong, yang tampil adalah undangan berbagi cerita. FAQ: bagian `#faq` di `index.html`.
- Bahasa: `bahasa.js` berisi terjemahan Inggris. Setiap teks Indonesia yang diubah perlu ikut diubah kuncinya di sana. Tautan langsung versi Inggris: `?lang=en`.

## Unggah ke hosting klien

Setiap push ke `main` menjalankan `.github/workflows/unggah.yml`, yang mengirim situs ke hosting lewat FTPS (`alat/unggah.sh`).

Isi sekali di Settings > Secrets and variables > Actions:

- Secret `FTP_SERVER` (nama server dari hosting), `FTP_USERNAME`, `FTP_PASSWORD`. Jangan pernah menulis nilainya di berkas repo.
- Secret `FTP_DIR`, folder tujuan (kosong berarti `public_html`). Isi `.` bila akun FTP langsung membuka folder domain.

Bila folder tujuan sudah berisi halaman lain, unggahan berhenti. Untuk tetap memasang, jalankan manual (Actions > Unggah ke hosting > Run workflow) dengan pilihan timpa; `index` lama diganti nama menjadi `lama-index`. Berkas di hosting tidak pernah dihapus, jadi halaman yang dibuang dari repo harus dihapus juga di hosting.

Alamat di tag `og:` otomatis diganti ke revelation-journey.com. Saat peluncuran resmi, ubah `INDEKS=tidak` menjadi `ya` di `alat/unggah.sh`.

Pengunggah juga memasang blok aturan di `.htaccess` hosting (halaman 404 dan pengalihan ke https). Isi semula disimpan di sana sebagai `.htaccess-sebelum-rj`, dan dikembalikan otomatis bila beranda bermasalah.

## Dashboard

`https://revelation-journey.com/admin/` (PHP 7.4 ke atas, ekstensi GD, tanpa database). Hanya jalan di hosting, tidak di GitHub Pages.

- Akun pertama dan sandi yang lupa memakai kode dari secret `ADMIN_KEY` (minimal 16 karakter). `alat/unggah.sh` hanya mengirim hash-nya.
- Isi, akun, dan riwayat disimpan di `rj-data/` di luar `public_html`, foto di `unggahan/`. Unggahan dari repo tidak menyentuh keduanya. Cadangkan keduanya.
- `.htaccess` mengarahkan halaman ke `admin/halaman.php`, yang memasang perubahan ke berkas html. Bila gagal, pengunjung mendapat html bawaan. Tambahkan `?asli=1` untuk melihat berkas bawaan.
- Perubahan teks dikenali dari teks bawaannya. Kalau teks itu diubah di html, `app.js`, atau `bahasa.js`, perubahan dari dashboard untuk teks itu lepas.
- Halaman baru harus ditambahkan ke `HALAMAN` di `admin/lib/inti.php` dan ke aturan di `alat/unggah.sh`.
- Jadwal muncul di tanda `<!--jadwal ...-->`. `alat/data.js` membuat `admin/data/situs.json` saat mengunggah.

## Kecepatan dan SEO

- Setelah menambah atau mengganti foto di `img/`, jalankan `python3 alat/foto.py` untuk membuat versi AVIF dan versi kecil `-640`. Halaman tetap menulis `.jpg`; `.htaccess` memilihkan versi ringannya.
- Foto dari dashboard otomatis dibuatkan versi ringan.
- `?lang=en` diterjemahkan di server, sehingga Google bisa membaca versi Inggris. Judul dan uraian Inggris ada di bagian akhir `bahasa.js`.
- Halaman baru juga perlu ditambahkan ke `sitemap.xml`.
- `alat/ukur.sh` mengukur situs yang tayang setelah setiap unggahan. Hasilnya ada di catatan Actions.
