<?php
// Page builders (Elementor single-post templates, block themes, Divi...): the card must appear even when
// the post body is rendered outside the main loop, exactly once, never in excerpts / wp_head / other posts.
// Run: wp eval-file tests/sample-lesson-builders-test.php   (local WP + SQLite; HTTP to tzedek.me is stubbed)
$GLOBALS['yaa_t_fail'] = 0;
function t( $ok, $msg ) { echo ( $ok ? 'PASS ' : 'FAIL ' ) . $msg . "\n"; if ( ! $ok ) { $GLOBALS['yaa_t_fail']++; } }
$GLOBALS['yaa_t_resp'] = array(
	'ok' => true, 'active' => true, 'pick' => 'match',
	'course' => array( 'slug' => 'lovable', 'title' => 'קורס וידאו: Lovable' ),
	'lesson' => array( 'slug' => 'intro', 'title' => 'שיעור פתיחה', 'summary' => 'סיכום קצר', 'minutes' => 6,
		'poster' => 'https://media.tzedek.me/posters/lovable.jpg', 'video' => 'https://media.tzedek.me/free/lovable-1.mp4' ),
	'cta' => array( 'label' => 'המשך ללמוד', 'href' => 'https://tzedek.me/course/lovable?aff=TESTX&utm_source=affiliate&utm_medium=sample-lesson' ),
	'text' => array( 'eyebrow' => 'שיעור לדוגמה, בחינם', 'from' => 'מתוך קורס Lovable', 'note' => '' ),
	'track' => 'https://tzedek.me/api/sample-lesson/event',
);
add_filter( 'pre_http_request', function ( $pre, $a, $url ) {
	if ( 0 !== strpos( $url, 'https://tzedek.me/api/sample-lesson' ) ) { return $pre; }
	return array( 'headers' => array(), 'body' => wp_json_encode( $GLOBALS['yaa_t_resp'] ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );

$base = yaa_get_settings();
update_option( 'yaa_settings', array_merge( $base, array( 'code' => 'TESTX', 'enabled' => 1, 'sl_mode' => 'auto', 'sl_position' => 3, 'create_pages' => 0, 'auto_sync' => 0, 'menu_link' => 0 ) ) );

function cards( $html ) { return substr_count( $html, 'class="yaa-sl"' ); }
function reset_state() { yaa_sl_state( false ); delete_transient( 'yaa_sl_nothing' ); }
/** Main query is the single post, but the loop was NOT started (the_post() never called): what builders do. */
function main_query_without_loop( $pid ) {
	$GLOBALS['wp_query']     = new WP_Query( array( 'p' => $pid ) );
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
	$GLOBALS['post']         = get_post( $pid );
	setup_postdata( $GLOBALS['post'] );
}
$long = '';
for ( $i = 1; $i <= 8; $i++ ) { $long .= "<p>פסקה מספר $i על בינה מלאכותית ו-Lovable.</p>\n"; }
$pid   = wp_insert_post( array( 'post_title' => 'בניית אפליקציה עם Lovable', 'post_content' => $long, 'post_status' => 'publish', 'post_type' => 'post' ) );
$other = wp_insert_post( array( 'post_title' => 'פוסט אחר', 'post_content' => $long, 'post_status' => 'publish', 'post_type' => 'post' ) );
$pg    = wp_insert_post( array( 'post_title' => 'עמוד', 'post_content' => $long, 'post_status' => 'publish', 'post_type' => 'page' ) );
$before = get_post_field( 'post_content', $pid );

// 1. Elementor-like: the post body rendered outside the loop
reset_state();
main_query_without_loop( $pid );
t( false === in_the_loop(), 'sanity: in_the_loop() is false (builder situation)' );
$out = apply_filters( 'the_content', $before );
t( 1 === cards( $out ), 'card rendered although in_the_loop() is false' );
t( (bool) preg_match( '/פסקה מספר 3[^<]*<\/p>\s*<aside class="yaa-sl"/u', $out ), 'card right after paragraph 3' );
$out2 = apply_filters( 'the_content', $before );
t( 0 === cards( $out2 ), 'second the_content call in the same request does not double-insert' );
t( true === yaa_sl_state(), 'state flag set after the insert' );
t( 0 === strpos( yaa_sl_fallback_markup(), '<template id="yaa-sl-fallback"' ), '1.5.2: JS fallback template is printed even when the server already inserted the card (the script skips it if the card is on the page)' );
t( false === stripos( $out, 'rel=' ), 'card has no rel attribute at all (follow link)' );

// 2. Not the queried post (related posts / loop grid items inside the template)
reset_state();
main_query_without_loop( $pid );
$GLOBALS['post'] = get_post( $other ); setup_postdata( $GLOBALS['post'] );
t( 0 === cards( apply_filters( 'the_content', $long ) ), 'another post (not the queried one) gets no card' );
t( false === yaa_sl_state(), 'and does not consume the once-per-request flag' );
$GLOBALS['post'] = get_post( $pid ); setup_postdata( $GLOBALS['post'] );
t( 1 === cards( apply_filters( 'the_content', $long ) ), 'the real post still gets its card afterwards' );

// 3. SEO plugins read the content inside wp_head: no card there, flag untouched
reset_state();
main_query_without_loop( $pid );
$seen = array();
$cb = function () use ( $long, &$seen ) { $seen[] = cards( apply_filters( 'the_content', $long ) ); };
add_action( 'wp_head', $cb, 99 );
ob_start(); do_action( 'wp_head' ); ob_end_clean();
remove_action( 'wp_head', $cb, 99 );
t( array( 0 ) === $seen, 'no card while wp_head runs' );
t( false === yaa_sl_state(), 'wp_head read does not consume the flag' );
t( 1 === cards( apply_filters( 'the_content', $long ) ), 'card still inserted in the real body after wp_head' );

// 4. Excerpts are never touched
reset_state();
main_query_without_loop( $pid );
$p2 = get_post( $pid ); $p2->post_excerpt = '';
$ex = get_the_excerpt( $p2 );
t( 0 === cards( $ex ) && false === strpos( $ex, 'yaa-sl' ), 'auto excerpt has no card' );
t( false === yaa_sl_state(), 'excerpt does not consume the flag' );

// 5. Not a single post: archive, page
reset_state();
$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 5 ) ); $GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$GLOBALS['post'] = get_post( $pid ); setup_postdata( $GLOBALS['post'] );
t( 0 === cards( apply_filters( 'the_content', $long ) ), 'archive/list request: no card' );
t( '' === yaa_sl_fallback_markup(), 'archive/list request: no fallback template' );
reset_state();
main_query_without_loop( $pg );
t( 0 === cards( apply_filters( 'the_content', $long ) ), 'static page: no card' );

// 6. JS fallback template when the server could not insert
reset_state();
main_query_without_loop( $pid );
$fb = yaa_sl_fallback_markup();
t( 0 === strpos( $fb, '<template id="yaa-sl-fallback"' ), 'fallback template printed when nothing was inserted' );
t( 1 === cards( $fb ) && false !== strpos( $fb, 'data-after="3"' ), 'fallback holds exactly one card and the position' );
t( (bool) preg_match( '/<a class="yaa-sl-cta" href="https:\/\/tzedek\.me\/course\/lovable\?aff=TESTX[^"]*" data-tz-aff="1">/', $fb ), 'fallback CTA keeps the affiliate code' );
t( false === stripos( $fb, 'rel=' ) && false === stripos( $fb, 'nofollow' ) && false === stripos( $fb, 'sponsored' ) && false === stripos( $fb, 'ugc' ), 'fallback has no nofollow/sponsored/ugc' );
t( false === yaa_sl_state(), 'building the fallback does not mark the card as shown' );

// 7. Switches: off / inactive / disabled -> neither card nor fallback
foreach ( array( 'off', 'inactive', 'disabled' ) as $sc ) {
	reset_state();
	$o = yaa_get_settings();
	$resp = $GLOBALS['yaa_t_resp'];
	if ( 'off' === $sc ) { $o['sl_mode'] = 'off'; }
	if ( 'disabled' === $sc ) { $o['enabled'] = 0; }
	if ( 'inactive' === $sc ) { $GLOBALS['yaa_t_resp']['active'] = false; $GLOBALS['yaa_t_resp']['reason'] = 'rollout-off'; $o['sl_course'] = 'zz' . $sc; }
	update_option( 'yaa_settings', $o );
	main_query_without_loop( $pid );
	t( 0 === cards( apply_filters( 'the_content', $long ) ) && '' === yaa_sl_fallback_markup(), "$sc: no card, no fallback" );
	$GLOBALS['yaa_t_resp'] = $resp;
	update_option( 'yaa_settings', array_merge( $base, array( 'code' => 'TESTX', 'enabled' => 1, 'sl_mode' => 'auto', 'sl_position' => 3, 'create_pages' => 0, 'auto_sync' => 0, 'menu_link' => 0 ) ) );
}

// 8. Builder editor / preview screens never get the card
reset_state();
main_query_without_loop( $pid );
$_GET['elementor-preview'] = '123';
t( 0 === cards( apply_filters( 'the_content', $long ) ) && '' === yaa_sl_fallback_markup(), 'Elementor editor preview: no card, no fallback' );
unset( $_GET['elementor-preview'] );

// 9. Existing in-loop behaviour (classic themes) is unchanged
reset_state();
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $pid ) ); $GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$GLOBALS['wp_query']->the_post();
ob_start(); the_content(); $page = ob_get_clean();
t( true === in_the_loop() && 1 === cards( $page ), 'classic loop: card inserted once' );

