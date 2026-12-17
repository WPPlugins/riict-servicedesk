<?php
/**
 * Mail-Eingang: Tickets per E-Mail annehmen.
 *
 * Holt ein IMAP-Postfach ab und erzeugt daraus Tickets bzw. Antworten. Die
 * Zuordnung läuft in drei Stufen:
 *   1. Referenz im Betreff, z. B. [#SD-42]
 *   2. In-Reply-To / References gegen gespeicherte Message-IDs
 *   3. sonst neues Ticket
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Mail_Inbox {

	const CRON_HOOK = 'riict_servicedesk_mail_fetch_cron';
	const META_MSGID = '_riict_servicedesk_mail_msgid';
	const LOG_OPTION = 'riict_servicedesk_mail_log';

	public function __construct() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedules' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'fetch' ) );
		add_action( 'riict_servicedesk_settings_saved', array( __CLASS__, 'reschedule_on_change' ) );

		// Absenderangaben für ausgehende Mails.
		add_filter( 'wp_mail_from', array( __CLASS__, 'filter_from_email' ) );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'filter_from_name' ) );
	}

	/* =========================================================
	   CRON
	   ========================================================= */

	/**
	 * Eigene Cron-Intervalle.
	 *
	 * @param array $schedules Intervalle.
	 * @return array
	 */
	public static function add_schedules( $schedules ) {
		$schedules['riict_servicedesk_5min'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 5 minutes (Servicedesk)', 'riict-servicedesk' ),
		);

		$schedules['riict_servicedesk_15min'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 minutes (Servicedesk)', 'riict-servicedesk' ),
		);

		return $schedules;
	}

	/**
	 * Plant den Abruf neu, wenn sich die Einstellungen geändert haben.
	 *
	 * @param string[] $changed Geänderte Schlüssel.
	 */
	public static function reschedule_on_change( $changed ) {
		if ( ! array_intersect( (array) $changed, array( 'mail_enabled', 'mail_interval' ) ) ) {
			return;
		}

		self::reschedule();
	}

	/**
	 * Setzt den Cron-Job passend zu den Einstellungen.
	 */
	public static function reschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );

		if ( ! self::enabled() ) {
			return;
		}

		$interval = (string) riict_servicedesk_get_option( 'mail_interval' );
		$interval = in_array( $interval, array( 'riict_servicedesk_5min', 'riict_servicedesk_15min', 'hourly' ), true ) ? $interval : 'riict_servicedesk_15min';

		wp_schedule_event( time() + 60, $interval, self::CRON_HOOK );
	}

	/**
	 * Ist der Mail-Eingang einsatzbereit?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return '1' === (string) riict_servicedesk_get_option( 'mail_enabled' )
			&& function_exists( 'imap_open' )
			&& '' !== (string) riict_servicedesk_get_option( 'mail_host' );
	}

	/* =========================================================
	   AUSGEHENDE ABSENDERADRESSE
	   ========================================================= */

	public static function filter_from_email( $email ) {
		$from = (string) riict_servicedesk_get_option( 'from_email' );

		return is_email( $from ) ? $from : $email;
	}

	public static function filter_from_name( $name ) {
		$from = (string) riict_servicedesk_get_option( 'from_name' );

		return $from ? $from : $name;
	}

	/* =========================================================
	   VERBINDUNG
	   ========================================================= */

	/**
	 * Baut den IMAP-Mailbox-String.
	 *
	 * @param string $folder Ordner.
	 * @return string
	 */
	private static function mailbox( $folder = '' ) {
		$host = (string) riict_servicedesk_get_option( 'mail_host' );
		$port = (int) riict_servicedesk_get_option( 'mail_port' );
		$enc  = (string) riict_servicedesk_get_option( 'mail_encryption' );

		$flags = '/imap';

		if ( 'ssl' === $enc ) {
			$flags .= '/ssl';
		} elseif ( 'tls' === $enc ) {
			$flags .= '/tls';
		} else {
			$flags .= '/notls';
		}

		if ( '1' === (string) riict_servicedesk_get_option( 'mail_novalidate' ) ) {
			$flags .= '/novalidate-cert';
		}

		$folder = $folder ? $folder : (string) riict_servicedesk_get_option( 'mail_folder' );
		$folder = $folder ? $folder : 'INBOX';

		return sprintf( '{%s:%d%s}%s', $host, $port, $flags, $folder );
	}

	/**
	 * Öffnet die Verbindung.
	 *
	 * @return resource|IMAP\Connection|WP_Error
	 */
	private static function connect() {
		if ( ! function_exists( 'imap_open' ) ) {
			return new WP_Error( 'riict_servicedesk_no_imap', __( 'The PHP extension "imap" is not available.', 'riict-servicedesk' ) );
		}

		$user = (string) riict_servicedesk_get_option( 'mail_user' );
		$pass = RIICT_Servicedesk_Security::decrypt( riict_servicedesk_get_option( 'mail_password' ) );

		if ( ! $user || ! $pass ) {
			return new WP_Error( 'riict_servicedesk_no_credentials', __( 'User name or password missing.', 'riict-servicedesk' ) );
		}

		// Fehler nicht als PHP-Notice ausgeben, sondern selbst auswerten.
		$connection = @imap_open( self::mailbox(), $user, $pass, 0, 1 ); // phpcs:ignore

		if ( ! $connection ) {
			$errors = imap_errors();

			return new WP_Error(
				'riict_servicedesk_connect_failed',
				$errors ? implode( ' ', array_slice( $errors, 0, 3 ) ) : __( 'Connection failed.', 'riict-servicedesk' )
			);
		}

		return $connection;
	}

	/**
	 * Testet die Verbindung – für die Diagnose-Ansicht.
	 *
	 * @return true|WP_Error
	 */
	public static function test_connection() {
		$connection = self::connect();

		if ( is_wp_error( $connection ) ) {
			return $connection;
		}

		$count = imap_num_msg( $connection );
		imap_close( $connection );

		return true;
	}

	/* =========================================================
	   ABRUF
	   ========================================================= */

	/**
	 * Holt und verarbeitet neue Nachrichten.
	 *
	 * @return array{processed:int,created:int,replies:int,skipped:int,errors:string[]}
	 */
	public static function fetch() {
		$result = array(
			'processed' => 0,
			'created'   => 0,
			'replies'   => 0,
			'skipped'   => 0,
			'errors'    => array(),
		);

		if ( ! self::enabled() ) {
			$result['errors'][] = __( 'Inbound mail is not enabled or not fully configured.', 'riict-servicedesk' );
			return $result;
		}

		$connection = self::connect();

		if ( is_wp_error( $connection ) ) {
			$result['errors'][] = $connection->get_error_message();
			self::log( $result );

			return $result;
		}

		$ids = imap_search( $connection, 'UNSEEN', SE_UID );

		if ( ! $ids ) {
			imap_close( $connection );
			self::log( $result );

			return $result;
		}

		$max = max( 1, (int) riict_servicedesk_get_option( 'mail_max_per_run' ) );
		$ids = array_slice( $ids, 0, $max );

		foreach ( $ids as $uid ) {
			$result['processed']++;

			try {
				$outcome = self::process_message( $connection, $uid );
			} catch ( Exception $e ) {
				$result['errors'][] = $e->getMessage();
				continue;
			}

			if ( 'created' === $outcome ) {
				$result['created']++;
			} elseif ( 'reply' === $outcome ) {
				$result['replies']++;
			} else {
				$result['skipped']++;
			}

			self::finish_message( $connection, $uid );
		}

		imap_close( $connection );
		self::log( $result );

		return $result;
	}

	/**
	 * Markiert, verschiebt oder löscht eine verarbeitete Nachricht.
	 *
	 * @param resource $connection Verbindung.
	 * @param int      $uid        UID.
	 */
	private static function finish_message( $connection, $uid ) {
		$action = (string) riict_servicedesk_get_option( 'mail_action' );

		imap_setflag_full( $connection, (string) $uid, '\\Seen', ST_UID );

		if ( 'delete' === $action ) {
			imap_delete( $connection, (string) $uid, FT_UID );
			imap_expunge( $connection );
			return;
		}

		if ( 'move' === $action ) {
			$folder = (string) riict_servicedesk_get_option( 'mail_move_folder' );

			if ( $folder ) {
				// Ordner bei Bedarf anlegen.
				@imap_createmailbox( $connection, imap_utf7_encode( self::mailbox( $folder ) ) ); // phpcs:ignore
				imap_mail_move( $connection, (string) $uid, $folder, CP_UID );
				imap_expunge( $connection );
			}
		}
	}

	/* =========================================================
	   VERARBEITUNG EINER NACHRICHT
	   ========================================================= */

	/**
	 * Verarbeitet eine einzelne Nachricht.
	 *
	 * @param resource $connection Verbindung.
	 * @param int      $uid        UID.
	 * @return string 'created'|'reply'|'skipped'
	 */
	private static function process_message( $connection, $uid ) {
		$raw_header = imap_fetchheader( $connection, $uid, FT_UID );
		$header     = imap_rfc822_parse_headers( $raw_header );

		if ( ! $header ) {
			return 'skipped';
		}

		// --- Schleifenschutz ---
		if ( RIICT_Servicedesk_Mail_Parser::is_automated( $raw_header ) ) {
			return 'skipped';
		}

		$from = RIICT_Servicedesk_Mail_Parser::first_address( $header );

		if ( ! $from['email'] ) {
			return 'skipped';
		}

		// Eigene Adresse: niemals verarbeiten, sonst Endlosschleife.
		$own = (string) riict_servicedesk_get_option( 'from_email' );

		if ( $own && strtolower( $own ) === strtolower( $from['email'] ) ) {
			return 'skipped';
		}

		// --- Dublettenschutz ---
		$message_id = isset( $header->message_id ) ? trim( $header->message_id ) : '';

		if ( $message_id && self::message_seen( $message_id ) ) {
			return 'skipped';
		}

		$subject = isset( $header->subject ) ? RIICT_Servicedesk_Mail_Parser::decode( $header->subject ) : '';
		$subject = trim( $subject );

		$structure = imap_fetchstructure( $connection, $uid, FT_UID );
		$parsed    = RIICT_Servicedesk_Mail_Parser::extract_body( $connection, $uid, $structure );

		$body        = $parsed['text'];
		$attachments = $parsed['attachments'];

		// --- Ticket zuordnen ---
		$ticket_id = riict_servicedesk_parse_mail_reference( $subject );

		if ( ! $ticket_id ) {
			$ticket_id = self::find_by_references( $raw_header );
		}

		if ( $ticket_id && ( ! get_post( $ticket_id ) || ! riict_servicedesk_is_ticket( $ticket_id ) ) ) {
			$ticket_id = 0;
		}

		// --- Absender auflösen ---
		$author_id = 0;

		if ( '1' === (string) riict_servicedesk_get_option( 'match_by_email' ) ) {
			$author_id = RIICT_Servicedesk_Users::find_by_email( $from['email'] );
		}

		if ( ! $author_id ) {
			$mode = (string) riict_servicedesk_get_option( 'mail_unknown' );

			if ( 'reject' === $mode && ! $ticket_id ) {
				return 'skipped';
			}

		}

		if ( $ticket_id ) {
			return self::append_reply( $ticket_id, $body, $attachments, $author_id, $from, $message_id );
		}

		return self::create_ticket( $subject, $body, $attachments, $author_id, $from, $message_id );
	}

	/**
	 * Sucht ein Ticket über In-Reply-To / References.
	 *
	 * @param string $raw_header Roher Header.
	 * @return int
	 */
	private static function find_by_references( $raw_header ) {
		$ids = RIICT_Servicedesk_Mail_Parser::reference_ids( $raw_header );

		foreach ( $ids as $id ) {
			$posts = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array(
						array(
							'key'   => self::META_MSGID,
							'value' => $id,
						),
					),
				)
			);

			if ( $posts ) {
				return (int) $posts[0];
			}
		}

		return 0;
	}

	/**
	 * Wurde diese Message-ID schon verarbeitet?
	 *
	 * @param string $message_id Message-ID.
	 * @return bool
	 */
	private static function message_seen( $message_id ) {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => self::META_MSGID,
						'value' => $message_id,
					),
				),
			)
		);

		return ! empty( $posts );
	}

	/* =========================================================
	   ANLEGEN
	   ========================================================= */

	/**
	 * Legt ein neues Ticket aus einer Mail an.
	 *
	 * @param string $subject     Betreff.
	 * @param string $body        Text.
	 * @param array  $attachments Anhänge.
	 * @param int    $author_id   Autor (0 = Gast).
	 * @param array  $from        Absender.
	 * @param string $message_id  Message-ID.
	 * @return string
	 */
	private static function create_ticket( $subject, $body, $attachments, $author_id, $from, $message_id ) {
		$title = $subject ? $subject : __( '(No subject)', 'riict-servicedesk' );
		$title = RIICT_Servicedesk_Mail_Parser::strip_reply_prefix( $title );

		$content = riict_servicedesk_sanitize_content( wpautop( esc_html( $body ) ) );

		$ticket_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => $author_id,
				// Keine WordPress-Kommentare auf Vorgängen; die Unterhaltung
				// läuft über die Antworten des Plugins.
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_name'    => sanitize_title( $title . '-' . wp_generate_password( 6, false, false ) ),
			),
			true
		);

		if ( is_wp_error( $ticket_id ) || ! $ticket_id ) {
			return 'skipped';
		}

		update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, '1' );
		update_post_meta( $ticket_id, '_riict_servicedesk_source', 'email' );

		// Per Mail eingehende Vorgänge sind immer Störungen; Service Requests
		// laufen über den Katalog, Changes über das Change-Formular.
		RIICT_Servicedesk_Record_Types::set_type( $ticket_id, RIICT_Servicedesk_Record_Types::INCIDENT );

		if ( ! $author_id ) {
			update_post_meta( $ticket_id, '_riict_servicedesk_guest_email', $from['email'] );
		}

		if ( $message_id ) {
			add_post_meta( $ticket_id, self::META_MSGID, $message_id );
		}

		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, riict_servicedesk_get_option( 'default_status' ), 'riict_servicedesk_status' );
		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, riict_servicedesk_get_option( 'default_priority' ), 'riict_servicedesk_priority' );

		$category = (string) riict_servicedesk_get_option( 'mail_category' );

		if ( $category && RIICT_Servicedesk_Taxonomies::term_slug_exists( $category, 'riict_servicedesk_category' ) ) {
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $category, 'riict_servicedesk_category' );
		}

		self::store_attachments( $attachments, $ticket_id, 0 );

		do_action( 'riict_servicedesk_ticket_created', $ticket_id );

		return 'created';
	}

	/**
	 * Hängt eine Antwort an ein bestehendes Ticket.
	 *
	 * @param int    $ticket_id   Ticket-ID.
	 * @param string $body        Text.
	 * @param array  $attachments Anhänge.
	 * @param int    $author_id   Autor.
	 * @param array  $from        Absender.
	 * @param string $message_id  Message-ID.
	 * @return string
	 */
	private static function append_reply( $ticket_id, $body, $attachments, $author_id, $from, $message_id ) {
		if ( '1' === (string) riict_servicedesk_get_option( 'mail_strip_quotes' ) ) {
			$body = RIICT_Servicedesk_Mail_Parser::strip_quotes( $body );
		}

		if ( '' === trim( $body ) && ! $attachments ) {
			return 'skipped';
		}

		// Geschlossene Tickets werden durch eine Antwort wieder geöffnet.
		$status = riict_servicedesk_get_status_slug( $ticket_id );

		if ( riict_servicedesk_is_locked_status( $status ) ) {
			$reopen = RIICT_Servicedesk_Record_Types::get( RIICT_Servicedesk_Record_Types::get_type( $ticket_id ) )['default'];

			RIICT_Servicedesk_Workflow::change_status( $ticket_id, $reopen );
		}

		$html = riict_servicedesk_sanitize_content( wpautop( esc_html( $body ) ) );

		$author_name = $author_id ? '' : ( $from['name'] ? $from['name'] : $from['email'] );

		$comment_id = RIICT_Servicedesk_Comments::add_entry(
			$ticket_id,
			$html,
			RIICT_Servicedesk_Comments::TYPE_REPLY,
			$author_id ? $author_id : 0,
			$author_name
		);

		if ( ! $comment_id ) {
			return 'skipped';
		}

		if ( $message_id ) {
			add_post_meta( $ticket_id, self::META_MSGID, $message_id );
			update_comment_meta( $comment_id, self::META_MSGID, $message_id );
		}

		self::store_attachments( $attachments, $ticket_id, $comment_id );

		do_action( 'riict_servicedesk_ticket_reply', $ticket_id, $comment_id, false );

		return 'reply';
	}

	/**
	 * Speichert Mail-Anhänge.
	 *
	 * @param array $attachments Anhänge.
	 * @param int   $ticket_id   Ticket-ID.
	 * @param int   $comment_id  Verlaufseintrag.
	 */
	private static function store_attachments( $attachments, $ticket_id, $comment_id ) {
		if ( ! RIICT_Servicedesk_Attachments::enabled() ) {
			return;
		}

		$max = RIICT_Servicedesk_Attachments::max_files();
		$i   = 0;

		foreach ( $attachments as $attachment ) {
			if ( $i++ >= $max ) {
				break;
			}

			RIICT_Servicedesk_Attachments::store_raw( $attachment['name'], $attachment['data'], $ticket_id, $comment_id );
		}
	}

	/* =========================================================
	   PROTOKOLL
	   ========================================================= */

	/**
	 * Schreibt das Ergebnis des letzten Laufs weg.
	 *
	 * @param array $result Ergebnis.
	 */
	private static function log( $result ) {
		$result['time'] = current_time( 'mysql' );

		update_option( self::LOG_OPTION, $result, false );
	}

	/**
	 * Ergebnis des letzten Laufs.
	 *
	 * @return array
	 */
	public static function last_run() {
		$log = get_option( self::LOG_OPTION );

		return is_array( $log ) ? $log : array();
	}
}
