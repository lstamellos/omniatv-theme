#!/usr/bin/env python3
"""Generate the theme's block templates, parts and loop patterns.

Cards and loops repeat across many templates; keeping them in one place
avoids drift. Run from the repository root:  python3 tools/build_templates.py
Generated files are committed; edit this script, not the outputs.
"""
import json
import pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent


def attrs(d):
    return (' ' + json.dumps(d, ensure_ascii=False, separators=(',', ':'))) if d else ''


def block(name, a=None, inner=None, html=None):
    """Self-closing dynamic block, or a block wrapping inner markup."""
    if inner is None:
        return f'<!-- wp:{name}{attrs(a)} /-->'
    open_tag, close_tag = html
    return f'<!-- wp:{name}{attrs(a)} -->\n{open_tag}' + inner + f'{close_tag}\n<!-- /wp:{name} -->'


def group(inner, cls='', tag='div', extra=None, style_attrs=''):
    a = {'tagName': tag} if tag != 'div' else {}
    if cls:
        a['className'] = cls
    a.update(extra or {})
    a.setdefault('layout', {'type': 'default'})
    classes = ['wp-block-group']
    if cls:
        classes.append(cls)
    if 'backgroundColor' in a:
        classes += [f"has-{a['backgroundColor']}-background-color", 'has-background']
    if 'textColor' in a:
        classes += [f"has-{a['textColor']}-color", 'has-text-color']
    # Classes the editor adds for custom colours; without them it flags the block as invalid.
    st = a.get('style', {})
    if st.get('border', {}).get('color') or 'borderColor' in a:
        classes.append('has-border-color')
    if 'borderColor' in a:
        classes.append(f"has-{a['borderColor']}-border-color")
    if st.get('color', {}).get('background') and 'has-background' not in classes:
        classes.append('has-background')
    if st.get('color', {}).get('text') and 'has-text-color' not in classes:
        classes.append('has-text-color')
    return block('group', a, '\n' + inner + '\n', (f'<{tag} class="{" ".join(classes)}"{style_attrs}>', f'</{tag}>'))


def heading(text, level=2, cls='', extra=None):
    a = {'level': level} if level != 2 else {}
    if cls:
        a['className'] = cls
    a.update(extra or {})
    c = ['wp-block-heading'] + ([cls] if cls else [])
    return block('heading', a, text, (f'<h{level} class="{" ".join(c)}">', f'</h{level}>'))


def badge_title(text, level=2, color=None):
    """Section title as a centered colored badge (Newspaper 'block template 4')."""
    extra = {'textAlign': 'center'}
    cls = 'is-style-badge'
    if color:
        extra['backgroundColor'] = color
    c = ['wp-block-heading', 'has-text-align-center', cls]
    if color:
        c += [f'has-{color}-background-color', 'has-background']
    a = {'textAlign': 'center', 'level': level, 'className': cls}
    if level == 2:
        a.pop('level')
    if color:
        a['backgroundColor'] = color
    return block('heading', a, text, (f'<h{level} class="{" ".join(c)}">', f'</h{level}>'))


# ---------------------------------------------------------------- cards

def card_stacked(category=True, ratio='20/13'):
    media = group(
        block('post-featured-image', {'isLink': True, 'aspectRatio': ratio, 'sizeSlug': 'medium_large'})
        + ('\n' + block('omniatv/post-category', {'overlay': True}) if category else ''),
        'otv-card__media')
    body = group(
        block('post-title', {'level': 3, 'isLink': True, 'className': 'otv-card__title'}) + '\n'
        + block('omniatv/post-meta', {'className': 'otv-card__meta'}),
        'otv-card__body')
    return group(media + '\n' + body, 'otv-card')


