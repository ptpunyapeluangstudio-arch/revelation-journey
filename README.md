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
