#!/usr/bin/env python3
"""Write the JSON translation files WordPress loads for the theme's scripts.

Usage: python3 tools/i18n_json.py   (after updating languages/*.po)

For each languages/<locale>.po, every string used in a .js file goes to
languages/omniatv-theme-<locale>-<md5 of the script path>.json, which
wp_set_script_translations() finds. Same output as "wp i18n make-json".
"""
import hashlib
import json
import pathlib
import re

DOMAIN = 'omniatv-theme'
ROOT = pathlib.Path(__file__).resolve().parent.parent


def unquote(s: str) -> str:
    return json.loads(s)


def entries(text: str):
    for block in text.split('\n\n'):
        refs, ctx, msgid, msgstr, cur = [], None, None, None, None
        for line in block.splitlines():
            if line.startswith('#:'):
                refs += line[2:].split()
            elif line.startswith('msgctxt '):
                ctx, cur = unquote(line[8:]), 'ctx'
            elif line.startswith('msgid '):
                msgid, cur = unquote(line[6:]), 'id'
            elif line.startswith('msgstr '):
                msgstr, cur = unquote(line[7:]), 'str'
            elif line.startswith('"') and cur:
                part = unquote(line)
                if cur == 'id':
                    msgid += part
                elif cur == 'str':
                    msgstr += part
                else:
                    ctx += part
        if msgid and msgstr:
            yield refs, ctx, msgid, msgstr


def main() -> None:
    for po in sorted((ROOT / 'languages').glob('*.po')):
        locale = po.stem
        text = po.read_text(encoding='utf-8')
        plural = re.search(r'Plural-Forms:\s*([^\\"]+)', text)
        per_file = {}
        for refs, ctx, msgid, msgstr in entries(text):
            for ref in refs:
                path = ref.rsplit(':', 1)[0]
                if path.endswith('.js'):
                    key = f'{ctx}\x04{msgid}' if ctx else msgid
                    per_file.setdefault(path, {})[key] = [msgstr]
        for path, strings in per_file.items():
            data = {
                'domain': 'messages',
                'locale_data': {'messages': {'': {'domain': 'messages', 'lang': locale, 'plural-forms': plural.group(1).strip() if plural else 'nplurals=2; plural=(n != 1);'}, **strings}},
            }
            name = f'{DOMAIN}-{locale}-{hashlib.md5(path.encode()).hexdigest()}.json'
            (ROOT / 'languages' / name).write_text(json.dumps(data, ensure_ascii=False, separators=(',', ':')) + '\n', encoding='utf-8')
            print(name, len(strings))


if __name__ == '__main__':
    main()
