<?php
/**
 * Workflow-Logik, Verlauf & Auto-Archivierung.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Workflow {

	// Siehe RIICT_Servicedesk_Comments: comment_type fasst nur 20 Zeichen.
	const HISTORY_TYPE = 'riict_sd_history';

	/** Erster Abschluss – wird einmal gesetzt und nicht mehr entfernt. */
	const META_FIRST_RESOLVED = '_riict_servicedesk_first_resolved';

	/**
	 * Flag, damit die Auto-Archivierung keinen doppelten Verlaufseintrag erzeugt.
	 *
	 * @var string
	 */
	private static $auto_reason = '';

	public function __construct() {
		add_action( 'set_object_terms', array( __CLASS__, 'log_status_change' ), 10, 6 );
	}

	/**
	 * Erlaubte Statusübergänge eines Vorgangstyps.
	 *
	 * @param string $record_type Typ-Slug. Leer = Störung (Verhalten vor 3.1).
	 * @return array<string, string[]>
	 */
	public static function get_transitions( $record_type = RIICT_Servicedesk_Record_Types::INCIDENT ) {
		$config      = RIICT_Servicedesk_Record_Types::get( $record_type );
		$transitions = $config['transitions'];

		/**
		 * Erlaubte Statusübergänge filtern.
		 *
		 * @param array  $transitions Übergänge.
		 * @param string $record_type Vorgangstyp.
		 */
		return apply_filters( 'riict_servicedesk_status_transitions', $transitions, $record_type );
	}

	/**
	 * Ist der Übergang erlaubt?
	 *
	 * @param string $from        Aktueller Status-Slug.
	 * @param string $to          Ziel-Status-Slug.
	 * @param string $record_type Vorgangstyp.
	 * @return bool
	 */
	public static function is_transition_allowed( $from, $to, $record_type = RIICT_Servicedesk_Record_Types::INCIDENT ) {
		if ( $from === $to ) {
			return true; // Kein Wechsel = immer ok.
		}

		$transitions = self::get_transitions( $record_type );

		if ( ! isset( $transitions[ $from ] ) ) {
			return false;
		}

		return in_array( $to, $transitions[ $from ], true );
	}

	/**
	 * Folgestatus zu einem Status.
	 *
	 * @param string $status      Status-Slug.
	 * @param string $record_type Vorgangstyp.
	 * @return string[]
	 */
	public static function get_next_statuses( $status, $record_type = RIICT_Servicedesk_Record_Types::INCIDENT ) {
		$transitions = self::get_transitions( $record_type );

		return isset( $transitions[ $status ] ) ? $transitions[ $status ] : array();
	}

	/**
	 * Folgestatus eines konkreten Vorgangs – inklusive der Einschränkungen,
	 * die sich aus Genehmigung und Change-Regeln ergeben.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return string[]
	 */
	public static function get_next_statuses_for( $ticket_id ) {
		$type   = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );
		$status = riict_servicedesk_get_status_slug( $ticket_id );
		$next   = self::get_next_statuses( $status, $type );

		/**
		 * Auswahl der Folgestatus eines Vorgangs einschränken.
		 *
		 * @param string[] $next      Mögliche Folgestatus.
		 * @param int      $ticket_id Vorgangs-ID.
		 * @param string   $status    Aktueller Status.
		 * @param string   $type      Vorgangstyp.
		 */
		return array_values( (array) apply_filters( 'riict_servicedesk_next_statuses', $next, $ticket_id, $status, $type ) );
	}

	/**
	 * Setzt einen Status unter Beachtung der Workflow-Regeln.
	 *
	 * @param int    $ticket_id  Ticket-ID.
	 * @param string $new_status Ziel-Slug.
	 * @return true|WP_Error
	 */
	public static function change_status( $ticket_id, $new_status ) {
		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id ) {
			return new WP_Error( 'riict_servicedesk_no_ticket', __( 'Invalid ticket.', 'riict-servicedesk' ) );
		}

		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $new_status, 'riict_servicedesk_status' ) ) {
			return new WP_Error( 'riict_servicedesk_bad_status', __( 'Unknown status.', 'riict-servicedesk' ) );
		}

		$current = riict_servicedesk_get_status_slug( $ticket_id );

		if ( $current === $new_status ) {
			return true;
		}

		$type = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );

		if ( ! self::is_transition_allowed( $current, $new_status, $type ) ) {
			return new WP_Error(
				'riict_servicedesk_bad_transition',
				sprintf(
					/* translators: 1: current status, 2: target status */
					__( 'Moving from "%1$s" to "%2$s" is not allowed.', 'riict-servicedesk' ),
					RIICT_Servicedesk_Taxonomies::term_name( $current, 'riict_servicedesk_status' ),
					RIICT_Servicedesk_Taxonomies::term_name( $new_status, 'riict_servicedesk_status' )
				)
			);
		}

		/**
		 * Statuswechsel blockieren, z. B. durch eine Freeze-Periode oder eine
		 * fehlende Genehmigung. Ein WP_Error bricht den Wechsel ab.
		 *
		 * @param true|WP_Error $allowed    Bisheriges Ergebnis.
		 * @param int           $ticket_id  Vorgangs-ID.
		 * @param string        $new_status Zielstatus.
		 * @param string        $current    Aktueller Status.
		 * @param string        $type       Vorgangstyp.
		 */
		$allowed = apply_filters( 'riict_servicedesk_pre_change_status', true, $ticket_id, $new_status, $current, $type );

		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( ! RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $new_status, 'riict_servicedesk_status' ) ) {
			return new WP_Error( 'riict_servicedesk_set_failed', __( 'The status could not be set.', 'riict-servicedesk' ) );
		}

		return true;
	}

	/**
	 * Protokolliert Statuswechsel als Verlaufseintrag.
	 *
	 * @param int    $object_id  Post-ID.
	 * @param array  $terms      Terms.
	 * @param array  $tt_ids     Neue term_taxonomy_ids.
	 * @param string $taxonomy   Taxonomie.
	 * @param bool   $append     Anhängen?
	 * @param array  $old_tt_ids Alte term_taxonomy_ids.
	 */
	public static function log_status_change( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		if ( 'riict_servicedesk_status' !== $taxonomy ) {
			return;
		}

		// Nur echte Tickets protokollieren.
		if ( ! riict_servicedesk_is_ticket( $object_id ) && empty( $tt_ids ) ) {
			return;
		}

		$old_ids = array_map( 'intval', (array) $old_tt_ids );
		$new_ids = array_map( 'intval', (array) $tt_ids );
		sort( $old_ids );
		sort( $new_ids );

		if ( $old_ids === $new_ids ) {
			return;
		}

		$old_status = self::slug_from_tt_id( $old_ids );
		$new_status = self::slug_from_tt_id( $new_ids );

		if ( $old_status === $new_status ) {
			return;
		}

		if ( self::$auto_reason ) {
			$content = self::$auto_reason;
		} else {
			$user = wp_get_current_user();
			$who  = ( $user && $user->exists() ) ? $user->display_name : __( 'System', 'riict-servicedesk' );

			$content = sprintf(
				/* translators: 1: old status, 2: new status, 3: user name */
				__( 'Status changed from "%1$s" to "%2$s" by %3$s.', 'riict-servicedesk' ),
				$old_status ? RIICT_Servicedesk_Taxonomies::term_name( $old_status, 'riict_servicedesk_status' ) : __( '– none –', 'riict-servicedesk' ),
				$new_status ? RIICT_Servicedesk_Taxonomies::term_name( $new_status, 'riict_servicedesk_status' ) : __( '– none –', 'riict-servicedesk' ),
				$who
			);
		}

		RIICT_Servicedesk_Comments::add_entry( $object_id, $content, self::HISTORY_TYPE );

		self::touch_timestamps( $object_id, $new_status );

		/**
		 * Nach einem Statuswechsel.
		 *
		 * @param int    $object_id  Ticket-ID.
		 * @param string $new_status Neuer Status.
		 * @param string $old_status Alter Status.
		 */
		do_action( 'riict_servicedesk_status_changed', $object_id, $new_status, $old_status );
	}

	/**
	 * Ermittelt den Slug aus einer Liste von term_taxonomy_ids.
	 *
	 * @param array $tt_ids IDs.
	 * @return string
	 */
	private static function slug_from_tt_id( $tt_ids ) {
		if ( empty( $tt_ids ) ) {
			return '';
		}

		$term = get_term_by( 'term_taxonomy_id', reset( $tt_ids ), 'riict_servicedesk_status' );

		return $term instanceof WP_Term ? $term->slug : '';
	}

	/**
	 * Zeitstempel für die Auto-Archivierung pflegen.
	 *
	 * @param int    $ticket_id  Ticket-ID.
	 * @param string $new_status Neuer Status.
	 */
	private static function touch_timestamps( $ticket_id, $new_status ) {
		// "Erledigt" (Service Request) verhält sich wie "Gelöst",
		// "Abgeschlossen" (Change) wie "Geschlossen".
		$resolved = array( 'geloest', 'erledigt' );
		$closed   = array( 'geschlossen', 'abgeschlossen' );

		/*
		 * Der erste Abschluss wird getrennt festgehalten und nie wieder
		 * gelöscht. resolved_date und closed_date beschreiben den *aktuellen*
		 * Zustand und wandern mit jedem Statuswechsel – für die Auswertung
		 * braucht es dagegen die Tatsache "wann war dieser Vorgang zum ersten
		 * Mal erledigt", und die darf nicht verschwinden, wenn jemand den
		 * Vorgang danach schließt oder wieder aufmacht.
		 */
		if ( in_array( $new_status, array_merge( $resolved, $closed ), true )
			&& ! get_post_meta( $ticket_id, self::META_FIRST_RESOLVED, true ) ) {
			update_post_meta( $ticket_id, self::META_FIRST_RESOLVED, current_time( 'mysql' ) );
		}

		if ( in_array( $new_status, $resolved, true ) ) {
			update_post_meta( $ticket_id, '_riict_servicedesk_resolved_date', current_time( 'mysql' ) );
			delete_post_meta( $ticket_id, '_riict_servicedesk_closed_date' );
		} elseif ( in_array( $new_status, $closed, true ) ) {
			update_post_meta( $ticket_id, '_riict_servicedesk_closed_date', current_time( 'mysql' ) );
			delete_post_meta( $ticket_id, '_riict_servicedesk_resolved_date' );
		} else {
			delete_post_meta( $ticket_id, '_riict_servicedesk_resolved_date' );
			delete_post_meta( $ticket_id, '_riict_servicedesk_closed_date' );
		}
	}

	/**
	 * Verlauf + Konversation eines Tickets.
	 *
	 * @param int  $ticket_id       Ticket-ID.
	 * @param bool $include_internal Interne Notizen mitliefern?
	 * @return WP_Comment[]
	 */
	public static function get_history( $ticket_id, $include_internal = false ) {
		return RIICT_Servicedesk_Comments::get_entries( $ticket_id, $include_internal );
	}

	/* =========================================================
	   AUTO-ARCHIVIERUNG
	   ========================================================= */

	/**
	 * Cron: Gelöst -> Geschlossen, Geschlossen -> Archiviert.
	 *
	 * Arbeitet in Blöcken, damit auch große Installationen nicht in ein
	 * Memory-Limit laufen (v1 nutzte posts_per_page = -1).
	 */
	public static function run_auto_archive() {
		$close_days   = max( 1, (int) riict_servicedesk_get_option( 'auto_close_days' ) );
		$archive_days = max( 1, (int) riict_servicedesk_get_option( 'auto_archive_days' ) );

		self::process_batch(
			'geloest',
			'geschlossen',
			'_riict_servicedesk_resolved_date',
			$close_days,
			sprintf(
				/* translators: %d: number of days */
				__( 'Closed automatically after %d days in status "Resolved".', 'riict-servicedesk' ),
				$close_days
			)
		);

		// Service Requests: Erledigt -> Geschlossen.
		self::process_batch(
			'erledigt',
			'geschlossen',
			'_riict_servicedesk_resolved_date',
			$close_days,
			sprintf(
				/* translators: %d: number of days */
				__( 'Closed automatically after %d days in status "Done".', 'riict-servicedesk' ),
				$close_days
			)
		);

		self::process_batch(
			'geschlossen',
			'archiviert',
			'_riict_servicedesk_closed_date',
			$archive_days,
			sprintf(
				/* translators: %d: number of days */
				__( 'Archived automatically after %d days in status "Closed".', 'riict-servicedesk' ),
				$archive_days
			)
		);

		// Changes: Abgeschlossen -> Archiviert.
		self::process_batch(
			'abgeschlossen',
			'archiviert',
			'_riict_servicedesk_closed_date',
			$archive_days,
			sprintf(
				/* translators: %d: number of days */
				__( 'Archived automatically after %d days in status "Completed".', 'riict-servicedesk' ),
				$archive_days
			)
		);
	}

	/**
	 * Verarbeitet einen Block Tickets.
	 *
	 * @param string $from     Ausgangsstatus.
	 * @param string $to       Zielstatus.
	 * @param string $meta_key Zeitstempel-Meta.
	 * @param int    $days     Wartezeit in Tagen.
	 * @param string $reason   Verlaufstext.
	 */
	private static function process_batch( $from, $to, $meta_key, $days, $reason ) {
		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $to, 'riict_servicedesk_status' ) ) {
			return;
		}

		// Zeitzonensicher: current_datetime() liefert die Seiten-Zeitzone,
		// passend zu den per current_time('mysql') gespeicherten Werten.
		$cutoff = current_datetime()->modify( '-' . (int) $days . ' days' )->format( 'Y-m-d H:i:s' );

		$batch_size = (int) apply_filters( 'riict_servicedesk_auto_archive_batch_size', 100 );

		$tickets = get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'any',
				'posts_per_page'         => $batch_size,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'tax_query'              => array(
					array(
						'taxonomy' => 'riict_servicedesk_status',
						'field'    => 'slug',
						'terms'    => $from,
					),
				),
				'meta_query'             => array(
					array(
						'key'     => $meta_key,
						'value'   => $cutoff,
						'compare' => '<=',
						'type'    => 'DATETIME',
					),
				),
			)
		);

		foreach ( $tickets as $ticket_id ) {
			// Verhindert den doppelten Verlaufseintrag: log_status_change()
			// verwendet diesen Text statt der Standard-Meldung.
			self::$auto_reason = $reason;
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $to, 'riict_servicedesk_status' );
			self::$auto_reason = '';
		}
	}
}
