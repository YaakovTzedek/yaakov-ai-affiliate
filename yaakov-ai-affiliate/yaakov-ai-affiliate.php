<?php
/**
 * Plugin Name:       Yaakov AI Affiliate
 * Plugin URI:        https://tzedek.me/affiliate
 * Description:       מציג באתר שלכם פרסומות לקורסי הווידאו של יעקב צדק עם קוד השותף האישי שלכם, ויוצר את עמודי הקורסים ועמוד לכל שיעור ב-AI TV. מתקינים, מדביקים קוד שותף, וזהו.
 * Version:           1.6.1
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            Yaakov Tzedek
 * Author URI:        https://tzedek.me
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       yaakov-ai-affiliate
 * Update URI:        https://github.com/YaakovTzedek/yaakov-ai-affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YAA_VERSION', '1.6.1' );
define( 'YAA_FILE', __FILE__ );
define( 'YAA_DIR', plugin_dir_path( __FILE__ ) );
require_once YAA_DIR . 'includes/sync.php';
require_once YAA_DIR . 'includes/updater.php';
require_once YAA_DIR . 'includes/sample-lesson.php';
require_once YAA_DIR . 'includes/migrate.php';
require_once YAA_DIR . 'includes/lessons.php';

/* ---------------------------------------------------------------------------
 * Settings helpers
 * ------------------------------------------------------------------------- */

/** Allowed values. */
function yaa_intensity_map() {
	return array(
		'low'    => 'מעט',
		'medium' => 'בינוני',
		'high'   => 'הרבה',
		'max'    => 'מקסימום',
	);
}

function yaa_types_map() {
	return array(
		'popup'  => 'חלון קופץ',
		'bar'    => 'סרגל תחתון',
		'inline' => 'באנר בתוך המאמר',
		'side'   => 'באנר צף בצד',
		'grid'   => 'קוביות קורסים',
	);
}

function yaa_defaults() {
	static $d = null;
	if ( null === $d ) {
		$d = include YAA_DIR . 'includes/defaults.php';
	}
	return $d;
}

/** Affiliate code: letters, digits, "-" and "_" only. Accepts a pasted personal link too (…?aff=CODE). */
function yaa_clean_code( $raw ) {
	$raw = trim( (string) $raw );
	if ( preg_match( '/[?&]aff=([A-Za-z0-9_\-]+)/', $raw, $m ) ) {
		$raw = $m[1];
	}
	$raw = preg_replace( '/[^A-Za-z0-9_\-]/', '', $raw );
	return substr( (string) $raw, 0, 64 );
}

/** Sanitize a full settings array (used by the Settings API and when reading). */
function yaa_sanitize_settings( $in ) {
	$d   = yaa_defaults();
	$in  = is_array( $in ) ? $in : array();
	$out = array();

	$out['code']    = isset( $in['code'] ) ? yaa_clean_code( $in['code'] ) : $d['code'];
	$out['enabled'] = ! empty( $in['enabled'] ) ? 1 : 0;

	$int = isset( $in['intensity'] ) ? sanitize_key( $in['intensity'] ) : $d['intensity'];
	$out['intensity'] = array_key_exists( $int, yaa_intensity_map() ) ? $int : $d['intensity'];

	$out['types_mode'] = ( isset( $in['types_mode'] ) && 'custom' === $in['types_mode'] ) ? 'custom' : 'auto';

	$out['types'] = array();
	foreach ( array_keys( yaa_types_map() ) as $k ) {
		$out['types'][ $k ] = ( isset( $in['types'] ) && is_array( $in['types'] ) && ! empty( $in['types'][ $k ] ) ) ? 1 : 0;
	}

	$out['create_pages'] = ! empty( $in['create_pages'] ) ? 1 : 0;
	$out['auto_sync']    = ! empty( $in['auto_sync'] ) ? 1 : 0;
	$out['menu_link']    = ! empty( $in['menu_link'] ) ? 1 : 0;
	$out['auto_update']  = ! empty( $in['auto_update'] ) ? 1 : 0;
	return array_merge( $out, yaa_sl_sanitize( $in, $d ), yaa_ls_sanitize( $in, $d ) ); // sample lesson card (1.5.0), lesson pages (1.6.0)
}

