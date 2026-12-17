<?php
/**
 * Problem Management.
 *
 * Ein Problem ist die gemeinsame Ursache hinter mehreren Störungen. Es sammelt
 * sie ein, trägt Ursache und Workaround und wird geschlossen, wenn die Ursache
 * weg ist.
 *
 * Bewusst schlank gehalten: zwei Verknüpfungen statt einer Beziehungstabelle.
 *
 *   Störung  -> Problem   (_riict_servicedesk_problem, ein Metafeld am Vorgang)
 *   Problem  -> Change    (_riict_servicedesk_fixed_by, der behebende Change)
 *
 * Dadurch bleibt die Abfrage „welche Störungen hängen an diesem Problem" eine
 * gewöhnliche Meta-Abfrage, und es entsteht keine eigene Tabelle, die migriert,
 * gesichert und aufgeräumt werden müsste.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Problems {

	/** Das Problem, an dem ein Vorgang hängt. */
	const META_PROBLEM = '_riict_servicedesk_problem';

	/** Der Change, der ein Problem behebt. */
	const META_FIXED_BY = '_riict_servicedesk_fixed_by';

	/** Die festgestellte Ursache. */
	const META_CAUSE = '_riict_servicedesk_root_cause';

	/** Die Behelfslösung, die der Melder sehen darf. */
	const META_WORKAROUND = '_riict_servicedesk_workaround';

	/** Status, in dem ein Workaround veröffentlicht ist. */
	const STATUS_KNOWN_ERROR = 'known-error';

	public function __construct() {
		// Dasselbe Muster wie bei den Changes: die Formulare senden an die
		// eigene Seite zurück, verarbeitet wird vor der Ausgabe.
		add_action( 'template_redirect', array( __CLASS__, 'process' ), 7 );

		// Wird ein Problem gelöst, den Agenten auf die verknüpften Vorgänge
		// hinweisen – automatisch mitschließen tut das Plugin nicht, das bleibt
		// eine ausdrückliche Entscheidung.
		add_action( 'riict_servicedesk_status_changed', array( __CLASS__, 'note_on_resolve' ), 10, 3 );
	}

	/* =========================================================
	   VERKNÜPFUNG
	   ========================================================= */

	/**
	 * Das Problem, an dem ein Vorgang hängt.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return int 0, wenn keines hinterlegt ist.
	 */
	public static function get_problem( $ticket_id ) {
		$problem_id = (int) get_post_meta( absint( $ticket_id ), self::META_PROBLEM, true );

		if ( ! $problem_id || ! riict_servicedesk_is_ticket( $problem_id ) ) {
			return 0;
		}

		return $problem_id;
	}

	/**
	 * Hängt einen Vorgang an ein Problem.
	 *
	 * @param int $ticket_id  Vorgangs-ID.
	 * @param int $problem_id Problem-ID, 0 löst die Verknüpfung.
	 * @return bool|WP_Error
	 */
	public static function link( $ticket_id, $problem_id ) {
		$ticket_id  = absint( $ticket_id );
		$problem_id = absint( $problem_id );

		if ( ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			return new WP_Error( 'riict_servicedesk_no_ticket', __( 'Invalid record.', 'riict-servicedesk' ) );
		}

		if ( 0 === $problem_id ) {
			delete_post_meta( $ticket_id, self::META_PROBLEM );

			return true;
		}

		if ( $problem_id === $ticket_id ) {
			return new WP_Error( 'riict_servicedesk_self', __( 'A record cannot be its own problem.', 'riict-servicedesk' ) );
		}

		if ( RIICT_Servicedesk_Record_Types::PROBLEM !== RIICT_Servicedesk_Record_Types::get_type( $problem_id ) ) {
			return new WP_Error( 'riict_servicedesk_not_a_problem', __( 'The linked record is not a problem.', 'riict-servicedesk' ) );
		}

		// Ein Problem an ein Problem zu hängen würde eine Kette erlauben, die
		// niemand mehr überblickt.
		if ( RIICT_Servicedesk_Record_Types::PROBLEM === RIICT_Servicedesk_Record_Types::get_type( $ticket_id ) ) {
			return new WP_Error( 'riict_servicedesk_chain', __( 'A problem cannot be linked to another problem.', 'riict-servicedesk' ) );
		}

		update_post_meta( $ticket_id, self::META_PROBLEM, $problem_id );

		return true;
	}

	/**
	 * Die Vorgänge, die an einem Problem hängen.
	 *
	 * @param int  $problem_id Problem-ID.
	 * @param bool $open_only  Nur Vorgänge, die noch nicht abgeschlossen sind.
	 * @return int[]
	 */
	public static function linked_tickets( $problem_id, $open_only = false ) {
		$problem_id = absint( $problem_id );

		if ( ! $problem_id ) {
			return array();
		}

		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => self::META_PROBLEM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => (string) $problem_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		if ( ! $open_only ) {
			return $ids;
		}

		$open = array();

		foreach ( $ids as $id ) {
			if ( ! riict_servicedesk_is_locked_status( $id ) && ! in_array( riict_servicedesk_get_status_slug( $id ), array( 'geloest', 'geschlossen', 'erledigt', 'abgeschlossen' ), true ) ) {
				$open[] = $id;
			}
		}

		return $open;
	}

	/**
	 * Probleme, an die sich ein Vorgang hängen lässt.
	 *
	 * @return array<int, string> ID => Beschriftung.
	 */
	public static function open_problems() {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
						'field'    => 'slug',
						'terms'    => RIICT_Servicedesk_Record_Types::PROBLEM,
					),
				),
			)
		);

		$options = array();

		foreach ( $ids as $id ) {
			if ( in_array( riict_servicedesk_get_status_slug( $id ), array( 'geschlossen', 'archiviert' ), true ) ) {
				continue;
			}

			$options[ $id ] = sprintf(
				'%1$s — %2$s',
				RIICT_Servicedesk_Record_Types::reference( $id ),
				get_the_title( $id )
			);
		}

		return $options;
	}

	/* =========================================================
	   FELDER
	   ========================================================= */

	/**
	 * Ursache und Workaround eines Problems.
	 *
	 * @param int $problem_id Problem-ID.
	 * @return array{cause: string, workaround: string, fixed_by: int}
	 */
	public static function get_details( $problem_id ) {
		$problem_id = absint( $problem_id );

		return array(
			'cause'      => (string) get_post_meta( $problem_id, self::META_CAUSE, true ),
			'workaround' => (string) get_post_meta( $problem_id, self::META_WORKAROUND, true ),
			'fixed_by'   => (int) get_post_meta( $problem_id, self::META_FIXED_BY, true ),
		);
	}

	/**
	 * Der Workaround, der dem Melder einer Störung angezeigt werden darf.
	 *
	 * Sichtbar nur, wenn das Problem im Status "Known Error" steht – sonst wäre
	 * es ein Zwischenstand, den niemand lesen soll.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return string Leer, wenn es keinen gibt.
	 */
	public static function workaround_for( $ticket_id ) {
		$problem_id = self::get_problem( $ticket_id );

		if ( ! $problem_id ) {
			return '';
		}

		if ( self::STATUS_KNOWN_ERROR !== riict_servicedesk_get_status_slug( $problem_id ) ) {
			return '';
		}

		return (string) get_post_meta( $problem_id, self::META_WORKAROUND, true );
	}

	/**
	 * Changes, die sich als behebend eintragen lassen.
	 *
	 * @return array<int, string> ID => Beschriftung.
	 */
	public static function open_changes() {
		if ( ! RIICT_Servicedesk_Record_Types::is_enabled( RIICT_Servicedesk_Record_Types::CHANGE ) ) {
			return array();
		}

		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
						'field'    => 'slug',
						'terms'    => RIICT_Servicedesk_Record_Types::CHANGE,
					),
				),
			)
		);

		$options = array();

		foreach ( $ids as $id ) {
			$options[ $id ] = sprintf(
				'%1$s — %2$s',
				RIICT_Servicedesk_Record_Types::reference( $id ),
				get_the_title( $id )
			);
		}

		return $options;
	}

	/**
	 * Gibt den Problem-Block aus.
	 *
	 * @param int  $ticket_id Vorgangs-ID.
	 * @param bool $editable  Darf der Betrachter etwas ändern?
	 */
	public static function render_panel( $ticket_id, $editable = false ) {
		$ticket_id  = absint( $ticket_id );
		$is_problem = RIICT_Servicedesk_Record_Types::PROBLEM === RIICT_Servicedesk_Record_Types::get_type( $ticket_id );
		$editable   = $editable && riict_servicedesk_is_agent();

		// An einem fremden Vorgang ohne Verknüpfung und ohne Bearbeitungsrecht
		// gibt es nichts zu zeigen.
		if ( ! $is_problem && ! $editable && ! self::get_problem( $ticket_id ) ) {
			return;
		}

		include RIICT_SERVICEDESK_DIR . 'templates/problem-panel.php';
	}

	/* =========================================================
	   AKTIONEN
	   ========================================================= */

	/**
	 * Nimmt die Formulare des Problem-Blocks entgegen.
	 */
	public static function process() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Der Nonce wird in guard() geprüft, sobald die Aktion bekannt ist.
		$action = isset( $_POST['riict_servicedesk_problem_action'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_problem_action'] ) ) : '';

		if ( '' === $action ) {
			return;
		}

		if ( 'link' === $action ) {
			self::handle_link();
		} elseif ( 'save' === $action ) {
			self::handle_save();
		} elseif ( 'resolve_all' === $action ) {
			self::handle_resolve_all();
		}
	}

	/**
	 * Verknüpfung setzen oder lösen.
	 */
	private static function handle_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- in guard() direkt danach geprueft.
		$ticket_id = isset( $_POST['riict_servicedesk_ticket_id'] ) ? absint( $_POST['riict_servicedesk_ticket_id'] ) : 0;

		self::guard( $ticket_id, 'riict_servicedesk_problem_link_' . $ticket_id );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- in guard() direkt davor geprueft.
		$problem_id = isset( $_POST['riict_servicedesk_problem'] ) ? absint( $_POST['riict_servicedesk_problem'] ) : 0;
		$result     = self::link( $ticket_id, $problem_id );

		if ( is_wp_error( $result ) ) {
			self::redirect( $ticket_id, 'error', $result->get_error_code() );
		}

		if ( $problem_id ) {
			RIICT_Servicedesk_Comments::add_entry(
				$ticket_id,
				sprintf(
					/* translators: %s: the problem's reference, e.g. PRB-42 */
					__( 'Linked to problem %s.', 'riict-servicedesk' ),
					RIICT_Servicedesk_Record_Types::reference( $problem_id )
				)
			);
		} else {
			RIICT_Servicedesk_Comments::add_entry( $ticket_id, __( 'Link to the problem removed.', 'riict-servicedesk' ) );
		}

		self::redirect( $ticket_id, 'updated', 'problem_linked' );
	}

	/**
	 * Ursache, Workaround und behebenden Change speichern.
	 */
	private static function handle_save() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- in guard() direkt danach geprueft.
		$problem_id = isset( $_POST['riict_servicedesk_ticket_id'] ) ? absint( $_POST['riict_servicedesk_ticket_id'] ) : 0;

		self::guard( $problem_id, 'riict_servicedesk_problem_save_' . $problem_id );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- in guard() geprüft.
		$cause      = isset( $_POST['riict_servicedesk_root_cause'] ) ? sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_root_cause'] ) ) : '';
		$workaround = isset( $_POST['riict_servicedesk_workaround'] ) ? sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_workaround'] ) ) : '';
		$fixed_by   = isset( $_POST['riict_servicedesk_fixed_by'] ) ? absint( $_POST['riict_servicedesk_fixed_by'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_post_meta( $problem_id, self::META_CAUSE, $cause );
		update_post_meta( $problem_id, self::META_WORKAROUND, $workaround );

		if ( $fixed_by && RIICT_Servicedesk_Record_Types::CHANGE === RIICT_Servicedesk_Record_Types::get_type( $fixed_by ) ) {
			update_post_meta( $problem_id, self::META_FIXED_BY, $fixed_by );
		} else {
			delete_post_meta( $problem_id, self::META_FIXED_BY );
		}

		RIICT_Servicedesk_Comments::add_entry( $problem_id, __( 'Problem details saved.', 'riict-servicedesk' ) );

		self::redirect( $problem_id, 'updated', 'problem_saved' );
	}

	/**
	 * Alle offenen verknüpften Vorgänge lösen.
	 *
	 * Der eingegebene Text geht als Antwort an jeden Melder – ohne eine
	 * Erklärung ist ein stillschweigend geschlossener Vorgang nur ärgerlich.
	 */
	private static function handle_resolve_all() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- in guard() direkt danach geprueft.
		$problem_id = isset( $_POST['riict_servicedesk_ticket_id'] ) ? absint( $_POST['riict_servicedesk_ticket_id'] ) : 0;

		self::guard( $problem_id, 'riict_servicedesk_problem_resolve_' . $problem_id );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- in guard() geprüft.
		$message = isset( $_POST['riict_servicedesk_reply_content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_reply_content'] ) ) : '';

		if ( '' === trim( $message ) ) {
			self::redirect( $problem_id, 'error', 'empty' );
		}

		$tickets = self::linked_tickets( $problem_id, true );
		$done    = 0;

		foreach ( $tickets as $ticket_id ) {
			$type   = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );
			$target = RIICT_Servicedesk_Record_Types::REQUEST === $type ? 'erledigt' : 'geloest';

			// Nur, was der Workflow auch zulässt.
			if ( ! RIICT_Servicedesk_Workflow::is_transition_allowed( riict_servicedesk_get_status_slug( $ticket_id ), $target, $type ) ) {
				continue;
			}

			RIICT_Servicedesk_Comments::add_reply( $ticket_id, $message, false );

			$changed = RIICT_Servicedesk_Workflow::change_status( $ticket_id, $target );

			if ( ! is_wp_error( $changed ) ) {
				++$done;
			}
		}

		RIICT_Servicedesk_Comments::add_entry(
			$problem_id,
			sprintf(
				/* translators: %d: number of records */
				_n( '%d linked record resolved.', '%d linked records resolved.', $done, 'riict-servicedesk' ),
				$done
			)
		);

		self::redirect( $problem_id, 'updated', 'problem_resolved_' . $done );
	}

	/**
	 * Hinweis im Verlauf, wenn ein Problem gelöst wird und noch Vorgänge offen sind.
	 *
	 * @param int    $ticket_id  Vorgangs-ID.
	 * @param string $new_status Neuer Status.
	 * @param string $old_status Alter Status.
	 */
	public static function note_on_resolve( $ticket_id, $new_status, $old_status = '' ) {
		if ( 'geloest' !== $new_status ) {
			return;
		}

		if ( RIICT_Servicedesk_Record_Types::PROBLEM !== RIICT_Servicedesk_Record_Types::get_type( $ticket_id ) ) {
			return;
		}

		$open = count( self::linked_tickets( $ticket_id, true ) );

		if ( ! $open ) {
			return;
		}

		RIICT_Servicedesk_Comments::add_entry(
			$ticket_id,
			sprintf(
				/* translators: %d: number of records still open */
				_n(
					'The problem is resolved, %d linked record is still open.',
					'The problem is resolved, %d linked records are still open.',
					$open,
					'riict-servicedesk'
				),
				$open
			)
		);
	}

	/* =========================================================
	   HILFEN
	   ========================================================= */

	/**
	 * Nonce und Berechtigung prüfen, sonst abbrechen.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $action    Nonce-Aktion.
	 */
	private static function guard( $ticket_id, $action ) {
		if ( ! $ticket_id || ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			wp_die( esc_html__( 'Invalid record.', 'riict-servicedesk' ), '', array( 'response' => 400 ) );
		}

		$nonce = isset( $_POST['riict_servicedesk_problem_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_problem_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die( esc_html__( 'The security check failed. Please reload the page.', 'riict-servicedesk' ), '', array( 'response' => 403 ) );
		}

		if ( ! riict_servicedesk_can_edit_ticket( $ticket_id ) || ! riict_servicedesk_is_agent() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'riict-servicedesk' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Zurück zum Vorgang.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $key       "updated" oder "error".
	 * @param string $value     Kennung der Meldung.
	 */
	private static function redirect( $ticket_id, $key, $value ) {
		wp_safe_redirect(
			add_query_arg(
				'riict_servicedesk_' . $key,
				$value,
				riict_servicedesk_ticket_url( $ticket_id )
			)
		);
		exit;
	}
}
