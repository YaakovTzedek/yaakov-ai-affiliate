<?php
/**
 * 1.2.0: daily course sync from tzedek.me + automatic "קורסי AI" menu link.
 *
 * Source (1.5.4): the public course feed https://tzedek.me/api/affiliate/courses (every live video course plus
 * pre-sale courses). Fallback: the schema.org ItemList (JSON-LD) on https://tzedek.me/video-courses.
 * Every Course there has url /course/<slug>-video-course, name, description, image.
 * Local page slug = <slug> (same as the built-in list: claude-video-course -> /video-courses/claude/).
 * The built-in list in pages-data.php stays as the fallback when the fetch fails.
 * Pages are never deleted. A page is only rewritten if the plugin made it and nobody edited it since.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'YAA_SOURCE_URL', 'https://tzedek.me/video-courses' );
define( 'YAA_FEED_URL', 'https://tzedek.me/api/affiliate/courses' );

/** 1.5.4: parse the JSON course feed. Same item shape as yaa_parse_courses_html (+ status). Pure: no WP calls. */
function yaa_parse_courses_feed( $body ) {
	$out = array();
	$d   = is_string( $body ) ? json_decode( $body, true ) : null;
	if ( ! is_array( $d ) || empty( $d['courses'] ) || ! is_array( $d['courses'] ) ) {
		return $out;
	}
	$seen = array();
	foreach ( $d['courses'] as $c ) {
		if ( ! is_array( $c ) ) {
			continue;
		}
		$url = isset( $c['url'] ) ? (string) $c['url'] : '';
		if ( ! preg_match( '#^https://tzedek\.me/course/([a-z0-9][a-z0-9-]{0,80})-video-course/?$#', $url, $mm ) ) {
			continue;
		}
		$slug = $mm[1];
		$name = isset( $c['title'] ) ? trim( yaa_strip( $c['title'] ) ) : '';
		if ( isset( $seen[ $slug ] ) || '' === $name ) {
			continue;
		}
		$img = ( isset( $c['image'] ) && is_string( $c['image'] ) && preg_match( '#^https://[a-z0-9.-]*tzedek\.me/#', $c['image'] ) ) ? $c['image'] : '';
		$seen[ $slug ] = 1;
		$out[] = array(
			'slug'        => $slug,
			'name'        => mb_substr( 'קורס וידאו: ' . $name, 0, 200 ),
			'description' => mb_substr( isset( $c['pitch'] ) ? trim( yaa_strip( $c['pitch'] ) ) : '', 0, 1500 ),
			'image'       => $img,
			'url'         => 'https://tzedek.me/course/' . $slug . '-video-course',
			'status'      => ( isset( $c['status'] ) && 'presale' === $c['status'] ) ? 'presale' : 'live',
		);
	}
	return $out;
}
define( 'YAA_CRON_HOOK', 'yaa_daily_sync' );

