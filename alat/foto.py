#!/usr/bin/env python3
"""Membuat versi AVIF dan versi kecil (lebar 640) untuk foto di img/.

Jalankan `python3 alat/foto.py` setelah menambah atau mengganti foto, lalu commit hasilnya.
Halaman tetap menulis .jpg/.png; .htaccess mengirim .avif (atau .webp untuk foto unggahan) kepada peramban
yang mendukung, jadi ukuran unduhan jauh lebih kecil.
"""
from pathlib import Path
from PIL import Image

IMG = Path(__file__).resolve().parent.parent / "img"
for f in sorted([*IMG.glob("*.jpg"), *IMG.glob("*.png")]):
    if f.stem.endswith("-640") or f.stem == "og":
        continue
    g = Image.open(f)
    g = g.convert("RGBA" if f.suffix == ".png" else "RGB")
    mutu = 45 if f.stem.startswith("latar-") else 75 if f.suffix == ".png" else 52
    g.save(f.with_suffix(".avif"), quality=mutu, speed=3)
    if f.stem[:2] in ("g-", "t-") and g.width > 640:
        k = g.resize((640, round(g.height * 640 / g.width)), Image.LANCZOS)
        k.save(f.with_name(f.stem + "-640.jpg"), quality=80, optimize=True, progressive=True)
        k.save(f.with_name(f.stem + "-640.avif"), quality=mutu, speed=3)
