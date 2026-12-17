<?php
/**
 * Hilfsfunktionen zum Zerlegen eingehender E-Mails.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Mail_Parser {

	/**
	 * Dekodiert MIME-kodierte Headerfelder.
	 *
	 * @param string $value Rohwert.
	 * @return string
	 */
	public static function decode( $value ) {
		$value = (string) $value;

		if ( ! function_exists( 'imap_mime_header_decode' ) ) {
			return $value;
		}

		$out   = '';
		$parts = imap_mime_header_decode( $value );

		foreach ( (array) $parts as $part ) {
			$charset = ( 'default' === $part->charset ) ? 'UTF-8' : $part->charset;
			$text    = $part->text;

			if ( 'UTF-8' !== strtoupper( $charset ) && function_exists( 'mb_convert_encoding' ) ) {
				$text = @mb_convert_encoding( $text, 'UTF-8', $charset ); // phpcs:ignore
			}

			$out .= $text;
		}

		return $out;
	}

	/**
	 * Erste Absenderadresse aus den Headern.
	 *
	 * @param object $header Geparster Header.
	 * @return array{email:string,name:string}
	 */
	public static function first_address( $header ) {
		$result = array(
			'email' => '',
			'name'  => '',
		);

		if ( empty( $header->from ) || ! is_array( $header->from ) ) {
			return $result;
		}

		$from = $header->from[0];

		if ( empty( $from->mailbox ) || empty( $from->host ) ) {
			return $result;
		}

		$email = $from->mailbox . '@' . $from->host;

		if ( ! is_email( $email ) ) {
			return $result;
		}

		$result['email'] = strtolower( $email );
		$result['name']  = isset( $from->personal ) ? sanitize_text_field( self::decode( $from->personal ) ) : '';

		return $result;
	}

	/**
	 * Erkennt Autoresponder, Newsletter und Systemmails.
	 *
	 * @param string $raw_header Roher Header.
	 * @return bool
	 */
	public static function is_automated( $raw_header ) {
		$header = strtolower( (string) $raw_header );

		$markers = array(
			'auto-submitted: auto-replied',
			'auto-submitted: auto-generated',
			'x-autoreply:',
			'x-autorespond:',
			'precedence: bulk',
			'precedence: junk',
			'precedence: list',
			'list-unsubscribe:',
			'x-failed-recipients:',
		);

		foreach ( $markers as $marker ) {
			if ( false !== strpos( $header, $marker ) ) {
				return true;
			}
		}

		// Bounces von typischen Null-Absendern.
		if ( preg_match( '/^from:.*(mailer-daemon|postmaster|no-?reply)@/mi', $header ) ) {
			return true;
		}

		/**
		 * Eigene Erkennung ergänzen.
		 *
		 * @param bool   $is_automated Bisheriges Ergebnis.
		 * @param string $raw_header   Roher Header.
		 */
		return (bool) apply_filters( 'riict_servicedesk_mail_is_automated', false, $raw_header );
	}

	/**
	 * Message-IDs aus In-Reply-To und References.
	 *
	 * @param string $raw_header Roher Header.
	 * @return string[]
	 */
	public static function reference_ids( $raw_header ) {
		$ids = array();

		if ( preg_match_all( '/<[^>\s]+@[^>\s]+>/', (string) $raw_header, $matches ) ) {
			$ids = $matches[0];
		}

		// Neueste zuerst – die direkte Antwort ist meist die letzte Referenz.
		return array_values( array_unique( array_reverse( $ids ) ) );
	}

	/**
	 * Entfernt Re:/AW:/Fwd:-Präfixe aus dem Betreff.
	 *
	 * @param string $subject Betreff.
	 * @return string
	 */
	public static function strip_reply_prefix( $subject ) {
		$subject = (string) $subject;

		do {
			$before  = $subject;
			$subject = preg_replace( '/^\s*(re|aw|antw|fwd|fw|wg)\s*(\[\d+\])?\s*:\s*/i', '', $subject );
		} while ( $subject !== $before );

		// Referenz aus dem Titel nehmen, sie steht ohnehin am Ticket.
		$subject = preg_replace( '/\[#[A-Z0-9]+-\d+\]/i', '', $subject );

		$subject = trim( $subject );

		return $subject ? $subject : __( '(No subject)', 'riict-servicedesk' );
	}

	/* =========================================================
	   TEXTKÖRPER
	   ========================================================= */

	/**
	 * Holt Text und Anhänge aus einer Nachricht.
	 *
	 * @param resource $connection Verbindung.
	 * @param int      $uid        UID.
	 * @param object   $structure  Struktur.
	 * @return array{text:string,attachments:array}
	 */
	public static function extract_body( $connection, $uid, $structure ) {
		$result = array(
			'text'        => '',
			'attachments' => array(),
		);

		if ( ! $structure ) {
			return $result;
		}

		$plain = '';
		$html  = '';

		if ( empty( $structure->parts ) ) {
			$body = imap_body( $connection, $uid, FT_UID );
			$body = self::decode_part( $body, isset( $structure->encoding ) ? $structure->encoding : 0 );
			$body = self::to_utf8( $body, $structure );

			if ( isset( $structure->subtype ) && 'HTML' === strtoupper( $structure->subtype ) ) {
				$html = $body;
			} else {
				$plain = $body;
			}
		} else {
			self::walk_parts( $connection, $uid, $structure->parts, '', $plain, $html, $result['attachments'] );
		}

		$text = $plain ? $plain : self::html_to_text( $html );

		$result['text'] = self::normalize( $text );

		return $result;
	}

	/**
	 * Läuft rekursiv durch die MIME-Teile.
	 *
	 * @param resource $connection  Verbindung.
	 * @param int      $uid         UID.
	 * @param array    $parts       Teile.
	 * @param string   $prefix      Abschnittsnummer-Präfix.
	 * @param string   $plain       Referenz auf Plaintext.
	 * @param string   $html        Referenz auf HTML.
	 * @param array    $attachments Referenz auf Anhänge.
	 */
	private static function walk_parts( $connection, $uid, $parts, $prefix, &$plain, &$html, &$attachments ) {
		foreach ( $parts as $index => $part ) {
			$section = $prefix ? $prefix . '.' . ( $index + 1 ) : (string) ( $index + 1 );

			$filename = self::part_filename( $part );

			if ( $filename ) {
				$data = imap_fetchbody( $connection, $uid, $section, FT_UID );
				$data = self::decode_part( $data, isset( $part->encoding ) ? $part->encoding : 0 );

				$attachments[] = array(
					'name' => $filename,
					'data' => $data,
				);
			} elseif ( isset( $part->type ) && 0 === (int) $part->type ) {
				$data = imap_fetchbody( $connection, $uid, $section, FT_UID );
				$data = self::decode_part( $data, isset( $part->encoding ) ? $part->encoding : 0 );
				$data = self::to_utf8( $data, $part );

				$subtype = isset( $part->subtype ) ? strtoupper( $part->subtype ) : 'PLAIN';

				if ( 'HTML' === $subtype ) {
					$html .= $data;
				} else {
					$plain .= $data;
				}
			}

			if ( ! empty( $part->parts ) ) {
				self::walk_parts( $connection, $uid, $part->parts, $section, $plain, $html, $attachments );
			}
		}
	}

	/**
	 * Dateiname eines Anhangs, falls vorhanden.
	 *
	 * @param object $part MIME-Teil.
	 * @return string
	 */
	private static function part_filename( $part ) {
		$name = '';

		if ( ! empty( $part->dparameters ) ) {
			foreach ( $part->dparameters as $param ) {
				if ( in_array( strtolower( $param->attribute ), array( 'filename', 'filename*' ), true ) ) {
					$name = $param->value;
					break;
				}
			}
		}

		if ( ! $name && ! empty( $part->parameters ) ) {
			foreach ( $part->parameters as $param ) {
				if ( in_array( strtolower( $param->attribute ), array( 'name', 'name*' ), true ) ) {
					$name = $param->value;
					break;
				}
			}
		}

		return $name ? sanitize_file_name( self::decode( $name ) ) : '';
	}

	/**
	 * Dekodiert einen MIME-Teil.
	 *
	 * @param string $data     Daten.
	 * @param int    $encoding Kodierung.
	 * @return string
	 */
	private static function decode_part( $data, $encoding ) {
		switch ( (int) $encoding ) {
			case 3: // base64
				return (string) base64_decode( $data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			case 4: // quoted-printable
				return quoted_printable_decode( $data );
			default:
				return (string) $data;
		}
	}

	/**
	 * Wandelt in UTF-8 um.
	 *
	 * @param string $text Text.
	 * @param object $part MIME-Teil.
	 * @return string
	 */
	private static function to_utf8( $text, $part ) {
		$charset = 'UTF-8';

		if ( ! empty( $part->parameters ) ) {
			foreach ( $part->parameters as $param ) {
				if ( 'charset' === strtolower( $param->attribute ) ) {
					$charset = $param->value;
					break;
				}
			}
		}

		if ( 'UTF-8' === strtoupper( $charset ) || ! function_exists( 'mb_convert_encoding' ) ) {
			return $text;
		}

		$converted = @mb_convert_encoding( $text, 'UTF-8', $charset ); // phpcs:ignore

		return false === $converted ? $text : $converted;
	}

	/**
	 * Macht aus HTML lesbaren Text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function html_to_text( $html ) {
		$html = preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', (string) $html );
		$html = preg_replace( '#<br\s*/?>#i', "\n", $html );
		$html = preg_replace( '#</(p|div|tr|li|h[1-6])>#i', "\n\n", $html );

		return wp_strip_all_tags( html_entity_decode( $html, ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Normalisiert Zeilenumbrüche und Leerraum.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function normalize( $text ) {
		$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}

	/* =========================================================
	   ZITATE
	   ========================================================= */

	/**
	 * Schneidet zitierten Verlauf ab.
	 *
	 * Erkennt die gängigen Trenner von Outlook, Gmail, Thunderbird und
	 * Apple Mail auf Deutsch und Englisch.
	 *
	 * Die Trenner sind von der Sprache des Mailprogramms abhängig, nicht von
	 * der Sprache der Website – sie lassen sich daher nicht übersetzen,
	 * sondern nur ergänzen. Für weitere Sprachen genügt der Filter
	 * riict_servicedesk_quote_patterns:
	 *
	 *     add_filter(
	 *         'riict_servicedesk_quote_patterns',
	 *         function ( $patterns ) {
	 *             // Französisch: "Le 01/01/2026 à 12:00, Max a écrit :"
	 *             $patterns[] = '/^\s*Le\s.{0,120}?a écrit\s*:?\s*$/mi';
	 *             return $patterns;
	 *         }
	 *     );
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function strip_quotes( $text ) {
		$text = (string) $text;

		$patterns = array(
			// "Am 01.01.2026 um 12:00 schrieb Max:" / "On ... wrote:"
			'/^\s*(Am|On)\s.{0,120}?(schrieb|wrote)\s*:?\s*$/mi',
			// Outlook-Trenner
			'/^\s*-{2,}\s*(Urspr[üu]ngliche Nachricht|Original Message)\s*-{2,}\s*$/mi',
			'/^\s*_{5,}\s*$/m',
			// Headerblock in weitergeleiteten Mails
			'/^\s*(Von|From)\s*:\s.+$/mi',
			// Signaturtrenner
			'/^--\s*$/m',
			// Gmail
			'/^\s*<.+@.+>\s*(schrieb|wrote)\s*:\s*$/mi',
		);

		/**
		 * Muster, an denen zitierter Verlauf abgeschnitten wird.
		 *
		 * @param string[] $patterns Reguläre Ausdrücke.
		 * @param string   $text     Der zu kürzende Text.
		 */
		$patterns = apply_filters( 'riict_servicedesk_quote_patterns', $patterns, $text );

		if ( ! is_array( $patterns ) ) {
			return $text;
		}

		$cut = strlen( $text );

		foreach ( $patterns as $pattern ) {
			if ( ! is_string( $pattern ) || '' === $pattern ) {
				continue;
			}

			if ( preg_match( $pattern, $text, $m, PREG_OFFSET_CAPTURE ) ) {
				$cut = min( $cut, (int) $m[0][1] );
			}
		}

		$text = substr( $text, 0, $cut );

		// Reine Zitatzeilen am Ende entfernen.
		$lines = explode( "\n", $text );

		while ( $lines ) {
			$last = trim( end( $lines ) );

			if ( '' === $last || 0 === strpos( $last, '>' ) ) {
				array_pop( $lines );
				continue;
			}

			break;
		}

		return self::normalize( implode( "\n", $lines ) );
	}
}