// 9b. 1.5.2: an earlier the_content call on the queried post inserted the card, but a builder threw that
// output away and rendered the body again. The body has no card, so the footer template must still be printed.
reset_state();
main_query_without_loop( $pid );
$discarded = apply_filters( 'the_content', $long );
t( 1 === cards( $discarded ) && true === yaa_sl_state(), 'discarded case: the earlier the_content call inserted the card and set the flag' );
unset( $discarded );
$rendered = apply_filters( 'the_content', $long );
t( 0 === cards( $rendered ), 'discarded case: the Elementor render afterwards has no card (once per request)' );
$fb = yaa_sl_fallback_markup();
t( 0 === strpos( $fb, '<template id="yaa-sl-fallback"' ) && 1 === cards( $fb ), 'discarded case: footer fallback template is still printed' );
ob_start();
yaa_sl_print_fallback();
$printed = ob_get_clean();
t( false !== strpos( $printed, '<template id="yaa-sl-fallback"' ) && false === strpos( $printed, 'yaa-sl: none' ), 'discarded case: wp_footer prints the template and no "none" comment' );

// 9c. 1.5.2: diagnostics when no card can be shown
reset_state();
delete_option( 'yaa_sl_last_status' );
main_query_without_loop( $pid );
$resp = $GLOBALS['yaa_t_resp'];
$GLOBALS['yaa_t_resp']['active'] = false;
$GLOBALS['yaa_t_resp']['reason'] = 'rollout-off';
$o = yaa_get_settings();
update_option( 'yaa_settings', array_merge( $o, array( 'sl_course' => 'zzdiag' ) ) ); // new cache key
ob_start();
yaa_sl_print_fallback();
$printed = ob_get_clean();
t( false !== strpos( $printed, '<!-- yaa-sl: none (api-inactive:rollout-off) -->' ), 'diagnostics: API inactive -> <!-- yaa-sl: none (api-inactive:rollout-off) -->' );
t( false === strpos( $printed, 'yaa-sl-remote' ), '1.5.3: no browser fallback when tzedek.me answered that the card is inactive' );
$last = get_option( 'yaa_sl_last_status' );
t( is_array( $last ) && 'api-inactive:rollout-off' === $last['reason'] && (int) $last['post'] === (int) $pid, 'diagnostics: reason saved in option yaa_sl_last_status' );
t( false === strpos( $printed, 'TESTX' ) && false === strpos( (string) wp_json_encode( $last ), 'TESTX' ), 'diagnostics: no affiliate code in the comment or the saved status' );
$GLOBALS['yaa_t_resp'] = $resp;
update_option( 'yaa_settings', $o );

