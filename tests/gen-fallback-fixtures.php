<?php
// Writes the fallback <template> and a card as the plugin renders them. Run: mkdir -p /tmp/yaa-sl-fixtures && wp eval-file tests/gen-fallback-fixtures.php
add_filter( 'pre_http_request', function ( $pre, $a, $url ) {
	if ( 0 !== strpos( $url, 'https://tzedek.me/api/sample-lesson' ) ) { return $pre; }
	$r = array( 'ok' => true, 'active' => true, 'course' => array( 'slug' => 'lovable', 'title' => 'x' ), 'lesson' => array( 'slug' => 'i', 'title' => 'שיעור פתיחה', 'video' => 'https://media.tzedek.me/a.mp4', 'poster' => '', 'summary' => 'סיכום', 'minutes' => 5 ), 'cta' => array( 'label' => 'המשך ללמוד', 'href' => 'https://tzedek.me/course/lovable?aff=TESTX' ), 'text' => array(), 'track' => 'https://tzedek.me/api/sample-lesson/event' );
	return array( 'headers' => array(), 'body' => wp_json_encode( $r ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
}, 10, 3 );
update_option( 'yaa_settings', array_merge( yaa_get_settings(), array( 'code' => 'TESTX', 'enabled' => 1, 'sl_mode' => 'auto', 'sl_position' => 3 ) ) );
$pid = wp_insert_post( array( 'post_title' => 'x', 'post_content' => '<p>a</p>', 'post_status' => 'publish' ) );
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $pid ) ); $GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$GLOBALS['post'] = get_post( $pid ); setup_postdata( $GLOBALS['post'] );
yaa_sl_state( false );
file_put_contents( ( getenv( 'FIXDIR' ) ?: '/tmp/yaa-sl-fixtures' ) . '/fallback.html', yaa_sl_fallback_markup() );
$d = yaa_sl_data( get_post( $pid ), yaa_get_settings() );
file_put_contents( ( getenv( 'FIXDIR' ) ?: '/tmp/yaa-sl-fixtures' ) . '/card.html', yaa_sl_card_html( $d, yaa_get_settings(), '/x/' ) );
wp_delete_post( $pid, true );
echo "ok\n";
