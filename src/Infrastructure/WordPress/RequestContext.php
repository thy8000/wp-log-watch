<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Infrastructure\WordPress;

/**
 * Provides request-scoped context (origin, IP, user agent) for audit events.
 *
 * The IP is taken only from REMOTE_ADDR; forwarded headers such as
 * X-Forwarded-For are ignored on purpose, since they cannot be trusted without
 * an explicitly configured proxy chain.
 */
final class RequestContext {

	public function context(): string {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return 'wp-cli';
		}

		if ( wp_doing_cron() ) {
			return 'cron';
		}

		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return 'xmlrpc';
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return 'rest-api';
		}

		if ( wp_doing_ajax() ) {
			return 'ajax';
		}

		if ( is_admin() ) {
			return 'wp-admin';
		}

		return 'frontend';
	}

	public function ipAddress(): ?string {
		$ip = $this->serverValue( 'REMOTE_ADDR' );

		if ( $ip === null || filter_var( $ip, FILTER_VALIDATE_IP ) === false ) {
			return null;
		}

		return $ip;
	}

	public function userAgent(): ?string {
		$userAgent = $this->serverValue( 'HTTP_USER_AGENT' );

		return $userAgent === null ? null : mb_substr( $userAgent, 0, 512 );
	}

	private function serverValue( string $key ): ?string {
		if ( ! isset( $_SERVER[ $key ] ) || ! is_string( $_SERVER[ $key ] ) ) {
			return null;
		}

		$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );

		return $value === '' ? null : $value;
	}
}
