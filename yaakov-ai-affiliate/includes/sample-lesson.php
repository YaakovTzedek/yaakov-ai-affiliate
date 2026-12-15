<?php
/**
 * Sample lesson card (1.5.0): a free lesson of the closest course in the middle of each blog post,
 * with a "המשך ללמוד" button to the course page on tzedek.me that carries the site's affiliate code.
 *
 *  - The card HTML is rendered on the server (the_content), so the button is a normal follow link
 *    in the page itself (no rel=nofollow / sponsored / ugc), labelled "קישור שותפים".
 *  - Which lesson: tzedek.me picks it (GET /api/sample-lesson) from the post's title, categories,
 *    tags and the start of its text; or a fixed course chosen in the settings. Cached per post.
 *  - The video loads only when the visitor presses play; the poster image is lazy-loaded.
 *  - Measurement (first-party, no cookies, no personal data): the card's script tells tzedek.me when
 *    the card was on screen, when the video was played and when the button was clicked.
 *  - Modes: auto (default: shown once tzedek.me turns the card on for plugin sites), on, off.
 *  - Never changes post content in the database: it is added only when the page is displayed.
 *  - 1.5.1: works with page builders (Elementor single-post templates, block themes, Divi...). Those
 *    render the post body outside the main loop, so the card no longer requires in_the_loop(); it needs
 *    the queried single post, and is added once per request. If the server still cannot add it, a tiny
 *    script puts the card after the article's Nth paragraph (see assets/sample-lesson.js).
 *  - 1.5.2: the footer <template> is printed even when an earlier the_content call already inserted the
 *    card (that output may have been thrown away by a builder); the script places it only if the page
 *    has no card. When no card can be shown, the reason (HTTP error, status, API reason) is saved in the
 *    option yaa_sl_last_status, shown on the settings page, and printed as <!-- yaa-sl: none (reason) -->
 *    on single posts (never the affiliate code or any secret).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YAA_SL_API', 'https://tzedek.me/api/sample-lesson' );

/** Allowed values of the settings. */
function yaa_sl_modes() {
	return array(
		'auto' => 'אוטומטי (מומלץ): מופיע כשהפיצ\'ר נפתח לאתרי השותפים',
		'on'   => 'תמיד מופעל',
		'off'  => 'כבוי',
	);
}

function yaa_sl_positions() {
	return array( 2, 3, 4, 5, 6 );
}

/** Sanitize the sample lesson keys (merged into yaa_sanitize_settings). */
function yaa_sl_sanitize( $in, $d ) {
	$out  = array();
	$mode = isset( $in['sl_mode'] ) ? sanitize_key( $in['sl_mode'] ) : $d['sl_mode'];
	$out['sl_mode'] = array_key_exists( $mode, yaa_sl_modes() ) ? $mode : $d['sl_mode'];
	$pos = isset( $in['sl_position'] ) ? absint( $in['sl_position'] ) : (int) $d['sl_position'];
	$out['sl_position'] = in_array( $pos, yaa_sl_positions(), true ) ? $pos : (int) $d['sl_position'];
	$course = isset( $in['sl_course'] ) ? strtolower( preg_replace( '/[^a-z0-9\-]/i', '', (string) $in['sl_course'] ) ) : '';
	$out['sl_course'] = substr( $course, 0, 80 );
	return $out;
}

/** Is the card possible on this request at all (before any remote call)? */
function yaa_sl_applies( $s ) {
	if ( is_admin() || is_feed() || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
		return false;
	}
	if ( empty( $s['enabled'] ) || '' === $s['code'] || 'off' === $s['sl_mode'] ) {
		return false;
	}
	return is_singular( 'post' );
}

