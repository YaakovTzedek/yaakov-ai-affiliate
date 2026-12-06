/*
 * Yaakov AI Affiliate: sample lesson card.
 * - Plays the lesson only when the visitor presses play (the video file is not loaded before that).
 * - Tells tzedek.me, without cookies or personal data, when the card was at least half on screen
 *   (once per page view), when the video was played and when "המשך ללמוד" was clicked.
 * - Respects the plugin's one-browser kill switch (?tzp=off): the card is hidden there.
 */
(function () {
	'use strict';
	var cards = document.querySelectorAll( '.yaa-sl[data-yaa-sl]' );
	if ( ! cards.length ) {
		return;
	}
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

	Array.prototype.forEach.call( cards, function ( card ) {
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
	} );
})();
