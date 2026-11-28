<?php
/**
 * API client helpers.
 *
 * @package IWorksIE\SpeedMonitor
 */

namespace IWorksIE\SpeedMonitor\Tests\Unit;

use IWorksIE\SpeedMonitor\Psi\Client;

/**
 * @covers \IWorksIE\SpeedMonitor\Psi\Client
 */
final class ClientTest extends UnitTestCase {

	public function test_request_url() {
		$url = Client::request_url( 'https://example.org/a b/?x=1&y=2', 'desktop', 'KEY123', 'en-GB' );
		$this->assertStringStartsWith( 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?', $url );
		$this->assertStringContainsString( 'url=https%3A%2F%2Fexample.org%2Fa%20b%2F%3Fx%3D1%26y%3D2', $url );
		$this->assertStringContainsString( 'strategy=desktop', $url );
		$this->assertStringContainsString( 'category=performance', $url );
		$this->assertStringContainsString( 'locale=en-GB', $url );
		$this->assertStringContainsString( 'key=KEY123', $url );
		$this->assertStringContainsString( 'strategy=mobile', Client::request_url( 'https://example.org/', 'weird' ) );
		$this->assertStringNotContainsString( 'key=', Client::request_url( 'https://example.org/', 'mobile' ) );
	}

	public function test_redact_never_leaks_key() {
		$this->assertSame( 'failed for [key] at x?key=[key]&y=1', Client::redact( 'failed for SECRETKEY at x?key=SECRETKEY&y=1', 'SECRETKEY' ) );
		$this->assertSame( 'url ?key=[key]', Client::redact( 'url ?key=other', '' ) );
	}

	public function test_explain_rate_limit() {
		$this->assertStringContainsString( 'needs your own key', Client::explain( 429, '', false ) );
		$this->assertStringContainsString( 'go to Settings', Client::explain( 429, '', false ) );
		$this->assertStringContainsString( 'daily limit', Client::explain( 429, '', true ) );
	}

	public function test_explain_unreachable_page() {
		$this->assertStringContainsString( 'publicly reachable', Client::explain( 400, 'Lighthouse returned error: FAILED_DOCUMENT_REQUEST.', true ) );
		$this->assertStringContainsString( 'publicly reachable', Client::explain( 500, 'Lighthouse returned error: ERRORED_DOCUMENT_REQUEST', true ) );
	}

	public function test_explain_403_reasons() {
		$this->assertStringContainsString( 'not turned on', Client::explain( 403, 'x', true, 'SERVICE_DISABLED' ) );
		$this->assertStringContainsString( 'restricted to other APIs', Client::explain( 403, 'x', true, 'API_KEY_SERVICE_BLOCKED' ) );
		$this->assertStringContainsString( 'website (HTTP referrer) restriction', Client::explain( 403, 'x', true, 'API_KEY_HTTP_REFERRER_BLOCKED' ) );
		$this->assertStringContainsString( 'IP address restriction', Client::explain( 403, 'x', true, 'API_KEY_IP_ADDRESS_BLOCKED' ) );
		$this->assertStringContainsString( 'not valid', Client::explain( 400, 'API key not valid.', true, 'API_KEY_INVALID' ) );
	}

	public function test_explain_403_unknown_reason_shows_google_message() {
		$text = Client::explain( 403, 'Requests from this caller are blocked.', true, '' );
		$this->assertStringContainsString( 'Google refused the request.', $text );
		$this->assertStringContainsString( 'Google said: Requests from this caller are blocked.', $text );
	}

	public function test_error_reason_reads_details_and_errors() {
		$this->assertSame(
			'API_KEY_SERVICE_BLOCKED',
			Client::error_reason(
				array(
					'code'    => 403,
					'details' => array(
						array(
							'@type'  => 'type.googleapis.com/google.rpc.ErrorInfo',
							'reason' => 'API_KEY_SERVICE_BLOCKED',
						),
					),
				)
			)
		);
		$this->assertSame( 'accessNotConfigured', Client::error_reason( array( 'errors' => array( array( 'reason' => 'accessNotConfigured' ) ) ) ) );
		$this->assertSame( '', Client::error_reason( array( 'message' => 'x' ) ) );
	}

	public function test_explain_bad_key() {
		$this->assertStringContainsString( 'rejected the API key', Client::explain( 400, 'API key not valid. Please pass a valid API key.', true ) );
	}
}
