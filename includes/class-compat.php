<?php
/**
 * Kompatibilität mit den Hook-Namen vor Version 4.0.
 *
 * Bis einschließlich Version 3.3 trugen alle Hooks das Präfix "sd_". Mit dem
 * Wechsel auf "riict_servicedesk_" würden Anpassungen in Themes oder anderen
 * Plugins still ihre Wirkung verlieren. Diese Klasse feuert deshalb zu jedem
 * neuen Hook zusätzlich den alten Namen – über apply_filters_deprecated() bzw.
 * do_action_deprecated(), sodass WordPress einen Hinweis ins Fehlerprotokoll
 * schreibt, wenn der alte Name noch verwendet wird.
 *
 * Der alte Hook wird nur ausgelöst, wenn überhaupt jemand daran hängt. Ohne
 * Altlasten entsteht also kein Aufwand.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Compat {

	/** Version, in der die alten Namen abgelöst wurden. */
	const DEPRECATED_SINCE = '4.0.0';

	/** Höchstzahl an Argumenten, die ein Hook dieses Plugins übergibt. */
	const MAX_ARGS = 6;

	public function __construct() {
		// Die Klasse wird selbst aus "plugins_loaded" heraus erzeugt; die
		// Brücken müssen deshalb sofort stehen und nicht über einen weiteren
		// Hook, der zu diesem Zeitpunkt schon abgearbeitet ist.
		self::register();
	}

	/**
	 * Alte Filternamen.
	 *
	 * @return string[] Kurzname ohne Präfix.
	 */
	private static function filters() {
		return array(
			'allowed_attachment_extensions',
			'approval_required',
			'auto_archive_batch_size',
			'brand_name',
			'creatable_record_types',
			'customer_redirect_url',
			'diagnostics',
			'enqueue_frontend_assets',
			'find_user_by_email',
			'locked_statuses',
			'mail_is_automated',
			'next_statuses',
			'notification_mail',
			'pre_change_status',
			'record_types',
			'resolve_approver',
			'settings_schema',
			'shortcode_docs',
			'status_transitions',
		);
	}

	/**
	 * Alte Aktionsnamen.
	 *
	 * @return string[] Kurzname ohne Präfix.
	 */
	private static function actions() {
		return array(
			'approval_decided',
			'approval_requested',
			'attachment_added',
			'customer_created',
			'settings_saved',
			'status_changed',
			'riict_servicedesk_assigned',
			'ticket_created',
			'ticket_reply',
			'user_role_assigned',
		);
	}

	/**
	 * Hängt die Brücken ein.
	 */
	public static function register() {
		foreach ( self::filters() as $name ) {
			$old = 'sd_' . $name;
			$new = 'riict_servicedesk_' . $name;

			add_filter(
				$new,
				static function ( ...$args ) use ( $old, $new ) {
					// Nur weiterreichen, wenn der alte Name noch bedient wird.
					if ( ! has_filter( $old ) ) {
						return $args[0];
					}

					return apply_filters_deprecated( $old, $args, self::DEPRECATED_SINCE, $new );
				},
				10,
				self::MAX_ARGS
			);
		}

		foreach ( self::actions() as $name ) {
			$old = 'sd_' . $name;
			$new = 'riict_servicedesk_' . $name;

			add_action(
				$new,
				static function ( ...$args ) use ( $old, $new ) {
					if ( ! has_action( $old ) ) {
						return;
					}

					do_action_deprecated( $old, $args, self::DEPRECATED_SINCE, $new );
				},
				10,
				self::MAX_ARGS
			);
		}
	}

	/**
	 * Gegenüberstellung alter und neuer Namen – für die Dokumentation.
	 *
	 * @return array<string, string> alt => neu.
	 */
	public static function hook_map() {
		$map = array();

		foreach ( array_merge( self::filters(), self::actions() ) as $name ) {
			$map[ 'sd_' . $name ] = 'riict_servicedesk_' . $name;
		}

		ksort( $map );

		return $map;
	}
}
