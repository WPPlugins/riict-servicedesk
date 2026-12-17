<?php
/**
 * Auswertung.
 *
 * Beantwortet die fünf Fragen, die eine Leitung tatsächlich stellt: Wie viel
 * kommt herein, wie viel geht heraus, was liegt noch da, woher kommt es, und
 * wie lange dauert es. Mehr nicht — ein Kennzahlenwerk, das niemand liest, ist
 * verlorene Arbeit.
 *
 * Gerechnet wird mit Aggregaten auf wp_posts und den Taxonomie-Tabellen, nicht
 * mit einer Schleife über WP_Query: so bleibt die Seite auch bei einigen
 * Tausend Vorgängen in Millisekunden.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Reports {

	public function __construct() {
		add_action( 'admin_post_riict_servicedesk_export_report', array( __CLASS__, 'export_csv' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_export_frontend' ), 6 );
	}

	/* =========================================================
	   ZEITRAUM
	   ========================================================= */

	/**
	 * Die auswählbaren Zeiträume.
	 *
	 * @return array<string, string>
	 */
	public static function ranges() {
		return array(
			'30'  => __( 'Last 30 days', 'riict-servicedesk' ),
			'90'  => __( 'Last 90 days', 'riict-servicedesk' ),
			'365' => __( 'Last 12 months', 'riict-servicedesk' ),
			'all' => __( 'All time', 'riict-servicedesk' ),
		);
	}

	/**
	 * Der gewählte Zeitraum als Anfangsdatum.
	 *
	 * @param string $range Kennung aus ranges().
	 * @return string MySQL-Datum, leer bei "all".
	 */
	public static function range_start( $range ) {
		if ( 'all' === $range ) {
			return '';
		}

		$days = max( 1, (int) $range );

		return gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
	}

	/**
	 * Liest den Zeitraum aus der Anfrage.
	 *
	 * @return string
	 */
	public static function current_range() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nur ein Filter für die Anzeige, verändert nichts.
		$range = isset( $_GET['riict_servicedesk_range'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_range'] ) ) : '30';

		return array_key_exists( $range, self::ranges() ) ? $range : '30';
	}

	/* =========================================================
	   ZAHLEN
	   ========================================================= */

	/**
	 * Alle Kennzahlen eines Zeitraums.
	 *
	 * Das sind bewusst nicht mehr Zahlen als nötig: ein Dashboard soll die
	 * wenigen Fragen beantworten, die eine Leitung tatsächlich stellt. Alles
	 * Weitere gehört in den CSV-Export, nicht auf die Startseite.
	 *
	 * @param string $range Kennung aus ranges().
	 * @return array
	 */
	public static function figures( $range = '30' ) {
		$start    = self::range_start( $range );
		$previous = self::previous_bounds( $range );

		$created  = self::count_created( $start );
		$resolved = self::count_resolved( $start );
		$due      = self::due_breakdown();
		$duration = self::resolution_times( $start );

		$overall = isset( $duration['all'] ) ? $duration['all'] : array( 'median' => 0, 'mean' => 0, 'count' => 0 );

		return array(
			'range'       => $range,
			'created'     => $created,
			'resolved'    => $resolved,
			'open'        => $due['open'],
			'overdue'     => $due['overdue'],
			'rate'        => $created > 0 ? (int) round( ( $resolved / $created ) * 100 ) : 0,
			'shift'       => 'all' === $range
				? array(
					'created'  => null,
					'resolved' => null,
				)
				: array(
					'created'  => self::percent_shift( $created, self::count_created( $previous[0], $previous[1] ) ),
					'resolved' => self::percent_shift( $resolved, self::count_resolved( $previous[0], $previous[1] ) ),
				),
			'trend'       => self::trend( $range ),
			'due'         => $due,
			'median'      => (int) $overall['median'],
			'by_type'     => self::group_by_taxonomy( RIICT_Servicedesk_Record_Types::TAXONOMY, $start ),
			'by_status'   => self::group_by_taxonomy( 'riict_servicedesk_status', $start ),
			'by_category' => self::group_by_taxonomy( 'riict_servicedesk_category', $start ),
			'by_priority' => self::group_by_taxonomy( 'riict_servicedesk_priority', $start ),
			'duration'    => $duration,
		);
	}

	/**
	 * Grenzen des gewählten und des vorherigen Zeitraums.
	 *
	 * @param string $range Kennung aus ranges().
	 * @return array<string, string> array( start, end ); leer bei "all".
	 */
	private static function previous_bounds( $range ) {
		if ( 'all' === $range ) {
			return array( '', '' );
		}

		$days = max( 1, (int) $range );
		$now  = time();

		return array(
			gmdate( 'Y-m-d H:i:s', $now - ( 2 * $days * DAY_IN_SECONDS ) ),
			gmdate( 'Y-m-d H:i:s', $now - ( $days * DAY_IN_SECONDS ) ),
		);
	}

	/**
	 * Prozentuale Veränderung zum vorherigen Zeitraum.
	 *
	 * @param int $current  Aktueller Wert.
	 * @param int $previous Vorheriger Wert.
	 * @return int
	 */
	private static function percent_shift( $current, $previous ) {
		$current  = (int) $current;
		$previous = (int) $previous;

		if ( $previous < 1 ) {
			return $current > 0 ? 100 : 0;
		}

		return (int) round( ( ( $current - $previous ) / $previous ) * 100 );
	}

	/**
	 * Die Bedingung, die einen Beitrag zum Vorgang macht.
	 *
	 * Ein Vorgang ist ein Beitrag mit einem Ticket-Status. Über diese
	 * Verknüpfung laufen alle Abfragen hier.
	 *
	 * @return string SQL-Fragment.
	 */
	private static function join_status() {
		global $wpdb;

		return "INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				AND tt.taxonomy = 'riict_servicedesk_status'";
	}

	/**
	 * Angelegte Vorgänge im Zeitraum.
	 *
	 * @param string $start MySQL-Datum oder leer.
	 * @param string $end   Optionales Ende, ebenfalls MySQL-Datum.
	 * @return int
	 */
	private static function count_created( $start, $end = '' ) {
		global $wpdb;

		$join  = self::join_status();
		$where = "p.post_type = 'post' AND p.post_status NOT IN ( 'trash', 'auto-draft' )";
		$args  = array();

		if ( '' !== $start ) {
			$where .= ' AND p.post_date_gmt >= %s';
			$args[] = $start;
		}

		if ( '' !== $end ) {
			$where .= ' AND p.post_date_gmt < %s';
			$args[] = $end;
		}

		$sql = "SELECT COUNT( DISTINCT p.ID ) FROM {$wpdb->posts} p {$join} WHERE {$where}";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		return (int) $wpdb->get_var( $args ? $wpdb->prepare( $sql, $args ) : $sql );
	}

	/**
	 * Im Zeitraum gelöste Vorgänge.
	 *
	 * Maßgeblich ist der erste Abschluss, nicht der aktuelle Zustand: ein
	 * Vorgang, der gelöst und danach geschlossen wurde, zählt weiterhin mit.
	 *
	 * @param string $start MySQL-Datum oder leer.
	 * @param string $end   Optionales Ende, ebenfalls MySQL-Datum.
	 * @return int
	 */
	private static function count_resolved( $start, $end = '' ) {
		global $wpdb;

		$sql = "SELECT COUNT( DISTINCT pm.post_id )
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = '_riict_servicedesk_first_resolved'
			  AND pm.meta_value <> ''
			  AND p.post_status NOT IN ( 'trash', 'auto-draft' )";

		$args = array();

		if ( '' !== $start ) {
			$sql   .= ' AND pm.meta_value >= %s';
			$args[] = substr( $start, 0, 10 );
		}

		if ( '' !== $end ) {
			$sql   .= ' AND pm.meta_value <= %s';
			$args[] = substr( $end, 0, 10 );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		return (int) $wpdb->get_var( $args ? $wpdb->prepare( $sql, $args ) : $sql );
	}

	/**
	 * Offene Vorgänge, unabhängig vom Zeitraum.
	 *
	 * Der Rückstand ist eine Momentaufnahme: "wie viel liegt jetzt da".
	 *
	 * @return int
	 */
	private static function count_open() {
		global $wpdb;

		$done = RIICT_Servicedesk_Sla::done_statuses();
		$in   = implode( ',', array_fill( 0, count( $done ), '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT p.ID )
					FROM {$wpdb->posts} p
					INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
						AND tt.taxonomy = 'riict_servicedesk_status'
					INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
					WHERE p.post_type = 'post'
					  AND p.post_status NOT IN ( 'trash', 'auto-draft' )
					  AND t.slug NOT IN ( {$in} )",
				$done
			)
		);
	}

	/**
	 * Fälligkeitslage des aktuellen Rückstands.
	 *
	 * @return array{open: int, with_due: int, on_time: int, overdue: int, no_due: int}
	 */
	private static function due_breakdown() {
		global $wpdb;

		$open = self::count_open();

		$done = RIICT_Servicedesk_Sla::done_statuses();
		$in   = implode( ',', array_fill( 0, count( $done ), '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		$with_due = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT p.ID )
					FROM {$wpdb->posts} p
					INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
						AND tt.taxonomy = 'riict_servicedesk_status'
					INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
					INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
						AND pm.meta_key = %s
						AND pm.meta_value <> ''
					WHERE p.post_type = 'post'
					  AND p.post_status NOT IN ( 'trash', 'auto-draft' )
					  AND t.slug NOT IN ( {$in} )",
				array_merge( array( RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE ), $done )
			)
		);

		// Die SLA-Klasse kennt die letzte Grenze; hier zählt nur die Größe.
		$overdue = min( $open, count( RIICT_Servicedesk_Sla::overdue_tickets( 500 ) ) );

		return array(
			'open'     => $open,
			'with_due' => $with_due,
			'on_time'  => max( 0, $with_due - $overdue ),
			'overdue'  => $overdue,
			'no_due'   => max( 0, $open - $with_due ),
		);
	}

	/**
	 * Verlauf von Eingang und Lösung, in Tagen, Wochen oder Monaten.
	 *
	 * @param string $range Kennung aus ranges().
	 * @return array<int, array{label: string, created: int, resolved: int}>
	 */
	private static function trend( $range ) {
		global $wpdb;

		$start = self::range_start( $range );

		if ( '365' === $range || 'all' === $range || '' === $start ) {
			$mode  = 'month';
			$start = gmdate( 'Y-m-d H:i:s', time() - ( 365 * DAY_IN_SECONDS ) );
		} elseif ( '90' === $range ) {
			$mode = 'week';
		} else {
			$mode = 'day';
		}

		$created = self::trend_rows_created( $start );
		$resolved = self::trend_rows_resolved( $start );

		$buckets = self::trend_buckets( $mode );
		$keys    = array();

		foreach ( $buckets as $index => $bucket ) {
			$keys[ $bucket['key'] ] = $index;
		}

		foreach ( $created as $date => $count ) {
			$key = self::trend_key( $mode, $date );

			if ( isset( $keys[ $key ] ) ) {
				$buckets[ $keys[ $key ] ]['created'] += (int) $count;
			}
		}

		foreach ( $resolved as $date => $count ) {
			$key = self::trend_key( $mode, $date );

			if ( isset( $keys[ $key ] ) ) {
				$buckets[ $keys[ $key ] ]['resolved'] += (int) $count;
			}
		}

		foreach ( $buckets as $index => $bucket ) {
			unset( $buckets[ $index ]['key'] );
		}

		return array_values( $buckets );
	}

	/**
	 * Angelegte Vorgänge je Datum.
	 *
	 * @param string $start MySQL-Datum.
	 * @return array<string, int>
	 */
	private static function trend_rows_created( $start ) {
		global $wpdb;

		$join = self::join_status();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE( p.post_date_gmt ) AS day, COUNT( DISTINCT p.ID ) AS total
					FROM {$wpdb->posts} p {$join}
					WHERE p.post_type = 'post'
					  AND p.post_status NOT IN ( 'trash', 'auto-draft' )
					  AND p.post_date_gmt >= %s
					GROUP BY day
					ORDER BY day",
				$start
			)
		);

		return self::trend_rows_to_map( $rows );
	}

	/**
	 * Gelöste Vorgänge je Datum.
	 *
	 * @param string $start MySQL-Datum.
	 * @return array<string, int>
	 */
	private static function trend_rows_resolved( $start ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT LEFT( pm.meta_value, 10 ) AS day, COUNT( DISTINCT pm.post_id ) AS total
					FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					WHERE pm.meta_key = '_riict_servicedesk_first_resolved'
					  AND pm.meta_value <> ''
					  AND p.post_status NOT IN ( 'trash', 'auto-draft' )
					  AND pm.meta_value >= %s
					GROUP BY day
					ORDER BY day",
				substr( $start, 0, 10 )
			)
		);

		return self::trend_rows_to_map( $rows );
	}

	/**
	 * Wandelt DB-Zeilen in Datum => Anzahl um.
	 *
	 * @param array $rows DB-Zeilen.
	 * @return array<string, int>
	 */
	private static function trend_rows_to_map( $rows ) {
		$out = array();

		foreach ( (array) $rows as $row ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}/', (string) $row->day ) ) {
				$out[ substr( $row->day, 0, 10 ) ] = (int) $row->total;
			}
		}

		return $out;
	}

	/**
	 * Leere Buckets für den gewählten Verlauf anlegen.
	 *
	 * @param string $mode day, week oder month.
	 * @return array<int, array{key: string, label: string, created: int, resolved: int}>
	 */
	private static function trend_buckets( $mode ) {
		$count = 'day' === $mode ? 30 : ( 'week' === $mode ? 13 : 12 );
		$out   = array();

		for ( $i = $count - 1; $i >= 0; $i-- ) {
			if ( 'day' === $mode ) {
				$time  = time() - ( $i * DAY_IN_SECONDS );
				$key   = gmdate( 'Y-m-d', $time );
				$label = gmdate( 'j.n.', $time );
			} elseif ( 'week' === $mode ) {
				$time  = time() - ( $i * 7 * DAY_IN_SECONDS );
				$key   = gmdate( 'o-W', $time );
				$label = sprintf( 'KW %s', gmdate( 'W', $time ) );
			} else {
				$time  = strtotime( 'first day of -' . $i . ' month', time() );
				$key   = gmdate( 'Y-m', $time );
				$label = date_i18n( 'M', $time );
			}

			$out[] = array(
				'key'      => $key,
				'label'    => $label,
				'created'  => 0,
				'resolved' => 0,
			);
		}

		return $out;
	}

	/**
	 * Datum auf den Bucketschlüssel abbilden.
	 *
	 * @param string $mode day, week oder month.
	 * @param string $date Datum Y-m-d.
	 * @return string
	 */
	private static function trend_key( $mode, $date ) {
		if ( 'month' === $mode ) {
			return substr( $date, 0, 7 );
		}

		if ( 'week' === $mode ) {
			return gmdate( 'o-W', strtotime( $date . ' UTC' ) );
		}

		return $date;
	}

	/**
	 * Verteilung über die Terms einer Taxonomie.
	 *
	 * @param string $taxonomy Taxonomie.
	 * @param string $start    MySQL-Datum oder leer.
	 * @return array<string, array{label: string, count: int}>
	 */
	private static function group_by_taxonomy( $taxonomy, $start ) {
		global $wpdb;

		$sql = "SELECT t.slug, t.name, COUNT( DISTINCT p.ID ) AS total
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			INNER JOIN {$wpdb->term_relationships} tr2 ON tr2.object_id = p.ID
			INNER JOIN {$wpdb->term_taxonomy} tt2 ON tt2.term_taxonomy_id = tr2.term_taxonomy_id
				AND tt2.taxonomy = 'riict_servicedesk_status'
			WHERE tt.taxonomy = %s
			  AND p.post_type = 'post'
			  AND p.post_status NOT IN ( 'trash', 'auto-draft' )";

		$args = array( $taxonomy );

		if ( '' !== $start ) {
			$sql   .= ' AND p.post_date_gmt >= %s';
			$args[] = $start;
		}

		$sql .= ' GROUP BY t.term_id ORDER BY total DESC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

		$out = array();

		foreach ( (array) $rows as $row ) {
			$out[ $row->slug ] = array(
				'label' => $row->name,
				'count' => (int) $row->total,
			);
		}

		return $out;
	}

	/**
	 * Mittlere und mittlere-Rang-Lösungsdauer je Vorgangsart.
	 *
	 * Der Median steht bewusst daneben: ein einziger Vorgang, der ein halbes
	 * Jahr lag, verschiebt den Mittelwert so weit, dass er nichts mehr sagt.
	 *
	 * @param string $start MySQL-Datum oder leer.
	 * @return array<string, array{label: string, mean: int, median: int, count: int}>
	 */
	private static function resolution_times( $start ) {
		global $wpdb;

		$sql = "SELECT t.slug AS type, p.post_date_gmt AS created, pm.meta_value AS resolved
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				AND tt.taxonomy = %s
			LEFT JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE pm.meta_key = '_riict_servicedesk_first_resolved'
			  AND pm.meta_value <> ''
			  AND p.post_status NOT IN ( 'trash', 'auto-draft' )";

		$args = array( RIICT_Servicedesk_Record_Types::TAXONOMY );

		if ( '' !== $start ) {
			$sql   .= ' AND pm.meta_value >= %s';
			$args[] = substr( $start, 0, 10 );
		}

		$sql .= ' LIMIT 5000';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Query intern aufgebaut, Werte mit prepare() gebunden.
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

		$buckets = array();
		$all     = array();

		foreach ( (array) $rows as $row ) {
			$type = $row->type ? $row->type : RIICT_Servicedesk_Record_Types::INCIDENT;

			$created  = strtotime( $row->created . ' UTC' );
			$resolved = strtotime( $row->resolved . ' UTC' );

			if ( ! $created || ! $resolved || $resolved < $created ) {
				continue;
			}

			$seconds            = $resolved - $created;
			$all[]              = $seconds;
			$buckets[ $type ][] = $seconds;
		}

		$out = array();

		foreach ( $buckets as $type => $seconds ) {
			$out[ $type ] = self::duration_stats( $seconds, RIICT_Servicedesk_Record_Types::label( $type ) );
		}

		if ( $all ) {
			$out['all'] = self::duration_stats( $all, __( 'Overall', 'riict-servicedesk' ) );
		}

		return $out;
	}

	/**
	 * Mittelwert und Median aus einer Liste von Sekunden.
	 *
	 * @param array  $seconds Sekunden.
	 * @param string $label   Anzeigename.
	 * @return array{label: string, mean: int, median: int, count: int}
	 */
	private static function duration_stats( array $seconds, $label ) {
		sort( $seconds );

		$count  = count( $seconds );
		$middle = (int) floor( ( $count - 1 ) / 2 );

		return array(
			'label'  => $label,
			'mean'   => (int) round( array_sum( $seconds ) / $count ),
			'median' => 0 === $count % 2
				? (int) round( ( $seconds[ $middle ] + $seconds[ $middle + 1 ] ) / 2 )
				: $seconds[ $middle ],
			'count'  => $count,
		);
	}

	/**
	 * Formatiert eine Dauer in Sekunden lesbar.
	 *
	 * @param int $seconds Sekunden.
	 * @return string
	 */
	public static function format_duration( $seconds ) {
		$seconds = (int) $seconds;

		if ( $seconds < HOUR_IN_SECONDS ) {
			$minutes = max( 1, (int) round( $seconds / MINUTE_IN_SECONDS ) );

			/* translators: %d: number of minutes */
			return sprintf( _n( '%d minute', '%d minutes', $minutes, 'riict-servicedesk' ), $minutes );
		}

		if ( $seconds < DAY_IN_SECONDS ) {
			$hours = max( 1, (int) round( $seconds / HOUR_IN_SECONDS ) );

			/* translators: %d: number of hours */
			return sprintf( _n( '%d hour', '%d hours', $hours, 'riict-servicedesk' ), $hours );
		}

		$days = max( 1, (int) round( $seconds / DAY_IN_SECONDS ) );

		/* translators: %d: number of days */
		return sprintf( _n( '%d day', '%d days', $days, 'riict-servicedesk' ), $days );
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * Die Seite im Backend.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		echo '<div class="wrap riict-servicedesk-admin riict-servicedesk-reports">';
		echo '<h1>' . esc_html__( 'Reporting', 'riict-servicedesk' ) . '</h1>';

		self::render_body( admin_url( 'admin.php?page=riict-servicedesk-reports' ), true );

		echo '</div>';
	}

	/**
	 * Der Rumpf, gleich für Backend und Frontend.
	 *
	 * @param string $base_url  Adresse für die Zeitraumwahl.
	 * @param bool   $in_admin  Läuft die Ausgabe im Backend?
	 */
	public static function render_body( $base_url, $in_admin = false ) {
		$range   = self::current_range();
		$figures = self::figures( $range );

		include RIICT_SERVICEDESK_DIR . 'templates/reports.php';
	}

	/* =========================================================
	   CSV
	   ========================================================= */

	/**
	 * Export aus dem Backend.
	 */
	public static function export_csv() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		check_admin_referer( 'riict_servicedesk_export_report' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- eine Zeile höher geprüft.
		$range = isset( $_POST['riict_servicedesk_range'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_range'] ) ) : '30';

		self::stream_csv( array_key_exists( $range, self::ranges() ) ? $range : '30' );
	}

	/**
	 * Export aus der Verwaltungsseite im Frontend.
	 */
	public static function maybe_export_frontend() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['riict_servicedesk_admin_action'] ) || 'export_report' !== sanitize_key( wp_unslash( $_POST['riict_servicedesk_admin_action'] ) ) ) {
			return;
		}

		$nonce = isset( $_POST['riict_servicedesk_admin_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_admin_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'riict_servicedesk_admin_export_report' ) ) {
			return;
		}

		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- zwei Zeilen höher geprüft.
		$range = isset( $_POST['riict_servicedesk_range'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_range'] ) ) : '30';

		self::stream_csv( array_key_exists( $range, self::ranges() ) ? $range : '30' );
	}

	/**
	 * Schickt die Vorgänge des Zeitraums als CSV.
	 *
	 * Mit BOM, damit Excel die Umlaute richtig liest — ohne ihn landet jede
	 * deutsche Datei als Buchstabensalat im Tabellenblatt.
	 *
	 * @param string $range Kennung aus ranges().
	 */
	private static function stream_csv( $range ) {
		$start = self::range_start( $range );

		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => 5000,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'riict_servicedesk_status',
					'operator' => 'EXISTS',
				),
			),
		);

		if ( '' !== $start ) {
			$args['date_query'] = array(
				array(
					'after'     => $start,
					'inclusive' => true,
					'column'    => 'post_date_gmt',
				),
			);
		}

		$ids = get_posts( $args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( sprintf( 'servicedesk-%s-%s.csv', $range, gmdate( 'Y-m-d' ) ) ) . '"' );

		$out = fopen( 'php://output', 'w' );

		// Byte Order Mark für Excel.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		fputcsv(
			$out,
			array(
				__( 'Reference', 'riict-servicedesk' ),
				__( 'Type', 'riict-servicedesk' ),
				__( 'Title', 'riict-servicedesk' ),
				__( 'Status', 'riict-servicedesk' ),
				__( 'Priority', 'riict-servicedesk' ),
				__( 'Category', 'riict-servicedesk' ),
				__( 'Reporter', 'riict-servicedesk' ),
				__( 'Assignee', 'riict-servicedesk' ),
				__( 'Created', 'riict-servicedesk' ),
				__( 'Resolved', 'riict-servicedesk' ),
				__( 'Due date', 'riict-servicedesk' ),
				__( 'Overdue', 'riict-servicedesk' ),
				__( 'Source', 'riict-servicedesk' ),
			),
			';'
		);

		foreach ( $ids as $id ) {
			$author   = get_userdata( (int) get_post_field( 'post_author', $id ) );
			$assigned = get_userdata( (int) get_post_meta( $id, '_riict_servicedesk_assigned_to', true ) );

			fputcsv(
				$out,
				array(
					RIICT_Servicedesk_Record_Types::reference( $id ),
					RIICT_Servicedesk_Record_Types::label( RIICT_Servicedesk_Record_Types::get_type( $id ) ),
					get_the_title( $id ),
					RIICT_Servicedesk_Taxonomies::term_name( riict_servicedesk_get_status_slug( $id ), 'riict_servicedesk_status' ),
					RIICT_Servicedesk_Taxonomies::term_name( riict_servicedesk_get_priority_slug( $id ), 'riict_servicedesk_priority' ),
					self::first_term_name( $id, 'riict_servicedesk_category' ),
					$author ? $author->display_name : (string) get_post_meta( $id, '_riict_servicedesk_guest_email', true ),
					$assigned ? $assigned->display_name : '',
					get_post_time( 'Y-m-d H:i', true, $id ),
					(string) get_post_meta( $id, RIICT_Servicedesk_Workflow::META_FIRST_RESOLVED, true ),
					(string) get_post_meta( $id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, true ),
					RIICT_Servicedesk_Sla::is_overdue( $id ) ? __( 'yes', 'riict-servicedesk' ) : '',
					(string) get_post_meta( $id, '_riict_servicedesk_source', true ),
				),
				';'
			);
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Name des ersten Terms einer Taxonomie.
	 *
	 * @param int    $post_id  Post-ID.
	 * @param string $taxonomy Taxonomie.
	 * @return string
	 */
	private static function first_term_name( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}

		$term = reset( $terms );

		return $term->name;
	}
}