/** A tzedek.me https URL (the API only ever returns those; anything else is dropped). */
function yaa_sl_tzedek_url( $url ) {
	$url = (string) $url;
	$h   = wp_parse_url( $url, PHP_URL_HOST );
	if ( 0 !== strpos( $url, 'https://' ) || ! is_string( $h ) ) {
		return '';
	}
	$h = strtolower( $h );
	return ( 'tzedek.me' === $h || '.tzedek.me' === substr( $h, -10 ) ) ? $url : '';
}

/** The text tzedek.me matches on: categories and tags. */
function yaa_sl_post_tags( $post_id ) {
	$names = array();
	foreach ( array( 'category', 'post_tag' ) as $tax ) {
		$terms = get_the_terms( $post_id, $tax );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$names[] = $t->name;
			}
		}
	}
	return implode( ', ', array_slice( array_unique( $names ), 0, 12 ) );
}


/**
 * The tzedek.me URL for one post's card (same query the server sends).
 */
function yaa_sl_request_url( $post, $s ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	$args = array(
		'aff'     => $s['code'],
		'site'    => (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ),
		'article' => (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ),
		'slug'    => $post->post_name,
		'title'   => wp_strip_all_tags( get_the_title( $post ) ),
		'tags'    => yaa_sl_post_tags( $post->ID ),
		'text'    => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 400 ) : substr( $text, 0, 800 ),
		'course'  => $s['sl_course'],
		'mode'    => $s['sl_mode'],
		'v'       => YAA_VERSION,
	);
	return add_query_arg( array_map( 'rawurlencode', $args ), YAA_SL_API );
}

/**
 * The card data for one post, from tzedek.me (cached 6 hours per post; a failed call is retried
 * after 30 minutes). Returns an array, or null when no card should be shown.
 */
function yaa_sl_data( $post, $s ) {
	$key    = 'yaa_sl_' . md5( implode( '|', array( $post->ID, $s['code'], $s['sl_mode'], $s['sl_course'], $post->post_modified_gmt, YAA_VERSION ) ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		if ( empty( $cached['none'] ) ) {
			yaa_sl_note( 'shown', $post );
			return $cached;
		}
		yaa_sl_note( isset( $cached['why'] ) ? $cached['why'] : 'no-card-cached', $post );
		return null;
	}
	$res  = wp_remote_get( yaa_sl_request_url( $post, $s ), array( 'timeout' => 3, 'user-agent' => 'YaakovAIAffiliate/' . YAA_VERSION ) );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$data = ( 200 === $code ) ? json_decode( wp_remote_retrieve_body( $res ), true ) : null;
	$card = yaa_sl_validate( $data );
	if ( ! $card ) {
		$why = yaa_sl_failure_reason( $res, $code, $data );
		set_transient( $key, array( 'none' => 1, 'why' => $why ), ( 200 === $code ) ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );
		yaa_sl_note( $why, $post );
		return null;
	}
	set_transient( $key, $card, 6 * HOUR_IN_SECONDS );
	yaa_sl_note( 'shown', $post );
	return $card;
}

/**
 * Why tzedek.me's answer gave no card: a short code only (never the request URL, which carries the
 * affiliate code, and never the raw response).
 */
function yaa_sl_failure_reason( $res, $code, $data ) {
	if ( is_wp_error( $res ) ) {
		$ec = preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $res->get_error_code() ) );
		return 'http-error' . ( '' !== $ec ? ':' . substr( $ec, 0, 40 ) : '' );
	}
	if ( 200 !== $code ) {
		return 'http-status-' . (int) $code;
	}
	if ( ! is_array( $data ) ) {
		return 'invalid-json';
	}
	if ( empty( $data['ok'] ) ) {
		$r = isset( $data['reason'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $data['reason'] ) ) : '';
		return 'api-not-ok' . ( '' !== $r ? ':' . substr( $r, 0, 40 ) : '' );
	}
	if ( empty( $data['active'] ) ) {
		$r = isset( $data['reason'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $data['reason'] ) ) : '';
		return 'api-inactive' . ( '' !== $r ? ':' . substr( $r, 0, 40 ) : '' );
	}
	return 'invalid-card-data';
}

