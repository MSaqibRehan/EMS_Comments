#!/usr/bin/env python3
"""
Pre-renders the Urdu text of the Montessori PDF reports with Jameel Noori Nastaleeq.
mPDF cannot shape Nastaleeq correctly, so each Urdu string is drawn here (HarfBuzz/Raqm
shaping) and saved as a transparent PNG in assets/urdu/. export_mont_pdf.php picks the
PNG by name; if a PNG is missing it falls back to plain (Naskh) text.

Run again only if you add/edit an Urdu trait:   pip install pillow  &&  python3 tools/make_urdu_images.py
"""
import hashlib, os, sys
from PIL import Image, ImageDraw, ImageFont

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FONT = os.path.join(ROOT, "assets", "fonts", "JameelNooriNastaleeq-Regular.ttf")
OUT  = os.path.join(ROOT, "assets", "urdu")
DPI  = 600                                   # keep in sync with export_mont_pdf.php

HEADERS = {4: ("بہترین", 19), 3: ("شاباش", 19), 2: ("اچھی کوشش ہے", 26), 1: ("اشد محنت اور بھرپور توجہ کی ضرورت ہے", 39)}
TRAIT_URDU_SUBJECT = [                       # Urdu table (mm width 56, 17pt)
    "پنسل پھیرنا/ ٹریسنگ", "حروف تہجی کی پہچان", "حروف سے شروع ہونے والی چیزوں کی پہچان",
    "املا", "حروف کی آزادانہ سطری لکھائی تہجی", "پڑھائی",
    "حروف تہجی کی آزادانہ ترتیب وارلکھائی",
    "مصوتوں کی پہچان اور دو حرفی ، سہہ حرفی الفاظ کے جوڑ توڑ کی لکھائی",
]
TRAIT_IN_LTR_TABLE = ["ناظرہ"]               # Urdu words inside English tables (mm 76, 17pt)
TITLE = ("اردو", 60)

JOBS = [(t, 17.0, 56) for t in TRAIT_URDU_SUBJECT] + [(t, 17.0, 76) for t in TRAIT_IN_LTR_TABLE] \
     + [(t, 14.0, mm) for t, mm in HEADERS.values()] + [(TITLE[0], 20.0, TITLE[1])]

def name(text, pt, maxmm):                   # must match urdu_img() in export_mont_pdf.php
    return "u_%s_%d_%d.png" % (hashlib.md5(text.encode("utf-8")).hexdigest(), round(pt * 10), maxmm)

def render(text, pt, maxmm):
    px  = round(pt * DPI / 72)
    maxw = maxmm * DPI / 25.4
    f = ImageFont.truetype(FONT, px, layout_engine=ImageFont.Layout.RAQM)
    L = lambda s: f.getlength(s, direction="rtl", language="ur")
    lines, cur = [], ""
    for w in text.split(" "):
        trial = (cur + " " + w).strip()
        if cur and L(trial) > maxw: lines.append(cur); cur = w
        else: cur = trial
    if cur: lines.append(cur)
    asc, desc = f.getmetrics(); pitch = int((asc + desc) * 1.02)
    W = int(max(L(l) for l in lines)) + 40
    im = Image.new("RGBA", (W, pitch * len(lines) + 40), (255, 255, 255, 0))
    d = ImageDraw.Draw(im)
    for i, l in enumerate(lines):
        d.text((W - 20, 20 + i * pitch), l, font=f, fill=(0, 0, 0, 255), direction="rtl", language="ur", anchor="ra")
    bb = im.getbbox()
    pad = 6
    return im.crop((max(bb[0]-pad,0), max(bb[1]-pad,0), min(bb[2]+pad,im.width), min(bb[3]+pad,im.height)))

if __name__ == "__main__":
    os.makedirs(OUT, exist_ok=True)
    for text, pt, mm in JOBS:
        im = render(text, pt, mm); im.save(os.path.join(OUT, name(text, pt, mm)), dpi=(DPI, DPI), optimize=True)
        print(name(text, pt, mm), im.size, text)