/** Saved settings merged with defaults. */
function yaa_get_settings() {
	$saved = get_option( 'yaa_settings', null );
	if ( ! is_array( $saved ) ) {
		return yaa_defaults();
	}
	$d = yaa_defaults();
	$saved = array_merge( $d, $saved );
	return yaa_sanitize_settings( $saved );
}

/** Build the TZP_CONFIG object that promo.js reads (see promo.js: window.TZP_CONFIG). */
function yaa_build_config( $s ) {
	$cfg = array(
		'AFF_CODE'     => $s['code'],
		'DISABLED'     => false,
		'INTENSITY'    => $s['intensity'],
		'COURSES_BASE' => '/video-courses',
	);
	if ( 'custom' === $s['types_mode'] ) {
		$t = $s['types'];
		$cfg['POPUP']                = (bool) $t['popup'];
		$cfg['STICKY_BAR']           = (bool) $t['bar'];
		$cfg['INLINE_AFTER_ARTICLE'] = (bool) $t['inline'];
		$cfg['INLINE_MID_ARTICLE']   = (bool) $t['inline'];
		$cfg['SIDE_FLOAT']           = (bool) $t['side'];
		$cfg['GRID_AUTO_INSERT']     = (bool) $t['grid'];
	} else {
		$cfg['POPUP']                = null;
		$cfg['STICKY_BAR']           = null;
		$cfg['INLINE_AFTER_ARTICLE'] = null;
		$cfg['INLINE_MID_ARTICLE']   = null;
		$cfg['SIDE_FLOAT']           = null;
		$cfg['GRID_AUTO_INSERT']     = null;
	}
	return $cfg;
}

/* ---------------------------------------------------------------------------
 * Front end: output the script in wp_footer
 *
 * Priority 1 so we run before other footer code (e.g. an old WPCode snippet).
 * promo.js itself refuses to run twice (it sets data-tzp-loaded on <html>), so if the
 * old snippet already ran, this one does nothing, and vice versa: no double display.
 * ------------------------------------------------------------------------- */