/**
 * Last known sample-lesson status for this site (option yaa_sl_last_status):
 * array( 'reason' => code, 'post' => post ID, 'time' => unix time ). Request-local copy via $set.
 */
function yaa_sl_last_status( $set = null ) {
	static $cur = null;
	if ( null !== $set ) {
		$cur = $set;
	}
	return $cur;
}

/** Remember the latest outcome (writes the option only when the reason or post changed, at most hourly otherwise). */
function yaa_sl_note( $reason, $post = null ) {
	$reason = substr( preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( (string) $reason ) ), 0, 80 );
	$entry  = array(
		'reason' => $reason,
		'post'   => ( $post && isset( $post->ID ) ) ? (int) $post->ID : 0,
		'time'   => time(),
	);
	yaa_sl_last_status( $entry );
	$saved = get_option( 'yaa_sl_last_status' );
	if ( is_array( $saved ) && isset( $saved['reason'], $saved['post'], $saved['time'] )
		&& $saved['reason'] === $entry['reason'] && (int) $saved['post'] === $entry['post'] && ( time() - (int) $saved['time'] ) < HOUR_IN_SECONDS ) {
		return;
	}
	update_option( 'yaa_sl_last_status', $entry, false );
}

/** Keep only well-formed, active cards with tzedek.me URLs. */
function yaa_sl_validate( $d ) {
	if ( ! is_array( $d ) || empty( $d['ok'] ) || empty( $d['active'] ) || empty( $d['course']['slug'] ) || empty( $d['lesson']['title'] ) ) {
		return null;
	}
	$href  = yaa_sl_tzedek_url( isset( $d['cta']['href'] ) ? $d['cta']['href'] : '' );
	$video = yaa_sl_tzedek_url( isset( $d['lesson']['video'] ) ? $d['lesson']['video'] : '' );
	$track = yaa_sl_tzedek_url( isset( $d['track'] ) ? $d['track'] : '' );
	if ( '' === $href || '' === $video ) {
		return null;
	}
	$str = function ( $v, $n ) {
		return function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( (string) $v ), 0, $n ) : substr( sanitize_text_field( (string) $v ), 0, $n * 2 );
	};
	return array(
		'course'  => preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $d['course']['slug'] ) ),
		'lesson'  => preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) ( isset( $d['lesson']['slug'] ) ? $d['lesson']['slug'] : '' ) ) ),
		'title'   => $str( $d['lesson']['title'], 160 ),
		'summary' => $str( isset( $d['lesson']['summary'] ) ? $d['lesson']['summary'] : '', 300 ),
		'minutes' => isset( $d['lesson']['minutes'] ) ? absint( $d['lesson']['minutes'] ) : 0,
		'poster'  => yaa_sl_tzedek_url( isset( $d['lesson']['poster'] ) ? $d['lesson']['poster'] : '' ),
		'video'   => $video,
		'href'    => $href,
		'label'   => $str( isset( $d['cta']['label'] ) ? $d['cta']['label'] : 'המשך ללמוד', 40 ),
		'eyebrow' => $str( isset( $d['text']['eyebrow'] ) ? $d['text']['eyebrow'] : 'שיעור לדוגמה, בחינם', 60 ),
		'from'    => $str( isset( $d['text']['from'] ) ? $d['text']['from'] : '', 120 ),
		'note'    => $str( isset( $d['text']['note'] ) ? $d['text']['note'] : '', 160 ),
		'track'   => $track,
	);
}

