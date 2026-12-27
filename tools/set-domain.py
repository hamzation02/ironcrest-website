#!/usr/bin/env python3
"""Replace the placeholder domain with your real one before uploading.
Usage: python3 set-domain.py https://www.yourdomain.com
Run it from inside the website folder (the one holding index.html)."""
import sys, os
if len(sys.argv) != 2 or not sys.argv[1].startswith('http'):
    sys.exit('Usage: python3 set-domain.py https://www.yourdomain.com')
new = sys.argv[1].rstrip('/')
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
n = 0
for d, _, fs in os.walk(root):
    for f in fs:
        if f.endswith(('.html', '.xml', '.txt', '.webmanifest')):
            p = os.path.join(d, f); s = open(p, encoding='utf-8').read()
            if 'https://YOUR-DOMAIN' in s:
                open(p, 'w', encoding='utf-8').write(s.replace('https://YOUR-DOMAIN', new)); n += 1
print(f'Updated {n} files to {new}')