def card_row(show_category=False):
    media = group(
        block('post-featured-image', {'isLink': True, 'aspectRatio': '1', 'sizeSlug': 'thumbnail'}),
        'otv-card__media')
    body_inner = ''
    if show_category:
        body_inner += block('omniatv/post-category', {}) + '\n'
    body_inner += (block('post-title', {'level': 3, 'isLink': True, 'className': 'otv-card__title'}) + '\n'
                   + block('omniatv/post-meta', {'className': 'otv-card__meta', 'showAuthor': not show_category}))
    return group(media + '\n' + group(body_inner, 'otv-card__body'), 'otv-card otv-card--row')


def query(query_id, card, per_page=4, cols=4, style='cards', inherit=False, extra_query=None, cls='', pagination=False, no_results=None, tpl_cls=''):
    q = {'perPage': per_page, 'pages': 0, 'offset': 0, 'postType': 'post', 'order': 'desc',
         'orderBy': 'date', 'author': '', 'search': '', 'exclude': [], 'sticky': '', 'inherit': inherit}
    q.update(extra_query or {})
    a = {'queryId': query_id, 'query': q}
    if cls:
        a['className'] = cls
    tpl = block('post-template', {'className': f'is-style-{style} otv-cols-{cols}' + (f' {tpl_cls}' if tpl_cls else ''), 'layout': {'type': 'default'}},
                '\n' + card + '\n', ('', ''))
    inner = '\n' + tpl
    if pagination:
        inner += '\n' + block('query-pagination', {'layout': {'type': 'flex', 'justifyContent': 'left'}, 'className': 'otv-pagination'},
                              '\n' + block('query-pagination-previous', {'label': '‹'}) + '\n'
                              + block('query-pagination-numbers') + '\n'
                              + block('query-pagination-next', {'label': '›'}) + '\n', ('', ''))
    if no_results:
        inner += '\n' + block('query-no-results', None, '\n' + no_results + '\n', ('', ''))
    c = 'wp-block-query' + (f' {cls}' if cls else '')
    return block('query', a, inner + '\n', (f'<div class="{c}">', '</div>'))


def paragraph(text, cls=''):
    a = {'className': cls} if cls else {}
    c = f' class="{cls}"' if cls else ''
    return block('paragraph', a, text, (f'<p{c}>', '</p>'))


def part(slug, tag=None):
    a = {'slug': slug}
    if tag:
        a['tagName'] = tag
    return block('template-part', a)


def pattern(slug):
    return block('pattern', {'slug': slug})


def main(inner, cls='', bg='page'):
    return group(inner, ('otv-main ' + cls).strip(), tag='main',
                 extra={'backgroundColor': bg, 'layout': {'type': 'constrained'}})


def template(body, main_cls='', bg='page'):
    return '\n'.join([part('header'), main(body, main_cls, bg), part('footer')]) + '\n'


# ---------------------------------------------------------------- files

def write(rel, content):
    path = ROOT / rel
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content, encoding='utf-8')
    print('wrote', rel)


def php_pattern(slug, title, content, categories='omniatv', inserter='true', extra_headers=''):
    return (f"<?php\n/**\n * Title: {title}\n * Slug: {slug}\n * Categories: {categories}\n * Inserter: {inserter}\n"
            f"{extra_headers} */\n\ndefined( 'ABSPATH' ) || exit;\n?>\n{content}\n")


def t(s):
    """Translatable string inside a PHP pattern."""
    return f"<?php echo esc_html__( '{s}', 'omniatv-theme' ); ?>"


