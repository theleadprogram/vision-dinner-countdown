<?php
/**
 * The visitor's real IP address, for the per-IP rate limits in rest.php.
 *
 * When leadcma.org moves to Cloudflare Pages, /dinner is passed through to the
 * WordPress site behind the scenes, so every request arrives from a Cloudflare
 * address. Counting by REMOTE_ADDR alone would then put every guest in one
 * shared bucket and the 12-an-hour registration limit would block real people.
 *
 * Order of trust:
 *  1. X-LEAD-Client-IP, only when X-LEAD-Proxy-Key matches LEAD_VD_PROXY_KEY
 *     (a shared secret in wp-config.php and in the pass-through's settings).
 *  2. CF-Connecting-IP, only when the request really comes from a Cloudflare
 *     address (https://www.cloudflare.com/ips/).
 *  3. REMOTE_ADDR, which the visitor can't fake.
 *
 * Same approach as LEAD Forms (Lead_Forms_Request_Ip).
 *
 * @package LEAD\VisionDinner
 */

namespace LEAD\VisionDinner\RequestIp;

use LEAD\VisionDinner\Config;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLOUDFLARE_RANGES = array(
	'173.245.48.0/20',
	'103.21.244.0/22',
	'103.22.200.0/22',
	'103.31.4.0/22',
	'141.101.64.0/18',
	'108.162.192.0/18',
	'190.93.240.0/20',
	'188.114.96.0/20',
	'197.234.240.0/22',
	'198.41.128.0/17',
	'162.158.0.0/15',
	'104.16.0.0/13',
	'104.24.0.0/14',
	'172.64.0.0/13',
	'131.0.72.0/22',
	'2400:cb00::/32',
	'2606:4700::/32',
	'2803:f800::/32',
	'2405:b500::/32',
	'2405:8100::/32',
	'2a06:98c0::/29',
	'2c0f:f248::/32',
);

/**
 * The visitor's IP address.
 *
 * @param array|null $server Usually $_SERVER (the default).
 * @return string A valid IP, or '0.0.0.0'.
 */
function client_ip( $server = null ) {
	$server = is_array( $server ) ? $server : $_SERVER; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$remote = trim( (string) ( $server['REMOTE_ADDR'] ?? '' ) );
	$ip     = $remote;

	if ( via_lead_proxy( $server ) ) {
		$ip = trim( (string) $server['HTTP_X_LEAD_CLIENT_IP'] );
	} elseif ( via_cloudflare( $server ) ) {
		$ip = trim( (string) $server['HTTP_CF_CONNECTING_IP'] );
	}

	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	return (string) apply_filters( 'lead_vd_client_ip', $ip, $server );
}

/**
 * True when the request came through LEAD's own pass-through with the shared key.
 *
 * @param array $server Request headers.
 * @return bool
 */
function via_lead_proxy( array $server ) {
	$key = Config\get_secret( 'LEAD_VD_PROXY_KEY' );
	if ( strlen( $key ) < 16 ) {
		return false; // Not set up, or too short to trust.
	}
	$sent = (string) ( $server['HTTP_X_LEAD_PROXY_KEY'] ?? '' );
	$ip   = (string) ( $server['HTTP_X_LEAD_CLIENT_IP'] ?? '' );
	return '' !== $sent && hash_equals( $key, $sent ) && false !== filter_var( $ip, FILTER_VALIDATE_IP );
}

/**
 * True when the request arrived from a Cloudflare address with a valid visitor IP header.
 *
 * @param array $server Request headers.
 * @return bool
 */
function via_cloudflare( array $server ) {
	$remote = (string) ( $server['REMOTE_ADDR'] ?? '' );
	$cf     = (string) ( $server['HTTP_CF_CONNECTING_IP'] ?? '' );
	if ( '' === $remote || false === filter_var( $cf, FILTER_VALIDATE_IP ) ) {
		return false;
	}
	foreach ( (array) apply_filters( 'lead_vd_cloudflare_ranges', CLOUDFLARE_RANGES ) as $range ) {
		if ( in_range( $remote, (string) $range ) ) {
			return true;
		}
	}
	return false;
}

/**
 * CIDR match for IPv4 and IPv6.
 *
 * @param string $ip   Address.
 * @param string $cidr Range, e.g. 104.16.0.0/13.
 * @return bool
 */
function in_range( $ip, $cidr ) {
	if ( false === strpos( $cidr, '/' ) ) {
		return false;
	}
	list( $subnet, $bits ) = explode( '/', $cidr, 2 );

	$ip_bin     = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$subnet_bin = @inet_pton( $subnet ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( false === $ip_bin || false === $subnet_bin || strlen( $ip_bin ) !== strlen( $subnet_bin ) ) {
		return false;
	}

	$bits      = (int) $bits;
	$full      = intdiv( $bits, 8 );
	$remainder = $bits % 8;

	if ( substr( $ip_bin, 0, $full ) !== substr( $subnet_bin, 0, $full ) ) {
		return false;
	}
	if ( 0 === $remainder ) {
		return true;
	}
	$mask = ( 0xFF << ( 8 - $remainder ) ) & 0xFF;
	return ( ord( $ip_bin[ $full ] ) & $mask ) === ( ord( $subnet_bin[ $full ] ) & $mask );
}
