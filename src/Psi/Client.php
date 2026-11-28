<?php
/**
 * Google PageSpeed Insights API client.
 *
 * @package IWorksIE\SpeedMonitor
 */

namespace IWorksIE\SpeedMonitor\Psi;

/**
 * One request = one URL + one device. Calls Google directly; no third-party relay.
 */
final class Client {

	const ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';
	const TIMEOUT  = 55;

	/**
	 * Build the request URL.
	 *
	 * @param string $url      Page URL.
	 * @param string $strategy mobile|desktop.
	 * @param string $api_key  Optional key.
	 * @param string $locale   Optional locale for Lighthouse text, e.g. en-GB.
	 * @return string
	 */
	public static function request_url( $url, $strategy, $api_key = '', $locale = '' ) {
		$args = array(
			'url'      => $url,
			'strategy' => 'desktop' === $strategy ? 'desktop' : 'mobile',
			'category' => 'performance',
		);
		if ( '' !== $locale ) {
			$args['locale'] = $locale;
		}
		if ( '' !== $api_key ) {
			$args['key'] = $api_key;
		}
		return self::ENDPOINT . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Run a test.
	 *
	 * @param string $url      Page URL.
	 * @param string $strategy mobile|desktop.
	 * @param string $api_key  Optional API key.
	 * @return array{ok: bool, data: array<string,mixed>|null, error: string, code: int, retry: bool}
	 */
	public function run( $url, $strategy, $api_key = '' ) {
		$locale   = str_replace( '_', '-', (string) determine_locale() );
		$response = wp_remote_get(
			self::request_url( $url, $strategy, $api_key, $locale ),
			array(
				'timeout'    => self::TIMEOUT,
				'user-agent' => 'iWorksIE-Speed-Monitor/' . ( defined( 'IWIESP_VERSION' ) ? IWIESP_VERSION : '1' ) . '; WordPress',
				'headers'    => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return self::failure(
				/* translators: %s: error message from the HTTP library */
				sprintf( __( 'Could not reach Google PageSpeed Insights: %s', 'iworksie-speed-monitor' ), self::redact( $response->get_error_message(), $api_key ) ),
				0,
				true
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		$json = json_decode( $body, true );

		if ( 200 === $code && is_array( $json ) && ! empty( $json['lighthouseResult'] ) ) {
			return array(
				'ok'    => true,
				'data'  => $json,
				'error' => '',
				'code'  => 200,
				'retry' => false,
			);
		}

		$google = '';
		$reason = '';
		if ( is_array( $json ) && isset( $json['error'] ) && is_array( $json['error'] ) ) {
			if ( isset( $json['error']['message'] ) ) {
				$google = self::redact( sanitize_text_field( (string) $json['error']['message'] ), $api_key );
			}
			$reason = self::error_reason( $json['error'] );
		}
		return self::failure( self::explain( $code, $google, '' !== $api_key, $reason ), $code, 429 === $code || $code >= 500 );
	}

	/**
	 * Plain-English explanation of an API failure.
	 *
	 * @param int    $code    HTTP status.
	 * @param string $google  Google's message (already redacted).
	 * @param bool   $has_key Whether a key was used.
	 * @param string $reason  Google's machine-readable reason, e.g. SERVICE_DISABLED.
	 * @return string
	 */
	public static function explain( $code, $google, $has_key, $reason = '' ) {
		if ( 429 === $code ) {
			return $has_key
				? __( 'Google\'s daily limit for your API key was reached. Tests will continue tomorrow.', 'iworksie-speed-monitor' )
				: __( 'Google is limiting tests without an API key. Speed Monitor needs your own key: go to Settings, where the steps to get one are listed.', 'iworksie-speed-monitor' );
		}
		switch ( $reason ) {
			case 'SERVICE_DISABLED':
			case 'accessNotConfigured':
				return __( 'The PageSpeed Insights API is not turned on in the Google Cloud project your key belongs to. In the Google Cloud console, open that project, go to APIs & Services > Library, search for PageSpeed Insights API and click Enable.', 'iworksie-speed-monitor' );
			case 'API_KEY_SERVICE_BLOCKED':
				return __( 'Your API key is restricted to other APIs. In the Google Cloud console, open APIs & Services > Credentials, click the key, and add PageSpeed Insights API under API restrictions.', 'iworksie-speed-monitor' );
			case 'API_KEY_HTTP_REFERRER_BLOCKED':
				return __( 'Your API key has a website (HTTP referrer) restriction. Tests are sent from your server, not a browser, so Google refuses them. In APIs & Services > Credentials, remove the website restriction from the key.', 'iworksie-speed-monitor' );
			case 'API_KEY_IP_ADDRESS_BLOCKED':
				return __( 'Your API key has an IP address restriction that does not include this server. In APIs & Services > Credentials, add this server\'s outgoing IP address to the key or remove the IP restriction.', 'iworksie-speed-monitor' );
			case 'API_KEY_INVALID':
				return __( 'Google says the API key is not valid. Copy it again from APIs & Services > Credentials (Show key) and paste it in Settings.', 'iworksie-speed-monitor' );
		}
		if ( 400 === $code && false !== stripos( $google, 'API key' ) ) {
			return __( 'Google rejected the API key. Check it in Settings and make sure the PageSpeed Insights API is enabled for it.', 'iworksie-speed-monitor' );
		}
		if ( 403 === $code ) {
			$text = __( 'Google refused the request.', 'iworksie-speed-monitor' );
			if ( '' !== $google ) {
				/* translators: %s: Google's own error message */
				$text .= ' ' . sprintf( __( 'Google said: %s', 'iworksie-speed-monitor' ), $google );
			}
			return $text;
		}
		if ( 400 === $code || 500 === $code ) {
			if ( false !== stripos( $google, 'FAILED_DOCUMENT_REQUEST' ) || false !== stripos( $google, 'ERRORED_DOCUMENT_REQUEST' ) || false !== stripos( $google, 'DNS' ) ) {
				return __( 'Google could not load the page. It must be publicly reachable on the internet (local, staging and password-protected sites cannot be tested).', 'iworksie-speed-monitor' );
			}
		}
		if ( '' !== $google ) {
			/* translators: 1: HTTP status code, 2: Google's error message */
			return sprintf( __( 'Google PageSpeed Insights returned an error (%1$d): %2$s', 'iworksie-speed-monitor' ), $code, $google );
		}
		/* translators: %d: HTTP status code */
		return sprintf( __( 'Google PageSpeed Insights returned an unexpected response (HTTP %d). Try again later.', 'iworksie-speed-monitor' ), $code );
	}

	/**
	 * Find Google's machine-readable reason in an error body.
	 *
	 * Google puts it in error.details[].reason (newer APIs) and/or
	 * error.errors[].reason (older format), so look in both.
	 *
	 * @param array<mixed> $error The "error" object of the response.
	 * @return string Reason, or empty.
	 */
	public static function error_reason( array $error ) {
		foreach ( array( 'details', 'errors' ) as $list ) {
			if ( empty( $error[ $list ] ) || ! is_array( $error[ $list ] ) ) {
				continue;
			}
			foreach ( $error[ $list ] as $item ) {
				if ( is_array( $item ) && isset( $item['reason'] ) && is_string( $item['reason'] ) && '' !== $item['reason'] ) {
					return preg_replace( '/[^A-Za-z_]/', '', $item['reason'] );
				}
			}
		}
		return '';
	}

	/**
	 * Remove the API key from any text before it is stored or shown.
	 *
	 * @param string $text    Text.
	 * @param string $api_key Key.
	 * @return string
	 */
	public static function redact( $text, $api_key ) {
		$text = (string) $text;
		if ( '' !== $api_key ) {
			$text = str_replace( $api_key, '[key]', $text );
		}
		return (string) preg_replace( '/([?&]key=)[^&\s]+/', '$1[key]', $text );
	}

	/**
	 * Failure shape.
	 *
	 * @param string $message Message.
	 * @param int    $code    HTTP code.
	 * @param bool   $retry   Whether it is worth retrying later.
	 * @return array{ok: bool, data: null, error: string, code: int, retry: bool}
	 */
	private static function failure( $message, $code, $retry ) {
		return array(
			'ok'    => false,
			'data'  => null,
			'error' => substr( (string) $message, 0, 250 ),
			'code'  => (int) $code,
			'retry' => (bool) $retry,
		);
	}
}