/** Parse the tzedek.me HTML. Returns list of array( slug, name, description, image, url ) or array() on failure. Pure: no WP calls. */
function yaa_parse_courses_html( $html ) {
	$out = array();
	if ( ! is_string( $html ) || '' === $html ) {
		return $out;
	}
	if ( ! preg_match_all( '#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m ) ) {
		return $out;
	}
	$items = array();
	$walk  = function ( $node ) use ( &$walk, &$items ) {
		if ( ! is_array( $node ) ) {
			return;
		}
		if ( isset( $node['@type'] ) && 'Course' === $node['@type'] && ! empty( $node['@id'] ) ) {
			$items[] = $node;
		}
		foreach ( $node as $v ) {
			if ( is_array( $v ) ) {
				$walk( $v );
			}
		}
	};
	foreach ( $m[1] as $json ) {
		$data = json_decode( html_entity_decode( trim( $json ), ENT_QUOTES, 'UTF-8' ), true );
		if ( null === $data ) {
			$data = json_decode( trim( $json ), true );
		}
		$walk( $data );
	}
	$seen = array();
	foreach ( $items as $c ) {
		$url = isset( $c['offers']['url'] ) ? $c['offers']['url'] : preg_replace( '/#.*$/', '', $c['@id'] );
		if ( ! preg_match( '#^https://tzedek\.me/course/([a-z0-9][a-z0-9-]{0,80})-video-course/?$#', (string) $url, $mm ) ) {
			continue;
		}
		$slug = $mm[1];
		if ( isset( $seen[ $slug ] ) ) {
			continue;
		}
		$name = isset( $c['name'] ) ? trim( yaa_strip( $c['name'] ) ) : '';
		if ( '' === $name ) {
			continue;
		}
		if ( 0 !== strpos( $name, 'קורס וידאו:' ) ) {
			$name = 'קורס וידאו: ' . $name;
		}
		$img = ( isset( $c['image'] ) && is_string( $c['image'] ) && preg_match( '#^https://[a-z0-9.-]*tzedek\.me/#', $c['image'] ) ) ? $c['image'] : '';
		$seen[ $slug ] = 1;
		$out[] = array(
			'slug'        => $slug,
			'name'        => mb_substr( $name, 0, 200 ),
			'description' => mb_substr( isset( $c['description'] ) ? trim( yaa_strip( $c['description'] ) ) : '', 0, 1500 ),
			'image'       => $img,
			'url'         => 'https://tzedek.me/course/' . $slug . '-video-course',
		);
	}
	return $out;
}

function yaa_strip( $s ) {
	return trim( preg_replace( '/\s+/u', ' ', strip_tags( (string) $s ) ) );
}

/** Fetch + parse, cached 12h. On failure returns the last good list, else array(). */
function yaa_fetch_remote_courses( $force = false ) {
	if ( ! $force ) {
		$c = get_transient( 'yaa_remote_courses' );
		if ( is_array( $c ) && $c ) {
			return $c;
		}
	}
	$req  = array(
		'timeout'     => 15,
		'redirection' => 3,
		'user-agent'  => 'YaakovAIAffiliate/' . YAA_VERSION . '; ' . home_url( '/' ),
	);
	$list = array();
	$r    = wp_remote_get( YAA_FEED_URL, $req );
	if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
		$list = yaa_parse_courses_feed( wp_remote_retrieve_body( $r ) );
	}
	if ( count( $list ) < 3 ) { // feed down: the JSON-LD on /video-courses (live courses only).
		$r = wp_remote_get( YAA_SOURCE_URL, $req );
		if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
			$list = yaa_parse_courses_html( wp_remote_retrieve_body( $r ) );
		}
	}
	if ( count( $list ) >= 3 ) { // sanity: a broken page must not look like "no courses".
		set_transient( 'yaa_remote_courses', $list, 12 * HOUR_IN_SECONDS );
		update_option( 'yaa_remote_courses_last', $list, false );
		return $list;
	}
	$last = get_option( 'yaa_remote_courses_last', array() );
	return is_array( $last ) ? $last : array();
}

/**
 * HTML for a course that is not in the built-in list. 1.5.4: promo.js (2.2) reads the same feed, so it renders the full
 * course page (lessons, free lessons, price, pre-sale label) like the built-in courses. The static block stays inside
 * <noscript> for visitors without JavaScript and for the old promo.js.
 */
function yaa_remote_course_html( $c ) {
	return '<div data-tzedek-promo="course" data-course="' . esc_attr( $c['slug'] ) . '" style="min-height:900px"></div>'
		. "\n" . '<noscript>' . yaa_remote_course_static( $c ) . '</noscript>';
}