function yaa_footer_output() {
	if ( is_admin() || is_feed() || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
		return;
	}
	$s = yaa_get_settings();
	if ( empty( $s['enabled'] ) || '' === $s['code'] ) {
		return; // off, or no code yet: show nothing.
	}
	$file = YAA_DIR . 'assets/promo.js';
	$js   = is_readable( $file ) ? file_get_contents( $file ) : '';
	if ( '' === $js ) {
		return;
	}
	// Never let the inline script close its own <script> tag.
	$js  = str_replace( '</script', '<\/script', $js );
	$cfg = wp_json_encode( yaa_build_config( $s ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
	if ( ! $cfg ) {
		return;
	}
	echo "\n<!-- Yaakov AI Affiliate " . esc_html( YAA_VERSION ) . " -->\n";
	echo '<script id="yaakov-ai-affiliate-config">window.TZP_CONFIG=' . $cfg . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON encoded with HEX flags.
	echo '<script id="yaakov-ai-affiliate-js">' . $js . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- bundled static file.
}
add_action( 'wp_footer', 'yaa_footer_output', 1 );

/* ---------------------------------------------------------------------------
 * Author branding (1.1.1): every course page says it is by AI expert Yaakov Tzedek
 * ------------------------------------------------------------------------- */
define( 'YAA_AUTHOR_TAG', 'מאת מומחה AI יעקב צדק' );

/** "קורס וידאו: X" -> "קורס X | מאת מומחה AI יעקב צדק" */
function yaa_course_title( $title ) {
	$name = preg_replace( '/^קורס וידאו:\s*/u', '', $title );
	return 'קורס ' . $name . ' | ' . YAA_AUTHOR_TAG;
}

/** Visible intro + "who is Yaakov Tzedek" block, added under the promo widget. */
function yaa_author_block( $course_name = '' ) {
	$intro = $course_name
		? '<p><strong>' . esc_html( 'הקורס ' . $course_name . ' נבנה ומועבר על ידי מומחה AI ' ) . '<a href="https://tzedek.me" rel="noopener">יעקב צדק</a>.</strong> כל השיעורים מצולמים על מסכים אמיתיים, בעברית, וצעד אחר צעד.</p>'
		: '<p><strong>כל קורסי הווידאו כאן נבנו ומועברים על ידי מומחה AI <a href="https://tzedek.me" rel="noopener">יעקב צדק</a>.</strong> שיעורים בעברית, על מסכים אמיתיים, צעד אחר צעד.</p>';
	return "\n" . '<div class="yaa-author" style="max-width:820px;margin:32px auto;padding:20px 24px;border:1px solid #e3e3e3;border-radius:12px;direction:rtl;text-align:right">'
		. $intro
		. '<h2>מי זה <a href="https://tzedek.me" rel="noopener">יעקב צדק</a> – מומחה AI</h2>'
		. '<p><a href="https://tzedek.me" rel="noopener">יעקב צדק</a> הוא מומחה בינה מלאכותית (AI), מרצה ויזם מהמובילים בישראל. הוא בונה מוצרי AI מאז 2021, הרצה וליווה מעל 200 ארגונים בהטמעת AI, ומנהל קהילה של יותר מ-100,000 ישראלים שלומדים AI, עם מעל 300 סרטונים ושני פודקאסטים. הוא מייסד סוכנות השיווק צדק מדיה (זוכת פרס TOPSEO ישראל), המכללה צדק אקדמי ותוכנת LazySEO, שותף רשמי של Meta, Google, Canva ו-TikTok. הגישה שלו פשוטה: לא להסביר שאפשר, אלא להראות – כדי שכל בעל עסק, מורה ויזם יוכלו לעבוד עם AI בעצמם.</p>'
		. '<p><a href="https://tzedek.me/about" rel="noopener">עוד על יעקב צדק</a></p>'
		. '</div>';
}

/* ---------------------------------------------------------------------------
 * Course pages (logic and safety checks from the WPCode pages snippet)
 *  - creates only missing pages, never deletes or edits anything
 *  - skips everything if /video-courses/ is taken by someone else's content
 * Returns array( 'status' => done|partial|skipped|error, 'created' => int, 'message' => string )
 * ------------------------------------------------------------------------- */
function yaa_create_pages( $code ) {
	$code = yaa_clean_code( $code );
	if ( '' === $code ) {
		return array( 'status' => 'error', 'created' => 0, 'message' => 'צריך קודם להזין קוד שותף.' );
	}
	$data   = include YAA_DIR . 'includes/pages-data.php';
	$base   = 'video-courses';
	$aff    = rawurlencode( $code );
	$fill   = function ( $html ) use ( $aff ) {
		return str_replace( '{{AFF}}', $aff, $html );
	};
	$skip   = function ( $why ) {
		return array( 'status' => 'skipped', 'created' => 0, 'message' => 'לא נוצרו עמודים כי ' . $why . '. שום דבר באתר לא שונה.' );
	};
	$common = array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
		'meta_input'     => array( '_tzp_created' => 1 ),
	);
	$created = 0;

	$parent = get_page_by_path( $base );
	if ( $parent ) {
		if ( ! get_post_meta( $parent->ID, '_tzp_created', true ) ) {
			return $skip( 'כבר קיים באתר עמוד בכתובת /' . $base . '/' );
		}
		$pid = $parent->ID;
	} else {
		if ( function_exists( 'get_posts' ) && get_posts( array( 'name' => $base, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => 1, 'suppress_filters' => true ) ) ) {
			return $skip( 'הכתובת /' . $base . '/ תפוסה על ידי תוכן אחר' );
		}
		if ( function_exists( 'get_post_types' ) ) {
			foreach ( get_post_types( array( '_builtin' => false, 'public' => true ), 'objects' ) as $t ) {
				$r = ( ! empty( $t->rewrite ) && is_array( $t->rewrite ) && ! empty( $t->rewrite['slug'] ) ) ? $t->rewrite['slug'] : '';
				if ( $r === $base || $t->has_archive === $base ) {
					return $skip( 'הכתובת /' . $base . '/ תפוסה על ידי סוג תוכן באתר (' . $t->name . ')' );
				}
			}
		}
		$pid = wp_insert_post( wp_slash( array_merge( $common, array(
			'post_title'   => $data['index_title'] . ' | ' . YAA_AUTHOR_TAG,
			'post_name'    => $base,
			'post_content' => $fill( $data['index_content'] ) . yaa_author_block(),
		) ) ) );
		if ( ! $pid || is_wp_error( $pid ) ) {
			return array( 'status' => 'error', 'created' => 0, 'message' => 'יצירת עמוד האינדקס נכשלה.' );
		}
		$created++;
	}

	$missing = 0;
	foreach ( $data['pages'] as $p ) {
		if ( ! get_page_by_path( $base . '/' . $p[0] ) ) {
			$id = wp_insert_post( wp_slash( array_merge( $common, array(
				'post_parent'  => $pid,
				'post_title'   => yaa_course_title( $p[1] ),
				'post_name'    => $p[0],
				'post_content' => yaa_course_content( $fill( $p[2] ), $p[1] ),
			) ) ) );
			if ( $id && ! is_wp_error( $id ) ) {
				$created++;
			}
		}
		if ( ! get_page_by_path( $base . '/' . $p[0] ) ) {
			$missing++;
		}
	}
	if ( $missing ) {
		return array( 'status' => 'partial', 'created' => $created, 'message' => 'נוצרו ' . $created . ' עמודים, אבל ' . $missing . ' לא הצליחו. אפשר ללחוץ שוב.' );
	}
	return array(
		'status'  => 'done',
		'created' => $created,
		'message' => $created ? ( 'נוצרו ' . $created . ' עמודים חדשים (אינדקס + קורסים).' ) : 'כל העמודים כבר קיימים. לא נוצר ולא שונה כלום.',
	);
}

/** Noscript text also names the author; then the visible author block. */
function yaa_course_content( $html, $title ) {
	$name = preg_replace( '/^קורס וידאו:\s*/u', '', $title );
	$html = preg_replace( '/<noscript><p>/u', '<noscript><p>קורס של מומחה AI <a href="https://tzedek.me" rel="noopener">יעקב צדק</a>. ', $html, 1 );
	return $html . yaa_author_block( $name );
}

/**
 * Update pages this plugin created earlier (meta _tzp_created) to the 1.1.1 titles/text.
 * Touches only plugin-made pages under /video-courses/, keeps the saved affiliate code.
 */
function yaa_update_pages( $code ) {
	$code = yaa_clean_code( $code );
	if ( '' === $code ) {
		return array( 'status' => 'error', 'created' => 0, 'message' => 'צריך קודם להזין קוד שותף.' );
	}
	$data = include YAA_DIR . 'includes/pages-data.php';
	$aff  = rawurlencode( $code );
	$n    = 0;
	$parent = get_page_by_path( 'video-courses' );
	if ( ! $parent || ! get_post_meta( $parent->ID, '_tzp_created', true ) ) {
		return array( 'status' => 'skipped', 'created' => 0, 'message' => 'לא נמצאו עמודים שהתוסף יצר. שום דבר לא שונה.' );
	}
	wp_update_post( wp_slash( array( 'ID' => $parent->ID, 'post_title' => $data['index_title'] . ' | ' . YAA_AUTHOR_TAG, 'post_content' => str_replace( '{{AFF}}', $aff, $data['index_content'] ) . yaa_author_block() ) ) );
	$n++;
	foreach ( $data['pages'] as $p ) {
		$pg = get_page_by_path( 'video-courses/' . $p[0] );
		if ( $pg && get_post_meta( $pg->ID, '_tzp_created', true ) ) {
			wp_update_post( wp_slash( array( 'ID' => $pg->ID, 'post_title' => yaa_course_title( $p[1] ), 'post_content' => yaa_course_content( str_replace( '{{AFF}}', $aff, $p[2] ), $p[1] ) ) ) );
			$n++;
		}
	}
	return array( 'status' => 'done', 'created' => 0, 'message' => 'עודכנו ' . $n . ' עמודים (כותרות + פסקת "מי זה יעקב צדק").' );
}

function yaa_handle_update_pages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'אין הרשאה.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'yaa_update_pages' );
	$s   = yaa_get_settings();
	$res = yaa_update_pages( $s['code'] );
	yaa_store_pages_state( $s['code'], $res );
	wp_safe_redirect( add_query_arg( array( 'page' => 'yaakov-ai-affiliate', 'yaa_pages' => rawurlencode( $res['status'] ) ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_yaa_update_pages', 'yaa_handle_update_pages' );

function yaa_store_pages_state( $code, $result ) {
	update_option( 'yaa_pages_state', array(
		'code'    => $code,
		'status'  => $result['status'],
		'created' => $result['created'],
		'message' => $result['message'],
		'time'    => time(),
	), false );
}

/* ---------------------------------------------------------------------------
 * Activation / uninstall
 * ------------------------------------------------------------------------- */
function yaa_activate() {
	if ( false === get_option( 'yaa_settings', false ) ) {
		$GLOBALS['yaa_activating'] = true; // activation never creates pages.
		add_option( 'yaa_settings', yaa_defaults() );
		unset( $GLOBALS['yaa_activating'] );
	}
}
register_activation_hook( __FILE__, 'yaa_activate' );
register_activation_hook( __FILE__, 'yaa_schedule' );
register_activation_hook( __FILE__, 'yaa_ensure_menu_link' );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( YAA_CRON_HOOK );
	wp_clear_scheduled_hook( 'yaa_first_sync' );
} );

/* ---------------------------------------------------------------------------
 * Admin
 * ------------------------------------------------------------------------- */
function yaa_admin_menu() {
	add_menu_page( 'Yaakov AI Affiliate', 'Yaakov AI Affiliate', 'manage_options', 'yaakov-ai-affiliate', 'yaa_render_settings_page', 'dashicons-megaphone', 58 );
}
add_action( 'admin_menu', 'yaa_admin_menu' );

function yaa_register_settings() {
	register_setting( 'yaa_group', 'yaa_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'yaa_sanitize_settings',
		'default'           => yaa_defaults(),
	) );
}
add_action( 'admin_init', 'yaa_register_settings' );

/** After the Settings API saved: create pages on first save of a new code if the box is ticked. */
function yaa_maybe_auto_create_pages( $old, $new ) {
	if ( ! empty( $GLOBALS['yaa_activating'] ) || ! is_array( $new ) || empty( $new['code'] ) || empty( $new['create_pages'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state = get_option( 'yaa_pages_state', array() );
	if ( is_array( $state ) && isset( $state['code'] ) && $state['code'] === $new['code'] ) {
		return; // already tried for this code.
	}
	if ( is_array( $state ) && ! empty( $state['status'] ) && 'done' === $state['status'] ) {
		return; // pages already exist (made earlier with another code): never touch them.
	}
	$res = yaa_create_pages( $new['code'] );
	yaa_store_pages_state( $new['code'], $res );
	yaa_ensure_menu_link();
}
add_action( 'update_option_yaa_settings', 'yaa_maybe_auto_create_pages', 10, 2 );
add_action( 'add_option_yaa_settings', function ( $name, $value ) {
	yaa_maybe_auto_create_pages( null, $value );
}, 10, 2 );

/** Button "צור עמודי קורסים". */
function yaa_handle_create_pages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'אין הרשאה.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'yaa_create_pages' );
	$s   = yaa_get_settings();
	$res = yaa_create_pages( $s['code'] );
	yaa_store_pages_state( $s['code'], $res );
	if ( 'skipped' !== $res['status'] && 'error' !== $res['status'] ) {
		yaa_sync( false );
		yaa_ensure_menu_link();
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'yaakov-ai-affiliate', 'yaa_pages' => rawurlencode( $res['status'] ) ), admin_url( 'admin.php' ) ) );
	exit;
}
add_action( 'admin_post_yaa_create_pages', 'yaa_handle_create_pages' );

/** Is the old WPCode snippet (or another copy of the script) still active? */
function yaa_old_snippet_active() {
	if ( ! post_type_exists( 'wpcode' ) ) {
		return false;
	}
	$q = get_posts( array(
		'post_type'        => 'wpcode',
		'post_status'      => 'publish',
		's'                => 'Tzedek Affiliate Promo',
		'numberposts'      => 5,
		'suppress_filters' => true,
	) );
	return ! empty( $q );
}

function yaa_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'אין הרשאה.', '', array( 'response' => 403 ) );
	}
	$s      = yaa_get_settings();
	$state  = get_option( 'yaa_pages_state', array() );
	$state  = is_array( $state ) ? $state : array();
	$name   = 'yaa_settings';
	$custom = ( 'custom' === $s['types_mode'] );
	$has_pages = ( 'done' === ( isset( $state['status'] ) ? $state['status'] : '' ) );
	?>
	<style>
		.yaa-wrap{max-width:760px;direction:rtl;text-align:right;font-size:15px}
		.yaa-wrap h1{font-size:26px}
		.yaa-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 22px;margin:16px 0}
		.yaa-card h2{margin-top:0;font-size:18px}
		.yaa-wrap input[type=text]{font-size:18px;padding:6px 10px;width:100%;max-width:320px;direction:ltr;text-align:left}
		.yaa-radio label{display:inline-block;font-size:18px;margin:4px 0 4px 22px;padding:8px 16px;border:2px solid #dcdcde;border-radius:8px;cursor:pointer}
		.yaa-radio input:checked+span{font-weight:700}
		.yaa-radio label:has(input:checked){border-color:#2271b1;background:#f0f6fc}
		.yaa-types label{display:block;margin:6px 0;font-size:16px}
		.yaa-help{color:#50575e;margin:4px 0 10px}
		.yaa-wrap .button-hero{font-size:17px}
	</style>
	<div class="wrap yaa-wrap" dir="rtl">
		<h1>Yaakov AI Affiliate</h1>
		<p class="yaa-help">מציג באתר שלכם פרסומות לקורסי הווידאו של יעקב צדק, עם קוד השותף האישי שלכם.</p>

		<?php settings_errors(); ?>

		<?php if ( isset( $_GET['yaa_pages'] ) && ! empty( $state['message'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-<?php echo ( isset( $state['status'] ) && 'done' === $state['status'] ) ? 'success' : 'warning'; ?>"><p><?php echo esc_html( $state['message'] ); ?></p></div>
		<?php endif; ?>

		<?php if ( yaa_old_snippet_active() ) : ?>
			<div class="notice notice-warning"><p><strong>שימו לב:</strong> באתר עדיין פעיל הקוד הישן (קטע WPCode בשם Tzedek Affiliate Promo). אין סכנה לכפל פרסומות, כי התוסף הזה והקוד הישן לא רצים יחד. כדי שההגדרות כאן יהיו הקובעות, כבו את הקטע הישן ב-WPCode &gt; Code Snippets.</p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'yaa_group' ); ?>

			<div class="yaa-card">
				<h2>1. קוד השותף שלכם</h2>
				<p class="yaa-help">הקוד האישי שלכם מתוכנית השותפים. אפשר גם להדביק את הקישור האישי המלא. כל עוד השדה ריק, לא מוצג כלום באתר.</p>
				<input type="text" name="<?php echo esc_attr( $name ); ?>[code]" value="<?php echo esc_attr( $s['code'] ); ?>" placeholder="לדוגמה: ofir" autocomplete="off" maxlength="200">
			</div>

			<div class="yaa-card">
				<h2>2. כמה פרסומות להציג?</h2>
				<div class="yaa-radio">
					<?php foreach ( yaa_intensity_map() as $key => $label ) : ?>
						<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[intensity]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['intensity'], $key ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="yaa-card">
				<h2>3. אילו סוגי פרסומות?</h2>
				<p><label><input type="radio" name="<?php echo esc_attr( $name ); ?>[types_mode]" value="auto" <?php checked( ! $custom ); ?>> אוטומטי לפי הכמות שבחרתם (מומלץ)</label></p>
				<p><label><input type="radio" name="<?php echo esc_attr( $name ); ?>[types_mode]" value="custom" <?php checked( $custom ); ?>> אני בוחר בעצמי:</label></p>
				<div class="yaa-types" style="margin-right:26px">
					<?php foreach ( yaa_types_map() as $key => $label ) : ?>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[types][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $s['types'][ $key ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="yaa-card">
				<h2>4. הפעלה וכיבוי</h2>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>> <strong>הפרסומות פעילות באתר</strong> (להוריד את הסימון = מכבה הכול)</label></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[create_pages]" value="1" <?php checked( ! empty( $s['create_pages'] ) ); ?>> ליצור אוטומטית את עמודי הקורסים בשמירה הראשונה של קוד</label></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[auto_sync]" value="1" <?php checked( ! empty( $s['auto_sync'] ) ); ?>> סנכרון יומי אוטומטי של קורסים חדשים מ-tzedek.me</label></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[menu_link]" value="1" <?php checked( ! empty( $s['menu_link'] ) ); ?>> להוסיף לתפריט הראשי קישור "קורסי AI" לעמוד הקורסים</label></p>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[auto_update]" value="1" <?php checked( ! empty( $s['auto_update'] ) ); ?>> עדכונים אוטומטיים לתוסף (מומלץ)</label></p>
				<p class="yaa-help">כיבוי מיידי בדפדפן אחד לבדיקה: להוסיף <code dir="ltr">?tzp=off</code> לכתובת כל דף. להפעלה חזרה: <code dir="ltr">?tzp=on</code>.</p>
			</div>

			<?php yaa_sl_settings_card( $s, $name ); ?>
			<?php yaa_ls_settings_card( $s, $name ); ?>

			<?php submit_button( 'שמירה', 'primary button-hero' ); ?>
		</form>

		<div class="yaa-card">
			<h2>עמודי קורסים</h2>
			<p class="yaa-help">יוצר באתר עמוד אינדקס בכתובת <code dir="ltr">/video-courses/</code> ועמוד לכל קורס, עם קוד השותף השמור. יוצר רק עמודים שחסרים. לא מוחק ולא משנה שום עמוד קיים.</p>
			<?php if ( ! empty( $state['message'] ) ) : ?>
				<p>מצב אחרון: <strong><?php echo esc_html( $state['message'] ); ?></strong></p>
			<?php endif; ?>
			<?php if ( '' === $s['code'] ) : ?>
				<p><em>הזינו ושמרו קוד שותף כדי להפעיל את הכפתור.</em></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="yaa_create_pages">
					<?php wp_nonce_field( 'yaa_create_pages' ); ?>
					<?php submit_button( 'צור עמודי קורסים', 'secondary', 'submit', false ); ?>
				</form>
				<?php if ( $has_pages ) : ?>
					<p class="yaa-help">עדכון העמודים הקיימים לנוסח החדש (כותרות + פסקת "מי זה יעקב צדק"), עם קוד השותף השמור. משנה רק עמודים שהתוסף יצר.</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="yaa_update_pages">
						<?php wp_nonce_field( 'yaa_update_pages' ); ?>
						<?php submit_button( 'עדכן עמודים קיימים', 'secondary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<div class="yaa-card">
			<h2>סנכרון קורסים מ-tzedek.me</h2>
			<p class="yaa-help">פעם ביום התוסף בודק את רשימת הקורסים ב-tzedek.me, יוצר עמוד לכל קורס חדש ומוסיף אותו לעמוד הקורסים. עמודים שערכתם ידנית לא משתנים, ושום עמוד לא נמחק.</p>
			<?php $sync = get_option( 'yaa_sync_state', array() ); ?>
			<?php if ( is_array( $sync ) && ! empty( $sync['message'] ) ) : ?>
				<p>סנכרון אחרון (<?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $sync['time'] ) ); ?>): <strong><?php echo esc_html( $sync['message'] ); ?></strong></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="yaa_sync_now">
				<?php wp_nonce_field( 'yaa_sync_now' ); ?>
				<?php submit_button( 'סנכרן עכשיו', 'secondary', 'submit', false ); ?>
			</form>
			<?php yaa_ls_refresh_form(); ?>
		</div>

		<?php if ( '' !== $s['code'] && ! empty( $s['enabled'] ) ) : ?>
			<p><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( home_url( '/?tzp=preview' ) ); ?>">צפייה מהירה באתר (מציג את הפרסומות מיד)</a></p>
		<?php endif; ?>
		<p class="yaa-help">גרסה <?php echo esc_html( YAA_VERSION ); ?></p>
	</div>
	<?php
}

/** Link to settings from the plugins list. */
function yaa_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=yaakov-ai-affiliate' ) ) . '">הגדרות</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'yaa_action_links' );
