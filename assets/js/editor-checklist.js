/* Checks before publishing (inc/checklist.php). No build step. */
( function ( wp, config ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var editor = wp.editor || {};
	var SidePanel = editor.PluginDocumentSettingPanel;
	var PublishPanel = editor.PluginPrePublishPanel;
	var rules = ( config && config.rules ) || {};
	var LOCK = 'otv-checklist';
	var PUBLIC = [ 'publish', 'future', 'private' ];

	if ( ! SidePanel || ! PublishPanel ) {
		return;
	}

	/* Every rule that is on, as { level, ok, text }. */
	function check( select ) {
		var post = select( 'core/editor' );
		var imageId = post.getEditedPostAttribute( 'featured_media' );
		var image = imageId && ( rules.image_size || rules.caption ) ? select( 'core' ).getEntityRecord( 'postType', 'attachment', imageId, { context: 'view' } ) : null;
		var categories = post.getEditedPostAttribute( 'categories' ) || [];
		var list = [];

		function add( name, ok, text ) {
			list.push( { name: name, level: rules[ name ].level, ok: !! ok, text: text } );
		}

		if ( rules.title ) {
			var length = Array.from( ( post.getEditedPostAttribute( 'title' ) || '' ).trim() ).length;
			/* translators: 1: characters allowed, 2: characters now. */
			add( 'title', length <= rules.title.value, sprintf( __( 'Title up to %1$d characters (now %2$d)', 'omniatv-theme' ), rules.title.value, length ) );
		}
		if ( rules.image ) {
			add( 'image', imageId, __( 'Featured image', 'omniatv-theme' ) );
		}
		/* The two rules about the picture itself say nothing until there is one, and it has loaded. */
		if ( rules.image_size && image ) {
			var width = ( image.media_details && image.media_details.width ) || 0;
			/* translators: 1: pixels wanted, 2: pixels of the picture. */
			add( 'image_size', ! width || width >= rules.image_size.value, sprintf( __( 'Featured image at least %1$d pixels wide (now %2$d)', 'omniatv-theme' ), rules.image_size.value, width ) );
		}
		if ( rules.caption && image ) {
			var caption = ( image.caption && ( image.caption.raw || image.caption.rendered ) ) || '';
			add( 'caption', caption.replace( /<[^>]*>|&nbsp;/g, '' ).trim(), __( 'Caption on the featured image', 'omniatv-theme' ) );
		}
		if ( rules.categories ) {
			/* translators: %d: number of categories. */
			add( 'categories', categories.length >= rules.categories.value, sprintf( __( 'Categories: at least %d', 'omniatv-theme' ), rules.categories.value ) );
		}
		if ( rules.banned ) {
			var chosen = categories.filter( function ( id ) {
				return rules.banned.terms[ id ];
			} );
			var names = ( chosen.length ? chosen : Object.keys( rules.banned.terms ) ).map( function ( id ) {
				return rules.banned.terms[ id ];
			} ).join( ', ' );
			/* translators: %s: category names. */
			add( 'banned', ! chosen.length, sprintf( __( 'Not in: %s', 'omniatv-theme' ), names ) );
		}
		if ( rules.tags ) {
			/* translators: %d: number of tags. */
			add( 'tags', ( post.getEditedPostAttribute( 'tags' ) || [] ).length >= rules.tags.value, sprintf( __( 'Tags: at least %d', 'omniatv-theme' ), rules.tags.value ) );
		}
		return list;
	}

	function missing( list ) {
		return list.filter( function ( item ) {
			return ! item.ok && 'block' === item.level;
		} );
	}

	function List( props ) {
		return el(
			'ul',
			{ className: 'otv-checklist', style: { margin: 0 } },
			props.items.map( function ( item ) {
				var block = 'block' === item.level;
				var state = item.ok ? __( 'Done', 'omniatv-theme' ) : ( block ? __( 'Required', 'omniatv-theme' ) : __( 'Warning', 'omniatv-theme' ) );
				var color = item.ok ? '#008a20' : ( block ? '#cc1818' : '#996800' );
				return el(
					'li',
					{ key: item.name, style: { display: 'flex', gap: '8px' } },
					el( 'span', { 'aria-hidden': true, style: { color: color, fontWeight: 700, minWidth: '1em' } }, item.ok ? '✓' : ( block ? '✕' : '!' ) ),
					el( 'span', null, el( 'span', { className: 'screen-reader-text' }, state + ': ' ), item.text )
				);
			} )
		);
	}

	function Checklist() {
		var state = wp.data.useSelect( function ( select ) {
			var post = select( 'core/editor' );
			return {
				items: check( select ),
				status: post.getEditedPostAttribute( 'status' ),
				savedStatus: post.getCurrentPostAttribute( 'status' ),
				publishing: post.isPublishSidebarOpened(),
			};
		}, [] );
		var actions = wp.data.useDispatch( 'core/editor' );
		/*
		 * Lock only the pre-publish panel and the update of a published or
		 * scheduled article: a locked editor cannot save drafts either.
		 */
		var isPublic = PUBLIC.indexOf( state.savedStatus ) !== -1 && PUBLIC.indexOf( state.status ) !== -1;
		var locked = missing( state.items ).length > 0 && ( state.publishing || isPublic );

		wp.element.useEffect( function () {
			if ( ! locked ) {
				return;
			}
			actions.lockPostSaving( LOCK );
			return function () {
				actions.unlockPostSaving( LOCK );
			};
		}, [ locked ] );

		var title = __( 'Checks before publishing', 'omniatv-theme' );
		return el(
			wp.element.Fragment,
			null,
			el( SidePanel, { name: 'otv-checklist', title: title }, el( List, { items: state.items } ) ),
			el( PublishPanel, { title: title, initialOpen: true }, el( List, { items: state.items } ) )
		);
	}

	/* With the pre-publish panel switched off, "Publish" saves at once: stop it here. */
	wp.hooks.addFilter( 'editor.preSavePost', 'omniatv/checklist', function ( edits, options ) {
		var post = wp.data.select( 'core/editor' );
		var status = edits.status || post.getEditedPostAttribute( 'status' );
		if ( ( options && options.isAutosave ) || PUBLIC.indexOf( status ) === -1 ) {
			return edits;
		}
		var failed = missing( check( wp.data.select ) );
		if ( ! failed.length ) {
			return edits;
		}
		var message = __( 'Not published. Still needed:', 'omniatv-theme' ) + ' ' + failed.map( function ( item ) {
			return item.text;
		} ).join( ' · ' );
		wp.data.dispatch( 'core/notices' ).createErrorNotice( message, { id: LOCK } );
		/* Put the status back, or every later save would try to publish again. */
		var saved = post.getCurrentPostAttribute( 'status' );
		if ( PUBLIC.indexOf( saved ) === -1 ) {
			setTimeout( function () {
				wp.data.dispatch( 'core/editor' ).editPost( { status: 'auto-draft' === saved ? 'draft' : saved } );
			} );
		}
		throw new Error( message );
	} );

	wp.plugins.registerPlugin( 'otv-checklist', { render: Checklist } );
}( window.wp, window.otvChecks ) );
