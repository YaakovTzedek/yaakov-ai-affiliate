<?php
/**
 * 1.6.0 lesson pages. Run on a local WordPress with the plugin active:
 *   wp eval-file tests/lessons-wp-test.php /path/to/feed.json
 * (feed.json: a saved copy of https://tzedek.me/api/affiliate/lessons). Nothing leaves the machine.
 */
$fail = 0;
$ok = function ( $cond, $name ) use ( &$fail ) {
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) { $fail++; }
};
$file = isset( $args[0] ) ? $args[0] : '';
$body = $file && is_readable( $file ) ? file_get_contents( $file ) : '';
$ok( '' !== $body, 'feed fixture readable' );
$p = yaa_ls_parse( $body );
$ok( is_array( $p ) && count( $p['courses'] ) >= 3, 'parse: courses' );
$ok( yaa_ls_parse( '{"courses":[]}' ) === null && yaa_ls_parse( 'nope' ) === null, 'parse: broken feed rejected' );
$bad = json_decode( $body, true );
$bad['courses'][0]['lessons'][0]['url'] = 'https://evil.example/x';
$bad['courses'][0]['lessons'][1]['slug'] = '../x';
$pb = yaa_ls_parse( wp_json_encode( $bad ) );
$first = reset( $pb['courses'] );
$ok( count( $first['lessons'] ) === count( $bad['courses'][0]['lessons'] ) - 2, 'parse: foreign URL and bad slug dropped' );
$ok( in_array( 'aibox.co.il', $p['exclude'], true ), 'exclude list has aibox.co.il' );
$all = wp_json_encode( $p, JSON_UNESCAPED_UNICODE );
$ok( ! preg_match( '/[\x{2013}\x{2014}]/u', $all ), 'no en/em dashes in stored text' );
$c = reset( $p['courses'] );
$l = $c['lessons'][0];
$html = yaa_ls_lesson_html( array( 'type' => 'lesson', 'course' => $c, 'lesson' => $l, 'i' => 0 ) );
$ok( false !== strpos( $html, esc_url( add_query_arg( 'aff', rawurlencode( yaa_get_settings()['code'] ), $l['url'] ) ) ), 'lesson links to its canonical URL with ?aff=' );
$ok( ! preg_match( '/rel=["\'][^"\']*(nofollow|sponsored|ugc)/i', $html ), 'no nofollow / sponsored / ugc' );
$schema = yaa_ls_schema( array( 'type' => 'lesson', 'course' => $c, 'lesson' => $l, 'i' => 0 ) );
$types = wp_list_pluck( $schema['@graph'], '@type' );
$ok( in_array( 'BreadcrumbList', $types, true ) && ( in_array( 'VideoObject', $types, true ) || in_array( 'LearningResource', $types, true ) ), 'schema: lesson node + breadcrumbs' );
foreach ( $schema['@graph'] as $n ) {
	if ( 'VideoObject' === $n['@type'] ) {
		$ok( ! empty( $n['thumbnailUrl'] ) && ! empty( $n['uploadDate'] ) && ! empty( $n['name'] ) && ! empty( $n['description'] ), 'VideoObject required fields' );
	}
}
$ok( null !== json_decode( wp_json_encode( $schema ) ), 'schema is valid JSON' );
echo $fail ? "FAILED $fail\n" : "ALL PASS\n";
