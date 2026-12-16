#!/usr/bin/env python3
"""Copy photos into the site in web size, with a small copy for cards.

Usage:  python3 tools/add_images.py DEST_DIR FILE [FILE ...] [--names a,b,c]

Every photo is saved as DEST_DIR/<name>.jpg (longest side at most 1600 px) and
DEST_DIR/<name>-sm.jpg (640 px wide) for cards and thumbnails. PNG drawings stay PNG.
Without --names the file name is lower-cased and cleaned.
Prints width and height of every saved image, for the data files.
"""
import re
import sys
from pathlib import Path

from PIL import Image, ImageOps

args = sys.argv[1:]
names = None
if '--names' in args:
    i = args.index('--names')
    names = args[i + 1].split(',')
    args = args[:i] + args[i + 2:]
dest = Path(args[0])
files = [Path(f) for f in args[1:]]
dest.mkdir(parents=True, exist_ok=True)

for n, f in enumerate(files):
    name = names[n] if names else re.sub(r'[^a-z0-9]+', '-', f.stem.lower()).strip('-')
    im = ImageOps.exif_transpose(Image.open(f))
    png = f.suffix.lower() == '.png'
    if not png:
        im = im.convert('RGB')
    big = im.copy()
    big.thumbnail((1600, 1600), Image.LANCZOS)
    small = im.copy()
    small.thumbnail((640, 640), Image.LANCZOS)
    ext = 'png' if png else 'jpg'
    for img, suffix in ((big, ''), (small, '-sm')):
        out = dest / f'{name}{suffix}.{ext}'
        if png:
            img.save(out)
        else:
            img.save(out, quality=82, optimize=True, progressive=True)
    print(f'{dest / (name + "." + ext)} {big.width}x{big.height}')