/** The card markup. Every value is escaped; the button is a plain link (follow), with the affiliate label. */
function yaa_sl_card_html( $c, $s, $article ) {
	$cfg = wp_json_encode(
		array(
			't'   => $c['track'],
			'aff' => $s['code'],
			'c'   => $c['course'],
			'l'   => $c['lesson'],
			'a'   => $article,
		)
	);
	$html  = '<aside class="yaa-sl" dir="rtl" data-yaa-sl="' . esc_attr( $cfg ) . '" aria-label="' . esc_attr( 'שיעור לדוגמה: ' . $c['title'] ) . '">';
	$html .= '<div class="yaa-sl-head"><span class="yaa-sl-eyebrow">' . esc_html( $c['eyebrow'] ) . '</span>';
	$html .= '<p class="yaa-sl-title">' . esc_html( $c['title'] ) . '</p>';
	if ( '' !== $c['from'] ) {
		$html .= '<span class="yaa-sl-from">' . esc_html( $c['from'] ) . '</span>';
	}
	$html .= '</div><div class="yaa-sl-media">';
	if ( '' !== $c['poster'] ) {
		$html .= '<img class="yaa-sl-poster" src="' . esc_url( $c['poster'] ) . '" alt="" loading="lazy" decoding="async" width="1280" height="720">';
	}
	$html .= '<button type="button" class="yaa-sl-play" data-video="' . esc_url( $c['video'] ) . '" aria-label="' . esc_attr( 'הפעלת השיעור: ' . $c['title'] ) . '"><span aria-hidden="true">&#9654;</span></button>';
	if ( $c['minutes'] > 0 ) {
		$html .= '<span class="yaa-sl-dur">' . esc_html( $c['minutes'] . ' דק׳' ) . '</span>';
	}
	$html .= '</div><div class="yaa-sl-foot">';
	if ( '' !== $c['summary'] ) {
		$html .= '<p class="yaa-sl-sum">' . esc_html( $c['summary'] ) . '</p>';
	}
	$html .= '<a class="yaa-sl-cta" href="' . esc_url( $c['href'] ) . '" data-tz-aff="1">' . esc_html( $c['label'] ) . ' &larr;</a>';
	$html .= '<span class="yaa-sl-note">' . esc_html( $c['note'] ) . ( '' !== $c['note'] ? ' · ' : '' ) . '<span class="yaa-sl-disc">קישור שותפים</span></span>';
	$html .= '</div></aside>';
	return $html;
}

/**
 * Insert after the Nth top-level paragraph (</p> not inside a quote, list, table or figure).
 * Posts with N paragraphs or fewer get no card (it would sit at the very end).
 */
function yaa_sl_insert( $content, $card, $after ) {
	$parts = explode( '</p>', $content );
	if ( count( $parts ) - 1 <= $after ) {
		return $content;
	}
	$out   = '';
	$count = 0;
	$done  = false;
	$depth = 0;
	$last  = count( $parts ) - 1;
	foreach ( $parts as $i => $part ) {
		$out .= $part;
		if ( $i === $last ) {
			break;
		}
		$out   .= '</p>';
		$depth += preg_match_all( '#<(blockquote|ul|ol|table|figure)\b#i', $part ) - preg_match_all( '#</(blockquote|ul|ol|table|figure)>#i', $part );
		if ( $done || $depth > 0 ) {
			continue;
		}
		$count++;
		if ( $count === $after && $i < $last - 1 ) {
			$out .= "\n" . $card . "\n";
			$done = true;
		}
	}
	return $out;
}

/**
 * Once-per-request flag: has the card been put into the page by the server yet?
 * yaa_sl_state() reads it, yaa_sl_state( true|false ) sets it (tests reset it).
 */
function yaa_sl_state( $set = null ) {
	static $shown = false;
	if ( null !== $set ) {
		$shown = (bool) $set;
	}
	return $shown;
}

/** Builder editor / preview screens: never show the card there. */
function yaa_sl_is_builder_screen() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	foreach ( array( 'elementor-preview', 'elementor_library', 'et_fb', 'fl_builder', 'ct_builder', 'brizy-edit', 'preview_id', 'customize_changeset_uuid' ) as $k ) {
		if ( isset( $_GET[ $k ] ) ) {
			return true;
		}
	}
	// phpcs:enable
	return function_exists( 'is_preview' ) && is_preview();
}

