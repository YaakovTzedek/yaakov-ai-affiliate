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

	/* 1.5.3: the site server could not reach tzedek.me (transport error). Ask from the visitor's browser. */
	function tzUrl( u ) {
		try {
			var x = new URL( String( u || '' ), window.location.href );
			var h = x.hostname.toLowerCase();
			return x.protocol === 'https:' && ( h === 'tzedek.me' || h.slice( -10 ) === '.tzedek.me' ) ? x.href : '';
		} catch ( e ) {
			return '';
		}
	}
	function clip( v, n ) {
		return String( v === undefined || v === null ? '' : v ).replace( /<[^>]*>/g, '' ).slice( 0, n );
	}
	function el( tag, cls, text ) {
		var e = document.createElement( tag );
		if ( cls ) { e.className = cls; }
		if ( text !== undefined ) { e.textContent = text; }
		return e;
	}
	function buildCard( d, aff, article ) {
		if ( ! d || ! d.ok || ! d.active || ! d.course || ! d.course.slug || ! d.lesson || ! d.lesson.title ) { return null; }
		var href = tzUrl( d.cta && d.cta.href );
		var video = tzUrl( d.lesson.video );
		if ( ! href || ! video ) { return null; }
		var poster = tzUrl( d.lesson.poster );
		var track = tzUrl( d.track );
		var title = clip( d.lesson.title, 160 );
		var minutes = parseInt( d.lesson.minutes, 10 ) || 0;
		var summary = clip( d.lesson.summary, 300 );
		var from = clip( d.text && d.text.from, 120 );
		var note = clip( d.text && d.text.note, 160 );
		var card = el( 'aside', 'yaa-sl' );
		card.setAttribute( 'dir', 'rtl' );
		card.setAttribute( 'data-yaa-sl', JSON.stringify( {
			t: track, aff: aff, c: String( d.course.slug ).toLowerCase().replace( /[^a-z0-9\-]/g, '' ),
			l: String( d.lesson.slug || '' ).toLowerCase().replace( /[^a-z0-9\-]/g, '' ), a: article
		} ) );
		card.setAttribute( 'aria-label', 'שיעור לדוגמה: ' + title );
		var head = el( 'div', 'yaa-sl-head' );
		head.appendChild( el( 'span', 'yaa-sl-eyebrow', clip( ( d.text && d.text.eyebrow ) || 'שיעור לדוגמה, בחינם', 60 ) ) );
		head.appendChild( el( 'p', 'yaa-sl-title', title ) );
		if ( from ) { head.appendChild( el( 'span', 'yaa-sl-from', from ) ); }
		card.appendChild( head );
		var media = el( 'div', 'yaa-sl-media' );
		if ( poster ) {
			var img = el( 'img', 'yaa-sl-poster' );
			img.src = poster; img.alt = ''; img.loading = 'lazy'; img.decoding = 'async'; img.width = 1280; img.height = 720;
			media.appendChild( img );
		}
		var btn = el( 'button', 'yaa-sl-play' );
		btn.type = 'button';
		btn.setAttribute( 'data-video', video );
		btn.setAttribute( 'aria-label', 'הפעלת השיעור: ' + title );
		var tri = el( 'span', '', '\u25B6' );
		tri.setAttribute( 'aria-hidden', 'true' );
		btn.appendChild( tri );
		media.appendChild( btn );
		if ( minutes > 0 ) { media.appendChild( el( 'span', 'yaa-sl-dur', minutes + ' דק׳' ) ); }
		card.appendChild( media );
		var foot = el( 'div', 'yaa-sl-foot' );
		if ( summary ) { foot.appendChild( el( 'p', 'yaa-sl-sum', summary ) ); }
		var cta = el( 'a', 'yaa-sl-cta', clip( ( d.cta && d.cta.label ) || 'המשך ללמוד', 40 ) + ' \u2190' );
		cta.href = href;
		cta.setAttribute( 'data-tz-aff', '1' );
		foot.appendChild( cta );
		var noteEl = el( 'span', 'yaa-sl-note', note + ( note ? ' · ' : '' ) );
		noteEl.appendChild( el( 'span', 'yaa-sl-disc', 'קישור שותפים' ) );
		foot.appendChild( noteEl );
		card.appendChild( foot );
		return card;
	}
	function placeCard( card, n ) {
		for ( var i = 0; i < HOSTS.length; i++ ) {
			var hosts = document.querySelectorAll( HOSTS[ i ] );
			for ( var h = 0; h < hosts.length; h++ ) {
				var p = nthParagraph( hosts[ h ], n );
				if ( ! p || ! p.parentNode ) { continue; }
				p.parentNode.insertBefore( card, p.nextSibling );
				return true;
			}
		}
		return false;
	}
	function loadRemote() {
		var box = document.getElementById( 'yaa-sl-remote' );
		if ( ! box || off || ! window.fetch || document.querySelector( '.yaa-sl[data-yaa-sl]' ) || document.getElementById( 'yaa-sl-fallback' ) ) {
			return;
		}
		var url = tzUrl( box.getAttribute( 'data-api' ) );
		if ( ! url || url.indexOf( 'https://tzedek.me/api/sample-lesson' ) !== 0 ) { return; }
		var n = parseInt( box.getAttribute( 'data-after' ), 10 );
		if ( ! n || n < 1 ) { n = 3; }
		var aff = box.getAttribute( 'data-aff' ) || '';
		var article = box.getAttribute( 'data-article' ) || '';
		window.fetch( url, { credentials: 'omit', mode: 'cors' } ).then( function ( r ) {
			return r.ok ? r.json() : null;
		} ).then( function ( d ) {
			if ( ! d || document.querySelector( '.yaa-sl[data-yaa-sl]' ) ) { return; }
			var card = buildCard( d, aff, article );
			if ( card && placeCard( card, n ) ) { initCard( card ); }
		} ).catch( function () {} );
	}

	Array.prototype.forEach.call( document.querySelectorAll( '.yaa-sl[data-yaa-sl]' ), initCard );
	placeFallback();
	loadRemote();
})();