reset_state();
main_query_without_loop( $pid );
add_filter( 'pre_http_request', $yaa_t_err = function ( $pre, $a, $url ) {
	if ( 0 !== strpos( $url, 'https://tzedek.me/api/sample-lesson' ) ) { return $pre; }
	return new WP_Error( 'http_request_failed', 'cURL error 28: timeout for ' . $url );
}, 20, 3 );
update_option( 'yaa_settings', array_merge( $o, array( 'sl_course' => 'zzerr' ) ) );
ob_start();
yaa_sl_print_fallback();
$printed = ob_get_clean();
remove_filter( 'pre_http_request', $yaa_t_err, 20 );
t( false !== strpos( $printed, '<!-- yaa-sl: none (http-error:http_request_failed) -->' ), 'diagnostics: connection error -> http-error:http_request_failed' );
$comment_only = preg_replace( '/<div id="yaa-sl-remote"[^>]*><\/div>/', '', $printed );
t( false === strpos( $comment_only, 'TESTX' ) && false === strpos( $comment_only, 'tzedek.me/api' ), 'diagnostics: error comment has no code and no request URL' );
t( 1 === substr_count( $printed, '<div id="yaa-sl-remote"' ) && false !== strpos( $printed, 'data-api="https://tzedek.me/api/sample-lesson?' ), '1.5.3: connection error -> browser fallback element with the API request' );
t( (bool) preg_match( '/id="yaa-sl-remote"[^>]*data-after="3"/', $printed ), '1.5.3: browser fallback carries the paragraph position' );
update_option( 'yaa_settings', $o );

