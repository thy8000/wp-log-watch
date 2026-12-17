<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Presentation\Admin\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ThunayAuditTrailMonitor\Application\DTOs\ExportAuditLogsInput;
use ThunayAuditTrailMonitor\Application\DTOs\SearchAuditLogsInput;
use ThunayAuditTrailMonitor\Application\UseCases\ExportAuditLogs;
use ThunayAuditTrailMonitor\Application\UseCases\GetAuditLog;
use ThunayAuditTrailMonitor\Application\UseCases\SearchAuditLogs;
use ThunayAuditTrailMonitor\Domain\Entities\AuditLog;
use ThunayAuditTrailMonitor\Domain\ValueObjects\EventType;
use ThunayAuditTrailMonitor\Domain\ValueObjects\ResourceType;
use ThunayAuditTrailMonitor\Infrastructure\WordPress\Capabilities;

/**
 * Handles the audit log admin screen: listing, filtering, detail and export.
 */
final class AuditLogController {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filters are read-only; the export action verifies its nonce in handleExport().

	private const PER_PAGE = 50;

	public function __construct(
		private readonly SearchAuditLogs $searchAuditLogs,
		private readonly GetAuditLog $getAuditLog,
		private readonly ExportAuditLogs $exportAuditLogs,
	) {
	}

	public function render(): void {
		if ( ! current_user_can( Capabilities::VIEW_LOGS ) ) {
			wp_die( esc_html__( 'You are not allowed to view the audit log.', 'thunay-audit-trail-monitor' ) );
		}

		$action = strtolower( $this->stringParam( 'action' ) );

		if ( $action === 'view' ) {
			$this->renderDetail( $this->optionalAbsIntParam( 'id' ) ?? 0 );

			return;
		}

		$this->renderList();
	}

	/**
	 * Handles the export before the admin page starts rendering.
	 *
	 * The download headers and the file content must be sent before any
	 * admin output, otherwise WordPress has already emitted the page and the
	 * browser renders the audit data as part of the admin screen.
	 */
	public function maybeHandleExport(): void {
		if ( strtolower( $this->stringParam( 'action' ) ) !== 'export' ) {
			return;
		}

		$this->handleExport();
	}

	private function renderList(): void {
		$input  = $this->buildInputFromRequest();
		$result = $this->searchAuditLogs->execute( $input );

		$actorNames = $this->actorNames( $result->items() );
		$users      = $this->userOptions();

		$filters             = $this->currentFilters();
		$eventTypeOptions    = $this->eventTypeOptions();
		$resourceTypeOptions = $this->resourceTypeOptions();

		include __DIR__ . '/../Views/audit-log.php';
	}

	private function renderDetail( int $id ): void {
		$log = $this->getAuditLog->execute( $id );

		if ( $log === null ) {
			wp_die( esc_html__( 'Audit log entry not found.', 'thunay-audit-trail-monitor' ) );
		}

		include __DIR__ . '/../Views/audit-log-detail.php';
	}