/** The static course block (before 1.5.4 this was the whole page). */
function yaa_remote_course_static( $c ) {
	$link = esc_url( $c['url'] ) . '?aff={{AFF}}';
	$img  = $c['image'] ? '<p><a href="' . $link . '"><img src="' . esc_url( $c['image'] ) . '" alt="' . esc_attr( preg_replace( '/^קורס וידאו:\s*/u', '', $c['name'] ) ) . '" style="max-width:100%;height:auto;border-radius:12px" loading="lazy"></a></p>' : '';
	return '<div class="yaa-course" style="max-width:820px;margin:32px auto;direction:rtl;text-align:right">'
		. $img
		. '<p>' . esc_html( $c['description'] ) . '</p>'
		. '<p><a class="yaa-btn" href="' . $link . '" style="display:inline-block;padding:12px 24px;background:#111;color:#fff;border-radius:8px;text-decoration:none">לקורס ב-tzedek.me</a></p>'
		. '</div>';
}

/** Built-in pages + remote courses not in it. Each: array( slug, title, html-with-{{AFF}} ). */
function yaa_all_pages( $remote ) {
	$data  = include YAA_DIR . 'includes/pages-data.php';
	$pages = $data['pages'];
	$have  = array();
	foreach ( $pages as $p ) {
		$have[ $p[0] ] = 1;
	}
	foreach ( $remote as $c ) {
		if ( ! isset( $have[ $c['slug'] ] ) ) {
			$pages[] = array( $c['slug'], $c['name'], yaa_remote_course_html( $c ), 'remote' );
			$have[ $c['slug'] ] = 1;
		}
	}
	return $pages;
}

/** Index page: built-in widget + static list of every course page (so new ones appear too). */
function yaa_index_content( $pages, $aff ) {
	$data = include YAA_DIR . 'includes/pages-data.php';
	$html = str_replace( '{{AFF}}', $aff, $data['index_content'] );
	$extra = array();
	foreach ( $pages as $p ) {
		if ( isset( $p[3] ) && 'remote' === $p[3] ) {
			$extra[] = $p;
		}
	}
	if ( $extra ) {
		$html .= "\n" . '<div class="yaa-more" style="max-width:820px;margin:32px auto;direction:rtl;text-align:right"><h2>קורסים חדשים</h2><ul>';
		foreach ( $extra as $p ) {
			$html .= '<li><a href="' . esc_url( home_url( '/video-courses/' . $p[0] . '/' ) ) . '">' . esc_html( preg_replace( '/^קורס וידאו:\s*/u', 'קורס ', $p[1] ) ) . '</a></li>';
		}
		$html .= '</ul></div>';
	}
	return $html . yaa_author_block();
}

function yaa_hash( $title, $content ) {
	return md5( $title . "\n" . $content );
}

/** Write a plugin page only if untouched since the plugin last wrote it. Returns true if written. */
function yaa_safe_update( $post, $title, $content, $legacy = null ) {
	if ( ! get_post_meta( $post->ID, '_tzp_created', true ) ) {
		return false;
	}
	$h = get_post_meta( $post->ID, '_yaa_hash', true );
	if ( $h && yaa_hash( $post->post_title, $post->post_content ) !== $h ) {
		return false; // edited by a human: leave it.
	}
	if ( ! $h && $post->post_content !== $content && ( null === $legacy || $post->post_content !== $legacy ) ) {
		return false; // pre-1.2.0 page that differs from what the plugin wrote: treat as hand-edited.
	}
	if ( $post->post_title === $title && $post->post_content === $content ) {
		update_post_meta( $post->ID, '_yaa_hash', yaa_hash( $title, $content ) );
		return false;
	}
	wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_title' => $title, 'post_content' => $content ) ) );
	$fresh = get_post( $post->ID );
	update_post_meta( $post->ID, '_yaa_hash', yaa_hash( $fresh->post_title, $fresh->post_content ) );
	return true;
}

/**
 * The sync. Creates missing course pages, refreshes untouched plugin pages, refreshes the index.
 * Only runs when the plugin's own /video-courses/ index exists (made by "צור עמודי קורסים").
 */