/**
 * The post the card belongs to, or null. Page builders (Elementor single-post templates, block themes,
 * Divi...) render the post body outside the main loop, so in_the_loop() / is_main_query() are not
 * reliable: what counts is that the content being filtered is the single post the page is about.
 */
function yaa_sl_target_post() {
	if ( ! is_singular( 'post' ) || yaa_sl_is_builder_screen() ) {
		return null;
	}
	// Not for excerpts (wp_trim_excerpt runs the_content), SEO plugins reading the content in <head>, feeds, REST.
	if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'wp_trim_excerpt' ) || doing_filter( 'the_excerpt' ) || doing_action( 'wp_head' ) || doing_action( 'wp_footer' ) ) {
		return null;
	}
	if ( ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() ) {
		return null;
	}
	$post = get_post();
	if ( ! $post || 'post' !== $post->post_type || (int) get_queried_object_id() !== (int) $post->ID ) {
		return null;
	}
	return $post;
}

/** the_content filter: add the card to the page's own post, once per request. */
function yaa_sl_filter_content( $content ) {
	if ( yaa_sl_state() ) {
		return $content;
	}
	$s = yaa_get_settings();
	if ( ! yaa_sl_applies( $s ) ) {
		return $content;
	}
	$post = yaa_sl_target_post();
	if ( ! $post ) {
		return $content;
	}
	$card = yaa_sl_data( $post, $s );
	if ( ! $card ) {
		return $content;
	}
	$article = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
	$new     = yaa_sl_insert( $content, yaa_sl_card_html( $card, $s, $article ), (int) $s['sl_position'] );
	if ( $new !== $content ) {
		yaa_sl_state( true );
	}
	return $new;
}
add_filter( 'the_content', 'yaa_sl_filter_content', 20 );

/**
 * Fallback for builders whose body never goes through the_content (or goes through it in a way we skip):
 * when the server did not insert the card, print it once in a <template> at the end of the page; the card
 * script moves it after the article's Nth paragraph. Returns the markup ('' when not needed).
 */
