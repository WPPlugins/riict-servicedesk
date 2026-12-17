<?php
/**
 * Lösungsziel je Priorität — bewusst rudimentär.
 *
 * Was es tut: Beim Anlegen eines Vorgangs und beim Ändern der Priorität wird
 * das bestehende Fälligkeitsfeld aus der Priorität vorbelegt. Ist der Zeitpunkt
 * überschritten und der Vorgang noch offen, gilt er als überfällig; die Liste
 * zeigt das an und lässt danach filtern, und einmal täglich geht eine
 * Sammelmail an die Agenten.
 *
 * Was es ausdrücklich nicht tut: keine Geschäftszeiten, keine Feiertage, keine
 * Trennung von Reaktions- und Lösungsziel, kein Anhalten der Uhr, keine
 * Eskalationsstufen. Für einen Betrieb mit wenigen Dutzend Vorgängen im Monat
 * ist das Mehrgewicht, nicht Mehrwert — und ein halb gepflegtes SLA ist
 * schlechter als keines. Wer mehr braucht, hängt sich an den Filter
 * riict_servicedesk_sla_due.
 *
 * Es entsteht kein neues Feld: gerechnet wird in dasselbe Fälligkeitsfeld, das
 * es vorher schon gab, und ein von Hand eingetragener Zeitpunkt gewinnt.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Sla {

	/** Täglicher Cron für die Sammelmail. */
	const CRON_HOOK = 'riict_servicedesk_sla_digest_cron';

	/** Merker, dass die Fälligkeit aus dem Lösungsziel stammt. */
	const META_AUTO = '_riict_servicedesk_due_auto';

	public function __construct() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'send_digest' ) );

		// Ändert sich die Priorität, zieht das Ziel mit – aber nur, solange
		// niemand die Fälligkeit von Hand gesetzt hat.
		add_action( 'set_object_terms', array( __CLASS__, 'on_priority_change' ), 20, 4 );
	}

	/* =========================================================
	   ZIELE
	   ========================================================= */

	/**
	 * Lösungsziel in Stunden je Priorität.
	 *
	 * 0 bedeutet: für diese Priorität kein Ziel.
	 *
	 * @return array<string, int>
	 */
	public static function targets() {
		$stored = riict_servicedesk_get_option( 'sla_targets' );
		$stored = is_array( $stored ) ? $stored : array();

		$targets = array();

		foreach ( RIICT_Servicedesk_Taxonomies::term_options( 'riict_servicedesk_priority' ) as $slug => $label ) {
			$targets[ $slug ] = isset( $stored[ $slug ] ) ? max( 0, (int) $stored[ $slug ] ) : 0;
		}

		/**
		 * Lösungsziele in Stunden je Priorität.
		 *
		 * @param array<string, int> $targets Slug => Stunden.
		 */
		return apply_filters( 'riict_servicedesk_sla_targets', $targets );
	}

	/**
	 * Ist überhaupt ein Ziel hinterlegt?
	 *
	 * @return bool
	 */
	public static function active() {
		foreach ( self::targets() as $hours ) {
			if ( $hours > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Berechnet die Fälligkeit und schreibt sie in das Fälligkeitsfeld.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return string Der gesetzte Zeitpunkt oder ein leerer String.
	 */
	public static function apply_target( $ticket_id ) {
		$ticket_id = absint( $ticket_id );
		$post      = get_post( $ticket_id );

		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$priority = riict_servicedesk_get_priority_slug( $ticket_id );
		$targets  = self::targets();
		$hours    = isset( $targets[ $priority ] ) ? (int) $targets[ $priority ] : 0;

		if ( $hours <= 0 ) {
			return '';
		}

		$start = strtotime( $post->post_date_gmt . ' UTC' );

		if ( ! $start ) {
			$start = time();
		}

		$due = $start + ( $hours * HOUR_IN_SECONDS );

		/**
		 * Berechnete Fälligkeit.
		 *
		 * Hier hängt sich an, wer Geschäftszeiten, Feiertage oder eine
		 * angehaltene Uhr braucht.
		 *
		 * @param int    $due       Zeitstempel (UTC).
		 * @param int    $ticket_id Vorgangs-ID.
		 * @param int    $hours     Ziel in Stunden.
		 * @param string $priority  Prioritäts-Slug.
		 */
		$due = (int) apply_filters( 'riict_servicedesk_sla_due', $due, $ticket_id, $hours, $priority );

		$value = get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $due ), 'Y-m-d H:i' );

		update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, $value );
		update_post_meta( $ticket_id, self::META_AUTO, '1' );

		return $value;
	}

	/**
	 * Zieht das Ziel nach, wenn die Priorität wechselt.
	 *
	 * @param int    $object_id Post-ID.
	 * @param array  $terms     Zugewiesene Terms.
	 * @param array  $tt_ids    term_taxonomy_ids.
	 * @param string $taxonomy  Taxonomie.
	 */
	public static function on_priority_change( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'riict_servicedesk_priority' !== $taxonomy ) {
			return;
		}

		if ( ! riict_servicedesk_is_ticket( $object_id ) ) {
			return;
		}

		// Eine von Hand eingetragene Fälligkeit bleibt unangetastet.
		$existing = (string) get_post_meta( $object_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, true );
		$was_auto = '1' === (string) get_post_meta( $object_id, self::META_AUTO, true );

		if ( '' !== $existing && ! $was_auto ) {
			return;
		}

		self::apply_target( $object_id );
	}

	/* =========================================================
	   ÜBERFÄLLIGKEIT
	   ========================================================= */

	/**
	 * Status, in denen ein Vorgang als erledigt gilt und die Uhr nicht mehr läuft.
	 *
	 * @return string[]
	 */
	public static function done_statuses() {
		return array( 'geloest', 'erledigt', 'abgeschlossen', 'geschlossen', 'archiviert', 'abgelehnt' );
	}

	/**
	 * Ist der Vorgang überfällig?
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return bool
	 */
	public static function is_overdue( $ticket_id ) {
		return self::seconds_late( $ticket_id ) > 0;
	}

	/**
	 * Wie viele Sekunden ist der Vorgang über der Fälligkeit?
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return int 0, wenn nicht fällig, kein Ziel oder bereits erledigt.
	 */
	public static function seconds_late( $ticket_id ) {
		$ticket_id = absint( $ticket_id );
		$due       = (string) get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, true );

		if ( '' === $due ) {
			return 0;
		}

		if ( in_array( riict_servicedesk_get_status_slug( $ticket_id ), self::done_statuses(), true ) ) {
			return 0;
		}

		// Ein reines Datum gilt bis zum Ende des Tages. So bleiben die
		// Einträge aus der Zeit vor dem Lösungsziel richtig.
		if ( ! preg_match( '/\d{2}:\d{2}/', $due ) ) {
			$due .= ' 23:59';
		}

		$timestamp = strtotime( get_gmt_from_date( $due, 'Y-m-d H:i:s' ) . ' UTC' );

		if ( ! $timestamp ) {
			return 0;
		}

		$late = time() - $timestamp;

		return $late > 0 ? $late : 0;
	}

	/**
	 * Die überfälligen Vorgänge.
	 *
	 * @param int $limit Höchstzahl.
	 * @return int[]
	 */
	public static function overdue_tickets( $limit = 100 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => max( 1, (int) $limit ) * 3,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE,
						'compare' => 'EXISTS',
					),
				),
			)
		);

		$overdue = array();

		foreach ( $ids as $id ) {
			if ( self::is_overdue( $id ) ) {
				$overdue[] = $id;
			}

			if ( count( $overdue ) >= $limit ) {
				break;
			}
		}

		return $overdue;
	}

	/* =========================================================
	   SAMMELMAIL
	   ========================================================= */

	/**
	 * Plant oder entfernt den täglichen Lauf.
	 */
	public static function reschedule() {
		$wanted = self::active() && '1' === (string) riict_servicedesk_get_option( 'sla_digest' );

		if ( ! $wanted ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );

			return;
		}

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Schickt die Liste der überfälligen Vorgänge an die Agenten.
	 */
	public static function send_digest() {
		if ( ! self::active() ) {
			return;
		}

		$overdue = self::overdue_tickets( 50 );

		if ( empty( $overdue ) ) {
			return;
		}

		$lines = array();

		foreach ( $overdue as $ticket_id ) {
			$days = (int) floor( self::seconds_late( $ticket_id ) / DAY_IN_SECONDS );

			$lines[] = sprintf(
				'- %1$s %2$s (%3$s) — %4$s',
				RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
				get_the_title( $ticket_id ),
				$days > 0
					/* translators: %d: number of days */
					? sprintf( _n( '%d day late', '%d days late', $days, 'riict-servicedesk' ), $days )
					: __( 'due today', 'riict-servicedesk' ),
				riict_servicedesk_ticket_url( $ticket_id )
			);
		}

		$subject = sprintf(
			/* translators: %d: number of overdue records */
			_n( '%d overdue record', '%d overdue records', count( $overdue ), 'riict-servicedesk' ),
			count( $overdue )
		);

		$body = __( 'These records are past their due date:', 'riict-servicedesk' ) . "\n\n" . implode( "\n", $lines );

		RIICT_Servicedesk_Notifications::notify_agents( $subject, $body );
	}
}