function yaa_sync( $force_fetch = false ) {
	$s    = yaa_get_settings();
	$code = yaa_clean_code( $s['code'] );
	if ( '' === $code ) {
		return yaa_sync_state( 'skipped', 0, 0, 0, 'אין קוד שותף שמור.' );
	}
	$parent = get_page_by_path( 'video-courses' );
	if ( ! $parent || ! get_post_meta( $parent->ID, '_tzp_created', true ) ) {
		return yaa_sync_state( 'skipped', 0, 0, 0, 'עמוד האינדקס /video-courses/ לא נוצר על ידי התוסף. לחצו קודם "צור עמודי קורסים".' );
	}
	$remote = yaa_fetch_remote_courses( $force_fetch );
	$pages  = yaa_all_pages( $remote );
	$aff    = rawurlencode( $code );
	$created = 0;
	$updated = 0;
	foreach ( $pages as $p ) {
		$title   = yaa_course_title( $p[1] );
		$content = yaa_course_content( str_replace( '{{AFF}}', $aff, $p[2] ), $p[1] );
		$pg      = get_page_by_path( 'video-courses/' . $p[0] );
		if ( ! $pg ) {
			if ( get_posts( array( 'name' => $p[0], 'post_type' => 'page', 'post_parent' => $parent->ID, 'post_status' => array( 'trash', 'draft', 'private', 'pending' ), 'numberposts' => 1, 'suppress_filters' => true ) ) ) {
				continue; // someone trashed/unpublished it on purpose.
			}
			$id = wp_insert_post( wp_slash( array(
				'post_type' => 'page', 'post_status' => 'publish', 'comment_status' => 'closed', 'ping_status' => 'closed',
				'post_parent' => $parent->ID, 'post_title' => $title, 'post_name' => $p[0], 'post_content' => $content,
				'meta_input' => array( '_tzp_created' => 1 ),
			) ) );
			if ( $id && ! is_wp_error( $id ) ) {
				$f = get_post( $id );
				update_post_meta( $id, '_yaa_hash', yaa_hash( $f->post_title, $f->post_content ) );
				$created++;
			}
		} elseif ( yaa_safe_update( $pg, $title, $content ) ) {
			$updated++;
		}
	}
	if ( yaa_safe_update( $parent, get_post_field( 'post_title', $parent->ID ), yaa_index_content( $pages, $aff ), yaa_index_content( array(), $aff ) ) ) {
		$updated++;
	}
	if ( $created ) {
		yaa_ensure_menu_link();
	}
	$src = $remote ? ( count( $remote ) . ' קורסים ב-tzedek.me' ) : 'tzedek.me לא זמין, נעשה שימוש ברשימה המובנית';
	return yaa_sync_state( 'done', $created, $updated, count( $pages ), 'סנכרון: ' . $src . '. נוצרו ' . $created . ', עודכנו ' . $updated . '.' );
}

function yaa_sync_state( $status, $created, $updated, $total, $msg ) {
	$st = array( 'status' => $status, 'created' => $created, 'updated' => $updated, 'total' => $total, 'message' => $msg, 'time' => time() );
	update_option( 'yaa_sync_state', $st, false );
	return $st;
}

/* ---- cron ---- */
function yaa_cron_run() {
	$s = yaa_get_settings();
	if ( ! empty( $s['auto_sync'] ) ) {
		yaa_sync( true );
	}
}
add_action( YAA_CRON_HOOK, 'yaa_cron_run' );

function yaa_schedule() {
	if ( ! wp_next_scheduled( YAA_CRON_HOOK ) ) {
		wp_schedule_event( time() + 300, 'daily', YAA_CRON_HOOK );
	}
}

