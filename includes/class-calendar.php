<?php
/**
 * Change-Kalender, Überschneidungen und Freeze-Perioden.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Calendar {

	const FREEZE_OPTION = 'riict_servicedesk_freeze_periods';

	/** Status, deren Zeitfenster im Kalender erscheinen. */
	const PLANNED_STATUSES = array( 'genehmigung', 'genehmigt', 'geplant', 'in-umsetzung' );

	public function __construct() {
		add_shortcode( 'riict_servicedesk_change_calendar', array( $this, 'render' ) );

		// Während einer Freeze-Periode keine Genehmigung und keine Planung.
		add_filter( 'riict_servicedesk_pre_change_status', array( __CLASS__, 'guard_freeze' ), 30, 5 );
	}

	/* =========================================================
	   CHANGES IM ZEITRAUM
	   ========================================================= */

	/**
	 * Alle Changes mit einem Zeitfenster im angegebenen Bereich.
	 *
	 * @param string $from    Y-m-d H:i:s.
	 * @param string $to      Y-m-d H:i:s.
	 * @param int    $exclude Vorgangs-ID, die ausgelassen wird.
	 * @return array<int, array{id:int,title:string,start:string,end:string,status:string,kind:string,risk:string,systems:string[]}>
	 */
	public static function get_changes_in_range( $from, $to, $exclude = 0 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 300,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'post__not_in'   => $exclude ? array( absint( $exclude ) ) : array(),
				'tax_query'      => array(
					array(
						'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
						'field'    => 'slug',
						'terms'    => RIICT_Servicedesk_Record_Types::CHANGE,
					),
				),
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => RIICT_Servicedesk_Changes::META_START,
						'value'   => $to,
						'compare' => '<=',
						'type'    => 'DATETIME',
					),
					array(
						'key'     => RIICT_Servicedesk_Changes::META_END,
						'value'   => $from,
						'compare' => '>=',
						'type'    => 'DATETIME',
					),
				),
			)
		);

		$changes = array();

		foreach ( (array) $ids as $id ) {
			$data   = RIICT_Servicedesk_Changes::get_data( $id );
			$status = riict_servicedesk_get_status_slug( $id );

			if ( ! $data['start'] || ! $data['end'] ) {
				continue;
			}

			$changes[] = array(
				'id'      => (int) $id,
				'title'   => get_the_title( $id ),
				'start'   => $data['start'],
				'end'     => $data['end'],
				'status'  => $status,
				'kind'    => $data['kind'],
				'risk'    => $data['matrix']['level'],
				'systems' => self::split_systems( $data['systems'] ),
			);
		}

		usort(
			$changes,
			static function ( $a, $b ) {
				return strcmp( $a['start'], $b['start'] );
			}
		);

		return $changes;
	}

	/**
	 * Zerlegt die Systemliste.
	 *
	 * @param string $systems Kommagetrennt.
	 * @return string[]
	 */
	public static function split_systems( $systems ) {
		$parts = array_filter( array_map( 'trim', explode( ',', (string) $systems ) ) );

		return array_values( array_unique( $parts ) );
	}

	/**
	 * Findet Changes, deren Zeitfenster sich mit diesem überschneidet.
	 *
	 * Überschneidungen ohne gemeinsame Systeme werden ebenfalls gemeldet, aber
	 * als schwächerer Hinweis – gemeinsame Systeme stehen zuerst.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return array
	 */
	public static function find_conflicts( $ticket_id ) {
		$ticket_id = absint( $ticket_id );
		$data      = RIICT_Servicedesk_Changes::get_data( $ticket_id );

		if ( ! $data['start'] || ! $data['end'] ) {
			return array();
		}

		// Abgeschlossene und abgelehnte Changes kollidieren nicht mehr.
		$relevant = array_merge( self::PLANNED_STATUSES, array( 'bewertung', 'entwurf' ) );

		$candidates = self::get_changes_in_range( $data['start'], $data['end'], $ticket_id );
		$own        = self::split_systems( $data['systems'] );

		$conflicts = array();

		foreach ( $candidates as $candidate ) {
			if ( ! in_array( $candidate['status'], $relevant, true ) ) {
				continue;
			}

			$shared = $own ? array_intersect( $own, $candidate['systems'] ) : array();

			$candidate['systems'] = array_values( $shared );
			$candidate['shared']  = ! empty( $shared );

			$conflicts[] = $candidate;
		}

		// Überschneidungen mit gemeinsamen Systemen zuerst.
		usort(
			$conflicts,
			static function ( $a, $b ) {
				return (int) $b['shared'] - (int) $a['shared'];
			}
		);

		return $conflicts;
	}

	/* =========================================================
	   FREEZE-PERIODEN
	   ========================================================= */

	/**
	 * Alle Freeze-Perioden.
	 *
	 * @return array<int, array{from:string,to:string,label:string}>
	 */
	public static function get_freezes() {
		$freezes = get_option( self::FREEZE_OPTION, array() );

		if ( ! is_array( $freezes ) ) {
			return array();
		}

		usort(
			$freezes,
			static function ( $a, $b ) {
				return strcmp( $a['from'], $b['from'] );
			}
		);

		return $freezes;
	}

	/**
	 * Fügt eine Freeze-Periode hinzu.
	 *
	 * @param string $from  Y-m-d.
	 * @param string $to    Y-m-d.
	 * @param string $label Bezeichnung.
	 * @return true|WP_Error
	 */
	public static function add_freeze( $from, $to, $label ) {
		$from  = riict_servicedesk_sanitize_date( $from );
		$to    = riict_servicedesk_sanitize_date( $to );
		$label = sanitize_text_field( $label );

		if ( ! $from || ! $to ) {
			return new WP_Error( 'riict_servicedesk_bad_date', __( 'Please enter valid dates.', 'riict-servicedesk' ) );
		}

		if ( strtotime( $to ) < strtotime( $from ) ) {
			return new WP_Error( 'riict_servicedesk_bad_range', __( 'The end must not be before the start.', 'riict-servicedesk' ) );
		}

		$freezes = self::get_freezes();

		$freezes[] = array(
			'from'  => $from,
			'to'    => $to,
			'label' => $label ? $label : __( 'Change freeze', 'riict-servicedesk' ),
		);

		update_option( self::FREEZE_OPTION, $freezes, false );

		return true;
	}

	/**
	 * Entfernt eine Freeze-Periode.
	 *
	 * @param int $index Position in der Liste.
	 * @return bool
	 */
	public static function delete_freeze( $index ) {
		$freezes = self::get_freezes();
		$index   = absint( $index );

		if ( ! isset( $freezes[ $index ] ) ) {
			return false;
		}

		unset( $freezes[ $index ] );

		update_option( self::FREEZE_OPTION, array_values( $freezes ), false );

		return true;
	}

	/**
	 * Liegt ein Zeitpunkt in einer Freeze-Periode?
	 *
	 * @param string $datetime Y-m-d H:i:s. Leer = jetzt.
	 * @return array|false Die Periode oder false.
	 */
	public static function get_freeze_at( $datetime = '' ) {
		$time = $datetime ? strtotime( $datetime ) : current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp

		if ( ! $time ) {
			return false;
		}

		foreach ( self::get_freezes() as $freeze ) {
			$from = strtotime( $freeze['from'] . ' 00:00:00' );
			$to   = strtotime( $freeze['to'] . ' 23:59:59' );

			if ( $time >= $from && $time <= $to ) {
				return $freeze;
			}
		}

		return false;
	}

	/**
	 * Fällt das Zeitfenster eines Changes in eine Freeze-Periode?
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return array|false
	 */
	public static function get_freeze_for( $ticket_id ) {
		$data = RIICT_Servicedesk_Changes::get_data( $ticket_id );

		if ( ! $data['start'] ) {
			return false;
		}

		$freeze = self::get_freeze_at( $data['start'] );

		if ( $freeze ) {
			return $freeze;
		}

		return $data['end'] ? self::get_freeze_at( $data['end'] ) : false;
	}

	/**
	 * Blockiert Genehmigung und Planung während einer Freeze-Periode.
	 *
	 * Notfall-Changes sind ausgenommen.
	 *
	 * @param true|WP_Error $allowed    Bisheriges Ergebnis.
	 * @param int           $ticket_id  Vorgangs-ID.
	 * @param string        $new_status Zielstatus.
	 * @param string        $current    Aktueller Status.
	 * @param string        $type       Vorgangstyp.
	 * @return true|WP_Error
	 */
	public static function guard_freeze( $allowed, $ticket_id, $new_status, $current, $type ) {
		if ( is_wp_error( $allowed ) || RIICT_Servicedesk_Record_Types::CHANGE !== $type ) {
			return $allowed;
		}

		if ( ! in_array( $new_status, array( 'genehmigt', 'geplant', 'in-umsetzung' ), true ) ) {
			return $allowed;
		}

		if ( 'emergency' === RIICT_Servicedesk_Changes::get_kind( $ticket_id ) ) {
			return $allowed;
		}

		$freeze = self::get_freeze_for( $ticket_id );

		if ( ! $freeze ) {
			return $allowed;
		}

		return new WP_Error(
			'riict_servicedesk_freeze',
			sprintf(
				/* translators: 1: label, 2: start, 3: end */
				__( 'The planned window falls into the freeze period "%1$s" (%2$s to %3$s). Emergency changes are exempt.', 'riict-servicedesk' ),
				$freeze['label'],
				date_i18n( get_option( 'date_format' ), strtotime( $freeze['from'] ) ),
				date_i18n( get_option( 'date_format' ), strtotime( $freeze['to'] ) )
			)
		);
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * [riict_servicedesk_change_calendar]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render( $atts ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur der anzuzeigende Monat aus der URL.
		$atts = shortcode_atts( array( 'month' => '' ), $atts, 'riict_servicedesk_change_calendar' );

		if ( '1' !== (string) riict_servicedesk_get_option( 'changes_enabled' ) ) {
			return '';
		}

		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in.', 'riict-servicedesk' ) . '</p>';
		}

		$month = isset( $_GET['riict_servicedesk_month'] ) ? sanitize_text_field( wp_unslash( $_GET['riict_servicedesk_month'] ) ) : (string) $atts['month'];

		if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			$month = wp_date( 'Y-m' );
		}

		$grid = self::build_month( $month );

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/change-calendar.php';

		return ob_get_clean();
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Baut das Monatsraster.
	 *
	 * @param string $month Y-m.
	 * @return array
	 */
	public static function build_month( $month ) {
		$first = strtotime( $month . '-01 00:00:00' );
		$days  = (int) gmdate( 't', $first );
		$last  = strtotime( $month . '-' . $days . ' 23:59:59' );

		$changes = self::get_changes_in_range(
			gmdate( 'Y-m-d H:i:s', $first ),
			gmdate( 'Y-m-d H:i:s', $last )
		);

		// Changes auf die Tage verteilen, über die sich ihr Fenster erstreckt.
		$by_day = array();

		foreach ( $changes as $change ) {
			$start = max( $first, strtotime( $change['start'] ) );
			$end   = min( $last, strtotime( $change['end'] ) );

			for ( $t = $start; $t <= $end; $t += DAY_IN_SECONDS ) {
				$key = gmdate( 'Y-m-d', $t );

				if ( ! isset( $by_day[ $key ] ) ) {
					$by_day[ $key ] = array();
				}

				$by_day[ $key ][] = $change;
			}

			// Sicherstellen, dass der letzte Tag enthalten ist.
			$key = gmdate( 'Y-m-d', $end );

			if ( ! isset( $by_day[ $key ] ) ) {
				$by_day[ $key ] = array( $change );
			}
		}

		// Freeze-Tage markieren.
		$frozen = array();

		foreach ( self::get_freezes() as $freeze ) {
			$from = max( $first, strtotime( $freeze['from'] . ' 00:00:00' ) );
			$to   = min( $last, strtotime( $freeze['to'] . ' 23:59:59' ) );

			for ( $t = $from; $t <= $to; $t += DAY_IN_SECONDS ) {
				$frozen[ gmdate( 'Y-m-d', $t ) ] = $freeze['label'];
			}
		}

		// Wochenstart Montag.
		$offset = ( (int) gmdate( 'N', $first ) ) - 1;

		return array(
			'month'   => $month,
			'label'   => date_i18n( 'F Y', $first ),
			'days'    => $days,
			'offset'  => $offset,
			'by_day'  => $by_day,
			'frozen'  => $frozen,
			'changes' => $changes,
			'prev'    => gmdate( 'Y-m', strtotime( '-1 month', $first ) ),
			'next'    => gmdate( 'Y-m', strtotime( '+1 month', $first ) ),
		);
	}
}
