#!/usr/bin/env python3
"""Rebuild the public theme bundles without installing a package manager."""
from pathlib import Path
import posixpath
import re

root = Path(__file__).resolve().parent.parent
theme = root / 'assets/themes/mediplus-lite'
css_files = [
    theme / 'style-font.css', theme / 'css/bootstrap.min.css',
    root / 'assets/fonts/fontawesome-pro/web/css/all.min.css',
    theme / 'css/slicknav.min.css', theme / 'css/owl-carousel.css',
    theme / 'css/animate.min.css', theme / 'css/normalize.css',
    theme / 'style.css', theme / 'css/responsive.css',
]
js_files = [
    'jquery-migrate-3.0.0.js', 'easing.js', 'popper.min.js',
    'bootstrap.min.js', 'slicknav.min.js', 'jquery.scrollUp.min.js',
    'owl-carousel.js', 'waypoints.min.js', 'jquery.counterup.min.js', 'wow.min.js',
]

def rewrite_url(match, source):
    url = match.group(2)
    if url.startswith(('/', '#', 'data:', 'http:', 'https:')):
        return match.group(0)
    relative = posixpath.relpath(posixpath.normpath(str(source.parent / url)), str(theme))
    return 'url("' + relative + '")'

css = []
for source in css_files:
    content = source.read_text()
    content = re.sub(r'url\(\s*([\'\"]?)([^)\'\"\s]+)\1\s*\)', lambda match: rewrite_url(match, source), content)
    content = content.replace('font-display:block', 'font-display:swap')
    css.append('/* ' + str(source.relative_to(root)) + ' */\n' + content)
css_bundle = '\n'.join(line.rstrip(' \t') for line in '\n'.join(css).splitlines()) + '\n'
(theme / 'frontend.bundle.css').write_text(css_bundle)
(theme / 'frontend.bundle.js').write_text('\n;\n'.join((theme / 'js' / name).read_text() for name in js_files) + '\n')
for name in ('frontend.bundle.css', 'frontend.bundle.js'):
    print(name, (theme / name).stat().st_size, 'bytes')
