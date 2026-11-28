"""Make the 400/800/1600 px WebP sizes for the starting images (run once).

Usage: python3 tools/seed_images.py
"""
from pathlib import Path
from PIL import Image

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'uploads' / 'seed'
OUT.mkdir(parents=True, exist_ok=True)

sources = {f'gn-{n}': ROOT / 'assets/lucids/graded' / f'{n}.webp' for n in [
    'aerial-day', 'aerial-dusk', 'clubhouse', 'pool-dusk', 'aerial-amenities', 'street', 'party-garden', 'box-cricket', 'badminton']}
sources.update({f'hasini-{n}': ROOT / 'assets/hasini' / f'{n}.jpg' for n in [
    'platinum-county', 'royal-castle', 'pcr-pride', 'vibhav-towers', 'madhu-kranthi', 'sai-lakshmi']})

for name, src in sources.items():
    im = Image.open(src).convert('RGB')
    for w in (400, 800, 1600):
        copy = im.copy()
        if copy.width > w:
            copy = copy.resize((w, round(copy.height * w / copy.width)), Image.LANCZOS)
        copy.save(OUT / f'{name}-{w}.webp', 'WEBP', quality=78, method=6)

plan = Image.open(ROOT / 'assets/lucids/layout-plan.png')
plan.save(OUT / 'gn-layout-plan.png', optimize=True)
print('done', len(list(OUT.iterdir())), 'files')
