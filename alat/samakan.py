"""Menyalin menu atas dan footer dari index.html ke semua halaman lain.
Jalankan setelah mengubah menu, footer, atau nomor versi ?v= di index.html:
    python3 alat/samakan.py
"""
import pathlib, re

akar = pathlib.Path(__file__).resolve().parent.parent
bagian = [r'<header id="atas">.*?</header>', r'<footer>.*</body>', r'style\.css\?v=\d+']
induk = (akar / 'index.html').read_text()
for hal in akar.glob('*.html'):
    if hal.name == 'index.html':
        continue
    isi = hal.read_text()
    for pola in bagian:
        baru = re.search(pola, induk, re.S)[0]
        isi, n = re.subn(pola, lambda _: baru, isi, count=1, flags=re.S)
        assert n == 1, (hal.name, pola)
    hal.write_text(isi)
    print('disamakan:', hal.name)
