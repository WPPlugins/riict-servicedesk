<?php
/**
 * Anleitungen als Shortcodes.
 *
 * Die deutschen Handbücher liegen als Markdown im Plugin-Ordner. Dieser
 * Shortcode liest die Datei bei jedem Aufruf und wandelt sie in HTML um. Damit
 * steht auf einer WordPress-Seite immer der Stand des installierten Plugins —
 * ein Update aktualisiert die Seite, ohne dass Text kopiert werden muss.
 *
 * Es wird bewusst kein Shortcode-Inhalt in der Datenbank gespeichert und kein
 * HTML-Editor benötigt. Der Konverter ist klein und deckt genau das ab, was in
 * den mitgelieferten Dokumenten vorkommt: Überschriften, Tabellen, Listen,
 * Codeblöcke, Zitate und einfache Inline-Auszeichnung.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Doc_Content {

	/**
	 * Bereits gerenderte Dokumente je Request.
	 *
	 * @var array<string, string>
	 */
	private static $html_cache = array();

	public function __construct() {
		add_shortcode( 'riict_servicedesk_docs', array( __CLASS__, 'render' ) );

		foreach ( self::aliases() as $tag => $doc ) {
			add_shortcode( $tag, array( __CLASS__, 'render' ) );
		}
	}

	/**
	 * Kurzschreibweisen für einzelne Handbücher.
	 *
	 * @return array<string, string> Shortcode => Dokumentschlüssel.
	 */
	public static function aliases() {
		return array(
			'riict_servicedesk_quickstart'             => 'quickstart',
			'riict_servicedesk_kurzanleitung'          => 'quickstart',
			'riict_servicedesk_bedienung'              => 'bedienung',
			'riict_servicedesk_konfiguration'          => 'konfiguration',
			'riict_servicedesk_installation'           => 'installation',
			'riict_servicedesk_shortcodes_doc'         => 'shortcodes',
			'riict_servicedesk_uebersetzung'           => 'uebersetzung',
			'riict_servicedesk_wordpress_beschreibung' => 'wordpress',
			'riict_servicedesk_beschreibung'           => 'beschreibung',
			'riict_servicedesk_anwender'               => 'anwender',
			'riict_servicedesk_schnellstart'           => 'anwender',
		);
	}

	/**
	 * Die auslieferbaren Dokumente.
	 *
	 * Nur Dateien aus dieser Liste können gelesen werden; ein Shortcode kann
	 * also keinen beliebigen Pfad aus dem Plugin-Ordner öffnen.
	 *
	 * @return array<string, array{file:string,title:string}>
	 */
	public static function documents() {
		$docs = array(
			'quickstart'     => array(
				'file'  => 'docs/KURZANLEITUNG.de.md',
				'title' => 'RIICT Servicedesk — Kurzanleitung',
			),
			'bedienung'      => array(
				'file'  => 'docs/BEDIENUNG.de.md',
				'title' => 'RIICT Servicedesk — Bedienungsanleitung',
			),
			'konfiguration'  => array(
				'file'  => 'docs/KONFIGURATION.de.md',
				'title' => 'RIICT Servicedesk — Konfigurationshandbuch',
			),
			'installation'   => array(
				'file'  => 'docs/INSTALLATION.de.md',
				'title' => 'RIICT Servicedesk — Installation und Einrichtung',
			),
			'shortcodes'     => array(
				'file'  => 'docs/SHORTCODES.md',
				'title' => 'RIICT Servicedesk — Shortcode-Referenz',
			),
			'uebersetzung'   => array(
				'file'  => 'docs/UEBERSETZUNG.de.md',
				'title' => 'RIICT Servicedesk — Übersetzung',
			),
			'wordpress'      => array(
				'file'  => 'readme.txt',
				'title' => 'RIICT Servicedesk — WordPress.org',
			),
			'beschreibung'   => array(
				'file'  => 'docs/BESCHREIBUNG.de.md',
				'title' => 'RIICT Servicedesk — Beschreibung',
			),
			'anwender'       => array(
				'file'  => 'docs/QUICKSTART-ANWENDER.de.md',
				'title' => 'RIICT Servicedesk — Schnellstart für Anwender',
			),
		);

		/**
		 * Dokumente für den Shortcode ergänzen.
		 *
		 * @param array<string, array{file:string,title:string}> $docs Dokumente.
		 */
		return apply_filters( 'riict_servicedesk_doc_files', $docs );
	}

	/**
	 * Shortcode-Ausgabe.
	 *
	 * @param array       $atts   Attribute.
	 * @param string|null $content Nicht verwendet.
	 * @param string      $tag    Tatsächlich aufgerufener Shortcode.
	 * @return string
	 */
	public static function render( $atts, $content = null, $tag = '' ) {
		$aliases = self::aliases();
		$default = isset( $aliases[ $tag ] ) ? $aliases[ $tag ] : 'quickstart';

		$atts = shortcode_atts(
			array(
				'doc'    => $default,
				'access' => 'all',
				'class'  => '',
			),
			$atts,
			$tag ? $tag : 'riict_servicedesk_docs'
		);

		/* ---------- Optionaler Zugangsschutz ---------- */

		$access = sanitize_key( (string) $atts['access'] );

		if ( 'login' === $access && ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in.', 'riict-servicedesk' ) . '</p>';
		}

		if ( 'agent' === $access && ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Permission denied.', 'riict-servicedesk' ) . '</p>';
		}

		if ( 'manage' === $access && ! current_user_can( 'riict_servicedesk_manage_settings' ) ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Permission denied.', 'riict-servicedesk' ) . '</p>';
		}

		/* ---------- Dokument auswählen ---------- */

		$key  = sanitize_key( (string) $atts['doc'] );
		$docs = self::documents();

		if ( 'all' === $key ) {
			$parts = array();

			foreach ( $docs as $doc_key => $info ) {
				$parts[] = self::html( $doc_key );
			}

			$html = implode( '<hr class="riict-servicedesk-doc-separator" />', $parts );
		} elseif ( isset( $docs[ $key ] ) ) {
			$html = self::html( $key );
		} else {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'The requested documentation was not found.', 'riict-servicedesk' ) . '</p>';
		}

		$classes = array( 'riict-servicedesk-doc' );

		if ( '' !== (string) $atts['class'] ) {
			foreach ( preg_split( '/\s+/', trim( (string) $atts['class'] ) ) as $extra ) {
				if ( '' !== $extra ) {
					$classes[] = sanitize_html_class( $extra );
				}
			}
		}

		return '<div class="' . esc_attr( implode( ' ', array_unique( $classes ) ) ) . '">' . $html . '</div>';
	}

	/**
	 * HTML eines Dokuments – im Request zwischengespeichert.
	 *
	 * @param string $key Dokumentschlüssel.
	 * @return string
	 */
	private static function html( $key ) {
		if ( isset( self::$html_cache[ $key ] ) ) {
			return self::$html_cache[ $key ];
		}

		$docs = self::documents();
		$path = RIICT_SERVICEDESK_DIR . $docs[ $key ]['file'];

		if ( ! is_readable( $path ) ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'The requested documentation was not found.', 'riict-servicedesk' ) . '</p>';
		}

		$markdown = (string) file_get_contents( $path );
		$html     = wp_kses_post( self::markdown_to_html( $markdown ) );

		self::$html_cache[ $key ] = $html;

		return $html;
	}

	/* =========================================================
	   MARKDOWN-KONVERTER
	   ========================================================= */

	/**
	 * Wandelt die mitgelieferte Markdown-Dokumentation in HTML um.
	 *
	 * @param string $markdown Quelltext.
	 * @return string
	 */
	private static function markdown_to_html( $markdown ) {
		$markdown = str_replace( array( "\r\n", "\r" ), "\n", $markdown );
		$lines    = explode( "\n", $markdown );
		$total    = count( $lines );
		$out      = array();
		$paragraph = array();
		$lists     = array();

		$flush_paragraph = function () use ( &$paragraph, &$out ) {
			if ( ! empty( $paragraph ) ) {
				$out[]    = '<p>' . self::inline( implode( ' ', $paragraph ) ) . '</p>';
				$paragraph = array();
			}
		};

		$close_lists = function () use ( &$lists, &$out ) {
			while ( ! empty( $lists ) ) {
				$list = array_pop( $lists );
				$out[] = '</' . $list['tag'] . '>';
			}
		};

		$i = 0;

		while ( $i < $total ) {
			$line = $lines[ $i ];
			$trim = trim( $line );

			/* Fenced code block */
			if ( preg_match( '/^\s*```(.*)$/', $line, $match ) ) {
				$flush_paragraph();
				$close_lists();

				$language = trim( $match[1] );
				$code     = array();
				$i++;

				while ( $i < $total && ! preg_match( '/^\s*```\s*$/', $lines[ $i ] ) ) {
					$code[] = $lines[ $i ];
					$i++;
				}

				$i++; // Abschließende ```-Zeile überspringen.

				$class = '';

				if ( '' !== $language ) {
					$class = ' class="language-' . esc_attr( sanitize_html_class( $language ) ) . '"';
				}

				$out[] = '<pre><code' . $class . '>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
				continue;
			}

			/* Leerzeile */
			if ( '' === $trim ) {
				$flush_paragraph();
				$close_lists();
				$i++;
				continue;
			}

			/* Trennlinie */
			if ( preg_match( '/^\s*(?:-{3,}|\*{3,}|_{3,})\s*$/', $trim ) ) {
				$flush_paragraph();
				$close_lists();
				$out[] = '<hr />';
				$i++;
				continue;
			}

			/* WordPress-Readme: == Kopf == und = Unterkopf = */
			if ( preg_match( '/^==\s+(.+?)\s*==$/', $trim, $match ) ) {
				$flush_paragraph();
				$close_lists();
				$out[] = '<h2>' . self::inline( $match[1] ) . '</h2>';
				$i++;
				continue;
			}

			if ( preg_match( '/^=\s+(.+?)\s*=$/', $trim, $match ) ) {
				$flush_paragraph();
				$close_lists();
				$out[] = '<h3>' . self::inline( $match[1] ) . '</h3>';
				$i++;
				continue;
			}

			/* Markdown-Überschrift */
			if ( preg_match( '/^(#{1,6})\s+(.*)$/', $trim, $match ) ) {
				$flush_paragraph();
				$close_lists();

				$level = strlen( $match[1] );
				$out[] = '<h' . $level . '>' . self::inline( $match[2] ) . '</h' . $level . '>';
				$i++;
				continue;
			}

			/* Tabelle */
			if ( self::is_table_start( $lines, $i ) ) {
				$flush_paragraph();
				$close_lists();
				$i = self::render_table( $lines, $i, $out );
				continue;
			}

			/* Liste */
			if ( preg_match( '/^(\s*)([-*+]|\d+\.)\s+(.*)$/', $line, $match ) ) {
				$flush_paragraph();

				$indent = strlen( str_replace( "\t", '    ', $match[1] ) );
				$tag    = in_array( $match[2], array( '-', '*', '+' ), true ) ? 'ul' : 'ol';

				self::sync_lists( $lists, $out, $indent, $tag );

				$text  = self::inline( $match[3] );
				$out[] = '<li>' . $text . '</li>';
				$i++;

				/* Fortsetzungszeilen eines Listeneintrags einsammeln. */
				while ( $i < $total && self::is_continuation( $lines[ $i ], $indent ) ) {
					self::append_to_last_item( $out, self::inline( trim( $lines[ $i ] ) ) );
					$i++;
				}

				continue;
			}

			/* Zitat */
			if ( preg_match( '/^>\s?/', $trim ) ) {
				$flush_paragraph();
				$close_lists();

				$quoted = array();

				while ( $i < $total && preg_match( '/^>\s?/', trim( $lines[ $i ] ) ) ) {
					$quoted[] = preg_replace( '/^>\s?/', '', trim( $lines[ $i ] ) );
					$i++;
				}

				$out[] = '<blockquote><p>' . self::inline( implode( ' ', $quoted ) ) . '</p></blockquote>';
				continue;
			}

			/* Fließtext */
			$paragraph[] = $trim;
			$i++;
		}

		$flush_paragraph();
		$close_lists();

		return implode( "\n", $out );
	}

	/**
	 * Listingtiefe anpassen.
	 *
	 * @param array  $lists Offene Listen je Ebene.
	 * @param array  $out   Ausgabe.
	 * @param int    $indent Einrückung des neuen Eintrags.
	 * @param string $tag    ul oder ol.
	 */
	private static function sync_lists( &$lists, &$out, $indent, $tag ) {
		while ( ! empty( $lists ) && end( $lists )['indent'] > $indent ) {
			$list = array_pop( $lists );
			$out[] = '</' . $list['tag'] . '>';
		}

		if ( empty( $lists ) ) {
			$lists[] = array(
				'indent' => $indent,
				'tag'    => $tag,
			);
			$out[]   = '<' . $tag . '>';
			return;
		}

		$top = end( $lists );

		if ( $indent > $top['indent'] ) {
			$lists[] = array(
				'indent' => $indent,
				'tag'    => $tag,
			);
			$out[]   = '<' . $tag . '>';
			return;
		}

		if ( $indent === $top['indent'] && $tag !== $top['tag'] ) {
			$list = array_pop( $lists );
			$out[] = '</' . $list['tag'] . '>';

			$lists[] = array(
				'indent' => $indent,
				'tag'    => $tag,
			);
			$out[]   = '<' . $tag . '>';
		}
	}

	/**
	 * Ist die nächste Zeile der Beginn einer Tabelle?
	 *
	 * @param array $lines Alle Zeilen.
	 * @param int   $index Aktuelle Zeile.
	 * @return bool
	 */
	private static function is_table_start( $lines, $index ) {
		if ( ! isset( $lines[ $index + 1 ] ) || false === strpos( $lines[ $index ], '|' ) ) {
			return false;
		}

		return (bool) preg_match( '/^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)+\|?\s*$/', $lines[ $index + 1 ] );
	}

	/**
	 * Tabelle ausgeben und den Index hinter die letzte Zeile setzen.
	 *
	 * @param array $lines Alle Zeilen.
	 * @param int   $index Erste Zeile der Tabelle.
	 * @param array $out   Ausgabe.
	 * @return int
	 */
	private static function render_table( $lines, $index, &$out ) {
		$header = self::split_row( $lines[ $index ] );
		$total  = count( $lines );

		$index += 2; // Kopfzeile und Trennzeile überspringen.
		$rows = array();

		while ( $index < $total && '' !== trim( $lines[ $index ] ) && false !== strpos( $lines[ $index ], '|' ) ) {
			$rows[] = self::split_row( $lines[ $index ] );
			$index++;
		}

		$out[] = '<table><thead><tr>';

		foreach ( $header as $cell ) {
			$out[] = '<th>' . self::inline( $cell ) . '</th>';
		}

		$out[] = '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$out[] = '<tr>';

			foreach ( $row as $cell ) {
				$out[] = '<td>' . self::inline( $cell ) . '</td>';
			}

			$out[] = '</tr>';
		}

		$out[] = '</tbody></table>';

		return $index;
	}

	/**
	 * Tabellenzeile teilen, ohne maskierte Pipes zu zerlegen.
	 *
	 * @param string $line Zeile.
	 * @return string[]
	 */
	private static function split_row( $line ) {
		$line = trim( $line );
		$line = trim( $line, '|' );
		$cells = preg_split( '/(?<!\\\\)\|/', $line );

		foreach ( $cells as $key => $cell ) {
			$cells[ $key ] = trim( str_replace( '\\|', '|', $cell ) );
		}

		return $cells;
	}

	/**
	 * Gehört die Zeile noch zum vorherigen Listeneintrag?
	 *
	 * @param string $line   Zeile.
	 * @param int    $indent Einrückung des Eintrags.
	 * @return bool
	 */
	private static function is_continuation( $line, $indent ) {
		if ( '' === trim( $line ) ) {
			return false;
		}

		if ( strlen( $line ) - strlen( ltrim( $line ) ) <= $indent ) {
			return false;
		}

		if ( preg_match( '/^\s*(?:[-*+]|\d+\.)\s+/', $line ) ) {
			return false;
		}

		if ( preg_match( '/^\s*(?:#{1,6}\s|==|```|>|-{3,}\s*$|\|)/', $line ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Text an den letzten Listeneintrag anhängen.
	 *
	 * @param array  $out  Ausgabe.
	 * @param string $text Text.
	 */
	private static function append_to_last_item( &$out, $text ) {
		for ( $i = count( $out ) - 1; $i >= 0; $i-- ) {
			if ( 0 === strpos( $out[ $i ], '<li>' ) ) {
				$out[ $i ] = substr( $out[ $i ], 0, -4 ) . ' ' . $text . '</li>';
				return;
			}
		}
	}

	/**
	 * Inline-Auszeichnung: Code, Links, Fett und Kursiv.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function inline( $text ) {
		$tokens = array();

		$token = function ( $html ) use ( &$tokens ) {
			$key           = '@@RIICTINLINE' . count( $tokens ) . '@@';
			$tokens[ $key ] = $html;
			return $key;
		};

		/* Code zuerst, damit Sonderzeichen darin nicht weiter verändert werden. */
		$text = preg_replace_callback(
			'/`([^`]+)`/',
			function ( $match ) use ( $token ) {
				return $token( '<code>' . esc_html( $match[1] ) . '</code>' );
			},
			$text
		);

		/* Danach Links – die Beschriftung darf selbst Code-Tokens enthalten. */
		$text = preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			function ( $match ) use ( $token ) {
				return $token( '<a href="' . esc_url( $match[2] ) . '" rel="noopener">' . $match[1] . '</a>' );
			},
			$text
		);

		$text = esc_html( $text );
		$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
		$text = preg_replace( '/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text );

		/* Links zuerst zurücksetzen, dann die Code-Tokens darin. */
		foreach ( $tokens as $key => $html ) {
			if ( 0 === strpos( $html, '<a ' ) ) {
				$text = str_replace( $key, $html, $text );
				unset( $tokens[ $key ] );
			}
		}

		foreach ( $tokens as $key => $html ) {
			$text = str_replace( $key, $html, $text );
		}

		return $text;
	}
}
