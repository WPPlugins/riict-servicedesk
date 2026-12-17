<?php
/**
 * Verlauf, Antworten und interne Notizen.
 *
 * Alle drei liegen als Kommentare mit eigenem comment_type in der DB:
 *   riict_sd_history – automatische Protokolleinträge
 *   riict_servicedesk_reply   – Antworten (für Melder UND Agenten sichtbar)
 *   riict_servicedesk_note    – interne Notizen (nur für Agenten sichtbar)
 *
 * Damit sie weder den Kommentarzähler des Beitrags verfälschen noch in der
 * normalen Kommentarliste bzw. der Moderationsansicht auftauchen, werden sie
 * über Filter konsequent ausgeblendet.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Comments {

	/*
	 * Kürzeres Präfix als im übrigen Plugin, und das ist keine
	 * Nachlässigkeit: die Spalte comment_type in wp_comments ist
	 * varchar(20). "riict_servicedesk_history" hätte 25 Zeichen und würde
	 * von MySQL stillschweigend abgeschnitten – die Einträge wären danach
	 * nicht mehr auffindbar.
	 */
	const TYPE_HISTORY = 'riict_sd_history';
	const TYPE_REPLY   = 'riict_sd_reply';
	const TYPE_NOTE    = 'riict_sd_note';

	public function __construct() {
		// Eigene Typen aus normalen Kommentarabfragen heraushalten.
		add_action( 'pre_get_comments', array( __CLASS__, 'exclude_from_queries' ) );

		// Kommentarzähler des Beitrags korrigieren.
		add_filter( 'pre_wp_update_comment_count_now', array( __CLASS__, 'filter_comment_count' ), 10, 3 );

		// Aus der Admin-Kommentarübersicht heraushalten.
		add_filter( 'comment_type_dropdown', array( __CLASS__, 'noop' ) );

		/*
		 * WordPress-Kommentare auf Vorgängen abschalten.
		 *
		 * Vorgänge sind normale Beiträge, und damit zeigt das Theme unter
		 * ihnen sein Kommentarformular — auf einem Supportvorgang ist das
		 * falsch: Die Unterhaltung gehört in die Antworten des Plugins, die
		 * den Melder kennen, Benachrichtigungen auslösen und interne Notizen
		 * von sichtbaren Antworten trennen. Ein Kommentar daneben läuft an
		 * all dem vorbei und wäre je nach Theme auch für Fremde lesbar.
		 *
		 * Gefiltert statt in der Datenbank geändert: so greift es sofort für
		 * jeden bestehenden Vorgang, ohne Migration.
		 */
		add_filter( 'comments_open', array( __CLASS__, 'close_on_tickets' ), 20, 2 );
		add_filter( 'get_comments_number', array( __CLASS__, 'zero_on_tickets' ), 20, 2 );
		add_filter( 'comments_template', array( __CLASS__, 'empty_comments_template' ), 20 );
	}

	/**
	 * Darf auf diesem Beitrag kommentiert werden?
	 *
	 * @param bool $open    Bisherige Antwort.
	 * @param int  $post_id Beitrag.
	 * @return bool
	 */
	public static function close_on_tickets( $open, $post_id ) {
		return self::suppress( $post_id ) ? false : $open;
	}

	/**
	 * Wie viele Kommentare hat dieser Beitrag?
	 *
	 * Ohne das zeigen manche Themes trotz geschlossener Kommentare noch eine
	 * Überschrift oder die vorhandenen Kommentare an.
	 *
	 * @param int $count   Bisherige Zahl.
	 * @param int $post_id Beitrag.
	 * @return int
	 */
	public static function zero_on_tickets( $count, $post_id ) {
		return self::suppress( $post_id ) ? 0 : $count;
	}

	/**
	 * Setzt auf Vorgängen eine leere Kommentarvorlage ein.
	 *
	 * Einige Themes rufen comments_template() ohne Prüfung auf und geben dann
	 * "Kommentare sind geschlossen" aus. Eine leere Vorlage beendet das,
	 * unabhängig vom Theme.
	 *
	 * @param string $template Pfad zur Vorlage.
	 * @return string
	 */
	public static function empty_comments_template( $template ) {
		if ( ! self::suppress( get_queried_object_id() ) ) {
			return $template;
		}

		$own = RIICT_SERVICEDESK_DIR . 'templates/comments-empty.php';

		return file_exists( $own ) ? $own : $template;
	}

	/**
	 * Sollen die WordPress-Kommentare hier unterdrückt werden?
	 *
	 * @param int $post_id Beitrag.
	 * @return bool
	 */
	private static function suppress( $post_id ) {
		$post_id = (int) $post_id;

		if ( ! $post_id || ! riict_servicedesk_is_ticket( $post_id ) ) {
			return false;
		}

		/**
		 * WordPress-Kommentare auf Vorgängen unterdrücken.
		 *
		 * @param bool $suppress Vorgabe: ja.
		 * @param int  $post_id  Vorgang.
		 */
		return (bool) apply_filters( 'riict_servicedesk_suppress_post_comments', true, $post_id );
	}

	public static function noop( $value ) {
		return $value;
	}

	/**
	 * Alle vom Plugin verwalteten Kommentartypen.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array( self::TYPE_HISTORY, self::TYPE_REPLY, self::TYPE_NOTE );
	}

	/**
	 * Blendet Plugin-Kommentare aus allgemeinen Abfragen aus.
	 *
	 * Greift nur, wenn nicht explizit nach einem unserer Typen gefragt wurde.
	 *
	 * @param WP_Comment_Query $query Abfrage.
	 */
	public static function exclude_from_queries( $query ) {
		$requested = array();

		foreach ( array( 'type', 'type__in' ) as $key ) {
			if ( ! empty( $query->query_vars[ $key ] ) ) {
				$requested = array_merge( $requested, (array) $query->query_vars[ $key ] );
			}
		}

		if ( array_intersect( $requested, self::types() ) ) {
			return; // Bewusste Abfrage nach unseren Typen – nicht filtern.
		}

		$excluded = isset( $query->query_vars['type__not_in'] ) ? (array) $query->query_vars['type__not_in'] : array();
		$excluded = array_filter( $excluded ); // Leere Defaults entfernen.

		$query->query_vars['type__not_in'] = array_values( array_unique( array_merge( $excluded, self::types() ) ) );
	}

	/**
	 * Zählt Kommentare für post.comment_count ohne unsere Typen.
	 *
	 * @param int|null $new     Vorgabewert (null = WordPress zählt selbst).
	 * @param int      $old     Alter Wert.
	 * @param int      $post_id Post-ID.
	 * @return int|null
	 */
	public static function filter_comment_count( $new, $old, $post_id ) {
		global $wpdb;

		$types        = self::types();
		$placeholders = implode( ', ', array_fill( 0, count( $types ), '%s' ) );

		$sql = "SELECT COUNT(*) FROM {$wpdb->comments}
				WHERE comment_post_ID = %d
				  AND comment_approved = '1'
				  AND comment_type NOT IN ( {$placeholders} )";

		$params = array_merge( array( (int) $post_id ), $types );

		/*
		 * Direkte Abfrage mit Absicht: Es gibt keine Core-Funktion, die
		 * Kommentare eines Beitrags unter Ausschluss bestimmter Typen zählt.
		 * Ein eigener Cache wäre hier schädlich – der Wert wird unmittelbar in
		 * post.comment_count geschrieben und muss exakt stimmen.
		 */
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
	}

	/* =========================================================
	   SCHREIBEN
	   ========================================================= */

	/**
	 * Legt einen Eintrag an.
	 *
	 * @param int    $ticket_id Ticket-ID.
	 * @param string $content   Inhalt (Plaintext bei history, HTML bei reply/note).
	 * @param string $type      Kommentartyp.
	 * @param int    $user_id   Optional. Default: aktueller Benutzer.
	 * @return int|false Kommentar-ID oder false.
	 */
	public static function add_entry( $ticket_id, $content, $type = self::TYPE_HISTORY, $user_id = null, $author_override = '' ) {
		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id || ! in_array( $type, self::types(), true ) ) {
			return false;
		}

		if ( null === $user_id ) {
			$user_id = get_current_user_id();
		}

		$user   = $user_id ? get_userdata( $user_id ) : false;
		$author = $user ? $user->display_name : __( 'System', 'riict-servicedesk' );
		$email  = $user ? $user->user_email : '';

		if ( ! $user && $author_override ) {
			$author = $author_override;
		}

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $ticket_id,
				'comment_content'      => $content,
				'comment_type'         => $type,
				'comment_author'       => $author,
				'comment_author_email' => $email,
				'comment_approved'     => 1,
				'user_id'              => (int) $user_id,
			)
		);

		return $comment_id ? (int) $comment_id : false;
	}

	/**
	 * Fügt eine Antwort hinzu.
	 *
	 * @param int    $ticket_id Ticket-ID.
	 * @param string $html      Bereits bereinigtes HTML.
	 * @param bool   $internal  Interne Notiz?
	 * @return int|false
	 */
	public static function add_reply( $ticket_id, $html, $internal = false ) {
		$type = $internal ? self::TYPE_NOTE : self::TYPE_REPLY;

		$override = '';

		// Antwort über einen Gast-Zugangslink.
		if ( ! is_user_logged_in() ) {
			$guest    = get_post_meta( $ticket_id, '_riict_servicedesk_guest_email', true );
			$override = $guest ? $guest : __( 'Guest', 'riict-servicedesk' );
		}

		return self::add_entry( $ticket_id, $html, $type, null, $override );
	}

	/* =========================================================
	   LESEN
	   ========================================================= */

	/**
	 * Liefert Verlauf + Antworten (+ ggf. interne Notizen).
	 *
	 * @param int  $ticket_id        Ticket-ID.
	 * @param bool $include_internal Interne Notizen einschließen?
	 * @param string $order          ASC|DESC.
	 * @return WP_Comment[]
	 */
	public static function get_entries( $ticket_id, $include_internal = false, $order = 'ASC' ) {
		$types = array( self::TYPE_HISTORY, self::TYPE_REPLY );

		if ( $include_internal ) {
			$types[] = self::TYPE_NOTE;
		}

		$comments = get_comments(
			array(
				'post_id'  => absint( $ticket_id ),
				'type__in' => $types,
				'status'   => 'approve',
				'orderby'  => 'comment_date_gmt',
				'order'    => ( 'DESC' === strtoupper( $order ) ) ? 'DESC' : 'ASC',
			)
		);

		return is_array( $comments ) ? $comments : array();
	}

	/**
	 * Lesbare Bezeichnung eines Eintragstyps.
	 *
	 * @param string $type Typ.
	 * @return string
	 */
	public static function type_label( $type ) {
		switch ( $type ) {
			case self::TYPE_REPLY:
				return __( 'Reply', 'riict-servicedesk' );
			case self::TYPE_NOTE:
				return __( 'Internal note', 'riict-servicedesk' );
			default:
				return __( 'History', 'riict-servicedesk' );
		}
	}
}