reset_state();
main_query_without_loop( $pid );
add_filter( 'pre_http_request', $yaa_t_503 = function ( $pre, $a, $url ) {
	if ( 0 !== strpos( $url, 'https://tzedek.me/api/sample-lesson' ) ) { return $pre; }
	return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 503, 'message' => 'x' ), 'cookies' => array(), 'filename' => null );
}, 20, 3 );
update_option( 'yaa_settings', array_merge( $o, array( 'sl_course' => 'zz503' ) ) );
ob_start();
yaa_sl_print_fallback();
$printed = ob_get_clean();
remove_filter( 'pre_http_request', $yaa_t_503, 20 );
t( false !== strpos( $printed, '<!-- yaa-sl: none (http-status-503) -->' ), 'diagnostics: HTTP 503 -> http-status-503' );
update_option( 'yaa_settings', $o );

reset_state();
main_query_without_loop( $pid );
apply_filters( 'the_content', $long );
ob_start();
yaa_sl_print_fallback();
$printed = ob_get_clean();
t( false !== strpos( $printed, '<template id="yaa-sl-fallback"' ) && false === strpos( $printed, 'yaa-sl: none' ), 'diagnostics: card available -> template, no "none" comment' );
$last = get_option( 'yaa_sl_last_status' );
t( is_array( $last ) && 'shown' === $last['reason'], 'diagnostics: status "shown" saved when the card is available' );
delete_option( 'yaa_sl_last_status' );

// 10. Release hygiene
$main = file_get_contents( YAA_FILE );
$readme = file_get_contents( dirname( YAA_FILE ) . '/readme.txt' );
t( preg_match( '/Version:\s+1\.5\.3/', $main ) && "1.5.3" === YAA_VERSION, 'plugin header + YAA_VERSION are 1.5.3' );
t( (bool) preg_match( '/Stable tag:\s*1\.5\.3/', $readme ) && false !== strpos( $readme, '= 1.5.3 =' ), 'readme stable tag + changelog 1.5.3' );
t( get_post_field( 'post_content', $pid ) === $before, 'post content in DB unchanged' );

foreach ( array( $pid, $other, $pg ) as $d ) { wp_delete_post( $d, true ); }
update_option( 'yaa_settings', $base );
echo $GLOBALS['yaa_t_fail'] ? "FAILED {$GLOBALS['yaa_t_fail']}\n" : "ALL PASS (builders)\n";
