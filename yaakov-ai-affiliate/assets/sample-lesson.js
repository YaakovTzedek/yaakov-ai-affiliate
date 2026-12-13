/*
 * Yaakov AI Affiliate: sample lesson card.
 * - Plays the lesson only when the visitor presses play (the video file is not loaded before that).
 * - Tells tzedek.me, without cookies or personal data, when the card was at least half on screen
 *   (once per page view), when the video was played and when "המשך ללמוד" was clicked.
 * - Respects the plugin's one-browser kill switch (?tzp=off): the card is hidden there.
 * - 1.5.1 fallback: when the server could not place the card (some page builders), it printed the card in
 *   <template id="yaa-sl-fallback">; if the page has no card yet, it is put after the article's Nth paragraph.
 */
(function () {
	'use strict';
	var off = false;
	try {
		off = window.localStorage.getItem( 'tzp:off' ) === '1' || /[?&]tzp=off\b/.test( window.location.search );
	} catch ( e ) {}

	function send( cfg, t ) {
		if ( ! cfg.t ) {
			return;
		}
		var body = JSON.stringify( { t: t, aff: cfg.aff, site: window.location.hostname, article: cfg.a || window.location.pathname, course: cfg.c, lesson: cfg.l } );
		try {
			if ( navigator.sendBeacon && navigator.sendBeacon( cfg.t, new Blob( [ body ], { type: 'text/plain' } ) ) ) {
				return;
			}
			if ( window.fetch ) {
				window.fetch( cfg.t, { method: 'POST', body: body, keepalive: true, mode: 'no-cors', headers: { 'content-type': 'text/plain' } } );
			}
		} catch ( e ) {}
	}

	function initCard( card ) {
		if ( off ) {
			card.style.display = 'none';
			return;
		}
		var cfg = {};
		try {
			cfg = JSON.parse( card.getAttribute( 'data-yaa-sl' ) ) || {};
		} catch ( e ) {}

		var btn = card.querySelector( '.yaa-sl-play' );
		if ( btn ) {
			btn.addEventListener( 'click', function () {
				var src = btn.getAttribute( 'data-video' );
				if ( ! src ) {
					return;
				}
				var v = document.createElement( 'video' );
				v.src = src;
				v.controls = true;
				v.autoplay = true;
				v.setAttribute( 'playsinline', '' );
				v.setAttribute( 'preload', 'auto' );
				var poster = card.querySelector( '.yaa-sl-poster' );
				if ( poster ) {
					v.poster = poster.currentSrc || poster.src;
				}
				var media = btn.parentNode;
				media.innerHTML = '';
				media.appendChild( v );
				var p = v.play && v.play();
				if ( p && p.catch ) {
					p.catch( function () {} );
				}
				send( cfg, 'play' );
			} );
		}

		var cta = card.querySelector( '.yaa-sl-cta' );
		if ( cta ) {
			cta.addEventListener( 'click', function () {
				send( cfg, 'click' );
			} );
		}

		if ( 'IntersectionObserver' in window ) {
			var seen = false;
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( e ) {
					if ( ! seen && e.intersectionRatio >= 0.5 ) {
						seen = true;
						send( cfg, 'imp' );
						io.disconnect();
					}
				} );
			}, { threshold: [ 0.5 ] } );
			io.observe( card );
		}
	}

	/* Where the article text lives, in the order builders and themes usually name it. */
	var HOSTS = [
		'[data-widget_type="theme-post-content.default"]',
		'.elementor-widget-theme-post-content',
		'.wp-block-post-content',
		'.entry-content',
		'.post-content',
		'.et_pb_post_content',
		'[itemprop="articleBody"]',
		'.single-post article',
		'article'
	];

	/** The Nth top-level paragraph of the article (not inside a quote, list, table, figure or another card). */
	function nthParagraph( host, n ) {
		var list = host.querySelectorAll( 'p' );
		var top = [];
		for ( var i = 0; i < list.length; i++ ) {
			var p = list[ i ];
			if ( ! ( p.textContent || '' ).replace( /\s+/g, '' ).length ) {
				continue;
			}
			if ( p.closest && p.closest( 'blockquote, ul, ol, table, figure, aside, nav, header, footer, form, .yaa-sl' ) ) {
				continue;
			}
			top.push( p );
		}
		/* like the server: a post with N paragraphs or fewer gets no card (it would sit at the very end) */
		return top.length > n ? top[ n - 1 ] : null;
	}

	function placeFallback() {
		var tpl = document.getElementById( 'yaa-sl-fallback' );
		if ( ! tpl || ! tpl.content || document.querySelector( '.yaa-sl[data-yaa-sl]' ) ) {
			return;
		}
		var n = parseInt( tpl.getAttribute( 'data-after' ), 10 );
		if ( ! n || n < 1 ) {
			n = 3;
		}
		for ( var i = 0; i < HOSTS.length; i++ ) {
			var hosts = document.querySelectorAll( HOSTS[ i ] );
			for ( var h = 0; h < hosts.length; h++ ) {
				var p = nthParagraph( hosts[ h ], n );
				var src = tpl.content.firstElementChild;
				if ( ! p || ! src || ! p.parentNode ) {
					continue;
				}
				var card = src.cloneNode( true );
				p.parentNode.insertBefore( card, p.nextSibling );
				initCard( card );
				return;
			}
		}
	}

	Array.prototype.forEach.call( document.querySelectorAll( '.yaa-sl[data-yaa-sl]' ), initCard );
	placeFallback();
})();