function yaa_sl_fallback_markup() {
	// 1.5.2: printed even when the server already inserted the card somewhere in this request: that
	// insertion may have gone into content a builder later threw away. assets/sample-lesson.js places
	// the template only when the page has no card yet, so there is never a duplicate.
	$s = yaa_get_settings();
	if ( ! yaa_sl_applies( $s ) || ! is_singular( 'post' ) || yaa_sl_is_builder_screen() ) {
		return '';
	}
	$post = get_queried_object();
	if ( ! $post || empty( $post->ID ) || 'post' !== $post->post_type ) {
		return '';
	}
	$card = yaa_sl_data( $post, $s );
	if ( ! $card ) {
		return '';
	}
	$article = (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
	return '<template id="yaa-sl-fallback" data-after="' . (int) $s['sl_position'] . '">' . yaa_sl_card_html( $card, $s, $article ) . '</template>' . "
";
}

function yaa_sl_print_fallback() {
	$html = yaa_sl_fallback_markup();
	if ( '' !== $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by yaa_sl_card_html(), every value escaped there.
		return;
	}
	$comment = yaa_sl_none_comment();
	if ( '' !== $comment ) {
		echo $comment . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- reason is restricted to [a-z0-9:_-].
	}
	$remote = yaa_sl_remote_markup();
	if ( '' !== $remote ) {
		echo $remote; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped in yaa_sl_remote_markup().
	}
}

/**
 * 1.5.3: when the site's own server-side call to tzedek.me failed at the transport level
 * (http_request_failed: timeout, blocked outbound HTTP...), the visitor's browser can still reach
 * tzedek.me. Print the request in a hidden element; assets/sample-lesson.js fetches it and places the
 * card. Only for transport errors, never when tzedek.me answered "no card". The element carries the
 * same query the server sends (including the affiliate code, which is public in every partner link).
 */
function yaa_sl_remote_markup() {
	if ( is_admin() || is_feed() || ! is_singular( 'post' ) || yaa_sl_is_builder_screen() ) {
		return '';
	}
	$s = yaa_get_settings();
	if ( ! yaa_sl_applies( $s ) ) {
		return '';
	}
	$post = get_queried_object();
	if ( ! $post || empty( $post->ID ) || 'post' !== $post->post_type ) {
		return '';
	}
	if ( yaa_sl_data( $post, $s ) ) {
		return '';
	}
	$last = yaa_sl_last_status();
	$why  = ( is_array( $last ) && isset( $last['reason'] ) ) ? (string) $last['reason'] : '';
	if ( 0 !== strpos( $why, 'http-error' ) ) {
		return '';
	}
	return '<div id="yaa-sl-remote" hidden data-after="' . (int) $s['sl_position'] . '" data-api="' . esc_url( yaa_sl_request_url( $post, $s ) ) . '" data-aff="' . esc_attr( $s['code'] ) . '" data-article="' . esc_attr( (string) wp_parse_url( get_permalink( $post ), PHP_URL_PATH ) ) . '"></div>' . "\n";
}

/**
 * <!-- yaa-sl: none (reason) --> on a single post where no card can appear, '' otherwise.
 * The reason is a short code: disabled, no-code, mode-off, builder-screen, http-error:<code>,
 * http-status-<n>, invalid-json, api-not-ok[:reason], api-inactive[:reason], invalid-card-data.
 */
function yaa_sl_none_comment() {
	if ( is_admin() || is_feed() || ! is_singular( 'post' ) ) {
		return '';
	}
	$s = yaa_get_settings();
	if ( empty( $s['enabled'] ) ) {
		$why = 'disabled';
	} elseif ( '' === $s['code'] ) {
		$why = 'no-code';
	} elseif ( 'off' === $s['sl_mode'] ) {
		$why = 'mode-off';
	} elseif ( yaa_sl_is_builder_screen() ) {
		return '';
	} else {
		$post = get_queried_object();
		if ( ! $post || empty( $post->ID ) || 'post' !== $post->post_type ) {
			return '';
		}
		if ( yaa_sl_data( $post, $s ) ) {
			return ''; // the card is on the page or in the fallback template
		}
		$last = yaa_sl_last_status();
		$why  = ( is_array( $last ) && ! empty( $last['reason'] ) && 'shown' !== $last['reason'] ) ? $last['reason'] : 'no-card';
	}
	$why = substr( preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( (string) $why ) ), 0, 80 );
	return '<!-- yaa-sl: none (' . $why . ') -->';
}
add_action( 'wp_footer', 'yaa_sl_print_fallback', 5 );

/** Styles and the small card script, only on single posts when the card can appear. */
function yaa_sl_enqueue() {
	$s = yaa_get_settings();
	if ( ! yaa_sl_applies( $s ) ) {
		return;
	}
	wp_enqueue_style( 'yaakov-ai-affiliate-sl', plugins_url( 'assets/sample-lesson.css', YAA_FILE ), array(), YAA_VERSION );
	wp_enqueue_script( 'yaakov-ai-affiliate-sl', plugins_url( 'assets/sample-lesson.js', YAA_FILE ), array(), YAA_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'yaa_sl_enqueue' );

/** Course list for the "fixed course" select (cached 12 hours). */
function yaa_sl_course_list() {
	$list = get_transient( 'yaa_sl_courses' );
	if ( is_array( $list ) ) {
		return $list;
	}
	$res  = wp_remote_get( YAA_SL_API . '?list=1', array( 'timeout' => 5, 'user-agent' => 'YaakovAIAffiliate/' . YAA_VERSION ) );
	$data = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	$list = array();
	if ( is_array( $data ) && ! empty( $data['courses'] ) && is_array( $data['courses'] ) ) {
		foreach ( $data['courses'] as $c ) {
			if ( ! empty( $c['slug'] ) && ! empty( $c['title'] ) ) {
				$list[ preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $c['slug'] ) ) ] = sanitize_text_field( (string) $c['title'] );
			}
		}
	}
	set_transient( 'yaa_sl_courses', $list, $list ? 12 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
	return $list;
}

