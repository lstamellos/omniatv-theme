#!/usr/bin/env python3
"""Minify the theme's CSS, SVG icons (and lightly its JS) in place, for a build copy.

Usage: python3 tools/minify.py <theme build dir>

Run on a copy (release zip, deploy), never on the sources. CSS loses
comments and spacing; JS loses whole-line comments and indentation only, which is
safe without a parser. SVG loses comments and the spacing between tags and
attributes (icons are printed inline on every page, several times).
"""
import pathlib
import re
import sys


def css(text: str) -> str:
    text = re.sub(r'/\*.*?\*/', '', text, flags=re.S)
    text = re.sub(r'\s+', ' ', text)
    # Spaces around these never matter in CSS. (Not before ":", which can be
    # a descendant combinator followed by a pseudo-class.)
    text = re.sub(r'\s*([{};,>])\s*', r'\1', text)
    text = re.sub(r':\s+', ':', text)
    text = text.replace(';}', '}')
    # Media queries need "and (" spacing back.
    text = re.sub(r'\band\(', 'and (', text)
    return text.strip() + '\n'


def svg(text: str) -> str:
    text = re.sub(r'<!--.*?-->', '', text, flags=re.S)
    text = re.sub(r'>\s+<', '><', text)
    text = re.sub(r'\s+', ' ', text)
    text = re.sub(r'\s*(/?>)', r'\1', text)
    return text.strip() + '\n'


def js(text: str) -> str:
    lines = []
    in_comment = False
    for line in text.splitlines():
        stripped = line.strip()
        if in_comment:
            in_comment = not stripped.endswith('*/')
            continue
        if stripped.startswith('/*') and '*/' not in stripped[2:]:
            in_comment = True
            continue
        if stripped.startswith('/*') and stripped.endswith('*/') and stripped.count('*/') == 1:
            continue
        if not stripped or stripped.startswith('//'):
            continue
        lines.append(stripped)
    return '\n'.join(lines) + '\n'


def main(root: str) -> None:
    base = pathlib.Path(root)
    before = after = 0
    for path in base.rglob('*'):
        if path.suffix not in ('.css', '.js', '.svg') or path.name.endswith(('.min.css', '.min.js')) or 'node_modules' in path.parts:
            continue
        if path.name == 'style.css' and path.parent == base:
            continue  # Theme header; WordPress reads it, nothing loads it.
        source = path.read_text(encoding='utf-8')
        result = {'.css': css, '.svg': svg}.get(path.suffix, js)(source)
        before += len(source.encode())
        after += len(result.encode())
        path.write_text(result, encoding='utf-8')
    print(f'minified: {before} -> {after} bytes')


if __name__ == '__main__':
    main(sys.argv[1] if len(sys.argv) > 1 else '.')
