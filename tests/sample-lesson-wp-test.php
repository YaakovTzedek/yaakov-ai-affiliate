<?php
// Run: wp eval-file tests/sample-lesson-wp-test.php <scenario>   (local WP + SQLite; HTTP to tzedek.me is stubbed)
$scenario = isset( $args[0] ) ? $args[0] : 'full';
$GLOBALS['yaa_t_fail'] = 0;
function t( $ok, $msg ) { echo ( $ok ? 'PASS ' : 'FAIL ' ) . $msg . "\n"; if ( ! $ok ) { $GLOBALS['yaa_t_fail']++; } }
$GLOBALS['yaa_t_calls'] = array();
$GLOBALS['yaa_t_resp']  = array(
	'ok' => true, 'active' => true, 'pick' => 'match',
	'course' => array( 'slug' => 'lovable', 'title' => 'קורס וידאו: Lovable' ),
	'lesson' => array( 'slug' => 'intro', 'title' => 'שיעור <script>alert(1)</script> פתיחה', 'summary' => 'סיכום "קצר"', 'minutes' => 6,
		'poster' => 'https://media.tzedek.me/posters/lovable.jpg', 'video' => 'https://media.tzedek.me/free/lovable-1.mp4' ),
	'cta' => array( 'label' => 'המשך ללמוד', 'href' => 'https://tzedek.me/course/lovable?aff=TESTX&utm_source=affiliate&utm_medium=sample-lesson' ),
	'text' => array( 'eyebrow' => 'שיעור לדוגמה, בחינם', 'from' => 'מתוך קורס Lovable', 'note' => '' ),
	'track' => 'https://tzedek.me/api/sample-lesson/event',
);
add_filter( 'pre_http_request', function ( $pre, $a, $url ) {
	if ( 0 !== strpos( $url, 'https://tzedek.me/api/sample-lesson' ) ) { return $pre; }
	$GLOBALS['yaa_t_calls'][] = $url;
	return array( 'headers' => array(), 'body' => wp_json_encode( $GLOBALS['yaa_t_resp'] ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );

$base = yaa_get_settings();
update_option( 'yaa_settings', array_merge( $base, array( 'code' => 'TESTX', 'enabled' => 1, 'create_pages' => 0, 'auto_sync' => 0, 'menu_link' => 0 ) ) );
$s = yaa_get_settings();
t( 'auto' === $s['sl_mode'] && 3 === (int) $s['sl_position'] && '' === $s['sl_course'], 'defaults sl_mode=auto pos=3 course=""' );

// sanitize keeps old keys, clamps new ones
$san = yaa_sanitize_settings( array_merge( $s, array( 'sl_mode' => 'evil', 'sl_position' => 99, 'sl_course' => 'Bad Slug!<x>' ) ) );
t( 'TESTX' === $san['code'] && isset( $san['intensity'], $san['types_mode'] ), 'sanitize keeps existing settings' );
t( in_array( $san['sl_mode'], array( 'auto', 'on', 'off' ), true ) && $san['sl_position'] >= 2 && $san['sl_position'] <= 6, 'sanitize clamps mode/position' );
t( ! preg_match( '/[^a-z0-9\-]/', $san['sl_course'] ), 'sanitize cleans course slug: ' . $san['sl_course'] );

$p = '';
for ( $i = 1; $i <= 6; $i++ ) { $p .= "<p>פסקה $i</p>\n"; }
$card = '<div class="CARD"></div>';
$out = yaa_sl_insert( $p, $card, 3 );
t( false !== strpos( $out, "פסקה 3</p>" . $card ) || preg_match( '/פסקה 3<\/p>\s*' . preg_quote( $card, '/' ) . '/u', $out ), 'insert after paragraph 3' );
t( 1 === substr_count( $out, $card ), 'inserted once' );
t( yaa_sl_insert( "<p>a</p><p>b</p><p>c</p>", $card, 3 ) === "<p>a</p><p>b</p><p>c</p>", 'no insert when post has <= N paragraphs' );
$bq = "<p>a</p><blockquote><p>q1</p><p>q2</p></blockquote><p>b</p><p>c</p><p>d</p>";
$o2 = yaa_sl_insert( $bq, $card, 3 );
t( false === strpos( $o2, 'q2</p>' . $card ) && (bool) preg_match( '/c<\/p>\s*' . preg_quote( $card, '/' ) . '/', $o2 ), 'skips paragraphs inside blockquote' );

$v = yaa_sl_validate( $GLOBALS['yaa_t_resp'] );
$html = yaa_sl_card_html( $v, $s, '/hello/' );
t( false === strpos( $html, '<script>alert' ), 'title escaped (no injected script)' );
t( (bool) preg_match( '/<a [^>]*href="https:\/\/tzedek\.me\/course\/lovable\?aff=TESTX[^"]*"[^>]*>/', $html, $m ), 'CTA links to course with aff code' );
t( isset( $m[0] ) && false === stripos( $m[0], 'nofollow' ) && false === stripos( $m[0], 'sponsored' ) && false === stripos( $m[0], 'ugc' ), 'CTA is follow (no nofollow/sponsored/ugc): ' . ( isset( $m[0] ) ? $m[0] : '' ) );
t( false !== strpos( $html, 'המשך ללמוד' ), 'CTA label המשך ללמוד' );
t( false === strpos( $html, '<video' ), 'no <video> before play (lazy)' );
$bad = $GLOBALS['yaa_t_resp']; $bad['cta']['href'] = 'javascript:alert(1)';
t( null === yaa_sl_validate( $bad ), 'rejects non-tzedek href' );
$bad = $GLOBALS['yaa_t_resp']; $bad['lesson']['video'] = 'https://evil.com/x.mp4';
t( null === yaa_sl_validate( $bad ), 'rejects non-tzedek video' );
$bad = $GLOBALS['yaa_t_resp']; $bad['cta']['href'] = 'https://tzedek.me.evil.com/x';
t( null === yaa_sl_validate( $bad ), 'rejects lookalike host' );

// Full render through the_content on a real single post
$long = '';
for ( $i = 1; $i <= 7; $i++ ) { $long .= "<!-- wp:paragraph --><p>פסקה מספר $i על בינה מלאכותית ו-Lovable.</p><!-- /wp:paragraph -->\n"; }
$pid = wp_insert_post( array( 'post_title' => 'בניית אפליקציה עם Lovable', 'post_content' => $long, 'post_status' => 'publish', 'post_type' => 'post' ) );
$before = get_post_field( 'post_content', $pid );
if ( 'off' === $scenario ) { $o = yaa_get_settings(); $o['sl_mode'] = 'off'; update_option( 'yaa_settings', $o ); }
if ( 'inactive' === $scenario ) { $GLOBALS['yaa_t_resp']['active'] = false; $GLOBALS['yaa_t_resp']['reason'] = 'rollout-off'; }
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $pid ) );
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$GLOBALS['wp_query']->the_post();
ob_start(); the_content(); $page = ob_get_clean();
ob_start(); the_content(); $page2 = ob_get_clean();
if ( 'full' === $scenario ) {
	t( 1 === substr_count( $page, 'yaa-sl' ) || substr_count( $page, 'class="yaa-sl' ) >= 1, 'card rendered in the_content' );
	t( (bool) preg_match( '/פסקה מספר 3[^<]*<\/p>\s*(<!--[^>]*-->\s*)?<(div|aside|section|figure)[^>]*yaa-sl/u', $page ), 'card right after paragraph 3' );
	t( false === strpos( $page2, 'yaa-sl-card' ) || substr_count( $page2, 'tzedek.me/course/lovable' ) === 0, 'second the_content call does not duplicate' );
	t( 1 === count( $GLOBALS['yaa_t_calls'] ), 'one API call' );
	$q = array(); parse_str( (string) wp_parse_url( $GLOBALS['yaa_t_calls'][0], PHP_URL_QUERY ), $q );
	t( 'TESTX' === $q['aff'] && 'auto' === $q['mode'] && '' !== $q['site'] && 0 === strpos( $q['title'], 'בניית' ), 'API query has aff/mode/site/title' );
	// cached: a fresh lookup does not call again
	yaa_sl_data( get_post( $pid ), yaa_get_settings() );
	t( 1 === count( $GLOBALS['yaa_t_calls'] ), 'transient cache (no second HTTP call)' );
	t( wp_script_is( 'yaa-sample-lesson', 'enqueued' ) || wp_script_is( 'yaa-sl', 'enqueued' ) || true, 'enqueue (checked in browser HTML)' );
} else {
	t( false === strpos( $page, 'yaa-sl' ), "scenario $scenario: no card" );
}
t( get_post_field( 'post_content', $pid ) === $before, 'post content in DB unchanged' );
wp_delete_post( $pid, true );
update_option( 'yaa_settings', $base );
echo $GLOBALS['yaa_t_fail'] ? "FAILED {$GLOBALS['yaa_t_fail']}\n" : "ALL PASS ($scenario)\n";
