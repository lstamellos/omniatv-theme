#!/usr/bin/env python3
"""Write blocks/blocks-manifest.php: every block.json as one PHP array.

Usage: python3 tools/blocks_manifest.py <theme directory>

Run on the release copy only, so that the source tree has no generated file to
keep in step. WordPress 6.7+ then reads the block metadata from this array
instead of opening each block.json.
"""
import json
import pathlib
import sys


def php(value) -> str:
    if value is None:
        return 'null'
    if isinstance(value, bool):
        return 'true' if value else 'false'
    if isinstance(value, (int, float)):
        return repr(value)
    if isinstance(value, str):
        return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"
    if isinstance(value, list):
        return 'array(' + ','.join(php(v) for v in value) + ')'
    return 'array(' + ','.join(php(k) + '=>' + php(v) for k, v in value.items()) + ')'


root = pathlib.Path(sys.argv[1]) / 'blocks'
blocks = {f.parent.name: json.loads(f.read_text(encoding='utf-8')) for f in sorted(root.glob('*/block.json'))}
(root / 'blocks-manifest.php').write_text("<?php\ndefined( 'ABSPATH' ) || exit;\nreturn " + php(blocks) + ';\n', encoding='utf-8')
print(f'{len(blocks)} blocks in {root}/blocks-manifest.php')
