<?php
/**
 * Change Management.
 *
 * Ergänzt Changes um Änderungstyp, Risiko- und Auswirkungsbewertung, ein
 * geplantes Zeitfenster sowie Umsetzungs-, Test- und Rollback-Plan.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Changes {

	const META_KIND     = '_riict_servicedesk_change_kind';
	const META_RISK     = '_riict_servicedesk_change_risk';
	const META_IMPACT   = '_riict_servicedesk_change_impact';
	const META_START    = '_riict_servicedesk_change_start';
	const META_END      = '_riict_servicedesk_change_end';
	const META_DOWNTIME = '_riict_servicedesk_change_downtime';
	const META_SYSTEMS  = '_riict_servicedesk_change_systems';
	const META_PLAN     = '_riict_servicedesk_change_plan';
	const META_TEST     = '_riict_servicedesk_change_test';
	const META_ROLLBACK = '_riict_servicedesk_change_rollback';
	const META_OUTCOME  = '_riict_servicedesk_change_outcome';

	public function __construct() {
		add_shortcode( 'riict_servicedesk_change_form', array( $this, 'render_form' ) );
		add_action( 'template_redirect', array( $this, 'process' ), 7 );

		// Standard-Changes gelten als vorab genehmigt.
		add_filter( 'riict_servicedesk_approval_required', array( __CLASS__, 'filter_approval_required' ), 10, 3 );

		// Vor der Umsetzung muss ein Zeitfenster stehen.
		add_filter( 'riict_servicedesk_pre_change_status', array( __CLASS__, 'guard_window' ), 20, 5 );
	}

	/* =========================================================
	   WERTELISTEN
	   ========================================================= */

	/**
	 * Änderungsarten.
	 *
	 * @return array<string, string>
	 */
	public static function kinds() {
		return array(
			'standard'  => __( 'Standard (pre-approved)', 'riict-servicedesk' ),
			'normal'    => __( 'Normal (needs approval)', 'riict-servicedesk' ),
			'emergency' => __( 'Emergency', 'riict-servicedesk' ),
		);
	}

	/**
	 * Stufen für Risiko und Auswirkung.
	 *
	 * @return array<string, string>
	 */
	public static function levels() {
		return array(
			'niedrig' => __( 'Low', 'riict-servicedesk' ),
			'mittel'  => __( 'Medium', 'riict-servicedesk' ),
			'hoch'    => __( 'High', 'riict-servicedesk' ),
		);
	}

	/**
	 * Gewichtung für die Risikomatrix.
	 *
	 * @return array<string, int>
	 */
	private static function weights() {
		return array(
			'niedrig' => 1,
			'mittel'  => 2,
			'hoch'    => 3,
		);
	}

	/**
	 * Ermittelt die Gesamtbewertung aus Risiko und Auswirkung.
	 *
	 * @param string $risk   Risiko.
	 * @param string $impact Auswirkung.
	 * @return array{level:string,label:string,score:int}
	 */
	public static function matrix( $risk, $impact ) {
		$weights = self::weights();

		$score = ( isset( $weights[ $risk ] ) ? $weights[ $risk ] : 1 )
			* ( isset( $weights[ $impact ] ) ? $weights[ $impact ] : 1 );

		if ( $score >= 6 ) {
			return array(
				'level' => 'hoch',
				'label' => __( 'High', 'riict-servicedesk' ),
				'score' => $score,
			);
		}

		if ( $score >= 3 ) {
			return array(
				'level' => 'mittel',
				'label' => __( 'Medium', 'riict-servicedesk' ),
				'score' => $score,
			);
		}

		return array(
			'level' => 'niedrig',
			'label' => __( 'Low', 'riict-servicedesk' ),
			'score' => $score,
		);
	}

	/* =========================================================
	   DATEN
	   ========================================================= */

	/**
	 * Alle Change-Daten eines Vorgangs.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return array
	 */
	public static function get_data( $ticket_id ) {
		$ticket_id = absint( $ticket_id );

		$risk   = (string) get_post_meta( $ticket_id, self::META_RISK, true );
		$impact = (string) get_post_meta( $ticket_id, self::META_IMPACT, true );

		return array(
			'kind'     => (string) get_post_meta( $ticket_id, self::META_KIND, true ),
			'risk'     => $risk ? $risk : 'niedrig',
			'impact'   => $impact ? $impact : 'niedrig',
			'matrix'   => self::matrix( $risk, $impact ),
			'start'    => (string) get_post_meta( $ticket_id, self::META_START, true ),
			'end'      => (string) get_post_meta( $ticket_id, self::META_END, true ),
			'downtime' => (string) get_post_meta( $ticket_id, self::META_DOWNTIME, true ),
			'systems'  => (string) get_post_meta( $ticket_id, self::META_SYSTEMS, true ),
			'plan'     => (string) get_post_meta( $ticket_id, self::META_PLAN, true ),
			'test'     => (string) get_post_meta( $ticket_id, self::META_TEST, true ),
			'rollback' => (string) get_post_meta( $ticket_id, self::META_ROLLBACK, true ),
			'outcome'  => (string) get_post_meta( $ticket_id, self::META_OUTCOME, true ),
		);
	}

	/**
	 * Änderungsart eines Changes.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return string
	 */
	public static function get_kind( $ticket_id ) {
		$kind = (string) get_post_meta( absint( $ticket_id ), self::META_KIND, true );

		return array_key_exists( $kind, self::kinds() ) ? $kind : 'normal';
	}

	/**
	 * Speichert die Change-Felder aus einem Formular.
	 *
	 * @param int   $ticket_id Vorgangs-ID.
	 * @param array $input     Rohdaten.
	 * @return true|WP_Error
	 */
	public static function save_fields( $ticket_id, $input ) {
		$ticket_id = absint( $ticket_id );
		$kinds     = self::kinds();
		$levels    = self::levels();

		$kind = isset( $input['riict_servicedesk_change_kind'] ) ? sanitize_key( wp_unslash( $input['riict_servicedesk_change_kind'] ) ) : 'normal';
		$kind = array_key_exists( $kind, $kinds ) ? $kind : 'normal';

		$risk = isset( $input['riict_servicedesk_change_risk'] ) ? sanitize_key( wp_unslash( $input['riict_servicedesk_change_risk'] ) ) : 'niedrig';
		$risk = array_key_exists( $risk, $levels ) ? $risk : 'niedrig';

		$impact = isset( $input['riict_servicedesk_change_impact'] ) ? sanitize_key( wp_unslash( $input['riict_servicedesk_change_impact'] ) ) : 'niedrig';
		$impact = array_key_exists( $impact, $levels ) ? $impact : 'niedrig';

		$start = isset( $input['riict_servicedesk_change_start'] ) ? self::sanitize_datetime( wp_unslash( $input['riict_servicedesk_change_start'] ) ) : '';
		$end   = isset( $input['riict_servicedesk_change_end'] ) ? self::sanitize_datetime( wp_unslash( $input['riict_servicedesk_change_end'] ) ) : '';

		if ( $start && $end && strtotime( $end ) <= strtotime( $start ) ) {
			return new WP_Error( 'riict_servicedesk_bad_window', __( 'The end of the window must be after its start.', 'riict-servicedesk' ) );
		}

		update_post_meta( $ticket_id, self::META_KIND, $kind );
		update_post_meta( $ticket_id, self::META_RISK, $risk );
		update_post_meta( $ticket_id, self::META_IMPACT, $impact );
		update_post_meta( $ticket_id, self::META_START, $start );
		update_post_meta( $ticket_id, self::META_END, $end );
		update_post_meta( $ticket_id, self::META_DOWNTIME, isset( $input['riict_servicedesk_change_downtime'] ) ? sanitize_text_field( wp_unslash( $input['riict_servicedesk_change_downtime'] ) ) : '' );
		update_post_meta( $ticket_id, self::META_SYSTEMS, isset( $input['riict_servicedesk_change_systems'] ) ? sanitize_text_field( wp_unslash( $input['riict_servicedesk_change_systems'] ) ) : '' );
		update_post_meta( $ticket_id, self::META_PLAN, isset( $input['riict_servicedesk_change_plan'] ) ? sanitize_textarea_field( wp_unslash( $input['riict_servicedesk_change_plan'] ) ) : '' );
		update_post_meta( $ticket_id, self::META_TEST, isset( $input['riict_servicedesk_change_test'] ) ? sanitize_textarea_field( wp_unslash( $input['riict_servicedesk_change_test'] ) ) : '' );
		update_post_meta( $ticket_id, self::META_ROLLBACK, isset( $input['riict_servicedesk_change_rollback'] ) ? sanitize_textarea_field( wp_unslash( $input['riict_servicedesk_change_rollback'] ) ) : '' );

		return true;
	}

	/**
	 * Prüft einen Zeitstempel im Format Y-m-d\TH:i (datetime-local).
	 *
	 * @param string $value Eingabe.
	 * @return string Y-m-d H:i:s oder leerer String.
	 */
	public static function sanitize_datetime( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );

		if ( '' === $value ) {
			return '';
		}

		$value = str_replace( 'T', ' ', $value );

		foreach ( array( 'Y-m-d H:i:s', 'Y-m-d H:i' ) as $format ) {
			$date = DateTime::createFromFormat( $format, $value );

			if ( $date && $date->format( $format ) === $value ) {
				return $date->format( 'Y-m-d H:i:s' );
			}
		}

		return '';
	}

	/**
	 * Wert für ein datetime-local-Feld.
	 *
	 * @param string $value Gespeicherter Wert.
	 * @return string
	 */
	public static function to_input( $value ) {
		$time = $value ? strtotime( (string) $value ) : 0;

		return $time ? gmdate( 'Y-m-d\TH:i', $time ) : '';
	}

	/* =========================================================
	   REGELN
	   ========================================================= */

	/**
	 * Standard-Changes sind vorab genehmigt.
	 *
	 * @param bool   $required  Bisheriges Ergebnis.
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $type      Vorgangstyp.
	 * @return bool
	 */
	public static function filter_approval_required( $required, $ticket_id, $type ) {
		if ( RIICT_Servicedesk_Record_Types::CHANGE !== $type ) {
			return $required;
		}

		return 'standard' !== self::get_kind( $ticket_id );
	}

	/**
	 * Ohne geplantes Zeitfenster keine Umsetzung.
	 *
	 * @param true|WP_Error $allowed    Bisheriges Ergebnis.
	 * @param int           $ticket_id  Vorgangs-ID.
	 * @param string        $new_status Zielstatus.
	 * @param string        $current    Aktueller Status.
	 * @param string        $type       Vorgangstyp.
	 * @return true|WP_Error
	 */
	public static function guard_window( $allowed, $ticket_id, $new_status, $current, $type ) {
		if ( is_wp_error( $allowed ) || RIICT_Servicedesk_Record_Types::CHANGE !== $type ) {
			return $allowed;
		}

		if ( ! in_array( $new_status, array( 'geplant', 'in-umsetzung' ), true ) ) {
			return $allowed;
		}

		$data = self::get_data( $ticket_id );

		if ( ! $data['start'] || ! $data['end'] ) {
			return new WP_Error(
				'riict_servicedesk_no_window',
				__( 'Please enter a planned window first.', 'riict-servicedesk' )
			);
		}

		return $allowed;
	}

	/* =========================================================
	   FORMULAR
	   ========================================================= */

	/**
	 * Verarbeitet das Change-Formular.
	 */
	public function process() {
		if ( empty( $_POST['riict_servicedesk_change_submit'] ) ) {
			return;
		}

		$nonce = isset( $_POST['riict_servicedesk_change_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_change_nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'riict_servicedesk_change_new' ) ) {
			self::redirect_back( 'nonce' );
		}

		if ( '1' !== (string) riict_servicedesk_get_option( 'changes_enabled' ) || ! current_user_can( 'riict_servicedesk_create_changes' ) ) {
			self::redirect_back( 'denied' );
		}

		$spam = RIICT_Servicedesk_Security::check_honeypot();

		if ( is_wp_error( $spam ) ) {
			self::store_error( $spam->get_error_message() );
			self::redirect_back( 'spam' );
		}

		$title = isset( $_POST['riict_servicedesk_change_title'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_change_title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Wird beim Speichern durch riict_servicedesk_sanitize_content() bereinigt.
		$body  = isset( $_POST['riict_servicedesk_change_description'] ) ? wp_unslash( $_POST['riict_servicedesk_change_description'] ) : '';

		if ( '' === trim( $title ) ) {
			self::store_error( __( 'Please enter a title.', 'riict-servicedesk' ) );
			self::redirect_back( 'title' );
		}

		$ticket_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => riict_servicedesk_sanitize_content( $body ),
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => get_current_user_id(),
				// Keine WordPress-Kommentare auf Vorgängen; die Unterhaltung
				// läuft über die Antworten des Plugins.
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_name'    => sanitize_title( $title . '-' . wp_generate_password( 6, false, false ) ),
			),
			true
		);

		if ( is_wp_error( $ticket_id ) ) {
			self::store_error( $ticket_id->get_error_message() );
			self::redirect_back( 'save' );
		}

		$ticket_id = (int) $ticket_id;

		update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, '1' );
		update_post_meta( $ticket_id, '_riict_servicedesk_source', 'change_form' );

		RIICT_Servicedesk_Record_Types::set_type( $ticket_id, RIICT_Servicedesk_Record_Types::CHANGE );
		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, 'entwurf', 'riict_servicedesk_status' );

		$priority = isset( $_POST['riict_servicedesk_change_priority'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_change_priority'] ) ) : '';

		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority, 'riict_servicedesk_priority' ) ) {
			$priority = (string) riict_servicedesk_get_option( 'default_priority' );
		}

		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $priority, 'riict_servicedesk_priority' );

		$category = isset( $_POST['riict_servicedesk_change_category'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_change_category'] ) ) : '';

		if ( $category && RIICT_Servicedesk_Taxonomies::term_slug_exists( $category, 'riict_servicedesk_category' ) ) {
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $category, 'riict_servicedesk_category' );
		}

		$saved = self::save_fields( $ticket_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( is_wp_error( $saved ) ) {
			self::store_error( $saved->get_error_message() );
		}

		if ( RIICT_Servicedesk_Attachments::enabled() && ! empty( $_FILES['riict_servicedesk_attachments'] ) ) {
			RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_attachments', $ticket_id, 0, true );
		}

		do_action( 'riict_servicedesk_ticket_created', $ticket_id );

		wp_safe_redirect( add_query_arg( 'riict_servicedesk_updated', 'created', (string) get_permalink( $ticket_id ) ) );
		exit;
	}

	/**
	 * [riict_servicedesk_change_form]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_form( $atts ) {
		if ( '1' !== (string) riict_servicedesk_get_option( 'changes_enabled' ) ) {
			return '';
		}

		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in.', 'riict-servicedesk' ) . '</p>';
		}

		if ( ! current_user_can( 'riict_servicedesk_create_changes' ) ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'You are not allowed to create changes.', 'riict-servicedesk' ) . '</p>';
		}

		$categories = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' );
		$priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
		$message    = self::pull_error();

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/change-form.php';

		return ob_get_clean();
	}

	/**
	 * Gibt die Change-Felder in der Vorgangsansicht aus.
	 *
	 * @param int  $ticket_id Vorgangs-ID.
	 * @param bool $editable  Bearbeitungsformular anzeigen?
	 */
	public static function render_panel( $ticket_id, $editable = false ) {
		$data     = self::get_data( $ticket_id );
		$kinds    = self::kinds();
		$levels   = self::levels();
		$conflict = RIICT_Servicedesk_Calendar::find_conflicts( $ticket_id );

		include RIICT_SERVICEDESK_DIR . 'templates/change-panel.php';
	}

	/* =========================================================
	   HILFSFUNKTIONEN
	   ========================================================= */

	private static function redirect_back( $error ) {
		$url = wp_get_referer();
		$url = $url ? $url : home_url( '/' );
		$url = remove_query_arg( array( 'riict_servicedesk_error', 'riict_servicedesk_updated' ), $url );

		wp_safe_redirect( add_query_arg( 'riict_servicedesk_error', $error, $url ) );
		exit;
	}

	private static function store_error( $message ) {
		set_transient( 'riict_servicedesk_change_err_' . get_current_user_id(), wp_strip_all_tags( $message ), MINUTE_IN_SECONDS );
	}

	/**
	 * Holt und löscht die gemerkte Fehlermeldung.
	 *
	 * @return string
	 */
	public static function pull_error() {
		$key     = 'riict_servicedesk_change_err_' . get_current_user_id();
		$message = get_transient( $key );

		if ( $message ) {
			delete_transient( $key );
		}

		return is_string( $message ) ? $message : '';
	}
}
