<?php
/**
 * Spam-Schutz, Drosselung und Gastzugänge.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Security {

	const HONEYPOT_FIELD = 'riict_servicedesk_website';
	const TIMESTAMP_FIELD = 'riict_servicedesk_form_ts';

	/**
	 * Zwischenspeicher für geprüfte Gast-Token (pro Request).
	 *
	 * @var array<int, bool>
	 */
	private static $token_cache = array();

	/* =========================================================
	   HONEYPOT
	   ========================================================= */

	/**
	 * Gibt Honeypot- und Zeitstempelfeld aus.
	 */
	public static function render_honeypot() {
		if ( '1' !== (string) riict_servicedesk_get_option( 'honeypot' ) ) {
			return;
		}

		$ts   = time();
		$sig  = self::sign( (string) $ts );
		?>
		<div class="riict-servicedesk-hp" aria-hidden="true">
			<label for="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>">
				<?php esc_html_e( 'Please leave this field empty', 'riict-servicedesk' ); ?>
			</label>
			<input type="text"
			       name="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>"
			       id="<?php echo esc_attr( self::HONEYPOT_FIELD ); ?>"
			       value=""
			       tabindex="-1"
			       autocomplete="off">
		</div>
		<input type="hidden" name="<?php echo esc_attr( self::TIMESTAMP_FIELD ); ?>" value="<?php echo esc_attr( $ts . '.' . $sig ); ?>">
		<?php
	}

	/**
	 * Prüft Honeypot und Absendezeit.
	 *
	 * @return true|WP_Error
	 */
	public static function check_honeypot() {
		// phpcs:disable WordPress.Security.NonceVerification -- Untersucht den Request absichtlich – das ist die Aufgabe dieser Methode.
		if ( '1' !== (string) riict_servicedesk_get_option( 'honeypot' ) ) {
			return true;
		}

		// Bots füllen versteckte Felder aus.
		if ( ! empty( $_POST[ self::HONEYPOT_FIELD ] ) ) {
			return new WP_Error( 'riict_servicedesk_spam', __( 'Your input could not be processed.', 'riict-servicedesk' ) );
		}

		/*
		 * Der Zeitstempel dient ausschließlich dazu, unrealistisch schnelle
		 * Einsendungen abzuweisen. Er ist bewusst KEINE Pflichtangabe:
		 *
		 * - Fehlt er, liegt das in der Praxis an einem Formular, das ihn nicht
		 *   mitsendet, nicht an einem Bot. Ein Abbruch würde dann das ganze
		 *   Formular lahmlegen, obwohl der Nonce weiterhin schützt.
		 * - Ein Höchstalter gibt es nicht. Liefert ein Seiten-Cache eine
		 *   gespeicherte Seite aus, ist der Zeitstempel beliebig alt – ein
		 *   abgewiesenes Formular wäre die Folge, ohne jeden Sicherheitsgewinn.
		 *   Bots sind zu schnell, nicht zu langsam.
		 */
		$raw = isset( $_POST[ self::TIMESTAMP_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::TIMESTAMP_FIELD ] ) )
			: '';

		if ( ! $raw || false === strpos( $raw, '.' ) ) {
			return true;
		}

		list( $ts, $sig ) = explode( '.', $raw, 2 );

		if ( ! hash_equals( self::sign( $ts ), $sig ) ) {
			return true;
		}

		$age = time() - (int) $ts;

		// Unter drei Sekunden tippt kein Mensch einen Vorgang.
		if ( $age >= 0 && $age < 3 ) {
			return new WP_Error( 'riict_servicedesk_spam_fast', __( 'Please take a moment and submit the form again.', 'riict-servicedesk' ) );
		}

		return true;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   DROSSELUNG
	   ========================================================= */

	/**
	 * Prüft und zählt das Limit pro Stunde.
	 *
	 * @param string   $context 'ticket', 'reply' oder 'api'.
	 * @param int|null $limit   Eigene Grenze pro Stunde; null nimmt die Einstellung.
	 * @return true|WP_Error
	 */
	public static function check_rate_limit( $context = 'ticket', $limit = null ) {
		// Die Schnittstelle braucht eine andere Grenze als ein Formular, das
		// ein Mensch ausfüllt – deshalb lässt sie sich hier vorgeben.
		$limit = ( null === $limit )
			? (int) riict_servicedesk_get_option( 'rate_limit' )
			: (int) $limit;

		if ( $limit < 1 ) {
			return true; // Deaktiviert.
		}

		// Agenten werden nicht gedrosselt.
		if ( riict_servicedesk_is_agent() ) {
			return true;
		}

		$key   = 'riict_servicedesk_rl_' . $context . '_' . md5( self::actor_key() );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error(
				'riict_servicedesk_rate_limit',
				sprintf(
					/* translators: %d: the number allowed per hour */
					__( 'You have reached the limit of %d records per hour. Please try again later.', 'riict-servicedesk' ),
					$limit
				)
			);
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Kennung des Absenders: Benutzer-ID oder gehashte IP.
	 *
	 * Die IP wird nur gehasht abgelegt (Datenschutz).
	 *
	 * @return string
	 */
	private static function actor_key() {
		$user_id = get_current_user_id();

		if ( $user_id ) {
			return 'u' . $user_id;
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		return 'i' . wp_hash( $ip );
	}

	/* =========================================================
	   GASTZUGÄNGE
	   ========================================================= */

	/**
	 * Signiert einen Wert mit dem Site-Salt.
	 *
	 * @param string $value Wert.
	 * @return string
	 */
	private static function sign( $value ) {
		return hash_hmac( 'sha256', $value, wp_salt( 'riict_servicedesk_guest' ) );
	}

	/**
	 * Erzeugt das Zugangstoken für ein Gast-Ticket.
	 *
	 * Deterministisch aus Ticket-ID und Gast-Adresse – es muss nichts
	 * gespeichert werden, und ein geändertes Salt entwertet alle Links.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return string Leerer String, wenn es kein Gast-Ticket ist.
	 */
	public static function get_guest_token( $ticket_id ) {
		$ticket_id = absint( $ticket_id );
		$email     = get_post_meta( $ticket_id, '_riict_servicedesk_guest_email', true );

		if ( ! $ticket_id || ! $email ) {
			return '';
		}

		return substr( self::sign( $ticket_id . '|' . strtolower( $email ) ), 0, 40 );
	}

	/**
	 * Prüft ein übergebenes Token gegen ein Ticket.
	 *
	 * @param int    $ticket_id Ticket-ID.
	 * @param string $token     Token.
	 * @return bool
	 */
	public static function verify_guest_token( $ticket_id, $token ) {
		if ( '1' !== (string) riict_servicedesk_get_option( 'guest_links' ) ) {
			return false;
		}

		$expected = self::get_guest_token( $ticket_id );

		if ( ! $expected || ! $token ) {
			return false;
		}

		return hash_equals( $expected, (string) $token );
	}

	/**
	 * Token aus Request (GET oder POST) für dieses Ticket, sofern gültig.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return string Gültiges Token oder leerer String.
	 */
	public static function current_guest_token( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Liest das signierte Gast-Token; dessen Signatur ersetzt hier den Nonce.
		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id ) {
			return '';
		}

		$token = '';

		if ( isset( $_REQUEST['riict_servicedesk_token'] ) ) {
			$token = sanitize_text_field( wp_unslash( $_REQUEST['riict_servicedesk_token'] ) );
		}

		if ( ! $token ) {
			return '';
		}

		return self::verify_guest_token( $ticket_id, $token ) ? $token : '';
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Hat der aktuelle Aufruf einen gültigen Gastzugang zum Ticket?
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return bool
	 */
	public static function has_guest_access( $ticket_id ) {
		$ticket_id = absint( $ticket_id );

		if ( isset( self::$token_cache[ $ticket_id ] ) ) {
			return self::$token_cache[ $ticket_id ];
		}

		self::$token_cache[ $ticket_id ] = '' !== self::current_guest_token( $ticket_id );

		return self::$token_cache[ $ticket_id ];
	}

	/**
	 * Ticket-URL inklusive Gast-Token.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return string
	 */
	public static function guest_ticket_url( $ticket_id ) {
		$token = self::get_guest_token( $ticket_id );
		$url   = (string) get_permalink( $ticket_id );

		if ( ! $token || ! $url ) {
			return $url;
		}

		return add_query_arg( 'riict_servicedesk_token', $token, $url );
	}

	/* =========================================================
	   VERSCHLÜSSELUNG VON ZUGANGSDATEN
	   ========================================================= */

	/**
	 * Verschlüsselt einen Wert für die Ablage in wp_options.
	 *
	 * Bewusst umkehrbar: Das IMAP-Passwort wird im Klartext gebraucht. Das
	 * schützt gegen zufällige Einsicht in die Datenbank und gegen Datenbank-
	 * Backups, nicht gegen jemanden mit Dateizugriff auf wp-config.php.
	 *
	 * @param string $plain  Klartext.
	 * @param string $scheme Name, aus dem der Schlüssel abgeleitet wird. Nur die
	 *                       Übernahme alter Installationen setzt hier etwas
	 *                       anderes als den Standard ein.
	 * @return string
	 */
	public static function encrypt( $plain, $scheme = 'riict_servicedesk_crypt' ) {
		$plain = (string) $plain;

		if ( '' === $plain ) {
			return '';
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'plain:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}

		$key = hash( 'sha256', wp_salt( $scheme ), true );
		$iv  = random_bytes( 16 );

		$cipher = openssl_encrypt( $plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $cipher ) {
			return '';
		}

		return 'enc:' . base64_encode( $iv . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/**
	 * Entschlüsselt einen gespeicherten Wert.
	 *
	 * @param string $stored Gespeicherter Wert.
	 * @param string $scheme Name, aus dem der Schlüssel abgeleitet wird.
	 * @return string
	 */
	public static function decrypt( $stored, $scheme = 'riict_servicedesk_crypt' ) {
		$stored = (string) $stored;

		if ( '' === $stored ) {
			return '';
		}

		if ( 0 === strpos( $stored, 'plain:' ) ) {
			return (string) base64_decode( substr( $stored, 6 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}

		if ( 0 !== strpos( $stored, 'enc:' ) ) {
			return $stored; // Altbestand im Klartext.
		}

		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw = base64_decode( substr( $stored, 4 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

		if ( ! $raw || strlen( $raw ) <= 16 ) {
			return '';
		}

		$key    = hash( 'sha256', wp_salt( $scheme ), true );
		$iv     = substr( $raw, 0, 16 );
		$cipher = substr( $raw, 16 );

		$plain = openssl_decrypt( $cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );

		return false === $plain ? '' : $plain;
	}

	/**
	 * Gibt das versteckte Token-Feld für Formulare aus.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	public static function render_token_field( $ticket_id ) {
		$token = self::current_guest_token( $ticket_id );

		if ( ! $token ) {
			return;
		}

		printf(
			'<input type="hidden" name="riict_servicedesk_token" value="%s">',
			esc_attr( $token )
		);
	}
}
