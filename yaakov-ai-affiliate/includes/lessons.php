<?php
/**
 * 1.6.0 (1.1.2027): a page on this site for EVERY AI TV course and lesson (Yaakov: "כל העמודים הפנימיים").
 *
 * - Data: one catalog feed, https://tzedek.me/api/affiliate/lessons (every listed course with all its lessons:
 *   title, summary, what you learn, practice, checklist, minutes, poster, upload date and the URL the original
 *   lesson declares canonical). Fallback copies of the same JSON on GitHub and jsDelivr (refreshed daily by the
 *   plugin repo), so a host that cannot reach tzedek.me (CR-48: http_request_failed) still gets the catalog.
 * - Refreshed once a day by WP-Cron (and by the "רענון" button). Never fetched while a visitor waits.
 * - Stored as one small index option plus one option per course (autoload off), never as thousands of posts.
 * - Pages are virtual: rewrite rules under /<base>/ (default "ai-tv"): /ai-tv/, /ai-tv/<course>/, /ai-tv/<course>/<lesson>/,
 *   and their own sitemap /ai-tv-sitemap.xml (listed in robots.txt, and in the Yoast / Rank Math sitemap index).
 * - Every page has its own text built from that lesson's data, worded differently per site (phrase set chosen by the
 *   site's host), a schema.org VideoObject / LearningResource + BreadcrumbList (Course on course pages), and a normal
 *   follow link with ?aff=<code> to the original lesson. No nofollow / sponsored / ugc anywhere (Yaakov's rule).
 * - Off for hosts in the feed's excludeHosts list (aibox.co.il, 1.1.2027), when there is no affiliate code, or when the
 *   setting "lessons_enabled" is off.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'YAA_LS_FEED_URL', 'https://tzedek.me/api/affiliate/lessons' );
define( 'YAA_LS_FAKE_ID', -74201 );
define( 'YAA_LS_DEFAULT_EXCLUDE', 'aibox.co.il' );

/** Feed URLs in order: tzedek.me, then the mirrors. Filterable (and overridable in wp-config with YAA_LS_FEED_URLS, comma separated). */
function yaa_ls_feed_urls() {
	$urls = defined( 'YAA_LS_FEED_URLS' ) ? array_filter( array_map( 'trim', explode( ',', (string) YAA_LS_FEED_URLS ) ) ) : array(
		YAA_LS_FEED_URL,
		'https://raw.githubusercontent.com/YaakovTzedek/yaakov-ai-affiliate/feed/lessons.json',
		'https://cdn.jsdelivr.net/gh/YaakovTzedek/yaakov-ai-affiliate@feed/lessons.json',
	);
	return apply_filters( 'yaa_ls_feed_urls', $urls );
}

/* ---------------------------------------------------------------------------
 * Settings (merged into yaa_settings by yaa_sanitize_settings)
 * ------------------------------------------------------------------------- */
function yaa_ls_sanitize( $in, $d ) {
	$base = isset( $in['lessons_base'] ) ? sanitize_title( $in['lessons_base'] ) : ( isset( $d['lessons_base'] ) ? $d['lessons_base'] : 'ai-tv' );
	if ( '' === $base || in_array( $base, array( 'wp-admin', 'wp-content', 'wp-includes', 'feed', 'video-courses' ), true ) ) {
		$base = 'ai-tv';
	}
	return array(
		'lessons_enabled' => ! empty( $in['lessons_enabled'] ) ? 1 : 0,
		'lessons_base'    => substr( $base, 0, 40 ),
	);
}

/** This site's host without "www.". */
function yaa_ls_host() {
	$h = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	return preg_replace( '/^www\./', '', $h );
}

/** Hosts that must not get lesson pages: the feed's list, else the built-in default. */
function yaa_ls_excluded_hosts() {
	$idx = yaa_ls_index();
	$list = ( is_array( $idx ) && isset( $idx['exclude'] ) && is_array( $idx['exclude'] ) ) ? $idx['exclude'] : array( YAA_LS_DEFAULT_EXCLUDE );
	return array_map( function ( $h ) { return preg_replace( '/^www\./', '', strtolower( trim( (string) $h ) ) ); }, $list );
}

function yaa_ls_host_excluded() {
	return in_array( yaa_ls_host(), yaa_ls_excluded_hosts(), true );
}

/** Why the lesson pages are off ('' = they are on). */
function yaa_ls_off_reason( $s = null ) {
	$s = $s ? $s : yaa_get_settings();
	if ( defined( 'YAA_LESSONS_OFF' ) && YAA_LESSONS_OFF ) {
		return 'כבוי בהגדרות האתר (YAA_LESSONS_OFF).';
	}
	if ( yaa_ls_host_excluded() ) {
		return 'האתר הזה לא מקבל כרגע עמודי שיעורים.';
	}
	if ( empty( $s['lessons_enabled'] ) ) {
		return 'עמודי השיעורים כבויים בהגדרות.';
	}
	if ( '' === $s['code'] ) {
		return 'צריך קודם להזין קוד שותף.';
	}
	return '';
}

function yaa_ls_active() {
	return '' === yaa_ls_off_reason();
}

function yaa_ls_base() {
	$s = yaa_get_settings();
	return ( isset( $s['lessons_base'] ) && '' !== $s['lessons_base'] ) ? $s['lessons_base'] : 'ai-tv';
}

/* ---------------------------------------------------------------------------
 * Catalog: fetch, validate, store
 * ------------------------------------------------------------------------- */
function yaa_ls_index() {
	$i = get_option( 'yaa_ls_index', array() );
	return is_array( $i ) ? $i : array();
}

/** Courses and lessons in a parsed feed. */
function yaa_ls_parsed_counts( $parsed ) {
	$l = 0;
	foreach ( $parsed['courses'] as $c ) {
		$l += count( $c['lessons'] );
	}
	return array( count( $parsed['courses'] ), $l );
}

/** Courses and lessons in the stored catalog. */
function yaa_ls_stored_counts( $idx = null ) {
	$idx = null === $idx ? yaa_ls_index() : $idx;
	return array( ( ! empty( $idx['courses'] ) && is_array( $idx['courses'] ) ) ? count( $idx['courses'] ) : 0, isset( $idx['lessons'] ) ? (int) $idx['lessons'] : 0 );
}

/** True when $a (courses, lessons) has under 90% of $b's courses or lessons. */
function yaa_ls_much_smaller( $a, $b ) {
	return ( $a[0] * 10 < $b[0] * 9 ) || ( $a[1] * 10 < $b[1] * 9 );
}

/**
 * 1.6.2: a feed with under 90% of the stored courses or lessons is not stored (2.1.2027: tzedek.me briefly served
 * 40 of 158 courses and a site dropped the rest of its pages). The next source (the GitHub mirror) is tried instead.
 * The admin's "refresh now" button stores it anyway (a real, large removal of courses).
 */
function yaa_ls_shrunk( $parsed, $idx = null ) {
	$old = yaa_ls_stored_counts( $idx );
	return $old[0] > 0 && yaa_ls_much_smaller( yaa_ls_parsed_counts( $parsed ), $old );
}

function yaa_ls_course( $slug ) {
	if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{0,80}$/', (string) $slug ) ) {
		return null;
	}
	$idx = yaa_ls_index();
	if ( empty( $idx['courses'][ $slug ] ) ) {
		return null;
	}
	$c = get_option( 'yaa_ls_c_' . $slug, null );
	return is_array( $c ) ? $c : null;
}