/* ---- upgrade routine (upload-replace does not fire activation) ---- */
function yaa_maybe_upgrade() {
	if ( get_option( 'yaa_version' ) === YAA_VERSION ) {
		return;
	}
	update_option( 'yaa_version', YAA_VERSION, false );
	// Never lose the affiliate code/settings on update: persist them (and a backup copy of the code).
	if ( false === get_option( 'yaa_settings', false ) ) {
		$GLOBALS['yaa_activating'] = true;
		add_option( 'yaa_settings', yaa_defaults() );
		unset( $GLOBALS['yaa_activating'] );
	}
	$s = get_option( 'yaa_settings' );
	if ( is_array( $s ) && ! empty( $s['code'] ) ) {
		update_option( 'yaa_code_backup', $s['code'], false );
	} elseif ( is_array( $s ) && get_option( 'yaa_code_backup' ) ) {
		$s['code'] = get_option( 'yaa_code_backup' );
		update_option( 'yaa_settings', $s );
	}
	yaa_schedule();
	yaa_ensure_menu_link();
	if ( ! wp_next_scheduled( 'yaa_first_sync' ) ) {
		wp_schedule_single_event( time() + 30, 'yaa_first_sync' );
	}
}
add_action( 'init', 'yaa_maybe_upgrade', 20 );
add_action( 'yaa_first_sync', 'yaa_cron_run' );