	private function handleExport(): void {
		if ( ! current_user_can( Capabilities::VIEW_LOGS ) ) {
			wp_die( esc_html__( 'You are not allowed to export the audit log.', 'thunay-audit-trail-monitor' ) );
		}

		if ( headers_sent() ) {
			wp_die( esc_html__( 'The export could not be generated because the page has already started rendering.', 'thunay-audit-trail-monitor' ) );
		}

		check_admin_referer( 'thunay_audit_trail_export', '_wpnonce' );

		$format = $this->stringParam( 'format' ) === ExportAuditLogsInput::FORMAT_JSON
			? ExportAuditLogsInput::FORMAT_JSON
			: ExportAuditLogsInput::FORMAT_CSV;

		$input  = $this->buildInputFromRequest();
		$result = $this->exportAuditLogs->execute( new ExportAuditLogsInput( $input->toCriteria(), $format ) );

		nocache_headers();

		header( 'Content-Type: ' . $result->contentType );
		header( 'Content-Disposition: attachment; filename="' . $result->filename . '"' );
		header( 'Content-Length: ' . strlen( $result->content ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $result->content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV/JSON file download: escaping would corrupt the data, and the response is sent before any admin output.

		exit;
	}

	private function buildInputFromRequest(): SearchAuditLogsInput {
		$dateFrom     = $this->parseDate( $this->stringParam( 'date_from' ), false );
		$dateTo       = $this->parseDate( $this->stringParam( 'date_to' ), true );
		$actorId      = $this->optionalAbsIntParam( 'actor_id' );
		$eventType    = $this->parseEventType( $this->stringParam( 'event_type' ) );
		$resourceType = $this->parseResourceType( $this->stringParam( 'resource_type' ) );
		$resourceId   = $this->optionalAbsIntParam( 'resource_id' );
		$search       = $this->stringParam( 's' );
		$page         = $this->optionalAbsIntParam( 'paged' );

		if ( $search !== '' ) {
			// Keep the criteria within its documented limit instead of failing the screen.
			$search = mb_substr( $search, 0, 255 );
		}

		return new SearchAuditLogsInput(
			dateFrom: $dateFrom,
			dateTo: $dateTo,
			actorId: $actorId !== null && $actorId > 0 ? $actorId : null,
			eventType: $eventType,
			resourceType: $resourceType,
			resourceId: $resourceId !== null && $resourceId > 0 ? $resourceId : null,
			search: $search !== '' ? $search : null,
			page: max( 1, $page ?? 1 ),
			perPage: self::PER_PAGE,
		);
	}

	private function parseDate( string $raw, bool $endOfDay ): ?DateTimeImmutable {
		if ( $raw === '' ) {
			return null;
		}

		$date = sanitize_text_field( $raw );

		$parsed = \DateTime::createFromFormat( 'Y-m-d', $date );
		if ( $parsed === false || $parsed->format( 'Y-m-d' ) !== $date ) {
			return null;
		}

		$time = $endOfDay ? '23:59:59' : '00:00:00';
		$gmt  = get_gmt_from_date( $date . ' ' . $time );

		return new DateTimeImmutable( $gmt, new DateTimeZone( 'UTC' ) );
	}

	private function parseEventType( string $value ): ?EventType {
		if ( $value === '' ) {
			return null;
		}

		try {
			return EventType::fromString( $value );
		} catch ( \Throwable ) {
			return null;
		}
	}

	private function parseResourceType( string $value ): ?ResourceType {
		if ( $value === '' ) {
			return null;
		}

		try {
			return ResourceType::fromString( $value );
		} catch ( \Throwable ) {
			return null;
		}
	}

	/**
	 * @param AuditLog[] $items
	 *
	 * @return array<int, string>
	 */
	private function actorNames( array $items ): array {
		$ids = array();

		foreach ( $items as $log ) {
			$actorId = $log->actor()->id();
			if ( $actorId !== null ) {
				$ids[ $actorId ] = true;
			}
		}

		if ( $ids === array() ) {
			return array();
		}

		$names = array();
		$users = get_users(
			array(
				'include' => array_keys( $ids ),
				'fields'  => array( 'ID', 'user_login' ),
			)
		);

		foreach ( $users as $user ) {
			$names[ (int) $user->ID ] = (string) $user->user_login;
		}

		return $names;
	}

	/**
	 * @return array<int, string>
	 */
	private function userOptions(): array {
		$options = array();
		$users   = get_users(
			array(
				'fields'  => array( 'ID', 'user_login' ),
				'orderby' => 'user_login',
			)
		);

		foreach ( $users as $user ) {
			$options[ (int) $user->ID ] = (string) $user->user_login;
		}

		return $options;
	}

	/**
	 * @return array<string, string>
	 */
	private function currentFilters(): array {
		$actorId    = $this->optionalAbsIntParam( 'actor_id' );
		$resourceId = $this->optionalAbsIntParam( 'resource_id' );

		return array(
			'date_from'     => $this->stringParam( 'date_from' ),
			'date_to'       => $this->stringParam( 'date_to' ),
			'actor_id'      => $actorId !== null ? (string) $actorId : '',
			'event_type'    => $this->stringParam( 'event_type' ),
			'resource_type' => $this->stringParam( 'resource_type' ),
			'resource_id'   => $resourceId !== null ? (string) $resourceId : '',
			's'             => $this->stringParam( 's' ),
		);
	}

	private function stringParam( string $key ): string {
		if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
	}

	private function optionalAbsIntParam( string $key ): ?int {
		if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
			return null;
		}

		return absint( wp_unslash( $_GET[ $key ] ) );
	}

	/**
	 * @return array<string, string>
	 */
	private function eventTypeOptions(): array {
		return array(
			EventType::POST_CREATED                  => __( 'Post created', 'thunay-audit-trail-monitor' ),
			EventType::POST_UPDATED                  => __( 'Post updated', 'thunay-audit-trail-monitor' ),
			EventType::POST_PUBLISHED                => __( 'Post published', 'thunay-audit-trail-monitor' ),
			EventType::POST_DRAFTED                  => __( 'Post unpublished', 'thunay-audit-trail-monitor' ),
			EventType::POST_TRASHED                  => __( 'Post trashed', 'thunay-audit-trail-monitor' ),
			EventType::POST_RESTORED                 => __( 'Post restored', 'thunay-audit-trail-monitor' ),
			EventType::POST_DELETED                  => __( 'Post deleted', 'thunay-audit-trail-monitor' ),
			EventType::POST_META_ADDED               => __( 'Post meta added', 'thunay-audit-trail-monitor' ),
			EventType::POST_META_UPDATED             => __( 'Post meta updated', 'thunay-audit-trail-monitor' ),
			EventType::POST_META_DELETED             => __( 'Post meta deleted', 'thunay-audit-trail-monitor' ),
			EventType::TERM_CREATED                  => __( 'Term created', 'thunay-audit-trail-monitor' ),
			EventType::TERM_UPDATED                  => __( 'Term updated', 'thunay-audit-trail-monitor' ),
			EventType::TERM_DELETED                  => __( 'Term deleted', 'thunay-audit-trail-monitor' ),
			EventType::USER_CREATED                  => __( 'User created', 'thunay-audit-trail-monitor' ),
			EventType::USER_UPDATED                  => __( 'User updated', 'thunay-audit-trail-monitor' ),
			EventType::USER_DELETED                  => __( 'User deleted', 'thunay-audit-trail-monitor' ),
			EventType::USER_LOGIN                    => __( 'User login', 'thunay-audit-trail-monitor' ),
			EventType::USER_LOGOUT                   => __( 'User logout', 'thunay-audit-trail-monitor' ),
			EventType::USER_LOGIN_FAILED             => __( 'Login failed', 'thunay-audit-trail-monitor' ),
			EventType::USER_ROLE_CHANGED             => __( 'User role changed', 'thunay-audit-trail-monitor' ),
			EventType::ROLE_CREATED                  => __( 'Role created', 'thunay-audit-trail-monitor' ),
			EventType::ROLE_UPDATED                  => __( 'Role updated', 'thunay-audit-trail-monitor' ),
			EventType::ROLE_DELETED                  => __( 'Role deleted', 'thunay-audit-trail-monitor' ),
			EventType::PLUGIN_ACTIVATED              => __( 'Plugin activated', 'thunay-audit-trail-monitor' ),
			EventType::PLUGIN_DEACTIVATED            => __( 'Plugin deactivated', 'thunay-audit-trail-monitor' ),
			EventType::PLUGIN_INSTALLED              => __( 'Plugin installed', 'thunay-audit-trail-monitor' ),
			EventType::PLUGIN_UPDATED                => __( 'Plugin updated', 'thunay-audit-trail-monitor' ),
			EventType::PLUGIN_DELETED                => __( 'Plugin deleted', 'thunay-audit-trail-monitor' ),
			EventType::THEME_ACTIVATED               => __( 'Theme activated', 'thunay-audit-trail-monitor' ),
			EventType::THEME_INSTALLED               => __( 'Theme installed', 'thunay-audit-trail-monitor' ),
			EventType::THEME_UPDATED                 => __( 'Theme updated', 'thunay-audit-trail-monitor' ),
			EventType::SYSTEM_CORE_UPDATED           => __( 'WordPress updated', 'thunay-audit-trail-monitor' ),
			EventType::SYSTEM_POST_TYPE_REGISTERED   => __( 'Custom post type registered', 'thunay-audit-trail-monitor' ),
			EventType::SYSTEM_POST_TYPE_UNREGISTERED => __( 'Custom post type unregistered', 'thunay-audit-trail-monitor' ),
			EventType::SYSTEM_TAXONOMY_REGISTERED    => __( 'Custom taxonomy registered', 'thunay-audit-trail-monitor' ),
			EventType::SYSTEM_TAXONOMY_UNREGISTERED  => __( 'Custom taxonomy unregistered', 'thunay-audit-trail-monitor' ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function resourceTypeOptions(): array {
		return array(
			ResourceType::POST   => __( 'Post', 'thunay-audit-trail-monitor' ),
			ResourceType::PAGE   => __( 'Page', 'thunay-audit-trail-monitor' ),
			ResourceType::USER   => __( 'User', 'thunay-audit-trail-monitor' ),
			ResourceType::ROLE   => __( 'Role', 'thunay-audit-trail-monitor' ),
			ResourceType::TERM   => __( 'Term', 'thunay-audit-trail-monitor' ),
			ResourceType::PLUGIN => __( 'Plugin', 'thunay-audit-trail-monitor' ),
			ResourceType::THEME  => __( 'Theme', 'thunay-audit-trail-monitor' ),
			ResourceType::SITE   => __( 'Site', 'thunay-audit-trail-monitor' ),
			ResourceType::SYSTEM => __( 'System', 'thunay-audit-trail-monitor' ),
		);
	}
}