/** Settings card (inside the main settings form). */
function yaa_sl_settings_card( $s, $name ) {
	$courses = yaa_sl_course_list();
	?>
	<div class="yaa-card">
		<h2>5. שיעור לדוגמה באמצע הכתבות</h2>
		<p class="yaa-help">באמצע כל פוסט בבלוג מופיע שיעור חינמי מהקורס הכי קרוב לנושא הכתבה, ומתחתיו כפתור "המשך ללמוד" לדף הקורס עם קוד השותף שלכם (קישור רגיל, follow, עם התווית "קישור שותפים"). הסרטון נטען רק כשלוחצים עליו. התוסף שולח ל-tzedek.me את כותרת הפוסט, הקטגוריות, התגיות ותחילת הטקסט כדי לבחור שיעור מתאים, וסופר חשיפות, ניגונים ולחיצות על הכרטיס (בלי עוגיות ובלי מידע אישי). הנתונים מופיעים בפאנל השותפים שלכם. תוכן הפוסטים במסד הנתונים לא משתנה.</p>
		<div class="yaa-radio">
			<?php foreach ( yaa_sl_modes() as $key => $label ) : ?>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sl_mode]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['sl_mode'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
		</div>
		<p><label>מיקום: אחרי פסקה
			<select name="<?php echo esc_attr( $name ); ?>[sl_position]">
				<?php foreach ( yaa_sl_positions() as $p ) : ?>
					<option value="<?php echo esc_attr( $p ); ?>" <?php selected( (int) $s['sl_position'], $p ); ?>><?php echo esc_html( $p ); ?></option>
				<?php endforeach; ?>
			</select></label></p>
		<p><label>הקורס:
			<select name="<?php echo esc_attr( $name ); ?>[sl_course]">
				<option value="" <?php selected( $s['sl_course'], '' ); ?>>אוטומטי לפי נושא הכתבה (מומלץ)</option>
				<?php foreach ( $courses as $slug => $title ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $s['sl_course'], $slug ); ?>><?php echo esc_html( $title ); ?></option>
				<?php endforeach; ?>
				<?php if ( '' !== $s['sl_course'] && ! isset( $courses[ $s['sl_course'] ] ) ) : ?>
					<option value="<?php echo esc_attr( $s['sl_course'] ); ?>" selected><?php echo esc_html( $s['sl_course'] ); ?></option>
				<?php endif; ?>
			</select></label></p>
		<?php
		$last = get_option( 'yaa_sl_last_status' );
		if ( is_array( $last ) && ! empty( $last['reason'] ) ) :
			$when = ! empty( $last['time'] ) ? wp_date( 'd.m.Y H:i', (int) $last['time'] ) : '';
			?>
			<p class="yaa-help">מצב אחרון של כרטיס השיעור לדוגמה:
				<?php if ( 'shown' === $last['reason'] ) : ?>
					<strong>הכרטיס הוצג</strong>
				<?php else : ?>
					<strong>הכרטיס לא הוצג</strong>, סיבה: <code dir="ltr"><?php echo esc_html( $last['reason'] ); ?></code>
				<?php endif; ?>
				<?php if ( ! empty( $last['post'] ) ) : ?>(פוסט <?php echo (int) $last['post']; ?>)<?php endif; ?>
				<?php if ( '' !== $when ) : ?><span dir="ltr"><?php echo esc_html( $when ); ?></span><?php endif; ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}