def build():
    archive_loop = query(1, card_stacked(), per_page=20, cols=4, inherit=True, pagination=True,
                         no_results=pattern('omniatv/no-results'))
    write('patterns/no-results.php', php_pattern('omniatv/no-results', 'Nothing found', paragraph(t('Nothing found.'), 'otv-no-results'), inserter='false'))

    # ---- index / archive / search
    write('templates/index.html', template(archive_loop, 'otv-main--archive', 'archive'))
    # The posts page: a plain 3-column list, as in classic news themes.
    write('templates/home.html', template(
        query(2, card_stacked(category=False, ratio='2'), per_page=20, cols=3, inherit=True, pagination=True,
              no_results=pattern('omniatv/no-results'), cls='otv-blog', tpl_cls='otv-posts--plain'),
        'otv-main--blog'))
    write('templates/archive.html', template(
        pattern('omniatv/archive-header') + '\n' + archive_loop, 'otv-main--archive', 'archive'))
    # Plugins may register their own `author` template (ActivityPub does);
    # a theme file of the same slug wins over it, so author pages stay archives.
    write('templates/author.html', template(
        pattern('omniatv/archive-header') + '\n' + archive_loop, 'otv-main--archive', 'archive'))
    write('templates/tag.html', template(
        pattern('omniatv/tag-header') + '\n' + archive_loop, 'otv-main--archive', 'archive'))
    write('templates/search.html', template(
        pattern('omniatv/search-header') + '\n' + archive_loop, 'otv-main--archive', 'archive'))
    write('templates/404.html', template(pattern('omniatv/not-found'), 'otv-main--404'))

    # ---- pages
    write('templates/page.html', template(
        block('post-title', {'level': 1, 'className': 'otv-page-title'}) + '\n'
        + block('post-content', {'layout': {'type': 'constrained'}, 'className': 'otv-content-box'}),
        'otv-main--page'))
    write('templates/page-wide.html', template(
        block('post-content', {'layout': {'type': 'constrained', 'contentSize': '1792px'}, 'align': 'full'}),
        'otv-main--wide'))

    # ---- single
    write('templates/single.html', template(pattern('omniatv/single'), 'otv-main--single'))

    write('patterns/single.php', php_pattern(
        'omniatv/single', 'Article', '\n'.join([
            part('post-before'),
            block('post-title', {'level': 1, 'className': 'otv-single-title'}),
            block('omniatv/subtitle', {'tagName': 'p'}),
            block('omniatv/featured-media', {'showCaption': True}),
            group('\n'.join([
                block('post-date', {'format': 'l, j F Y, H:i:s', 'className': 'otv-single-date'}),
                block('omniatv/byline'),
                block('omniatv/post-category', {'all': True, 'className': 'otv-single-cats'}),
                block('post-terms', {'term': 'post_tag', 'prefix': t('Topics:') + ' ', 'className': 'otv-single-tags'}),
                block('omniatv/post-source', {'className': 'otv-single-source'}),
            ]), 'otv-single-meta is-style-box'),
            block('omniatv/series-links'),
            block('omniatv/share', {'position': 'top', 'className': 'otv-share--boxed'}),
            block('omniatv/sidebar', {'sidebar': 'otv-article-before', 'style': {'spacing': {'margin': {'top': '20px'}}}}),
            block('post-content', {'layout': {'type': 'constrained', 'contentSize': '1192px'}, 'className': 'otv-content-box'}),
            block('omniatv/sidebar', {'sidebar': 'otv-article-after', 'style': {'spacing': {'margin': {'top': '20px'}}}}),
            block('omniatv/liveblog'),
            block('omniatv/share', {'position': 'bottom', 'className': 'otv-share--boxed'}),
            group(
                badge_title(t('Related'), 2) + '\n'
                + query(2, card_row(show_category=True), per_page=4, cols=2, style='rows',
                        extra_query={'otvRelated': 'tags'}),
                'otv-related'),
            part('post-after'),
            block('comments', {'className': 'otv-comments'}, '\n' + pattern('omniatv/comments') + '\n',
                  ('<div class="wp-block-comments otv-comments">', '</div>')),
            group(
                block('post-navigation-link', {'type': 'previous', 'showTitle': True, 'label': t('Previous article'), 'arrow': 'none'}) + '\n'
                + block('post-navigation-link', {'textAlign': 'right', 'showTitle': True, 'label': t('Next article'), 'arrow': 'none'}),
                'otv-postnav', extra={'layout': {'type': 'flex', 'justifyContent': 'space-between', 'flexWrap': 'nowrap'}}),
        ]), inserter='false'))

    write('patterns/comments.php', php_pattern('omniatv/comments', 'Comments', '\n'.join([
        badge_title(t('Discussion'), 2),
        block('comments-title', {'level': 3}),
        block('comment-template', None, '\n' + group(
            block('avatar', {'size': 40}) + '\n'
            + group(block('comment-author-name') + '\n' + block('comment-date') + '\n'
                    + block('comment-content') + '\n' + block('comment-reply-link'), 'otv-comment__body'),
            'otv-comment', extra={'layout': {'type': 'flex', 'flexWrap': 'nowrap', 'verticalAlignment': 'top'}}) + '\n', ('', '')),
        block('comments-pagination'),
        block('post-comments-form'),
    ]), inserter='false'))

    write('patterns/archive-header.php', php_pattern('omniatv/archive-header', 'Archive header', '\n'.join([
        block('query-title', {'type': 'archive', 'showPrefix': False, 'textAlign': 'center', 'className': 'is-style-badge otv-archive-title'}),
        block('term-description', {'textAlign': 'center', 'className': 'otv-archive-description'}),
        block('omniatv/series-links'),
        block('omniatv/term-children', {}),
    ]), inserter='false'))

    write('patterns/tag-header.php', php_pattern('omniatv/tag-header', 'Topic header', '\n'.join([
        block('query-title', {'type': 'archive', 'showPrefix': False, 'className': 'otv-topic-title'}),
        block('term-description', {'textAlign': 'center', 'className': 'otv-archive-description'}),
    ]), inserter='false'))

    wide_search = block('search', {'label': t('Search'), 'showLabel': False, 'buttonText': t('Search'), 'className': 'otv-search-wide'})

    write('patterns/search-header.php', php_pattern('omniatv/search-header', 'Search header', '\n'.join([
        block('query-title', {'type': 'search', 'className': 'otv-search-title'}),
        wide_search,
        paragraph(t('If you cannot find what you are looking for, try more specific or fewer keywords.'), 'otv-search-hint has-text-align-center'),
    ]), inserter='false'))

    write('patterns/not-found.php', php_pattern('omniatv/not-found', '404', group('\n'.join([
        part('not-found-aside'),
        group('\n'.join([
            paragraph(t('Sorry'), 'otv-404-sorry'),
            heading(t('404 - Not found'), 1, 'otv-404-title'),
            paragraph(t('It looks like you followed a link that no longer exists, or there is a typo in the address.'), 'otv-404-text'),
            paragraph(t('Try searching for what you were looking for:'), 'otv-404-text'),
            wide_search,
        ]), 'otv-404__main'),
    ]), 'otv-404', extra={'layout': {'type': 'flex', 'flexWrap': 'nowrap', 'verticalAlignment': 'top'}}), inserter='false'))

    # ---- parts
    write('parts/post-before.html', '')
    write('parts/post-after.html', '')
    write('parts/not-found-aside.html', '')
    write('parts/header.html', pattern('omniatv/header') + '\n')
    write('parts/footer.html', pattern('omniatv/footer') + '\n')

    social = block('social-links', {'className': 'otv-social', 'layout': {'type': 'flex', 'flexWrap': 'nowrap'}},
                   '\n' + block('social-link', {'url': '/feed/', 'service': 'feed'}) + '\n',
                   ('<ul class="wp-block-social-links otv-social">', '</ul>'))

    write('patterns/header.php', php_pattern('omniatv/header', 'Header', group('\n'.join([
        group('\n'.join([
            block('omniatv/menu', {'location': 'mobile', 'variant': 'offcanvas', 'className': 'otv-only-mobile'}),
            group(block('site-logo', {'width': 150, 'shouldSyncIcon': False, 'className': 'otv-logo'}) + '\n'
                  + block('site-tagline', {'className': 'otv-tagline'}),
                  'otv-brand', extra={'layout': {'type': 'flex', 'flexWrap': 'nowrap'}}),
            block('omniatv/menu', {'location': 'top', 'className': 'otv-only-desktop'}),
            block('search', {'label': t('Search'), 'showLabel': False, 'buttonText': t('Search'), 'buttonPosition': 'button-only',
                             'buttonUseIcon': True, 'isSearchFieldHidden': True, 'className': 'otv-header-search'}),
        ]), 'otv-header__top', extra={'backgroundColor': 'header', 'layout': {'type': 'flex', 'flexWrap': 'nowrap', 'justifyContent': 'space-between'}}),
        group('\n'.join([
            block('omniatv/account', {'className': 'otv-only-desktop'}),
            block('omniatv/menu', {'location': 'primary', 'className': 'otv-menu-main'}),
            social.replace('otv-social"', 'otv-social otv-only-desktop"').replace('"className":"otv-social"', '"className":"otv-social otv-only-desktop"'),
        ]), 'otv-header__main', extra={'backgroundColor': 'accent', 'layout': {'type': 'flex', 'flexWrap': 'nowrap', 'justifyContent': 'space-between'}}),
        block('omniatv/account', {'className': 'otv-only-mobile otv-account--mobile'}),
    ]), 'otv-header', tag='div'), inserter='false', categories='header'))

    write('patterns/footer.php', php_pattern('omniatv/footer', 'Footer', group('\n'.join([
        group('\n'.join([
            group('\n'.join([
                group(block('site-logo', {'width': 260, 'shouldSyncIcon': False, 'className': 'otv-logo'}) + '\n'
                      + block('site-tagline', {'className': 'otv-tagline'}),
                      'otv-brand', extra={'layout': {'type': 'flex', 'flexWrap': 'nowrap'}}),
                block('omniatv/menu', {'location': 'footer', 'variant': 'vertical', 'depth': 1}),
            ]), 'otv-footer__col'),
            group(block('omniatv/menu', {'location': 'footer-sections', 'variant': 'vertical'}), 'otv-footer__col'),
            group('\n'.join([
                social,
                block('search', {'label': t('Search'), 'showLabel': False, 'placeholder': t('search'), 'buttonText': t('Search'),
                                 'buttonUseIcon': True, 'className': 'otv-footer-search'}),
            ]), 'otv-footer__col'),
        ]), 'otv-footer__cols', extra={'layout': {'type': 'grid', 'columnCount': 3}}),
        group(paragraph('© <?php echo esc_html( wp_date( \'Y\' ) ); ?> <?php echo esc_html( get_bloginfo( \'name\' ) ); ?>', 'otv-footer__copy'),
              'otv-footer__bottom'),
        block('omniatv/color-scheme-toggle', {'floating': True}),
        block('omniatv/back-to-top'),
    ]), 'otv-footer', tag='footer', extra={'backgroundColor': 'footer'}), inserter='false', categories='footer'))

    # ---- inserter patterns for editors
    write('patterns/section-grid.php', php_pattern('omniatv/section-grid', 'Section: title + 4 cards', '\n'.join([
        badge_title(t('Latest'), 2, 'accent'),
        query(10, card_stacked(), per_page=4, cols=4),
    ]), categories='omniatv-sections'))
    write('patterns/section-featured.php', php_pattern('omniatv/section-featured', 'Section: framed, 1 large + 2 rows', '\n'.join([
        badge_title(t('Section'), 2, 'accent'),
        group(
            query(11, card_stacked(), per_page=1, cols=1) + '\n'
            + query(12, card_row(), per_page=2, cols=1, style='rows', extra_query={'offset': 1}),
            'is-style-frame', extra={'style': {'border': {'color': '#00a1b9', 'width': '1px'}, 'color': {'background': 'rgba(0,161,185,0.25)'}}},
            style_attrs=' style="border-color:#00a1b9;border-width:1px;background-color:rgba(0,161,185,0.25)"'),
    ]), categories='omniatv-sections'))
    write('patterns/section-list.php', php_pattern('omniatv/section-list', 'Section: list of rows', '\n'.join([
        badge_title(t('Section'), 2, 'red'),
        query(13, card_row(), per_page=4, cols=1, style='rows'),
    ]), categories='omniatv-sections'))


if __name__ == '__main__':
    build()
