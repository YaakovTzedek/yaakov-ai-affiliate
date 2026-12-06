<?php
/**
 * Self-updater: hooks into WordPress's native plugin updates (Dashboard > Updates, one click,
 * and background auto-updates). Reads a public JSON manifest; no secrets/tokens needed.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'YAA_UPDATE_URL' ) ) {
	define( 'YAA_UPDATE_URL', 'https://github.com/YaakovTzedek/yaakov-ai-affiliate/releases/latest/download/info.json' );
}

function yaa_update_basename() {
	return plugin_basename( YAA_FILE );
}

/** Fetch manifest (cached 6h). Returns array or null. */
function yaa_update_info( $force = false ) {
	$cached = get_site_transient( 'yaa_update_info' );
	if ( ! $force && is_array( $cached ) ) {
		return empty( $cached['version'] ) ? null : $cached;
	}
	$url  = apply_filters( 'yaa_update_url', YAA_UPDATE_URL );
	$resp = wp_remote_get( $url, array( 'timeout' => 10, 'redirection' => 5, 'headers' => array( 'Accept' => 'application/json' ) ) );
	$info = null;
	if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
		$j = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( is_array( $j ) && ! empty( $j['version'] ) && ! empty( $j['download_url'] ) ) {
			$info = $j;
		}
	}
	// Cache failures for 1h so a host outage never slows the admin.
	set_site_transient( 'yaa_update_info', $info ? $info : array(), $info ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $info;
}

add_filter( 'pre_set_site_transient_update_plugins', function ( $transient ) {
	if ( ! is_object( $transient ) ) {
		$transient = new stdClass();
	}
	$info = yaa_update_info();
	if ( ! $info ) {
		return $transient;
	}
	$base = yaa_update_basename();
	$item = (object) array(
		'id'           => 'yaakov-ai-affiliate',
		'slug'         => 'yaakov-ai-affiliate',
		'plugin'       => $base,
		'new_version'  => $info['version'],
		'url'          => isset( $info['homepage'] ) ? $info['homepage'] : 'https://tzedek.me/affiliate',
		'package'      => $info['download_url'],
		'requires'     => isset( $info['requires'] ) ? $info['requires'] : '5.0',
		'tested'       => isset( $info['tested'] ) ? $info['tested'] : '',
		'requires_php' => isset( $info['requires_php'] ) ? $info['requires_php'] : '7.4',
	);
	if ( version_compare( $info['version'], YAA_VERSION, '>' ) ) {
		$transient->response[ $base ] = $item;
		unset( $transient->no_update[ $base ] );
	} else {
		$transient->no_update[ $base ] = $item;
		unset( $transient->response[ $base ] );
	}
	return $transient;
} );

add_filter( 'plugins_api', function ( $res, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'yaakov-ai-affiliate' !== $args->slug ) {
		return $res;
	}
	$info = yaa_update_info();
	if ( ! $info ) {
		return $res;
	}
	return (object) array(
		'name'          => 'Yaakov AI Affiliate',
		'slug'          => 'yaakov-ai-affiliate',
		'version'       => $info['version'],
		'author'        => '<a href="https://tzedek.me">Yaakov Tzedek</a>',
		'homepage'      => isset( $info['homepage'] ) ? $info['homepage'] : 'https://tzedek.me/affiliate',
		'download_link' => $info['download_url'],
		'requires'      => isset( $info['requires'] ) ? $info['requires'] : '5.0',
		'tested'        => isset( $info['tested'] ) ? $info['tested'] : '',
		'requires_php'  => isset( $info['requires_php'] ) ? $info['requires_php'] : '7.4',
		'last_updated'  => isset( $info['last_updated'] ) ? $info['last_updated'] : '',
		'sections'      => array( 'changelog' => isset( $info['changelog'] ) ? wp_kses_post( $info['changelog'] ) : '' ),
	);
}, 10, 3 );

/* Auto-updates on by default; settings checkbox "auto_update" can turn it off. */
add_filter( 'auto_update_plugin', function ( $update, $item ) {
	if ( is_object( $item ) && isset( $item->plugin ) && yaa_update_basename() === $item->plugin ) {
		$s = yaa_get_settings();
		return ! empty( $s['auto_update'] );
	}
	return $update;
}, 20, 2 );

/* After our own update: drop cached manifest. */
add_action( 'upgrader_process_complete', function ( $upgrader, $opts ) {
	if ( isset( $opts['type'], $opts['plugins'] ) && 'plugin' === $opts['type'] && in_array( yaa_update_basename(), (array) $opts['plugins'], true ) ) {
		delete_site_transient( 'yaa_update_info' );
	}
}, 10, 2 );
