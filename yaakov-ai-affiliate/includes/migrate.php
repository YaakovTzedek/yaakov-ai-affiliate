<?php
/**
 * 1.3.0 migration: links to tzedek.me must be "follow".
 *
 * Earlier versions wrote rel="sponsored nofollow" into the pages the plugin created. This strips the
 * sponsored / nofollow tokens from links to tzedek.me inside those pages only (pages with the
 * _tzp_created meta) that nobody edited (content hash unchanged). Runs once (option yaa_db_version), idempotent.
 * It never touches SEO-plugin settings (Yoast, Rank Math) and never adds noindex/nofollow anywhere.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Pure function: remove sponsored/nofollow from rel of <a> tags whose href points to tzedek.me. */
function yaa_strip_nofollow_links( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'tzedek.me' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<a\b[^>]*>#i',
		function ( $m ) {
			$tag = $m[0];
			if ( ! preg_match( '#\bhref\s*=\s*(["\'])https?://(?:[a-z0-9-]+\.)?tzedek\.me(?![a-z0-9.-])#i', $tag ) ) {
				return $tag;
			}
			return preg_replace_callback(
				'#\srel\s*=\s*(["\'])(.*?)\1#i',
				function ( $r ) {
					$keep = array();
					foreach ( preg_split( '/\s+/', trim( $r[2] ) ) as $tok ) {
						if ( '' === $tok || 'sponsored' === strtolower( $tok ) || 'nofollow' === strtolower( $tok ) ) {
							continue;
						}
						$keep[] = $tok;
					}
					return $keep ? ' rel=' . $r[1] . implode( ' ', $keep ) . $r[1] : '';
				},
				$tag
			);
		},
		$html
	);
}

/** Rewrite the plugin-created pages. Returns number of pages changed. */
function yaa_migrate_follow_links() {
	$ids = get_posts( array(
		'post_type'        => 'page',
		'post_status'      => 'any',
		'numberposts'      => -1,
		'fields'           => 'ids',
		'meta_key'         => '_tzp_created', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time migration.
		'meta_value'       => '1',            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'suppress_filters' => false,
	) );
	$changed = 0;
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$new = yaa_strip_nofollow_links( $post->post_content );
		if ( $new === $post->post_content ) {
			continue;
		}
		$h        = get_post_meta( $id, '_yaa_hash', true );
		$untouched = $h && yaa_hash( $post->post_title, $post->post_content ) === $h;
		if ( ! $untouched ) {
			continue; // 1.5.0: a page the site owner edited (or one we cannot tell) is never rewritten automatically.
		}
		wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $new ) ) );
		$fresh = get_post( $id ); // still "not edited by a human": keep sync able to refresh it.
		update_post_meta( $id, '_yaa_hash', yaa_hash( $fresh->post_title, $fresh->post_content ) );
		$changed++;
	}
	return $changed;
}

/** Run the migrations once per version (also runs after a background auto-update, on the next request). */
function yaa_maybe_migrate() {
	if ( version_compare( (string) get_option( 'yaa_db_version', '0' ), '1.3.0', '>=' ) ) {
		return;
	}
	yaa_migrate_follow_links();
	update_option( 'yaa_db_version', '1.3.0', false );
}
add_action( 'init', 'yaa_maybe_migrate', 20 );