/* ---- manual button ---- */
function yaa_handle_sync_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'אין הרשאה.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'yaa_sync_now' );
	$res = yaa_sync( true );
	yaa_ensure_menu_link();
	wp_safe_redirect( add_query_arg( array( 'page' => 'yaakov-ai-affiliate', 'yaa_sync' => rawurlencode( $res['status'] ) ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_yaa_sync_now', 'yaa_handle_sync_now' );

/* ---------------------------------------------------------------------------
 * Menu link "קורסי AI" -> /video-courses/
 * ------------------------------------------------------------------------- */
function yaa_detect_menu_id() {
	$menus = wp_get_nav_menus();
	if ( ! $menus ) {
		return 0;
	}
	$valid = array();
	foreach ( $menus as $m ) {
		$valid[ (int) $m->term_id ] = $m;
	}
	// 1. theme location that looks primary.
	$locs = get_nav_menu_locations();
	foreach ( array( 'primary', 'main', 'main-menu', 'main_menu', 'menu-1', 'header', 'header-menu', 'primary-menu', 'top' ) as $l ) {
		if ( ! empty( $locs[ $l ] ) && isset( $valid[ (int) $locs[ $l ] ] ) ) {
			return (int) $locs[ $l ];
		}
	}
	// 2. Elementor nav-menu widget in an Elementor header template.
	$tpl = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 10, 'meta_key' => '_elementor_template_type', 'meta_value' => 'header', 'suppress_filters' => true ) );
	foreach ( $tpl as $t ) {
		$raw = (string) get_post_meta( $t->ID, '_elementor_data', true );
		if ( preg_match_all( '/"widgetType":"nav-menu"/', $raw ) && preg_match_all( '/"menu":"([^"]+)"/', $raw, $mm ) ) {
			foreach ( $mm[1] as $slug ) {
				$obj = wp_get_nav_menu_object( stripslashes( $slug ) );
				if ( $obj && isset( $valid[ (int) $obj->term_id ] ) ) {
					return (int) $obj->term_id;
				}
			}
		}
	}
	// 3. by name.
	foreach ( $menus as $m ) {
		if ( preg_match( '/ראשי|main|primary/iu', $m->name ) ) {
			return (int) $m->term_id;
		}
	}
	// 4. any assigned location, then the first menu.
	foreach ( $locs as $id ) {
		if ( $id && isset( $valid[ (int) $id ] ) ) {
			return (int) $id;
		}
	}
	return (int) $menus[0]->term_id;
}

/** Normalize a URL for comparison: no scheme, no www, no query/fragment, no trailing slash, lowercase. */
function yaa_norm_url( $url ) {
	$url = (string) $url;
	if ( '' !== $url && '/' === $url[0] && '/' !== substr( $url, 1, 1 ) ) {
		$url = home_url( $url ); // relative -> absolute.
	}
	// Drop query/fragment, except plain-permalink ids (?page_id=N) which ARE the address.
	if ( preg_match( '#[?&](page_id|p)=(\d+)#', $url, $q ) ) {
		$url = preg_replace( '#[?\#].*$#', '', $url ) . '?' . $q[1] . '=' . $q[2];
	} else {
		$url = preg_replace( '#[?\#].*$#', '', $url );
	}
	$url = preg_replace( '#^(https?:)?//#i', '', $url );
	$url = preg_replace( '#^www\.#i', '', $url );
	return strtolower( untrailingslashit( rawurldecode( $url ) ) );
}

/** Is this menu item a link to the courses page? */
function yaa_is_courses_item( $it, $parent_id, $target ) {
	if ( 'post_type' === $it->type && (int) $it->object_id === (int) $parent_id ) {
		return true;
	}
	$u = yaa_norm_url( $it->url );
	if ( '' === $u || yaa_norm_url( home_url( '/' ) ) === $u ) {
		return false; // home link is never the courses link.
	}
	return $u === $target || (bool) preg_match( '#/video-courses$#', $u );
}

/**
 * Adds "קורסי AI" to the main menu. Strictly idempotent: one item in total across all menus
 * (a menu assigned to several locations is still one menu), atomic lock against concurrent runs
 * (cron + admin + "sync now"), inserted id recorded in yaa_menu_item_id, and duplicates that
 * this plugin created earlier are removed.
 */
function yaa_ensure_menu_link() {
	$s = yaa_get_settings();
	if ( empty( $s['menu_link'] ) || ! function_exists( 'wp_get_nav_menus' ) ) {
		return false;
	}
	$parent = get_page_by_path( 'video-courses' );
	if ( ! $parent || 'publish' !== $parent->post_status ) {
		return false;
	}
	// Atomic lock: add_option fails if the row exists. Stale locks expire after 60s.
	$lock = get_option( 'yaa_menu_lock' );
	if ( $lock && ( time() - (int) $lock ) < 60 ) {
		return false;
	}
	if ( $lock ) {
		delete_option( 'yaa_menu_lock' );
	}
	if ( ! add_option( 'yaa_menu_lock', time(), '', 'no' ) ) {
		return false;
	}
	try {
		$target = yaa_norm_url( get_permalink( $parent ) );
		$found  = array();
		foreach ( (array) wp_get_nav_menus() as $menu ) {
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) ) as $it ) {
				if ( yaa_is_courses_item( $it, $parent->ID, $target ) ) {
					$found[] = $it;
				}
			}
		}
		// Dedupe: our own items (title "קורסי AI" linking to the page) beyond the first per menu are removed.
		$keep = array();
		foreach ( $found as $it ) {
			$m = (int) $it->menu_item_parent . ':' . implode( ',', wp_get_object_terms( $it->ID, 'nav_menu', array( 'fields' => 'ids' ) ) );
			$ours = ( 'קורסי AI' === $it->title );
			if ( $ours && isset( $keep[ $m ] ) ) {
				wp_delete_post( $it->ID, true );
				continue;
			}
			$keep[ $m ] = $it->ID;
		}
		if ( $found ) {
			$rec = (int) get_option( 'yaa_menu_item_id' );
			if ( ! $rec || ! get_post( $rec ) ) {
				update_option( 'yaa_menu_item_id', (int) reset( $keep ), false );
			}
			return false; // already there.
		}
		// Recorded item exists (e.g. user renamed it or changed the URL)? Then don't re-add.
		$rec = (int) get_option( 'yaa_menu_item_id' );
		if ( $rec && ( $p = get_post( $rec ) ) && 'nav_menu_item' === $p->post_type ) {
			return false;
		}
		$menu_id = yaa_detect_menu_id();
		if ( ! $menu_id ) {
			return false;
		}
		$id = wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'     => 'קורסי AI',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $parent->ID,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => 0,
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'yaa_menu_item_id', (int) $id, false );
			return true;
		}
		return false;
	} finally {
		delete_option( 'yaa_menu_lock' );
	}
}
