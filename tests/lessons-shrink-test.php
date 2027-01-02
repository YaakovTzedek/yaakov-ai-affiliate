<?php
/**
 * 1.6.2 shrink guard. Run on a local WordPress with the plugin active:
 *   wp eval-file tests/lessons-shrink-test.php /path/to/full-feed.json /path/to/partial-feed.json
 * HTTP is stubbed (pre_http_request); nothing leaves the machine. Leaves the full catalog stored.
 */
$fail = 0;
$ok = function ( $cond, $name ) use ( &$fail ) {
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) { $fail++; }
};
$full    = file_get_contents( $args[0] );
$partial = file_get_contents( $args[1] );
$pf = yaa_ls_parse( $full );
$pp = yaa_ls_parse( $partial );
$ok( $pf && $pp && count( $pf['courses'] ) > count( $pp['courses'] ) * 2, 'fixtures: full and partial' );
$nf = yaa_ls_parsed_counts( $pf );

$bodies = array( 'https://full.test/l.json' => $full, 'https://partial.test/l.json' => $partial, 'https://down.test/l.json' => null );
add_filter( 'pre_http_request', function ( $pre, $a, $url ) use ( $bodies ) {
	if ( ! array_key_exists( $url, $bodies ) ) { return $pre; }
	if ( null === $bodies[ $url ] ) { return array( 'headers' => array(), 'body' => '{"ok":false,"error":"feed-incomplete"}', 'response' => array( 'code' => 503, 'message' => 'x' ), 'cookies' => array() ); }
	return array( 'headers' => array(), 'body' => $bodies[ $url ], 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
}, 10, 3 );
$urls = array();
add_filter( 'yaa_ls_feed_urls', function () use ( &$urls ) { return $urls; } );

yaa_ls_store( $pf, 'test' );
$ok( yaa_ls_stored_counts() === $nf, 'stored full catalog' );

$urls = array( 'https://partial.test/l.json', 'https://full.test/l.json' );
$st = yaa_ls_refresh();
$idx = yaa_ls_index();
$ok( $st['ok'] && 'full.test' === $idx['source'] && yaa_ls_stored_counts() === $nf, 'partial primary skipped, full mirror stored' );
$ok( false !== strpos( implode( ' ', $st['errors'] ), 'much smaller' ), 'skip is reported in the status' );

$urls = array( 'https://partial.test/l.json' );
$st = yaa_ls_refresh();
$ok( ! $st['ok'] && yaa_ls_stored_counts() === $nf, 'only a partial feed: the full list stays' );
$ok( false !== get_option( 'yaa_ls_c_' . array_keys( $pf['courses'] )[ count( $pf['courses'] ) - 1 ] ), 'a course missing from the partial feed keeps its data' );

$urls = array( 'https://down.test/l.json', 'https://full.test/l.json' );
$st = yaa_ls_refresh();
$ok( $st['ok'] && 'full.test' === yaa_ls_index()['source'], '503 from tzedek.me: mirror used' );

$urls = array( 'https://partial.test/l.json' );
$st = yaa_ls_refresh( true );
$ok( $st['ok'] && yaa_ls_stored_counts() === yaa_ls_parsed_counts( $pp ), 'admin refresh (force) stores a smaller feed' );

$ok( yaa_ls_seed_bundled() === false, 'seed without if_bigger: catalog exists, untouched' );
update_option( 'yaa_ls_recheck', 1, false );
$ok( yaa_ls_recheck_bundled() === true, 'after update: partial stored list replaced by the bundled copy' );
$b = yaa_ls_stored_counts();
$ok( $b[0] >= 150 && $b[1] >= 3300, 'bundled copy is the full catalog (' . $b[0] . '/' . $b[1] . ')' );
$ok( ! get_option( 'yaa_ls_recheck' ) && yaa_ls_needs_fetch(), 'recheck flag cleared, fetch due' );
$ok( yaa_ls_seed_bundled( true ) === false, 'bundled not re-stored over an equal catalog' );

$ok( yaa_ls_shrunk( $pp ) && ! yaa_ls_shrunk( $pf ), 'yaa_ls_shrunk' );
$p95 = $pf;
$p95['courses'] = array_slice( $pf['courses'], 0, (int) ceil( count( $pf['courses'] ) * 0.95 ), true );
$ok( ! yaa_ls_much_smaller( array( 95, 95 ), array( 100, 100 ) ) && yaa_ls_much_smaller( array( 89, 100 ), array( 100, 100 ) ), '90% threshold' );

yaa_ls_store( $pf, 'test' );
echo $fail ? "FAILED $fail\n" : "ALL PASS\n";