/** Plain, single-line text with no en/em dashes. */
function yaa_ls_txt( $s, $max = 600 ) {
	$s = wp_strip_all_tags( (string) $s );
	$s = str_replace( array( "\u{2013}", "\u{2014}" ), ',', $s );
	$s = trim( preg_replace( '/\s+/u', ' ', $s ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
}

function yaa_ls_list( $a, $max, $len = 200 ) {
	$out = array();
	if ( ! is_array( $a ) ) {
		return $out;
	}
	foreach ( $a as $x ) {
		$t = yaa_ls_txt( $x, $len );
		if ( '' !== $t ) {
			$out[] = $t;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

function yaa_ls_https( $u, $hosts = '#^https://([a-z0-9-]+\.)*(tzedek\.me)/#i' ) {
	$u = trim( (string) $u );
	return ( '' !== $u && preg_match( $hosts, $u ) ) ? esc_url_raw( $u ) : '';
}

/**
 * Validate the feed JSON. Returns array( 'built' => str, 'exclude' => [], 'courses' => [ slug => course ] ) or null.
 * Pure (no DB): tests call it directly.
 */
function yaa_ls_parse( $body ) {
	$d = is_string( $body ) ? json_decode( $body, true ) : null;
	if ( ! is_array( $d ) || empty( $d['courses'] ) || ! is_array( $d['courses'] ) ) {
		return null;
	}
	$courses = array();
	$total   = 0;
	foreach ( $d['courses'] as $c ) {
		if ( ! is_array( $c ) || empty( $c['slug'] ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{0,80}$/', (string) $c['slug'] ) || isset( $courses[ $c['slug'] ] ) ) {
			continue;
		}
		$lessons = array();
		$seen    = array();
		foreach ( ( isset( $c['lessons'] ) && is_array( $c['lessons'] ) ) ? $c['lessons'] : array() as $l ) {
			$ls = is_array( $l ) && isset( $l['slug'] ) ? (string) $l['slug'] : '';
			if ( '' === $ls || strlen( $ls ) > 200 || preg_match( '#[/\\\\?\#<>"\s]#', $ls ) || isset( $seen[ $ls ] ) ) {
				continue;
			}
			$url = yaa_ls_https( isset( $l['url'] ) ? $l['url'] : '', '#^https://tzedek\.me/#i' );
			$ttl = yaa_ls_txt( isset( $l['title'] ) ? $l['title'] : '', 200 );
			if ( '' === $url || '' === $ttl ) {
				continue;
			}
			$seen[ $ls ] = 1;
			$date = ( isset( $l['uploadDate'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}(T[0-9:]+([+-]\d{2}:\d{2}|Z))?$/', (string) $l['uploadDate'] ) ) ? (string) $l['uploadDate'] : '';
			$lessons[] = array(
				'slug'      => $ls,
				'n'         => count( $lessons ) + 1,
				'title'     => $ttl,
				'summary'   => yaa_ls_txt( isset( $l['summary'] ) ? $l['summary'] : '', 500 ),
				'learn'     => yaa_ls_list( isset( $l['learn'] ) ? $l['learn'] : array(), 12 ),
				'practice'  => yaa_ls_list( isset( $l['practice'] ) ? $l['practice'] : array(), 3, 700 ),
				'checklist' => yaa_ls_list( isset( $l['checklist'] ) ? $l['checklist'] : array(), 8 ),
				'minutes'   => max( 0, min( 600, (int) ( isset( $l['minutes'] ) ? $l['minutes'] : 0 ) ) ),
				'free'      => ! empty( $l['free'] ),
				'video'     => ! empty( $l['video'] ),
				'poster'    => yaa_ls_https( isset( $l['poster'] ) ? $l['poster'] : '' ),
				'date'      => $date,
				'url'       => $url,
				'tv'        => yaa_ls_https( isset( $l['tvUrl'] ) ? $l['tvUrl'] : '', '#^https://tv\.tzedek\.me/#i' ),
			);
		}
		if ( ! $lessons ) {
			continue;
		}
		$total += count( $lessons );
		$courses[ $c['slug'] ] = array(
			'slug'        => $c['slug'],
			'kind'        => ( isset( $c['kind'] ) && 'video' === $c['kind'] ) ? 'video' : 'interactive',
			'title'       => yaa_ls_txt( isset( $c['title'] ) ? $c['title'] : $c['slug'], 200 ),
			'tool'        => yaa_ls_txt( isset( $c['tool'] ) ? $c['tool'] : '', 60 ),
			'description' => yaa_ls_txt( isset( $c['description'] ) ? $c['description'] : '', 900 ),
			'cover'       => yaa_ls_https( isset( $c['cover'] ) ? $c['cover'] : '' ),
			'minutes'     => (int) ( isset( $c['minutes'] ) ? $c['minutes'] : 0 ),
			'tv'          => yaa_ls_https( isset( $c['tvUrl'] ) ? $c['tvUrl'] : '', '#^https://tv\.tzedek\.me/#i' ),
			'site'        => yaa_ls_https( isset( $c['siteUrl'] ) ? $c['siteUrl'] : '', '#^https://tzedek\.me/#i' ),
			'lessons'     => $lessons,
		);
	}
	if ( count( $courses ) < 3 || $total < 30 ) { // sanity: a broken feed must not look like "no lessons".
		return null;
	}
	$exclude = array();
	if ( isset( $d['excludeHosts'] ) && is_array( $d['excludeHosts'] ) ) {
		foreach ( $d['excludeHosts'] as $h ) {
			$h = strtolower( trim( (string) $h ) );
			if ( preg_match( '/^[a-z0-9.-]{3,100}$/', $h ) ) {
				$exclude[] = $h;
			}
		}
	} else {
		$exclude[] = YAA_LS_DEFAULT_EXCLUDE;
	}
	return array(
		'built'   => isset( $d['builtAt'] ) ? substr( (string) $d['builtAt'], 0, 40 ) : '',
		'exclude' => $exclude,
		'courses' => $courses,
	);
}

/** One GET with a browser-like agent and a long timeout. Returns body string or WP_Error. */
function yaa_ls_get( $url ) {
	$args = array(
		'timeout'     => 45,
		'redirection' => 5,
		'user-agent'  => 'Mozilla/5.0 (compatible; YaakovAIAffiliate/' . YAA_VERSION . '; +' . home_url( '/' ) . ')',
		'headers'     => array( 'Accept' => 'application/json' ),
	);
	$r = wp_remote_get( $url, $args );
	if ( is_wp_error( $r ) ) { // one more try over HTTP/1.0 (some hosts' cURL breaks on HTTP/2 or keep-alive)
		$args['httpversion'] = '1.0';
		$r = wp_remote_get( $url, $args );
	}
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) {
		return new WP_Error( 'yaa_http', 'HTTP ' . $code );
	}
	return (string) wp_remote_retrieve_body( $r );
}

/** Fetch the catalog (first URL that gives a valid feed) and store it. Returns a status array. */
function yaa_ls_refresh( $force = false ) {
	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	$errors = array();
	$parsed = null;
	$source = '';
	$old    = yaa_ls_index();
	foreach ( yaa_ls_feed_urls() as $u ) {
		$body = yaa_ls_get( $u );
		if ( is_wp_error( $body ) ) {
			$errors[] = wp_parse_url( $u, PHP_URL_HOST ) . ': ' . $body->get_error_message();
			continue;
		}
		$parsed = yaa_ls_parse( $body );
		unset( $body );
		if ( $parsed && ! $force && yaa_ls_shrunk( $parsed, $old ) ) {
			$n        = yaa_ls_parsed_counts( $parsed );
			$errors[] = wp_parse_url( $u, PHP_URL_HOST ) . ': ' . sprintf( 'feed much smaller than the saved list (%d courses, %d lessons), not stored', $n[0], $n[1] );
			$parsed   = null;
			continue;
		}
		if ( $parsed ) {
			$source = (string) wp_parse_url( $u, PHP_URL_HOST );
			break;
		}
		$errors[] = wp_parse_url( $u, PHP_URL_HOST ) . ': invalid feed';
	}
	if ( ! $parsed ) {
		$state = array( 'time' => time(), 'ok' => false, 'message' => 'לא הצלחתי להביא את רשימת השיעורים. נשארה הרשימה הקודמת.', 'errors' => array_slice( $errors, 0, 5 ) );
		update_option( 'yaa_ls_state', $state, false );
		return $state;
	}
	return yaa_ls_store( $parsed, $source, $errors );
}

/** Save a validated catalog (from the feed or from the bundled copy). */
function yaa_ls_store( $parsed, $source, $errors = array() ) {
	$old = yaa_ls_index();
	$seen  = ( isset( $old['seen'] ) && is_array( $old['seen'] ) ) ? $old['seen'] : array();
	$today = gmdate( 'Y-m-d' );
	$meta  = array();
	$count = 0;
	foreach ( $parsed['courses'] as $slug => $c ) {
		if ( empty( $seen[ $slug ] ) ) {
			$seen[ $slug ] = $today;
		}
		update_option( 'yaa_ls_c_' . $slug, $c, false );
		$meta[ $slug ] = array( 'title' => $c['title'], 'kind' => $c['kind'], 'tool' => $c['tool'], 'count' => count( $c['lessons'] ), 'minutes' => $c['minutes'], 'cover' => $c['cover'] );
		$count += count( $c['lessons'] );
	}
	// Courses that left the catalogue: their option goes, their pages answer 404 from now on.
	if ( ! empty( $old['courses'] ) && is_array( $old['courses'] ) ) {
		foreach ( array_keys( $old['courses'] ) as $slug ) {
			if ( ! isset( $meta[ $slug ] ) ) {
				delete_option( 'yaa_ls_c_' . $slug );
			}
		}
	}
	update_option( 'yaa_ls_index', array(
		'built'   => $parsed['built'],
		'fetched' => time(),
		'source'  => $source,
		'exclude' => $parsed['exclude'],
		'courses' => $meta,
		'seen'    => array_intersect_key( $seen, $meta ),
		'lessons' => $count,
	), false );
	$state = array(
		'time'    => time(),
		'ok'      => true,
		'message' => sprintf( '%d קורסים ו-%d שיעורים (מקור: %s).', count( $meta ), $count, $source ),
		'errors'  => array_slice( $errors, 0, 5 ),
	);
	update_option( 'yaa_ls_state', $state, false );
	return $state;
}

function yaa_ls_cron() {
	if ( defined( 'YAA_LESSONS_OFF' ) && YAA_LESSONS_OFF ) {
		return;
	}
	yaa_ls_recheck_bundled();
	yaa_ls_refresh(); // also on excluded sites: the feed's list is how a site gets switched on later.
	yaa_ls_maybe_flush();
}
add_action( YAA_CRON_HOOK, 'yaa_ls_cron', 20 );
add_action( 'yaa_ls_first', 'yaa_ls_cron' );

/** After an update (and on activation): first catalog within a minute, not during a visitor's request. */
function yaa_ls_maybe_schedule_first() {
	if ( get_option( 'yaa_ls_version' ) === YAA_VERSION ) {
		return;
	}
	update_option( 'yaa_ls_version', YAA_VERSION, false );
	// 1.6.2: after an update, compare the stored catalog with the bundled copy and fetch again (in the background).
	update_option( 'yaa_ls_recheck', 1, false );
	delete_transient( 'yaa_ls_bg_lock' );
	if ( ! wp_next_scheduled( 'yaa_ls_first' ) ) {
		wp_schedule_single_event( time() + 20, 'yaa_ls_first' );
	}
}
add_action( 'init', 'yaa_ls_maybe_schedule_first', 21 );

/**
 * 1.6.1: sites that updated to 1.6.0 still answered 404 on /ai-tv/: the catalog was never stored
 * (the first fetch waited for WP-Cron, which some hosts never run) and the rewrite rules were not
 * in the saved rules. Now:
 * - the plugin zip carries a copy of the catalog (includes/lessons-bundled.json.gz), so the pages work
 *   right after the update, with no outbound request;
 * - a missing catalog or a catalog older than a day is fetched in the background after the response
 *   (shutdown), never while a visitor waits, and at most once an hour;
 * - the /ai-tv/ URLs are recognised from the request path too, so they work even when the saved
 *   rewrite rules do not have them yet.
 */
function yaa_ls_bundled_file() {
	return YAA_DIR . 'includes/lessons-bundled.json.gz';
}

/**
 * Store the bundled catalog when nothing is stored yet, or (with $if_bigger) when the stored one is much smaller
 * than the bundled copy (a site that stored a partial feed before 1.6.2). Returns true when it stored it.
 */
function yaa_ls_seed_bundled( $if_bigger = false ) {
	$idx = yaa_ls_index();
	if ( ! empty( $idx['courses'] ) && ! $if_bigger ) {
		return false;
	}
	$f = yaa_ls_bundled_file();
	if ( ! is_readable( $f ) || ! function_exists( 'gzdecode' ) ) {
		return false;
	}
	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	$raw  = file_get_contents( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	$body = ( false !== $raw ) ? @gzdecode( $raw ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	unset( $raw );
	$parsed = is_string( $body ) ? yaa_ls_parse( $body ) : null;
	unset( $body );
	if ( ! $parsed ) {
		return false;
	}
	if ( ! empty( $idx['courses'] ) && ! yaa_ls_much_smaller( yaa_ls_stored_counts( $idx ), yaa_ls_parsed_counts( $parsed ) ) ) {
		return false;
	}
	yaa_ls_store( $parsed, 'bundled' );
	return true;
}

/** Once after an update: restore the bundled copy if the stored catalog is much smaller, and fetch again. */
function yaa_ls_recheck_bundled() {
	if ( ! get_option( 'yaa_ls_recheck' ) ) {
		return false;
	}
	delete_option( 'yaa_ls_recheck' );
	$seeded = yaa_ls_seed_bundled( true );
	$idx    = yaa_ls_index();
	if ( ! empty( $idx ) ) {
		$idx['fetched'] = 0; // fetch again now, not a day later
		update_option( 'yaa_ls_index', $idx, false );
	}
	return $seeded;
}

/** Catalog missing, or older than a day. */
function yaa_ls_needs_fetch() {
	$idx = yaa_ls_index();
	return empty( $idx['courses'] ) || empty( $idx['fetched'] ) || ( time() - (int) $idx['fetched'] ) > DAY_IN_SECONDS;
}

function yaa_ls_bg_refresh() {
	if ( defined( 'YAA_LESSONS_OFF' ) && YAA_LESSONS_OFF ) {
		return;
	}
	if ( get_transient( 'yaa_ls_bg_lock' ) ) {
		return;
	}
	set_transient( 'yaa_ls_bg_lock', 1, HOUR_IN_SECONDS );
	yaa_ls_seed_bundled();
	yaa_ls_recheck_bundled();
	if ( yaa_ls_needs_fetch() ) {
		yaa_ls_refresh();
	}
	yaa_ls_maybe_flush();
}

/** After the response is sent: seed from the bundled copy, then refresh from the feed if stale. */
function yaa_ls_after_response() {
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	} elseif ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	}
	if ( function_exists( 'ignore_user_abort' ) ) {
		ignore_user_abort( true );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	yaa_ls_bg_refresh();
}

add_action( 'wp_loaded', function () {
	if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$idx  = yaa_ls_index();
	$none = empty( $idx['courses'] );
	if ( $none && ! ( defined( 'YAA_LESSONS_OFF' ) && YAA_LESSONS_OFF ) ) {
		yaa_ls_seed_bundled(); // local file only, once.
		$idx  = yaa_ls_index();
		$none = empty( $idx['courses'] );
	}
	if ( ( $none || yaa_ls_needs_fetch() || get_option( 'yaa_ls_recheck' ) ) && ! get_transient( 'yaa_ls_bg_lock' ) ) {
		add_action( 'shutdown', 'yaa_ls_after_response', 99 );
	}
}, 5 );

/** Path of the current request relative to the site home, no leading/trailing slash. */
function yaa_ls_request_path() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return null;
	}
	$path = (string) wp_parse_url( (string) wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$path = '/' . ltrim( rawurldecode( $path ), '/' );
	if ( '' !== trim( $home, '/' ) && 0 === strpos( $path, '/' . trim( $home, '/' ) . '/' ) ) {
		$path = substr( $path, strlen( '/' . trim( $home, '/' ) ) );
	} elseif ( '' !== trim( $home, '/' ) && $path === '/' . trim( $home, '/' ) ) {
		$path = '/';
	}
	return trim( $path, '/' );
}

/** Match a path against the lesson URLs. Returns query vars or null. */
function yaa_ls_match_path( $path ) {
	if ( null === $path ) {
		return null;
	}
	$b = preg_quote( yaa_ls_base(), '#' );
	if ( preg_match( '#^' . $b . '-sitemap\.xml$#', $path ) ) {
		return array( 'yaa_ls' => 'sitemap' );
	}
	if ( preg_match( '#^' . $b . '$#', $path ) ) {
		return array( 'yaa_ls' => 'index' );
	}
	if ( preg_match( '#^' . $b . '/([a-z0-9][a-z0-9-]*)/?$#', $path, $m ) ) {
		return array( 'yaa_ls' => 'course', 'yaa_ls_c' => $m[1] );
	}
	if ( preg_match( '#^' . $b . '/([a-z0-9][a-z0-9-]*)/([^/]+)/?$#', $path, $m ) ) {
		return array( 'yaa_ls' => 'lesson', 'yaa_ls_c' => $m[1], 'yaa_ls_l' => $m[2] );
	}
	return null;
}

/** Is there a published page, post or attachment whose path is exactly $path? */
function yaa_ls_real_content_at( $path ) {
	if ( null === $path || '' === $path ) {
		return false;
	}
	foreach ( array( 'page', 'post', 'attachment' ) as $type ) {
		$found = get_page_by_path( $path, OBJECT, $type );
		if ( $found && 'attachment' !== $type && 'publish' === $found->post_status ) {
			return true;
		}
		if ( $found && 'attachment' === $type && 'inherit' === $found->post_status ) {
			return true;
		}
	}
	return false;
}

/** Saved rewrite rules contain our rules. */
function yaa_ls_rules_saved() {
	$rules = get_option( 'rewrite_rules' );
	if ( ! is_array( $rules ) ) {
		return false;
	}
	foreach ( $rules as $q ) {
		if ( is_string( $q ) && false !== strpos( $q, 'yaa_ls=' ) ) {
			return true;
		}
	}
	return false;
}

add_filter( 'request', function ( $qv ) {
	if ( ! is_array( $qv ) || ! empty( $qv['yaa_ls'] ) || ! yaa_ls_active() ) {
		return $qv;
	}
	$m = yaa_ls_match_path( yaa_ls_request_path() );
	if ( ! $m ) {
		return $qv;
	}
	// Without our rules WordPress reads /ai-tv/ as a post name and /ai-tv/<x>/ as an attachment.
	// Only a published page or post that really lives at this address wins.
	if ( yaa_ls_real_content_at( yaa_ls_request_path() ) ) {
		return $qv;
	}
	return $m;
}, 20 );


/** 1.6.1: one HTML comment with the lesson-pages state, so a 404 can be diagnosed from outside. */
add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	$reason = yaa_ls_off_reason();
	$idx    = yaa_ls_index();
	$state  = get_option( 'yaa_ls_state', array() );
	$bits   = array(
		'' === $reason ? 'on' : 'off',
		'courses=' . count( isset( $idx['courses'] ) && is_array( $idx['courses'] ) ? $idx['courses'] : array() ),
		'src=' . ( isset( $idx['source'] ) ? $idx['source'] : '-' ),
		'rules=' . ( yaa_ls_rules_saved() ? 'saved' : 'missing' ),
		'fetch=' . ( is_array( $state ) && isset( $state['ok'] ) ? ( $state['ok'] ? 'ok' : 'failed' ) : 'none' ),
	);
	echo "
<!-- yaa-ls: " . esc_html( implode( ' ', $bits ) ) . " -->
";
}, 2 );

/* ---------------------------------------------------------------------------
 * Rewrite rules
 * ------------------------------------------------------------------------- */
function yaa_ls_rules_sig() {
	return yaa_ls_active() ? 'on:' . yaa_ls_base() . ':2' : 'off';
}

function yaa_ls_add_rules() {
	if ( ! yaa_ls_active() ) {
		return;
	}
	$b = preg_quote( yaa_ls_base(), '#' );
	add_rewrite_rule( '^' . $b . '-sitemap\.xml$', 'index.php?yaa_ls=sitemap', 'top' );
	add_rewrite_rule( '^' . $b . '/?$', 'index.php?yaa_ls=index', 'top' );
	add_rewrite_rule( '^' . $b . '/([a-z0-9][a-z0-9-]*)/?$', 'index.php?yaa_ls=course&yaa_ls_c=$matches[1]', 'top' );
	add_rewrite_rule( '^' . $b . '/([a-z0-9][a-z0-9-]*)/([^/]+)/?$', 'index.php?yaa_ls=lesson&yaa_ls_c=$matches[1]&yaa_ls_l=$matches[2]', 'top' );
}
add_action( 'init', 'yaa_ls_add_rules', 9 );

/** Flush once when the rules change (on/off, base). Soft flush: no .htaccess write. */
function yaa_ls_maybe_flush() {
	$sig = yaa_ls_rules_sig();
	if ( get_option( 'yaa_ls_rules' ) !== $sig || ( yaa_ls_active() && did_action( 'wp_loaded' ) && ! yaa_ls_rules_saved() ) ) {
		if ( did_action( 'init' ) || doing_action( 'init' ) ) {
			yaa_ls_add_rules();
			flush_rewrite_rules( false );
			update_option( 'yaa_ls_rules', $sig, false );
		}
	}
}
add_action( 'init', 'yaa_ls_maybe_flush', 99 );

add_filter( 'query_vars', function ( $v ) {
	$v[] = 'yaa_ls';
	$v[] = 'yaa_ls_c';
	$v[] = 'yaa_ls_l';
	return $v;
} );

/* ---------------------------------------------------------------------------
 * URLs and wording
 * ------------------------------------------------------------------------- */
function yaa_ls_url( $course = '', $lesson = '' ) {
	$p = '/' . yaa_ls_base() . '/';
	if ( '' !== $course ) {
		$p .= $course . '/';
		if ( '' !== $lesson ) {
			$p .= rawurlencode( $lesson ) . '/';
		}
	}
	return home_url( $p );
}

/** Original URL + ?aff=<code> (follow link). */
function yaa_ls_aff( $url ) {
	$s = yaa_get_settings();
	return '' === $url ? '' : add_query_arg( 'aff', rawurlencode( $s['code'] ), $url );
}

/** Stable phrase choice per site and per page: different sites word the same lesson differently. */
function yaa_ls_pick( $key, $options ) {
	$n = count( $options );
	$i = ( crc32( yaa_ls_host() . '|' . $key ) % $n + $n ) % $n;
	return $options[ $i ];
}

function yaa_ls_fill( $tpl, $vars ) {
	foreach ( $vars as $k => $v ) {
		$tpl = str_replace( '{' . $k . '}', (string) $v, $tpl );
	}
	return $tpl;
}

function yaa_ls_words() {
	return array(
		'sub'      => array( 'שיעור {n} מתוך {total} בקורס {tool} של AI TV{min}', 'שיעור {n} בקורס {tool}{min}, מתוך {total} שיעורים', 'מתוך הקורס {tool} ב-AI TV: שיעור {n} מתוך {total}{min}', 'קורס {tool}, שיעור {n} מתוך {total}{min}' ),
		'about'    => array( 'על מה השיעור', 'השיעור בקצרה', 'מה מחכה לכם בשיעור', 'במה עוסק השיעור' ),
		'learn'    => array( 'מה לומדים בשיעור', 'הנושאים בשיעור', 'מה נראה בשיעור', 'מה עוברים בשיעור, לפי הסדר' ),
		'practice' => array( 'תרגול אחרי הצפייה', 'עכשיו תורכם', 'תרגיל קצר לעסק שלכם', 'מה לתרגל אחרי השיעור' ),
		'check'    => array( 'רשימת בדיקה', 'לפני שממשיכים, בודקים', "צ'קליסט קצר", 'מה לוודא בסוף' ),
		'who_c'    => array(
			'הקורס מתאים למי שרוצה ללמוד {tool} בעברית, צעד אחרי צעד, גם בלי רקע טכני.',
			'מתאים לבעלי עסקים, עובדים ומשווקים שרוצים לעבוד עם {tool} בעצמם, בקצב שלהם.',
			'אם אתם רוצים להבין את {tool} ולהשתמש בו בעבודה, כאן מתחילים.',
			'הקורס נבנה לאנשים שרוצים תוצאה מעשית עם {tool}, בלי להסתבך במונחים.',
		),
		'who'      => array(
			'השיעור מתאים למי שרוצה ללמוד {tool} בעברית, צעד אחרי צעד, גם בלי רקע טכני.',
			'מתאים לבעלי עסקים, עובדים ומשווקים שרוצים לעבוד עם {tool} בעצמם, בעברית ובקצב שלהם.',
			'אם אתם רוצים להבין את {tool} ולהשתמש בו בעבודה, זה שיעור טוב להתחיל ממנו או להמשיך איתו.',
			'נבנה לאנשים שרוצים תוצאה מעשית עם {tool}, בלי להסתבך במונחים.',
		),
		'free'     => array( 'השיעור פתוח לצפייה בחינם.', 'אפשר לצפות בשיעור הזה בחינם.', 'זה אחד השיעורים החינמיים בקורס.', 'השיעור הזה פתוח לכולם, בלי תשלום.' ),
		'paid'     => array( 'השיעור זמין במלואו במנוי AI TV ובקורס המלא.', 'הצפייה המלאה בשיעור פתוחה למנויי AI TV ולמי שרכש את הקורס.', 'את השיעור המלא רואים ב-AI TV או בקורס עצמו.', 'השיעור המלא זמין ב-AI TV ובקורס של יעקב צדק.' ),
		'cta'      => array( 'לצפייה בשיעור ב-AI TV', 'לשיעור המלא אצל יעקב צדק', 'צפו בשיעור באתר המקורי', 'לשיעור באתר של AI TV' ),
		'source'   => array( 'השיעור המקורי: {link}, בקורס של יעקב צדק ב-AI TV.', 'מקור השיעור: {link} ב-AI TV של יעקב צדק.', 'הדף הזה מסכם את השיעור {link}. השיעור עצמו נמצא ב-AI TV.', 'את השיעור {link} מלמד יעקב צדק ב-AI TV.' ),
		'course'   => array( 'על הקורס', 'הקורס שהשיעור שייך אליו', 'עוד על הקורס {tool}', 'הקורס המלא' ),
		'lessons'  => array( 'כל השיעורים בקורס', 'רשימת השיעורים', 'השיעורים בקורס, לפי הסדר', 'מה יש בקורס' ),
		'cta_c'    => array( 'לעמוד הקורס המלא', 'לכל פרטי הקורס', 'לקורס המלא באתר של יעקב צדק', 'לעמוד הקורס והרשמה' ),
		'buy'      => array( 'לעמוד הקורס והרכישה', 'לרכישת הקורס', 'פרטים ומחיר של הקורס', 'לקורס באתר של יעקב צדק' ),
		'author'   => array(
			'את הקורס בנה ומלמד {yaakov}, מומחה AI שמלמד בעברית על מסכים אמיתיים, צעד אחרי צעד, ועבד עם מעל 200 ארגונים בהטמעת AI.',
			'{yaakov}, מומחה AI ומרצה, בנה את הקורס. השיעורים מצולמים על מסכים אמיתיים ובעברית פשוטה.',
			'מאחורי הקורס עומד {yaakov}, מומחה AI שמלווה עסקים וארגונים בהטמעת AI מאז 2021.',
			'המרצה הוא {yaakov}, מומחה AI שהרצה וליווה מעל 200 ארגונים. הכול מוסבר בעברית, על הכלי עצמו.',
		),
	);
}

function yaa_ls_w( $k, $key, $vars = array() ) {
	$w = yaa_ls_words();
	return yaa_ls_fill( yaa_ls_pick( $k . '|' . $key, $w[ $k ] ), $vars );
}

function yaa_ls_yaakov() {
	return '<a href="https://tzedek.me/about">יעקב צדק</a>';
}

/* ---------------------------------------------------------------------------
 * The current page (resolved once per request)
 * ------------------------------------------------------------------------- */
function yaa_ls_current() {
	static $page = false;
	if ( false !== $page ) {
		return $page;
	}
	if ( ! did_action( 'parse_query' ) ) { // too early: the request is not parsed yet (never cache that).
		return null;
	}
	$page = null;
	$type = get_query_var( 'yaa_ls' );
	if ( ! $type || ! yaa_ls_active() ) {
		return $page;
	}
	if ( 'index' === $type ) {
		$idx = yaa_ls_index();
		if ( ! empty( $idx['courses'] ) ) {
			$page = array( 'type' => 'index', 'index' => $idx );
		}
		return $page;
	}
	$c = yaa_ls_course( get_query_var( 'yaa_ls_c' ) );
	if ( ! $c ) {
		return $page;
	}
	if ( 'course' === $type ) {
		$page = array( 'type' => 'course', 'course' => $c );
		return $page;
	}
	if ( 'lesson' === $type ) {
		$want = rawurldecode( (string) get_query_var( 'yaa_ls_l' ) );
		foreach ( $c['lessons'] as $i => $l ) {
			if ( $l['slug'] === $want ) {
				$page = array( 'type' => 'lesson', 'course' => $c, 'lesson' => $l, 'i' => $i );
				break;
			}
		}
	}
	return $page;
}

function yaa_ls_page_url( $p ) {
	if ( 'index' === $p['type'] ) {
		return yaa_ls_url();
	}
	if ( 'course' === $p['type'] ) {
		return yaa_ls_url( $p['course']['slug'] );
	}
	return yaa_ls_url( $p['course']['slug'], $p['lesson']['slug'] );
}

function yaa_ls_course_name( $c ) {
	return preg_replace( '/^קורס\s+/u', '', $c['title'] );
}

function yaa_ls_page_title( $p ) {
	if ( 'index' === $p['type'] ) {
		return 'כל הקורסים והשיעורים של AI TV | ' . YAA_AUTHOR_TAG;
	}
	$tool = '' !== $p['course']['tool'] ? $p['course']['tool'] : yaa_ls_course_name( $p['course'] );
	if ( 'course' === $p['type'] ) {
		return 'קורס ' . yaa_ls_course_name( $p['course'] ) . ' | ' . YAA_AUTHOR_TAG;
	}
	return $p['lesson']['title'] . ' | שיעור ' . $p['lesson']['n'] . ' בקורס ' . $tool;
}

function yaa_ls_clip( $s, $n = 158 ) {
	$s = yaa_ls_txt( $s, 2000 );
	if ( ( function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s ) ) <= $n ) {
		return $s;
	}
	$cut = function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n - 1 ) : substr( $s, 0, $n - 1 );
	$sp  = strrpos( $cut, ' ' );
	return rtrim( false !== $sp ? substr( $cut, 0, $sp ) : $cut, ' ,.:;' ) . '…';
}

function yaa_ls_page_desc( $p ) {
	if ( 'index' === $p['type'] ) {
		return 'כל הקורסים והשיעורים של AI TV, מרכז הלמידה של מומחה AI יעקב צדק: קורסי וידאו וקורסים אינטראקטיביים בעברית, עם תקציר לכל שיעור.';
	}
	if ( 'course' === $p['type'] ) {
		$c = $p['course'];
		return yaa_ls_clip( ( '' !== $c['description'] ? $c['description'] . ' ' : '' ) . count( $c['lessons'] ) . ' שיעורים.' );
	}
	$l = $p['lesson'];
	$s = '' !== $l['summary'] ? $l['summary'] : ( $l['learn'] ? implode( ', ', array_slice( $l['learn'], 0, 4 ) ) . '.' : $l['title'] );
	return yaa_ls_clip( $s );
}

/* ---------------------------------------------------------------------------
 * HTML
 * ------------------------------------------------------------------------- */
function yaa_ls_wrap( $html ) {
	return '<div class="yaa-ls" dir="rtl" style="max-width:860px;margin:0 auto;direction:rtl;text-align:right;line-height:1.7">' . $html . '</div>';
}

function yaa_ls_crumbs_html( $items ) {
	$out = array();
	foreach ( $items as $it ) {
		$out[] = $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : '<span>' . esc_html( $it[0] ) . '</span>';
	}
	return '<nav class="yaa-ls-crumbs" aria-label="breadcrumbs" style="font-size:14px;margin:0 0 12px">' . implode( ' › ', $out ) . '</nav>';
}

function yaa_ls_crumbs( $p ) {
	$items = array( array( 'דף הבית', home_url( '/' ) ), array( 'AI TV', 'index' === $p['type'] ? '' : yaa_ls_url() ) );
	if ( 'index' !== $p['type'] ) {
		$items[] = array( yaa_ls_course_name( $p['course'] ), 'course' === $p['type'] ? '' : yaa_ls_url( $p['course']['slug'] ) );
	}
	if ( 'lesson' === $p['type'] ) {
		$items[] = array( $p['lesson']['title'], '' );
	}
	return $items;
}

function yaa_ls_button( $url, $text, $primary = true ) {
	$style = $primary
		? 'display:inline-block;margin:6px 0 6px 10px;padding:12px 22px;border-radius:10px;background:#1d4ed8;color:#fff;font-weight:700;text-decoration:none'
		: 'display:inline-block;margin:6px 0 6px 10px;padding:11px 20px;border-radius:10px;border:2px solid #1d4ed8;color:#1d4ed8;font-weight:700;text-decoration:none';
	return '<a class="yaa-ls-btn" href="' . esc_url( $url ) . '" style="' . $style . '">' . esc_html( $text ) . '</a>';
}

function yaa_ls_lesson_html( $p ) {
	$c     = $p['course'];
	$l     = $p['lesson'];
	$i     = $p['i'];
	$key   = $c['slug'] . '/' . $l['slug'];
	$tool  = '' !== $c['tool'] ? $c['tool'] : yaa_ls_course_name( $c );
	$total = count( $c['lessons'] );
	$min   = $l['minutes'] > 0 ? ', ' . $l['minutes'] . ' דקות' : '';
	$orig  = yaa_ls_aff( $l['url'] );
	$h     = yaa_ls_crumbs_html( yaa_ls_crumbs( $p ) );
	$h    .= '<p class="yaa-ls-sub" style="color:#475569;margin:0 0 14px">' . esc_html( yaa_ls_w( 'sub', $key, array( 'n' => $l['n'], 'total' => $total, 'tool' => $tool, 'min' => $min ) ) ) . '</p>';
	$img   = '' !== $l['poster'] ? $l['poster'] : $c['cover'];
	if ( '' !== $img ) {
		$h .= '<p><a href="' . esc_url( $orig ) . '"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $l['title'] ) . '" width="1280" height="720" loading="lazy" style="width:100%;height:auto;border-radius:12px"></a></p>';
	}
	if ( '' !== $l['summary'] ) {
		$h .= '<h2>' . esc_html( yaa_ls_w( 'about', $key ) ) . '</h2><p>' . esc_html( $l['summary'] ) . '</p>';
	}
	$h .= '<p>' . esc_html( yaa_ls_w( 'who', $key, array( 'tool' => $tool ) ) ) . ' ' . esc_html( yaa_ls_w( $l['free'] ? 'free' : 'paid', $key ) ) . '</p>';
	$h .= '<p>' . yaa_ls_button( $orig, yaa_ls_w( 'cta', $key ) ) . '</p>';
	if ( $l['learn'] ) {
		$h .= '<h2>' . esc_html( yaa_ls_w( 'learn', $key ) ) . '</h2><ul>';
		foreach ( $l['learn'] as $x ) {
			$h .= '<li>' . esc_html( $x ) . '</li>';
		}
		$h .= '</ul>';
	}
	if ( $l['practice'] ) {
		$h .= '<h2>' . esc_html( yaa_ls_w( 'practice', $key ) ) . '</h2>';
		foreach ( $l['practice'] as $x ) {
			$h .= '<p>' . esc_html( $x ) . '</p>';
		}
	}
	if ( $l['checklist'] ) {
		$h .= '<h3>' . esc_html( yaa_ls_w( 'check', $key ) ) . '</h3><ul>';
		foreach ( $l['checklist'] as $x ) {
			$h .= '<li>' . esc_html( $x ) . '</li>';
		}
		$h .= '</ul>';
	}
	$link = '<a href="' . esc_url( $orig ) . '">' . esc_html( $l['title'] ) . '</a>';
	$h   .= '<p>' . yaa_ls_fill( esc_html( yaa_ls_w( 'source', $key ) ), array( 'link' => $link ) ) . '</p>';
	$h   .= '<h2>' . esc_html( yaa_ls_w( 'course', $key, array( 'tool' => $tool ) ) ) . '</h2>';
	$h   .= '<p>' . esc_html( sprintf( 'זה שיעור %d מתוך %d בקורס %s.', $l['n'], $total, yaa_ls_course_name( $c ) ) );
	if ( '' !== $c['description'] ) {
		$h .= ' ' . esc_html( yaa_ls_clip( $c['description'], 320 ) );
	}
	$h .= '</p><p><a href="' . esc_url( yaa_ls_url( $c['slug'] ) ) . '">' . esc_html( 'כל השיעורים בקורס ' . yaa_ls_course_name( $c ) ) . '</a></p>';
	$prev = $i > 0 ? $c['lessons'][ $i - 1 ] : null;
	$next = $i + 1 < $total ? $c['lessons'][ $i + 1 ] : null;
	if ( $prev || $next ) {
		$h .= '<p class="yaa-ls-nav">';
		if ( $prev ) {
			$h .= '‹ השיעור הקודם: <a href="' . esc_url( yaa_ls_url( $c['slug'], $prev['slug'] ) ) . '">' . esc_html( $prev['title'] ) . '</a>';
		}
		if ( $prev && $next ) {
			$h .= '<br>';
		}
		if ( $next ) {
			$h .= 'השיעור הבא: <a href="' . esc_url( yaa_ls_url( $c['slug'], $next['slug'] ) ) . '">' . esc_html( $next['title'] ) . '</a> ›';
		}
		$h .= '</p>';
	}
	$h .= '<p style="color:#475569">' . yaa_ls_fill( esc_html( yaa_ls_w( 'author', $key ) ), array( 'yaakov' => yaa_ls_yaakov() ) ) . '</p>';
	return yaa_ls_wrap( $h );
}

function yaa_ls_course_html( $p ) {
	$c    = $p['course'];
	$key  = $c['slug'];
	$tool = '' !== $c['tool'] ? $c['tool'] : yaa_ls_course_name( $c );
	$h    = yaa_ls_crumbs_html( yaa_ls_crumbs( $p ) );
	$hours = $c['minutes'] >= 60 ? sprintf( 'video' === $c['kind'] ? ', כ-%s שעות צפייה' : ', כ-%s שעות למידה', number_format_i18n( round( $c['minutes'] / 60, 1 ), ( $c['minutes'] % 60 ) ? 1 : 0 ) ) : ( $c['minutes'] > 0 ? ', ' . $c['minutes'] . ' דקות' : '' );
	$h   .= '<p class="yaa-ls-sub" style="color:#475569">' . esc_html( ( 'video' === $c['kind'] ? 'קורס וידאו' : 'קורס אינטראקטיבי' ) . ' ב-AI TV: ' . count( $c['lessons'] ) . ' שיעורים' . $hours ) . '</p>';
	if ( '' !== $c['cover'] ) {
		$h .= '<p><a href="' . esc_url( yaa_ls_aff( '' !== $c['site'] ? $c['site'] : $c['tv'] ) ) . '"><img src="' . esc_url( $c['cover'] ) . '" alt="' . esc_attr( $c['title'] ) . '" width="1280" height="720" loading="lazy" style="width:100%;height:auto;border-radius:12px"></a></p>';
	}
	if ( '' !== $c['description'] ) {
		$h .= '<p>' . esc_html( $c['description'] ) . '</p>';
	}
	$h .= '<p>' . esc_html( yaa_ls_w( 'who_c', $key, array( 'tool' => $tool ) ) ) . '</p><p>';
	// The course's main page is tzedek.me/course/<slug> (decided 1.1.2027); lessons still link to their own lesson page.
	$main = '' !== $c['site'] ? $c['site'] : $c['tv'];
	if ( '' !== $main ) {
		$h .= yaa_ls_button( yaa_ls_aff( $main ), yaa_ls_w( 'cta_c', $key ) );
	}
	$h .= '</p><h2>' . esc_html( yaa_ls_w( 'lessons', $key ) ) . '</h2><ol>';
	foreach ( $c['lessons'] as $l ) {
		$h .= '<li><a href="' . esc_url( yaa_ls_url( $c['slug'], $l['slug'] ) ) . '">' . esc_html( $l['title'] ) . '</a>' . ( $l['minutes'] > 0 ? esc_html( ' (' . $l['minutes'] . ' דק׳)' ) : '' ) . ( $l['free'] ? ' <small>' . esc_html( 'חינם' ) . '</small>' : '' ) . '</li>';
	}
	$h .= '</ol>';
	$h .= '<p style="color:#475569">' . yaa_ls_fill( esc_html( yaa_ls_w( 'author', $key ) ), array( 'yaakov' => yaa_ls_yaakov() ) ) . '</p>';
	return yaa_ls_wrap( $h );
}

function yaa_ls_index_html( $p ) {
	$idx = $p['index'];
	$h   = yaa_ls_crumbs_html( yaa_ls_crumbs( $p ) );
	$h  .= '<p>' . esc_html( sprintf( 'כאן תמצאו את כל %d הקורסים ואת כל %d השיעורים של AI TV, מרכז הלמידה של מומחה AI יעקב צדק. לכל שיעור יש עמוד עם תקציר, מה לומדים בו וקישור לשיעור המקורי.', count( $idx['courses'] ), (int) $idx['lessons'] ) ) . '</p>';
	foreach ( array( 'video' => 'קורסי וידאו', 'interactive' => 'קורסים אינטראקטיביים' ) as $kind => $label ) {
		$rows = '';
		foreach ( $idx['courses'] as $slug => $m ) {
			if ( $m['kind'] === $kind ) {
				$rows .= '<li><a href="' . esc_url( yaa_ls_url( $slug ) ) . '">' . esc_html( yaa_ls_course_name( $m ) ) . '</a> ' . esc_html( '(' . $m['count'] . ' שיעורים)' ) . '</li>';
			}
		}
		if ( '' !== $rows ) {
			$h .= '<h2>' . esc_html( $label ) . '</h2><ul>' . $rows . '</ul>';
		}
	}
	$h .= '<p>' . yaa_ls_button( yaa_ls_aff( 'https://tv.tzedek.me/' ), 'ל-AI TV' ) . '</p>';
	return yaa_ls_wrap( $h );
}

function yaa_ls_html( $p ) {
	if ( 'lesson' === $p['type'] ) {
		return yaa_ls_lesson_html( $p );
	}
	if ( 'course' === $p['type'] ) {
		return yaa_ls_course_html( $p );
	}
	return yaa_ls_index_html( $p );
}

/** H1 of the page (the theme prints the post title). */
function yaa_ls_h1( $p ) {
	if ( 'index' === $p['type'] ) {
		return 'כל הקורסים והשיעורים של AI TV';
	}
	if ( 'course' === $p['type'] ) {
		return 'קורס ' . yaa_ls_course_name( $p['course'] );
	}
	return $p['lesson']['title'];
}

/* ---------------------------------------------------------------------------
 * JSON-LD
 * ------------------------------------------------------------------------- */
function yaa_ls_iso_duration( $m ) {
	$m = (int) $m;
	return $m > 0 ? 'PT' . ( $m >= 60 ? floor( $m / 60 ) . 'H' : '' ) . ( $m % 60 ? ( $m % 60 ) . 'M' : '' ) : '';
}

function yaa_ls_schema( $p ) {
	$self   = yaa_ls_page_url( $p );
	$person = array( '@type' => 'Person', '@id' => 'https://tzedek.me/#person', 'name' => 'יעקב צדק', 'url' => 'https://tzedek.me/about' );
	$org    = array( '@type' => 'Organization', '@id' => 'https://tzedek.me/#organization', 'name' => 'AI TV, יעקב צדק', 'url' => 'https://tzedek.me' );
	$crumbs = array();
	foreach ( yaa_ls_crumbs( $p ) as $n => $it ) {
		$crumbs[] = array( '@type' => 'ListItem', 'position' => $n + 1, 'name' => $it[0], 'item' => $it[1] ? $it[1] : $self );
	}
	$graph = array(
		array( '@type' => 'WebPage', '@id' => $self . '#webpage', 'url' => $self, 'name' => yaa_ls_page_title( $p ), 'description' => yaa_ls_page_desc( $p ), 'inLanguage' => 'he', 'breadcrumb' => array( '@id' => $self . '#breadcrumb' ) ),
		array( '@type' => 'BreadcrumbList', '@id' => $self . '#breadcrumb', 'itemListElement' => $crumbs ),
	);
	if ( 'course' === $p['type'] || 'lesson' === $p['type'] ) {
		$c      = $p['course'];
		$course = array(
			'@type'       => 'Course',
			'@id'         => yaa_ls_url( $c['slug'] ) . '#course',
			'name'        => 'קורס ' . yaa_ls_course_name( $c ),
			'description' => yaa_ls_clip( '' !== $c['description'] ? $c['description'] : $c['title'], 480 ),
			'url'         => '' !== $c['site'] ? $c['site'] : $c['tv'],
			'inLanguage'  => 'he',
			'provider'    => $org,
			'author'      => $person,
		);
		if ( '' !== $c['cover'] ) {
			$course['image'] = $c['cover'];
		}
		if ( 'course' === $p['type'] ) {
			$course['numberOfLessons'] = count( $c['lessons'] );
			$course['hasCourseInstance'] = array( '@type' => 'CourseInstance', 'courseMode' => 'online', 'inLanguage' => 'he', 'courseWorkload' => yaa_ls_iso_duration( $c['minutes'] ) ? yaa_ls_iso_duration( $c['minutes'] ) : 'PT1H' );
			$graph[0]['mainEntity'] = array( '@id' => $course['@id'] );
			$graph[] = $course;
		} else {
			$l     = $p['lesson'];
			$thumb = '' !== $l['poster'] ? $l['poster'] : $c['cover'];
			$idx   = yaa_ls_index();
			$date  = '' !== $l['date'] ? $l['date'] : ( isset( $idx['seen'][ $c['slug'] ] ) ? $idx['seen'][ $c['slug'] ] : gmdate( 'Y-m-d' ) );
			$desc  = yaa_ls_clip( yaa_ls_page_desc( $p ), 480 );
			if ( $l['video'] && '' !== $thumb ) {
				$node = array(
					'@type'               => 'VideoObject',
					'@id'                 => $self . '#video',
					'name'                => $l['title'],
					'description'         => $desc,
					'thumbnailUrl'        => array( $thumb ),
					'uploadDate'          => $date,
					'inLanguage'          => 'he',
					'isAccessibleForFree' => (bool) $l['free'],
					'url'                 => $l['url'],
					'author'              => $person,
					'publisher'           => $org,
					'isPartOf'            => array( '@type' => 'Course', '@id' => $course['@id'], 'name' => $course['name'], 'url' => $course['url'] ),
				);
				if ( yaa_ls_iso_duration( $l['minutes'] ) ) {
					$node['duration'] = yaa_ls_iso_duration( $l['minutes'] );
				}
				if ( $l['learn'] ) {
					$node['keywords'] = implode( ', ', array_slice( $l['learn'], 0, 8 ) );
				}
			} else {
				$node = array(
					'@type'               => 'LearningResource',
					'@id'                 => $self . '#lesson',
					'name'                => $l['title'],
					'description'         => $desc,
					'learningResourceType' => 'lesson',
					'inLanguage'          => 'he',
					'isAccessibleForFree' => (bool) $l['free'],
					'url'                 => $l['url'],
					'author'              => $person,
					'isPartOf'            => array( '@type' => 'Course', '@id' => $course['@id'], 'name' => $course['name'], 'url' => $course['url'] ),
				);
				if ( '' !== $thumb ) {
					$node['image'] = $thumb;
				}
				if ( yaa_ls_iso_duration( $l['minutes'] ) ) {
					$node['timeRequired'] = yaa_ls_iso_duration( $l['minutes'] );
				}
				if ( $l['learn'] ) {
					$node['teaches'] = array_slice( $l['learn'], 0, 8 );
				}
			}
			$graph[0]['mainEntity'] = array( '@id' => $node['@id'] );
			$graph[] = $node;
		}
	} else {
		$items = array();
		$n     = 0;
		foreach ( $p['index']['courses'] as $slug => $m ) {
			$items[] = array( '@type' => 'ListItem', 'position' => ++$n, 'url' => yaa_ls_url( $slug ), 'name' => yaa_ls_course_name( $m ) );
		}
		$graph[] = array( '@type' => 'ItemList', '@id' => $self . '#list', 'itemListElement' => $items );
	}
	return array( '@context' => 'https://schema.org', '@graph' => $graph );
}

/* ---------------------------------------------------------------------------
 * The virtual page inside the theme
 * ------------------------------------------------------------------------- */
function yaa_ls_fake_post( $p ) {
	static $post = null;
	if ( $post ) {
		return $post;
	}
	$now  = current_time( 'mysql' );
	$post = new WP_Post( (object) array(
		'ID'             => YAA_LS_FAKE_ID,
		'post_author'    => 0,
		'post_date'      => $now,
		'post_date_gmt'  => current_time( 'mysql', 1 ),
		'post_modified'  => $now,
		'post_modified_gmt' => current_time( 'mysql', 1 ),
		'post_title'     => yaa_ls_h1( $p ),
		'post_content'   => yaa_ls_html( $p ),
		'post_excerpt'   => yaa_ls_page_desc( $p ),
		'post_status'    => 'publish',
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
		'post_name'      => 'yaa-ai-tv',
		'post_parent'    => 0,
		'post_type'      => 'page',
		'menu_order'     => 0,
		'comment_count'  => 0,
		'filter'         => 'raw',
	) );
	wp_cache_set( YAA_LS_FAKE_ID, $post, 'posts' );
	return $post;
}

/** Main query on one of our URLs: a singular page (or a 404 when the course / lesson is unknown). */
add_action( 'parse_query', function ( $q ) {
	if ( ! $q->is_main_query() || ! $q->get( 'yaa_ls' ) || 'sitemap' === $q->get( 'yaa_ls' ) ) {
		return;
	}
	$q->is_home     = false;
	$q->is_archive  = false;
	$q->is_page     = true;
	$q->is_singular = true;
	$q->is_404      = false;
} );

add_filter( 'posts_pre_query', function ( $posts, $q ) {
	if ( ! $q->is_main_query() || ! $q->get( 'yaa_ls' ) || 'sitemap' === $q->get( 'yaa_ls' ) ) {
		return $posts;
	}
	$p = yaa_ls_current();
	if ( ! $p ) {
		$q->set_404();
		return array();
	}
	$post                  = yaa_ls_fake_post( $p );
	$q->found_posts        = 1;
	$q->max_num_pages      = 1;
	$q->queried_object     = $post;
	$q->queried_object_id  = YAA_LS_FAKE_ID;
	return array( $post );
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( get_query_var( 'yaa_ls' ) && 'sitemap' !== get_query_var( 'yaa_ls' ) && ! yaa_ls_current() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

function yaa_ls_is_ours( $id = null ) {
	if ( null === $id ) {
		return (bool) yaa_ls_current() && ! is_admin();
	}
	return (int) $id === YAA_LS_FAKE_ID;
}

add_filter( 'page_link', function ( $link, $id ) {
	return ( yaa_ls_is_ours( $id ) && ( $p = yaa_ls_current() ) ) ? yaa_ls_page_url( $p ) : $link;
}, 10, 2 );
add_filter( 'get_canonical_url', function ( $url, $post ) {
	return ( $post && yaa_ls_is_ours( $post->ID ) && ( $p = yaa_ls_current() ) ) ? yaa_ls_page_url( $p ) : $url;
}, 10, 2 );
add_filter( 'get_edit_post_link', function ( $link, $id ) {
	return yaa_ls_is_ours( $id ) ? '' : $link;
}, 10, 2 );
add_filter( 'get_shortlink', function ( $link, $id ) {
	return yaa_ls_is_ours( $id ) || ( 0 === (int) $id && yaa_ls_is_ours() ) ? '' : $link;
}, 10, 2 );
add_filter( 'body_class', function ( $c ) {
	if ( yaa_ls_is_ours() ) {
		$c[] = 'yaa-ai-tv-page';
	}
	return $c;
} );

/* Titles, descriptions, canonical: core + Yoast + Rank Math + AIOSEO. */
function yaa_ls_title_filter( $t ) {
	$p = yaa_ls_is_ours() ? yaa_ls_current() : null;
	return $p ? yaa_ls_page_title( $p ) : $t;
}
function yaa_ls_desc_filter( $d ) {
	$p = yaa_ls_is_ours() ? yaa_ls_current() : null;
	return $p ? yaa_ls_page_desc( $p ) : $d;
}
function yaa_ls_canon_filter( $u ) {
	$p = yaa_ls_is_ours() ? yaa_ls_current() : null;
	return $p ? yaa_ls_page_url( $p ) : $u;
}
add_filter( 'pre_get_document_title', function ( $t ) {
	return yaa_ls_is_ours() ? yaa_ls_title_filter( $t ) : $t;
}, 99 );
foreach ( array( 'wpseo_title', 'wpseo_opengraph_title', 'wpseo_twitter_title', 'rank_math/frontend/title', 'rank_math/opengraph/facebook/og_title', 'aioseo_title' ) as $f ) {
	add_filter( $f, 'yaa_ls_title_filter', 99 );
}
foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description', 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'aioseo_description' ) as $f ) {
	add_filter( $f, 'yaa_ls_desc_filter', 99 );
}
foreach ( array( 'wpseo_canonical', 'wpseo_opengraph_url', 'rank_math/frontend/canonical', 'rank_math/opengraph/facebook/og_url', 'aioseo_canonical_url' ) as $f ) {
	add_filter( $f, 'yaa_ls_canon_filter', 99 );
}
// Indexable, follow (some SEO plugins treat an unknown page as noindex).
add_filter( 'wpseo_robots', function ( $r ) {
	return yaa_ls_is_ours() ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' : $r;
}, 99 );
add_filter( 'rank_math/frontend/robots', function ( $r ) {
	return yaa_ls_is_ours() ? array( 'index' => 'index', 'follow' => 'follow', 'max-snippet' => 'max-snippet:-1', 'max-video-preview' => 'max-video-preview:-1', 'max-image-preview' => 'max-image-preview:large' ) : $r;
}, 99 );
add_filter( 'wp_robots', function ( $r ) {
	if ( yaa_ls_is_ours() ) {
		unset( $r['noindex'], $r['nofollow'] );
		$r['index']  = true;
		$r['follow'] = true;
	}
	return $r;
}, 99 );
// Our own graph replaces the SEO plugin's graph on these pages (theirs would describe a post that does not exist).
add_filter( 'wpseo_json_ld_output', function ( $d ) {
	return yaa_ls_is_ours() ? array() : $d;
}, 99 );
add_filter( 'rank_math/json_ld', function ( $d ) {
	return yaa_ls_is_ours() ? array() : $d;
}, 99 );
add_filter( 'aioseo_schema_disable', function ( $d ) {
	return yaa_ls_is_ours() ? true : $d;
}, 99 );
// Yoast must not store an "indexable" row for the virtual post.
add_filter( 'wpseo_should_save_indexable', function ( $save, $indexable = null ) {
	return ( $indexable && isset( $indexable->object_id ) && (int) $indexable->object_id === YAA_LS_FAKE_ID ) ? false : $save;
}, 99, 2 );
add_filter( 'wpseo_opengraph_image', function ( $img ) {
	$p = yaa_ls_is_ours() ? yaa_ls_current() : null;
	if ( ! $p || 'index' === $p['type'] ) {
		return $img;
	}
	$x = ( 'lesson' === $p['type'] && '' !== $p['lesson']['poster'] ) ? $p['lesson']['poster'] : $p['course']['cover'];
	return '' !== $x ? $x : $img;
}, 99 );

add_action( 'wp_head', function () {
	$p = yaa_ls_is_ours() ? yaa_ls_current() : null;
	if ( ! $p ) {
		return;
	}
	if ( ! yaa_ls_seo_plugin() ) {
		echo '<meta name="description" content="' . esc_attr( yaa_ls_page_desc( $p ) ) . '">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( yaa_ls_page_url( $p ) ) . '" />' . "\n";
	}
	$json = wp_json_encode( yaa_ls_schema( $p ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
	echo '<script type="application/ld+json" class="yaa-ls-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, tags hex-escaped.
}, 5 );

function yaa_ls_seo_plugin() {
	// True only when an SEO plugin really printed its head tags this request (Yoast and Rank Math fire these at wp_head priority 1).
	return did_action( 'wpseo_head' ) || did_action( 'rank_math/head' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/* Core's canonical, shortlink and REST links need a post in the database: on our pages we print our own (above). */
add_action( 'wp', function () {
	if ( yaa_ls_is_ours() ) {
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	}
} );

/* ---------------------------------------------------------------------------
 * Sitemap (+ robots.txt, Yoast / Rank Math sitemap index)
 * ------------------------------------------------------------------------- */
function yaa_ls_sitemap_url() {
	return home_url( '/' . yaa_ls_base() . '-sitemap.xml' );
}

function yaa_ls_sitemap_xml() {
	$idx  = yaa_ls_index();
	$day  = ! empty( $idx['fetched'] ) ? gmdate( 'Y-m-d', (int) $idx['fetched'] ) : gmdate( 'Y-m-d' );
	$rows = array( array( yaa_ls_url(), $day ) );
	foreach ( array_keys( isset( $idx['courses'] ) ? $idx['courses'] : array() ) as $slug ) {
		$c = yaa_ls_course( $slug );
		if ( ! $c ) {
			continue;
		}
		$rows[] = array( yaa_ls_url( $slug ), $day );
		foreach ( $c['lessons'] as $l ) {
			$rows[] = array( yaa_ls_url( $slug, $l['slug'] ), '' !== $l['date'] ? substr( $l['date'], 0, 10 ) : ( isset( $idx['seen'][ $slug ] ) ? $idx['seen'][ $slug ] : $day ) );
		}
	}
	$x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( $rows as $r ) {
		$x .= '<url><loc>' . esc_url( $r[0] ) . '</loc><lastmod>' . esc_html( $r[1] ) . '</lastmod></url>' . "\n";
	}
	return $x . '</urlset>' . "\n";
}

add_action( 'template_redirect', function () {
	if ( 'sitemap' !== get_query_var( 'yaa_ls' ) || ! yaa_ls_active() ) {
		return;
	}
	$idx = yaa_ls_index();
	if ( empty( $idx['courses'] ) ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo yaa_ls_sitemap_xml(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped per value above.
	exit;
}, 0 );

add_filter( 'robots_txt', function ( $out, $public ) {
	if ( $public && yaa_ls_active() && ! empty( yaa_ls_index()['courses'] ) ) {
		$out .= "\nSitemap: " . yaa_ls_sitemap_url() . "\n";
	}
	return $out;
}, 99, 2 );

add_filter( 'wpseo_sitemap_index', function ( $xml ) {
	if ( yaa_ls_active() && ! empty( yaa_ls_index()['courses'] ) ) {
		$xml .= '<sitemap><loc>' . esc_url( yaa_ls_sitemap_url() ) . '</loc><lastmod>' . esc_html( gmdate( 'c', (int) yaa_ls_index()['fetched'] ) ) . '</lastmod></sitemap>' . "\n";
	}
	return $xml;
} );
add_filter( 'rank_math/sitemap/index', function ( $xml ) {
	if ( yaa_ls_active() && ! empty( yaa_ls_index()['courses'] ) ) {
		$xml .= '<sitemap><loc>' . esc_url( yaa_ls_sitemap_url() ) . '</loc><lastmod>' . esc_html( gmdate( 'c', (int) yaa_ls_index()['fetched'] ) ) . '</lastmod></sitemap>' . "\n";
	}
	return $xml;
} );

/* A link from the plugin's course index page (/video-courses/) to all the lessons, so visitors and crawlers find them. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! yaa_ls_active() || ! is_page() || ! in_the_loop() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post || 'video-courses' !== $post->post_name || (int) $post->post_parent !== 0 ) {
		return $content;
	}
	$idx = yaa_ls_index();
	if ( empty( $idx['courses'] ) ) {
		return $content;
	}
	return $content . '<p class="yaa-ls-link" dir="rtl" style="text-align:center;margin:24px 0"><a href="' . esc_url( yaa_ls_url() ) . '">' . esc_html( sprintf( 'כל %d השיעורים של AI TV, עם תקציר לכל שיעור', (int) $idx['lessons'] ) ) . '</a></p>';
}, 30 );

/* ---------------------------------------------------------------------------
 * Admin: settings card + refresh button
 * ------------------------------------------------------------------------- */
function yaa_ls_settings_card( $s, $name ) {
	$idx    = yaa_ls_index();
	$state  = get_option( 'yaa_ls_state', array() );
	$reason = yaa_ls_off_reason( $s );
	?>
	<div class="yaa-card">
		<h2>6. עמוד לכל קורס ולכל שיעור של AI TV</h2>
		<p class="yaa-help">התוסף יוצר באתר עמוד לכל קורס ולכל שיעור ב-AI TV, עם תקציר משלו, מה לומדים בשיעור וקישור רגיל (follow) עם קוד השותף שלכם לשיעור המקורי. הרשימה מתעדכנת פעם ביום. לא נוצרים פוסטים או עמודים במסד הנתונים.</p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[lessons_enabled]" value="1" <?php checked( ! empty( $s['lessons_enabled'] ) ); ?>> עמודי שיעורים פעילים באתר</label></p>
		<p><label>כתובת הבסיס: <?php echo esc_html( home_url( '/' ) ); ?><input type="text" style="max-width:160px;font-size:15px" name="<?php echo esc_attr( $name ); ?>[lessons_base]" value="<?php echo esc_attr( $s['lessons_base'] ); ?>">/</label></p>
		<?php if ( '' !== $reason ) : ?>
			<p><strong><?php echo esc_html( $reason ); ?></strong></p>
		<?php elseif ( ! empty( $idx['courses'] ) ) : ?>
			<p><a href="<?php echo esc_url( yaa_ls_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sprintf( '%d קורסים, %d שיעורים', count( $idx['courses'] ), (int) $idx['lessons'] ) ); ?></a> · <a href="<?php echo esc_url( yaa_ls_sitemap_url() ); ?>" target="_blank" rel="noopener">מפת האתר של השיעורים</a></p>
		<?php endif; ?>
		<?php if ( is_array( $state ) && ! empty( $state['message'] ) ) : ?>
			<p>עדכון אחרון (<?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $state['time'] ) ); ?>): <?php echo esc_html( $state['message'] ); ?></p>
			<?php if ( ! empty( $state['errors'] ) ) : ?>
				<p class="yaa-help" style="direction:ltr;text-align:left"><?php echo esc_html( implode( ' | ', $state['errors'] ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

function yaa_ls_refresh_form() {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:8px 0 16px">
		<input type="hidden" name="action" value="yaa_ls_refresh">
		<?php wp_nonce_field( 'yaa_ls_refresh' ); ?>
		<?php submit_button( 'רענון רשימת השיעורים עכשיו', 'secondary', 'submit', false ); ?>
	</form>
	<?php
}

add_action( 'admin_post_yaa_ls_refresh', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'אין הרשאה.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'yaa_ls_refresh' );
	yaa_ls_refresh( true ); // the admin's own refresh stores the feed even when it is much smaller (a real removal)
	update_option( 'yaa_ls_rules', '', false ); // re-flush on the next request
	wp_safe_redirect( admin_url( 'admin.php?page=yaakov-ai-affiliate&yaa_ls=1' ) );
	exit;
} );

/* Settings saved (base changed, switched on/off): re-flush the rules on the next request. */
add_action( 'update_option_yaa_settings', function () {
	update_option( 'yaa_ls_rules', '', false );
} );

/** Uninstall helper: every option this module wrote. */
function yaa_ls_delete_all() {
	$idx = yaa_ls_index();
	foreach ( array_keys( isset( $idx['courses'] ) ? $idx['courses'] : array() ) as $slug ) {
		delete_option( 'yaa_ls_c_' . $slug );
	}
	foreach ( array( 'yaa_ls_index', 'yaa_ls_state', 'yaa_ls_rules', 'yaa_ls_version', 'yaa_ls_recheck' ) as $o ) {
		delete_option( $o );
	}
	wp_clear_scheduled_hook( 'yaa_ls_first' );
}
