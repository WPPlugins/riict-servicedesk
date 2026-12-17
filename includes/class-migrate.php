<?php
/**
 * Übernahme von Installationen vor Version 4.0.
 *
 * Bis einschließlich 3.3 trug alles das Präfix "sd_": Optionsnamen,
 * Metafelder, Rechte, Rollen, Kommentartypen, Taxonomien, der Post-Type des
 * Katalogs und die geplanten Aufgaben. Diese Klasse zieht einen bestehenden
 * Datenbestand auf die neuen Namen um, damit beim Umstieg nichts verloren geht.
 *
 * Sie läuft einmal, bei der Aktivierung und zur Sicherheit auch beim ersten
 * Aufruf des Backends, und ist mehrfach ausführbar: jeder Schritt prüft, ob er
 * noch etwas zu tun hat.
 *
 * Nicht angefasst werden die Anhänge, die vor dem Umstieg hochgeladen wurden.
 * Sie bleiben in wp-content/uploads/sd-attachments/ liegen und werden weiter
 * ausgeliefert, weil WordPress den Pfad je Datei gespeichert hat; neue Dateien
 * landen im neuen Verzeichnis. Der alte Ordner kann bleiben, wo er ist.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Migrate {

	/** Name der Option, die den Abschluss vermerkt. */
	const FLAG = 'riict_servicedesk_migrated_40';

	/**
	 * Steht eine Übernahme an?
	 *
	 * @return bool
	 */
	public static function is_pending() {
		if ( get_option( self::FLAG ) ) {
			return false;
		}

		// Eine Installation vor 4.0 erkennt man an ihrer Versionsoption.
		return false !== get_option( 'sd_version', false );
	}

	/**
	 * Führt die Übernahme aus.
	 *
	 * @return array<string, int> Was in welchem Umfang umgestellt wurde.
	 */
	public static function run() {
		if ( ! self::is_pending() ) {
			return array();
		}

		$report = array();

		$report['options']     = self::migrate_options();
		$report['meta']        = self::migrate_post_meta();
		$report['comments']    = self::migrate_comment_types();
		$report['posts']       = self::migrate_post_type();
		$report['taxonomies']  = self::migrate_taxonomies();
		$report['roles']       = self::migrate_roles();
		$report['users']       = self::migrate_user_capabilities();
		$report['credentials'] = self::migrate_credentials();

		self::migrate_cron();

		wp_cache_flush();

		update_option( self::FLAG, gmdate( 'c' ) );
		update_option( 'riict_servicedesk_version', RIICT_SERVICEDESK_VERSION );
		delete_option( 'sd_version' );

		return $report;
	}

	/** Vermerk der Nachbesserung aus 4.1. */
	const FLAG_41 = 'riict_servicedesk_migrated_41';

	/**
	 * Räumt Optionen auf, die unter dem alten Präfix liegen geblieben sind.
	 *
	 * Version 4.0 hatte hier einen Fehler: die Übernahme schrieb die Optionen
	 * auf riict_servicedesk_*, gelesen und gespeichert wurde aber weiter unter
	 * sd_*. Wer in 4.0 Einstellungen gespeichert hat, hat sie deshalb unter dem
	 * alten Namen abgelegt — und das sind die neueren Werte. Sie gewinnen.
	 *
	 * Läuft genau einmal und ist für eine Neuinstallation ein Leerlauf.
	 *
	 * @return int Anzahl zurückgeholter Optionen.
	 */
	public static function reconcile_option_prefix() {
		if ( get_option( self::FLAG_41 ) ) {
			return 0;
		}

		$moved = 0;

		foreach ( self::option_keys() as $key ) {
			$old = 'sd_' . $key;

			if ( 'version' === $key ) {
				continue; // Gehört der Übernahme aus 3.x.
			}

			$value = get_option( $old, null );

			if ( null === $value ) {
				continue;
			}

			update_option( RIICT_SERVICEDESK_OPTION_PREFIX . $key, $value );
			delete_option( $old );
			++$moved;
		}

		update_option( self::FLAG_41, gmdate( 'c' ) );

		return $moved;
	}

	/**
	 * Die Optionsschlüssel ohne Präfix.
	 *
	 * @return string[]
	 */
	private static function option_keys() {
		return array(
			// Seit 4.1; in einer Installation aus 3.x gibt es sie nicht, das
			// Überspringen kostet nichts.
			'api_author',
			'api_category',
			'api_enabled',
			'api_keys',
			'problems_enabled',
			'sla_digest',
			'sla_targets',

			'admin_page_id',
			'agent_capability',
			'allow_guest_tickets',
			'allow_replies',
			'allowed_types',
			'approval_reminder',
			'attachments',
			'auto_archive_days',
			'auto_close_days',
			'auto_role',
			'brand_name',
			'catalog_page_id',
			'changes_enabled',
			'customer_scope',
			'default_approver',
			'default_priority',
			'default_status',
			'freeze_periods',
			'from_email',
			'from_name',
			'guest_links',
			'hide_from_blog',
			'honeypot',
			'lock_customers',
			'mail_action',
			'mail_category',
			'mail_enabled',
			'mail_encryption',
			'mail_folder',
			'mail_host',
			'mail_interval',
			'mail_log',
			'mail_max_per_run',
			'mail_move_folder',
			'mail_novalidate',
			'mail_password',
			'mail_port',
			'mail_strip_quotes',
			'mail_unknown',
			'mail_user',
			'match_by_email',
			'max_files',
			'max_upload_size',
			'notifications',
			'notify_email',
			'post_columns',
			'post_metabox',
			'protect_rest',
			'rate_limit',
			'requests_enabled',
			'use_builder',
		);
	}

	/**
	 * Die Metafelder ohne Präfix.
	 *
	 * Die Felder des Servicekatalogs heißen _sd_f_<schlüssel> und werden
	 * deshalb gesondert über ein Muster erfasst.
	 *
	 * @return string[]
	 */
	private static function meta_keys() {
		return array(
			'approval_by',
			'approval_comment',
			'approval_date',
			'approval_state',
			'approver',
			'assigned_to',
			'catalog_item',
			'change_downtime',
			'change_end',
			'change_impact',
			'change_kind',
			'change_outcome',
			'change_plan',
			'change_risk',
			'change_rollback',
			'change_start',
			'change_systems',
			'change_test',
			'closed_date',
			'comment_id',
			'due_date',
			'field_snapshot',
			'guest_email',
			'internal_notes',
			'is_ticket',
			'is_ticket_attachment',
			'item_approval',
			'item_approver',
			'item_category',
			'item_fields',
			'item_group',
			'item_icon',
			'item_order',
			'item_priority',
			'mail_msgid',
			'resolved_date',
			'source',
			'ticket_id',
		);
	}

	/**
	 * Die Rechte ohne Präfix.
	 *
	 * @return string[]
	 */
	private static function capability_keys() {
		return array(
			'approve',
			'assign_tickets',
			'create_changes',
			'create_tickets',
			'delete_tickets',
			'edit_tickets',
			'manage_catalog',
			'manage_settings',
			'view_internal',
			'view_tickets',
		);
	}

	/**
	 * Optionen umbenennen.
	 *
	 * @return int Anzahl übernommener Optionen.
	 */
	private static function migrate_options() {
		$moved = 0;

		foreach ( self::option_keys() as $key ) {
			$old = 'sd_' . $key;
			$new = 'riict_servicedesk_' . $key;

			$value = get_option( $old, null );

			if ( null === $value ) {
				continue;
			}

			// Eine bereits vorhandene neue Option nicht überschreiben.
			if ( false === get_option( $new, false ) ) {
				update_option( $new, $value );
			}

			delete_option( $old );
			++$moved;
		}

		// Das Abrufintervall nennt einen eigenen Cron-Zeitplan.
		$interval = get_option( 'riict_servicedesk_mail_interval', '' );

		if ( in_array( $interval, array( 'sd_5min', 'sd_15min' ), true ) ) {
			update_option( 'riict_servicedesk_mail_interval', 'riict_servicedesk_' . substr( $interval, 3 ) );
		}

		// Das Recht, an dem die Agentenrolle hängt, ist selbst ein Rechtename.
		$agent_cap = get_option( 'riict_servicedesk_agent_capability', '' );

		if ( is_string( $agent_cap ) && 0 === strpos( $agent_cap, 'sd_' ) ) {
			update_option( 'riict_servicedesk_agent_capability', 'riict_servicedesk_' . substr( $agent_cap, 3 ) );
		}

		return $moved;
	}

	/**
	 * Metafelder umbenennen.
	 *
	 * @return int Anzahl geänderter Zeilen.
	 */
	private static function migrate_post_meta() {
		global $wpdb;

		$rows = 0;

		foreach ( self::meta_keys() as $key ) {
			$rows += (int) $wpdb->update(
				$wpdb->postmeta,
				array( 'meta_key' => '_riict_servicedesk_' . $key ),
				array( 'meta_key' => '_sd_' . $key )
			); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		// Die Werte der Katalogfelder: _sd_f_<schlüssel>.
		$rows += (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta}
				    SET meta_key = CONCAT( '_riict_servicedesk_f_', SUBSTRING( meta_key, 7 ) )
				  WHERE meta_key LIKE %s",
				$wpdb->esc_like( '_sd_f_' ) . '%'
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return $rows;
	}

	/**
	 * Kommentartypen umbenennen.
	 *
	 * @return int Anzahl geänderter Zeilen.
	 */
	private static function migrate_comment_types() {
		global $wpdb;

		$map = array(
			'sd_history' => RIICT_Servicedesk_Comments::TYPE_HISTORY,
			'sd_reply'   => RIICT_Servicedesk_Comments::TYPE_REPLY,
			'sd_note'    => RIICT_Servicedesk_Comments::TYPE_NOTE,
		);

		$rows = 0;

		foreach ( $map as $old => $new ) {
			$rows += (int) $wpdb->update(
				$wpdb->comments,
				array( 'comment_type' => $new ),
				array( 'comment_type' => $old )
			); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		return $rows;
	}

	/**
	 * Den Post-Type des Servicekatalogs umbenennen.
	 *
	 * @return int Anzahl geänderter Zeilen.
	 */
	private static function migrate_post_type() {
		global $wpdb;

		return (int) $wpdb->update(
			$wpdb->posts,
			array( 'post_type' => RIICT_Servicedesk_Catalog::POST_TYPE ),
			array( 'post_type' => 'sd_catalog_item' )
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Taxonomien umbenennen.
	 *
	 * @return int Anzahl geänderter Zeilen.
	 */
	private static function migrate_taxonomies() {
		global $wpdb;

		$map = array(
			'ticket_status'   => 'riict_servicedesk_status',
			'ticket_priority' => 'riict_servicedesk_priority',
			'ticket_category' => 'riict_servicedesk_category',
			'sd_record_type'  => 'riict_servicedesk_record_type',
		);

		$rows = 0;

		foreach ( $map as $old => $new ) {
			$rows += (int) $wpdb->update(
				$wpdb->term_taxonomy,
				array( 'taxonomy' => $new ),
				array( 'taxonomy' => $old )
			); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			// WordPress hält die Eltern-Kind-Beziehungen in einer eigenen
			// Option; sie wird beim nächsten Zugriff neu aufgebaut.
			delete_option( $old . '_children' );
		}

		return $rows;
	}

	/**
	 * Rollen und die Rechte in allen Rollen umbenennen.
	 *
	 * @return int Anzahl umgehängter Benutzer.
	 */
	private static function migrate_roles() {
		$role_map = array(
			'sd_customer' => 'riict_servicedesk_customer',
			'sd_agent'    => 'riict_servicedesk_agent',
			'sd_manager'  => 'riict_servicedesk_manager',
		);

		// Erst die neuen Rollen anlegen, damit niemand ohne Rolle dasteht.
		RIICT_Servicedesk_Roles::install();

		$touched = 0;

		foreach ( $role_map as $old => $new ) {
			if ( ! wp_roles()->is_role( $old ) ) {
				continue;
			}

			$users = get_users(
				array(
					'role'   => $old,
					'fields' => 'ID',
					'number' => -1,
				)
			);

			foreach ( $users as $user_id ) {
				$user = new WP_User( $user_id );

				if ( ! $user->exists() ) {
					continue;
				}

				$user->add_role( $new );
				$user->remove_role( $old );
				++$touched;
			}

			remove_role( $old );
		}

		// Alte Rechte aus allen übrigen Rollen entfernen – etwa die, die das
		// Plugin Administratoren und Redakteuren mitgegeben hat.
		$roles = wp_roles();

		foreach ( array_keys( $roles->roles ) as $slug ) {
			$role = $roles->get_role( $slug );

			if ( ! $role instanceof WP_Role ) {
				continue;
			}

			foreach ( self::capability_keys() as $key ) {
				if ( ! isset( $role->capabilities[ 'sd_' . $key ] ) ) {
					continue;
				}

				$role->add_cap( 'riict_servicedesk_' . $key );
				$role->remove_cap( 'sd_' . $key );
			}
		}

		return $touched;
	}

	/**
	 * Rechte, die einzelnen Benutzern direkt zugewiesen wurden.
	 *
	 * @return int Anzahl geänderter Benutzer.
	 */
	private static function migrate_user_capabilities() {
		global $wpdb;

		$meta_key = $wpdb->get_blog_prefix() . 'capabilities';

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, meta_value
				   FROM {$wpdb->usermeta}
				  WHERE meta_key = %s
				    AND meta_value LIKE %s",
				$meta_key,
				'%' . $wpdb->esc_like( '"sd_' ) . '%'
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( empty( $rows ) ) {
			return 0;
		}

		$touched = 0;

		foreach ( $rows as $row ) {
			$caps = maybe_unserialize( $row->meta_value );

			if ( ! is_array( $caps ) ) {
				continue;
			}

			$changed = false;
			$next    = array();

			foreach ( $caps as $name => $granted ) {
				if ( is_string( $name ) && 0 === strpos( $name, 'sd_' ) ) {
					$next[ 'riict_servicedesk_' . substr( $name, 3 ) ] = $granted;
					$changed                                           = true;
					continue;
				}

				$next[ $name ] = $granted;
			}

			if ( $changed ) {
				update_user_meta( (int) $row->user_id, $meta_key, $next );
				++$touched;
			}
		}

		return $touched;
	}

	/**
	 * Das gespeicherte Postfach-Kennwort neu verschlüsseln.
	 *
	 * Der Schlüssel leitet sich aus einem Namen ab, und der hat sich mit der
	 * Umbenennung geändert. Ohne diesen Schritt wäre das Kennwort nicht mehr
	 * lesbar und der Mail-Eingang stillschweigend defekt.
	 *
	 * @return int 1, wenn ein Kennwort übernommen wurde.
	 */
	private static function migrate_credentials() {
		$stored = get_option( 'riict_servicedesk_mail_password', '' );

		if ( ! is_string( $stored ) || '' === $stored ) {
			return 0;
		}

		$plain = RIICT_Servicedesk_Security::decrypt( $stored, 'sd_crypt' );

		if ( '' === $plain ) {
			return 0;
		}

		update_option( 'riict_servicedesk_mail_password', RIICT_Servicedesk_Security::encrypt( $plain ) );

		return 1;
	}

	/**
	 * Geplante Aufgaben neu einhängen.
	 */
	private static function migrate_cron() {
		wp_clear_scheduled_hook( 'sd_auto_archive_cron' );
		wp_clear_scheduled_hook( 'sd_mail_fetch_cron' );

		if ( ! wp_next_scheduled( 'riict_servicedesk_auto_archive_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'riict_servicedesk_auto_archive_cron' );
		}

		RIICT_Servicedesk_Mail_Inbox::reschedule();
	}
}
