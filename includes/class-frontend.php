<?php
/**
 * Frontend: Shortcodes, AJAX & Formularverarbeitung.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Frontend {

	public function __construct() {
		add_shortcode( 'riict_servicedesk_ticket_form', array( $this, 'render_ticket_form' ) );
		add_shortcode( 'riict_servicedesk_ticket_list', array( $this, 'render_ticket_list' ) );
		add_shortcode( 'riict_servicedesk_ticket_single', array( $this, 'render_ticket_single' ) );

		add_action( 'wp_ajax_riict_servicedesk_create_ticket', array( $this, 'ajax_create_ticket' ) );
		add_action( 'wp_ajax_nopriv_riict_servicedesk_create_ticket', array( $this, 'ajax_create_ticket_guest' ) );

		add_filter( 'the_content', array( $this, 'auto_ticket_single' ), 20 );

		add_action( 'template_redirect', array( $this, 'process_frontend_actions' ) );
	}

	/* =========================================================
	   FORMULARVERARBEITUNG
	   ========================================================= */

	/**
	 * Verarbeitet Statuswechsel, Schnellbearbeitung und Antworten.
	 */
	public function process_frontend_actions() {
		// phpcs:disable WordPress.Security.NonceVerification -- Verteiler. Liest nur, welche Aktion gemeint ist; jeder Handler prüft den Nonce selbst, bevor er etwas ändert.
		if ( empty( $_POST ) || ! isset( $_POST['riict_servicedesk_ticket_id'] ) ) {
			return;
		}

		$ticket_id = absint( $_POST['riict_servicedesk_ticket_id'] );

		if ( ! $ticket_id || ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			return;
		}

		if ( isset( $_POST['riict_servicedesk_change_status'] ) ) {
			$this->handle_status_change( $ticket_id );
		} elseif ( isset( $_POST['riict_servicedesk_quick_edit'] ) ) {
			$this->handle_quick_edit( $ticket_id );
		} elseif ( isset( $_POST['riict_servicedesk_add_reply'] ) ) {
			$this->handle_reply( $ticket_id );
		} elseif ( isset( $_POST['riict_servicedesk_delete_attachment'] ) ) {
			$this->handle_delete_attachment( $ticket_id );
		} elseif ( isset( $_POST['riict_servicedesk_add_attachments'] ) ) {
			$this->handle_ticket_attachments( $ticket_id );
		} elseif ( isset( $_POST['riict_servicedesk_change_edit'] ) ) {
			$this->handle_change_edit( $ticket_id );
		}
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Change-Daten aus der Vorgangsansicht speichern.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 */
	private function handle_change_edit( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in der ersten Zeile über $this->verify() geprüft.
		$this->verify( $ticket_id, 'riict_servicedesk_change_edit_nonce', 'riict_servicedesk_change_edit_' . $ticket_id );

		if ( ! riict_servicedesk_is_change( $ticket_id ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'denied' );
		}

		if ( riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $ticket_id ) ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'locked' );
		}

		$saved = RIICT_Servicedesk_Changes::save_fields( $ticket_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( is_wp_error( $saved ) ) {
			$this->store_upload_errors( array( $saved->get_error_message() ) );
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'window' );
		}

		// Das Ergebnis der Umsetzung wird beim Review nachgetragen.
		if ( isset( $_POST['riict_servicedesk_change_outcome'] ) ) {
			update_post_meta(
				$ticket_id,
				RIICT_Servicedesk_Changes::META_OUTCOME,
				sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_change_outcome'] ) )
			);
		}

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', 'change' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Anhänge direkt am Ticket hinzufügen.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	private function handle_ticket_attachments( $ticket_id ) {
		$this->verify( $ticket_id, 'riict_servicedesk_attachment_nonce', 'riict_servicedesk_attachments_' . $ticket_id, false );

		if ( riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $ticket_id ) ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'locked' );
		}

		$upload = RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_attachments', $ticket_id, 0 );

		if ( $upload['errors'] && ! $upload['ids'] ) {
			$this->store_upload_errors( $upload['errors'] );
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'upload' );
		}

		if ( $upload['errors'] ) {
			$this->store_upload_errors( $upload['errors'] );
		}

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', 'attachment' );
	}

	/**
	 * Anhang löschen.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	private function handle_delete_attachment( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird über $this->check_any_nonce() geprüft.
		// Der Button steht sowohl im Schnellbearbeitungs- als auch im
		// Anhangsformular – beide Nonces werden akzeptiert.
		$valid = $this->check_any_nonce(
			array(
				'riict_servicedesk_attachment_nonce' => 'riict_servicedesk_attachments_' . $ticket_id,
				'riict_servicedesk_quick_edit_nonce' => 'riict_servicedesk_quick_edit_' . $ticket_id,
			)
		);

		if ( ! $valid ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'nonce' );
		}

		$attachment_id = isset( $_POST['riict_servicedesk_delete_attachment'] ) ? absint( $_POST['riict_servicedesk_delete_attachment'] ) : 0;
		$attachment    = $attachment_id ? get_post( $attachment_id ) : null;

		if ( ! $attachment || (int) get_post_meta( $attachment_id, RIICT_Servicedesk_Attachments::META_TICKET, true ) !== $ticket_id ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'denied' );
		}

		if ( ! RIICT_Servicedesk_Attachments::can_delete( $attachment ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'denied' );
		}

		RIICT_Servicedesk_Attachments::delete( $attachment_id );

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', 'attachment_deleted' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Prüft mehrere mögliche Nonce-Felder.
	 *
	 * @param array<string, string> $candidates Feld => Aktion.
	 * @return bool
	 */
	private function check_any_nonce( $candidates ) {
		foreach ( $candidates as $field => $action ) {
			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}

			$nonce = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );

			if ( wp_verify_nonce( $nonce, $action ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Merkt Upload-Fehler für die nächste Seitenanzeige vor.
	 *
	 * @param string[] $errors Fehler.
	 */
	private function store_upload_errors( $errors ) {
		if ( ! $errors ) {
			return;
		}

		set_transient(
			'riict_servicedesk_upload_errors_' . get_current_user_id() . '_' . wp_get_session_token(),
			array_map( 'wp_strip_all_tags', $errors ),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Holt und löscht vorgemerkte Upload-Fehler.
	 *
	 * @return string[]
	 */
	public static function pull_upload_errors() {
		$key    = 'riict_servicedesk_upload_errors_' . get_current_user_id() . '_' . wp_get_session_token();
		$errors = get_transient( $key );

		if ( $errors ) {
			delete_transient( $key );
		}

		return is_array( $errors ) ? $errors : array();
	}

	/**
	 * Weiterleitung mit Statusmeldung.
	 *
	 * @param int    $ticket_id Ticket-ID.
	 * @param string $key       riict_servicedesk_updated oder riict_servicedesk_error.
	 * @param string $value     Wert.
	 */
	private function redirect_back( $ticket_id, $key, $value ) {
		$url = wp_get_referer();
		if ( ! $url ) {
			$url = get_permalink( $ticket_id );
		}
		if ( ! $url ) {
			$url = home_url( '/' );
		}

		// riict_servicedesk_edit entfernen: nach einem Fehler öffnet die Schnellbearbeitung
		// anhand des Fehlercodes, nach einem Erfolg soll sie zugehen.
		$url = remove_query_arg( array( 'riict_servicedesk_updated', 'riict_servicedesk_error', 'riict_servicedesk_edit' ), $url );
		$url = add_query_arg( $key, rawurlencode( $value ), $url );

		// Gastzugang über die Weiterleitung hinweg erhalten.
		$token = RIICT_Servicedesk_Security::current_guest_token( $ticket_id );

		if ( $token ) {
			$url = add_query_arg( 'riict_servicedesk_token', $token, $url );
		}

		wp_safe_redirect( $url . '#riict-servicedesk-ticket' );
		exit;
	}

	/**
	 * Gemeinsame Vorprüfung: Nonce, Rechte, Sperre.
	 *
	 * @param int    $ticket_id   Ticket-ID.
	 * @param string $nonce_field Feldname.
	 * @param string $nonce_action Aktion.
	 * @param bool   $needs_edit  Bearbeitungsrecht nötig?
	 * @return bool
	 */
	private function verify( $ticket_id, $nonce_field, $nonce_action, $needs_edit = true ) {
		$nonce = isset( $_POST[ $nonce_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'nonce' );
		}

		$allowed = $needs_edit ? riict_servicedesk_can_edit_ticket( $ticket_id ) : riict_servicedesk_can_view_ticket( $ticket_id );

		if ( ! $allowed ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'denied' );
		}

		return true;
	}

	/**
	 * Statuswechsel.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	private function handle_status_change( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in der ersten Zeile über $this->verify() geprüft.
		$this->verify( $ticket_id, 'riict_servicedesk_status_nonce', 'riict_servicedesk_change_status_' . $ticket_id );

		if ( riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $ticket_id ) ) && ! riict_servicedesk_is_agent() ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'locked' );
		}

		$new_status = isset( $_POST['riict_servicedesk_new_status'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_new_status'] ) ) : '';

		$result = RIICT_Servicedesk_Workflow::change_status( $ticket_id, $new_status );

		if ( is_wp_error( $result ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'transition' );
		}

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', 'status' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Schnellbearbeitung.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	private function handle_quick_edit( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in der ersten Zeile über $this->verify() geprüft.
		$this->verify( $ticket_id, 'riict_servicedesk_quick_edit_nonce', 'riict_servicedesk_quick_edit_' . $ticket_id );

		$current_status = riict_servicedesk_get_status_slug( $ticket_id );

		if ( riict_servicedesk_is_locked_status( $current_status ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'locked' );
		}

		$title   = isset( $_POST['riict_servicedesk_title'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Die Bereinigung übernimmt riict_servicedesk_sanitize_content() in derselben Zeile.
		$content = isset( $_POST['riict_servicedesk_content'] ) ? riict_servicedesk_sanitize_content( wp_unslash( $_POST['riict_servicedesk_content'] ) ) : null;

		if ( '' === $title ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'title' );
		}

		// Status zuerst prüfen, damit bei einem unerlaubten Übergang nichts
		// halb gespeichert wird.
		$status = isset( $_POST['riict_servicedesk_status'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_status'] ) ) : '';

		$record_type = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );

		if ( $status && $status !== $current_status && ! RIICT_Servicedesk_Workflow::is_transition_allowed( $current_status, $status, $record_type ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'transition' );
		}

		$update = array(
			'ID'         => $ticket_id,
			'post_title' => $title,
		);

		// Inhalt nur überschreiben, wenn das Feld überhaupt gesendet wurde.
		if ( null !== $content ) {
			$update['post_content'] = $content;
		}

		$updated = wp_update_post( $update, true );

		if ( is_wp_error( $updated ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'save' );
		}

		// --- Status (oben bereits gegen den Workflow geprüft) ---
		if ( $status && $status !== $current_status ) {
			$result = RIICT_Servicedesk_Workflow::change_status( $ticket_id, $status );
			if ( is_wp_error( $result ) ) {
				$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'transition' );
			}
		}

		// --- Priorität ---
		$priority = isset( $_POST['riict_servicedesk_priority'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_priority'] ) ) : '';
		if ( $priority ) {
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $priority, 'riict_servicedesk_priority' );
		}

		// --- Kategorie ---
		$category = isset( $_POST['riict_servicedesk_category'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_category'] ) ) : '';
		if ( $category ) {
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $category, 'riict_servicedesk_category' );
		} else {
			RIICT_Servicedesk_Taxonomies::clear_terms( $ticket_id, 'riict_servicedesk_category' );
		}

		// --- Bearbeiter, Fälligkeit, interne Notizen: nur Agenten ---
		if ( riict_servicedesk_is_agent() && current_user_can( 'riict_servicedesk_assign_tickets' ) ) {
			$old_assigned = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
			$assigned     = isset( $_POST['riict_servicedesk_assigned'] ) ? absint( $_POST['riict_servicedesk_assigned'] ) : 0;

			if ( $assigned && ! user_can( $assigned, 'edit_posts' ) ) {
				$assigned = 0; // Keine beliebigen User-IDs zulassen.
			}

			update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, $assigned );

			if ( $assigned && $assigned !== $old_assigned ) {
				do_action( 'riict_servicedesk_ticket_assigned', $ticket_id, $assigned, $old_assigned );
			}

			if ( isset( $_POST['riict_servicedesk_due_date'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Die Bereinigung übernimmt riict_servicedesk_sanitize_date().
				update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, riict_servicedesk_sanitize_date( wp_unslash( $_POST['riict_servicedesk_due_date'] ) ) );
			}

			if ( isset( $_POST['riict_servicedesk_internal'] ) ) {
				update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_INTERNAL, sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_internal'] ) ) );
			}
		}

		$upload = RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_attachments', $ticket_id, 0 );

		if ( $upload['errors'] ) {
			$this->store_upload_errors( $upload['errors'] );
		}

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', 'quickedit' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Antwort / interne Notiz.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	private function handle_reply( $ticket_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird über $this->verify() geprüft.
		if ( '1' !== (string) riict_servicedesk_get_option( 'allow_replies' ) ) {
			return;
		}

		// Antworten dürfen auch Melder ohne Bearbeitungsrecht schreiben.
		$this->verify( $ticket_id, 'riict_servicedesk_reply_nonce', 'riict_servicedesk_reply_' . $ticket_id, false );

		if ( riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $ticket_id ) ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'locked' );
		}

		$spam = RIICT_Servicedesk_Security::check_honeypot();

		if ( is_wp_error( $spam ) ) {
			$this->store_upload_errors( array( $spam->get_error_message() ) );
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'spam' );
		}

		$rate = RIICT_Servicedesk_Security::check_rate_limit( 'reply' );

		if ( is_wp_error( $rate ) ) {
			$this->store_upload_errors( array( $rate->get_error_message() ) );
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'rate' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Wird unmittelbar darunter durch riict_servicedesk_sanitize_content() bereinigt.
		$raw  = isset( $_POST['riict_servicedesk_reply_content'] ) ? wp_unslash( $_POST['riict_servicedesk_reply_content'] ) : '';
		$html = riict_servicedesk_sanitize_content( $raw );

		if ( '' === trim( wp_strip_all_tags( $html ) ) && ! riict_servicedesk_is_builder_content( $html ) ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'empty' );
		}

		$internal = ! empty( $_POST['riict_servicedesk_reply_internal'] ) && riict_servicedesk_can_view_internal();

		$comment_id = RIICT_Servicedesk_Comments::add_reply( $ticket_id, $html, $internal );

		if ( ! $comment_id ) {
			$this->redirect_back( $ticket_id, 'riict_servicedesk_error', 'save' );
		}

		do_action( 'riict_servicedesk_ticket_reply', $ticket_id, $comment_id, $internal );

		$upload = RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_reply_attachments', $ticket_id, $comment_id );

		if ( $upload['errors'] ) {
			$this->store_upload_errors( $upload['errors'] );
		}

		$this->redirect_back( $ticket_id, 'riict_servicedesk_updated', $internal ? 'note' : 'reply' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   AUTOMATISCHE EINZELANSICHT
	   ========================================================= */

	/**
	 * Ersetzt den Beitragsinhalt auf Ticket-Seiten durch die Ticket-Ansicht.
	 *
	 * @param string $content Inhalt.
	 * @return string
	 */
	public function auto_ticket_single( $content ) {
		if ( is_admin() || is_feed() || ! is_main_query() || ! is_singular( 'post' ) ) {
			return $content;
		}

		$post_id = (int) get_the_ID();

		// Nur der angezeigte Beitrag selbst, nicht Nebenschleifen im Theme.
		if ( ! $post_id || $post_id !== (int) get_queried_object_id() ) {
			return $content;
		}

		if ( ! riict_servicedesk_is_ticket( $post_id ) ) {
			return $content;
		}

		if ( ! riict_servicedesk_can_view_ticket( $post_id ) ) {
			return '<p>' . esc_html__( 'You are not allowed to view this ticket.', 'riict-servicedesk' ) . '</p>';
		}

		remove_filter( 'the_content', array( $this, 'auto_ticket_single' ), 20 );

		// false: Das Theme hat den Beitragstitel bereits über dem Inhalt
		// ausgegeben, ein zweiter im Template wäre eine Dopplung.
		$ticket_html = $this->get_single_html( $post_id, false );

		add_filter( 'the_content', array( $this, 'auto_ticket_single' ), 20 );

		return $ticket_html;
	}

	/**
	 * Rendert das Einzelticket-Template.
	 *
	 * @param int  $ticket_id  Ticket-ID.
	 * @param bool $show_title Ob das Template den Titel des Vorgangs ausgeben
	 *                         soll. Auf der Beitragsseite nicht, dort kommt er
	 *                         vom Theme; beim Shortcode schon.
	 * @return string
	 */
	private function get_single_html( $ticket_id, $show_title = true ) {
		$ticket = get_post( $ticket_id );

		if ( ! $ticket ) {
			return '';
		}

		/**
		 * Soll das Template den Titel des Vorgangs ausgeben?
		 *
		 * Für die seltenen Themes, die auf der Beitragsseite keinen Titel
		 * zeigen — dort fehlt er sonst ganz.
		 *
		 * @param bool $show_title Vorgabe.
		 * @param int  $ticket_id  Vorgang.
		 */
		$sd_show_title = (bool) apply_filters( 'riict_servicedesk_show_single_title', (bool) $show_title, $ticket_id );

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/ticket-single.php';

		return ob_get_clean();
	}

	/* =========================================================
	   SHORTCODES
	   ========================================================= */

	/**
	 * [riict_servicedesk_ticket_form]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_ticket_form( $atts ) {
		$allow_guests = '1' === (string) riict_servicedesk_get_option( 'allow_guest_tickets' );

		if ( ! is_user_logged_in() && ! $allow_guests ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in to create a ticket.', 'riict-servicedesk' ) . '</p>';
		}

		$atts = shortcode_atts(
			array(
				'type' => '', // Auswahl auf eine Art festnageln.
			),
			$atts,
			'riict_servicedesk_ticket_form'
		);

		$categories = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' );
		$priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
		$default_priority = riict_servicedesk_get_option( 'default_priority' );
		$is_guest   = ! is_user_logged_in();

		$types = RIICT_Servicedesk_Record_Types::creatable_options();

		// Mit type="…" entfällt die Auswahl und das Formular erfasst nur diese Art.
		$forced = sanitize_key( (string) $atts['type'] );

		if ( $forced && isset( $types[ $forced ] ) ) {
			$types = array( $forced => $types[ $forced ] );
		}

		if ( ! $types ) {
			$types = array( RIICT_Servicedesk_Record_Types::INCIDENT => RIICT_Servicedesk_Record_Types::label( RIICT_Servicedesk_Record_Types::INCIDENT ) );
		}

		$selected_type = array_key_first( $types );
		$catalog_url   = riict_servicedesk_catalog_page_url();

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/ticket-form.php';

		return ob_get_clean();
	}

	/**
	 * [riict_servicedesk_ticket_list]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_ticket_list( $atts ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur lesende Filter aus der URL. Ein Nonce wäre hier sinnlos, da die Liste verlinkt und mit Lesezeichen versehen wird.
		$atts = shortcode_atts(
			array(
				'posts_per_page' => 10,
				'status'         => '',
				'priority'       => '',
				'detail_page_id' => 0,
				'show_filters'   => 'false',
				'scope'          => 'auto', // auto | own | all
				'type'           => '',     // incident | request | change, kommagetrennt
			),
			$atts,
			'riict_servicedesk_ticket_list'
		);

		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in to see your tickets.', 'riict-servicedesk' ) . '</p>';
		}

		// Seitenzahl: "paged" im Blog, "page" auf statischen Seiten.
		$paged = max(
			1,
			(int) get_query_var( 'paged' ),
			(int) get_query_var( 'page' )
		);

		$filter_status   = isset( $_GET['riict_servicedesk_status'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_status'] ) ) : '';
		$filter_priority = isset( $_GET['riict_servicedesk_priority'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_priority'] ) ) : '';

		// Shortcode-Attribute haben Vorrang (feste Listen).
		if ( ! empty( $atts['status'] ) ) {
			$filter_status = sanitize_text_field( $atts['status'] );
		}
		if ( ! empty( $atts['priority'] ) ) {
			$filter_priority = sanitize_key( $atts['priority'] );
		}

		$tax_query = array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'riict_servicedesk_status',
				'operator' => 'EXISTS',
			),
		);

		if ( $filter_status ) {
			$slugs = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', $filter_status ) ) ) );
			$slugs = array_values(
				array_filter(
					$slugs,
					static function ( $slug ) {
						return RIICT_Servicedesk_Taxonomies::term_slug_exists( $slug, 'riict_servicedesk_status' );
					}
				)
			);

			if ( $slugs ) {
				$tax_query[] = array(
					'taxonomy' => 'riict_servicedesk_status',
					'field'    => 'slug',
					'terms'    => $slugs,
				);
			}
		}

		if ( $filter_priority && RIICT_Servicedesk_Taxonomies::term_slug_exists( $filter_priority, 'riict_servicedesk_priority' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_priority',
				'field'    => 'slug',
				'terms'    => array( $filter_priority ),
			);
		}

		// Vorgangstyp: Shortcode-Attribut hat Vorrang vor dem URL-Filter.
		$filter_type = isset( $_GET['riict_servicedesk_type'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_type'] ) ) : '';

		if ( ! empty( $atts['type'] ) ) {
			$filter_type = (string) $atts['type'];
		}

		if ( $filter_type ) {
			$types = array_filter(
				array_map( 'sanitize_key', array_map( 'trim', explode( ',', $filter_type ) ) ),
				array( 'RIICT_Servicedesk_Record_Types', 'exists' )
			);

			if ( $types ) {
				$tax_query[] = array(
					'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
					'field'    => 'slug',
					'terms'    => array_values( $types ),
				);
			}
		}

		$is_agent = riict_servicedesk_is_agent();

		$args = array(
			'post_type'      => 'post',
			'post_status'    => $is_agent ? 'any' : 'publish',
			'posts_per_page' => max( 1, min( 100, (int) $atts['posts_per_page'] ) ),
			'paged'          => $paged,
			'tax_query'      => $tax_query,
		);

		if ( ! $is_agent ) {
			$args['has_password'] = false;
		}

		// Sichtbarkeit: Nicht-Agenten sehen standardmäßig nur eigene Tickets.
		$scope = $atts['scope'];
		if ( 'auto' === $scope ) {
			$scope = $is_agent ? 'all' : 'own';
		}
		if ( 'all' === $scope && ! riict_servicedesk_is_agent() && 'all' !== riict_servicedesk_get_option( 'customer_scope' ) ) {
			$scope = 'own';
		}

		if ( 'own' === $scope ) {
			$ids = self::get_own_ticket_ids( get_current_user_id() );
			$ids = array_values(
				array_filter(
					$ids,
					static function ( $id ) {
						return riict_servicedesk_can_view_ticket( $id );
					}
				)
			);

			// array( 0 ) erzwingt ein leeres Ergebnis statt "alle anzeigen".
			$args['post__in'] = $ids ? $ids : array( 0 );
		}

		$query = new WP_Query( $args );

		$detail_page_id = absint( $atts['detail_page_id'] );
		$show_filters   = 'true' === strtolower( (string) $atts['show_filters'] );
		$lock_type      = ! empty( $atts['type'] );

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/ticket-list.php';
		wp_reset_postdata();

		return ob_get_clean();
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * IDs aller Tickets, die einem Benutzer gehören oder zugewiesen sind.
	 *
	 * @param int $user_id Benutzer-ID.
	 * @return int[]
	 */
	public static function get_own_ticket_ids( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return array();
		}

		$base = array(
			'post_type'              => 'post',
			'post_status'            => 'any',
			'posts_per_page'         => 500,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$own = get_posts( array_merge( $base, array( 'author' => $user_id ) ) );

		$assigned = get_posts(
			array_merge(
				$base,
				array(
					'meta_query' => array(
						array(
							'key'   => RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED,
							'value' => $user_id,
						),
					),
				)
			)
		);

		return array_values( array_unique( array_map( 'intval', array_merge( $own, $assigned ) ) ) );
	}

	/**
	 * [riict_servicedesk_ticket_single]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_ticket_single( $atts ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Liest nur die anzuzeigende Vorgangs-ID. Die Berechtigung prüft riict_servicedesk_can_view_ticket().
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'riict_servicedesk_ticket_single' );

		$ticket_id = absint( $atts['id'] );

		if ( ! $ticket_id && isset( $_GET['riict_servicedesk_ticket_id'] ) ) {
			$ticket_id = absint( $_GET['riict_servicedesk_ticket_id'] );
		}

		if ( ! $ticket_id ) {
			$ticket_id = (int) get_the_ID();
		}

		if ( ! $ticket_id ) {
			return '<p>' . esc_html__( 'No ticket given.', 'riict-servicedesk' ) . '</p>';
		}

		$ticket = get_post( $ticket_id );

		if ( ! $ticket || 'post' !== $ticket->post_type || ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			return '<p>' . esc_html__( 'Ticket not found.', 'riict-servicedesk' ) . '</p>';
		}

		// Zentrale Sichtbarkeitsprüfung (Status, Autor, Bearbeiter, Agent).
		if ( ! riict_servicedesk_can_view_ticket( $ticket_id ) ) {
			return '<p>' . esc_html__( 'You are not allowed to view this ticket.', 'riict-servicedesk' ) . '</p>';
		}

		// true: Der Shortcode steht auf einer eigenen Seite mit eigenem
		// Titel — der des Vorgangs kommt hier also erstmals vor.
		return $this->get_single_html( $ticket_id, true );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   AJAX
	   ========================================================= */

	/**
	 * Ticket per AJAX anlegen (eingeloggt).
	 */
	public function ajax_create_ticket() {
		check_ajax_referer( 'riict_servicedesk_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Not authorised.', 'riict-servicedesk' ) ) );
		}

		if ( ! current_user_can( 'riict_servicedesk_create_tickets' ) && ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to create tickets.', 'riict-servicedesk' ) ) );
		}

		$this->create_ticket_from_request( get_current_user_id() );
	}

	/**
	 * Ticket per AJAX anlegen (Gast) – nur wenn in den Einstellungen erlaubt.
	 */
	public function ajax_create_ticket_guest() {
		check_ajax_referer( 'riict_servicedesk_nonce', 'nonce' );

		if ( '1' !== (string) riict_servicedesk_get_option( 'allow_guest_tickets' ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'riict-servicedesk' ) ) );
		}

		$this->create_ticket_from_request( 0 );
	}

	/**
	 * Gemeinsame Ticket-Erstellung.
	 *
	 * @param int $author_id Autor (0 = Gast).
	 */
	private function create_ticket_from_request( $author_id ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Wird nur aus ajax_create_ticket() bzw. ajax_create_ticket_guest() aufgerufen, die zuvor check_ajax_referer() ausführen.
		$spam = RIICT_Servicedesk_Security::check_honeypot();

		if ( is_wp_error( $spam ) ) {
			wp_send_json_error( array( 'message' => $spam->get_error_message() ) );
		}

		$rate = RIICT_Servicedesk_Security::check_rate_limit( 'ticket' );

		if ( is_wp_error( $rate ) ) {
			wp_send_json_error( array( 'message' => $rate->get_error_message() ) );
		}

		$title   = isset( $_POST['riict_servicedesk_title'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Wird in der Folgezeile durch riict_servicedesk_sanitize_content() bereinigt.
		$raw     = isset( $_POST['riict_servicedesk_content'] ) ? wp_unslash( $_POST['riict_servicedesk_content'] ) : '';
		$content = riict_servicedesk_sanitize_content( $raw );

		$category = isset( $_POST['riict_servicedesk_category'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_category'] ) ) : '';
		$priority = isset( $_POST['riict_servicedesk_priority'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_priority'] ) ) : '';
		$guest_mail = isset( $_POST['riict_servicedesk_email'] ) ? sanitize_email( wp_unslash( $_POST['riict_servicedesk_email'] ) ) : '';

		// Vorgangsart prüfen: nur aktivierte und für diesen Benutzer erlaubte.
		$record_type = isset( $_POST['riict_servicedesk_type'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_type'] ) ) : '';

		if ( ! $record_type || ! RIICT_Servicedesk_Record_Types::can_create( $record_type ) ) {
			$record_type = RIICT_Servicedesk_Record_Types::INCIDENT;
		}

		$has_text = '' !== trim( wp_strip_all_tags( $content ) ) || riict_servicedesk_is_builder_content( $content );

		if ( '' === $title || ! $has_text ) {
			wp_send_json_error( array( 'message' => __( 'Title and description are required.', 'riict-servicedesk' ) ) );
		}

		if ( ! $author_id && ! is_email( $guest_mail ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'riict-servicedesk' ) ) );
		}

		// Priorität validieren, sonst Standard aus den Einstellungen.
		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority, 'riict_servicedesk_priority' ) ) {
			$priority = riict_servicedesk_get_option( 'default_priority' );
		}

		// Anlegen übernimmt RIICT_Servicedesk_Records: dieselben Spielregeln
		// gelten für Formular, Backend, Mail-Eingang und Schnittstelle.
		$post_id = RIICT_Servicedesk_Records::create(
			array(
				'title'       => $title,
				'content'     => $content,
				'author_id'   => $author_id,
				'record_type' => $record_type,
				'priority'    => $priority,
				'category'    => $category,
				'guest_email' => $guest_mail,
				'source'      => 'form',
			)
		);

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => $post_id->get_error_message() ) );
		}

		// Changes bringen eigene Felder mit.
		$field_notice = '';

		if ( RIICT_Servicedesk_Record_Types::CHANGE === $record_type ) {
			$saved = RIICT_Servicedesk_Changes::save_fields( $post_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification

			if ( is_wp_error( $saved ) ) {
				$field_notice = $saved->get_error_message();
			}
		}

		do_action( 'riict_servicedesk_ticket_created', $post_id );

		$upload_errors = array();

		if ( RIICT_Servicedesk_Attachments::enabled() && ! empty( $_FILES['riict_servicedesk_attachments'] ) ) {
			$upload        = RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_attachments', $post_id, 0, true );
			$upload_errors = $upload['errors'];
		}

		if ( $field_notice ) {
			$upload_errors[] = $field_notice;
		}

		// Service Requests gehen direkt in die Genehmigung, wenn die Kategorie
		// einen Genehmiger vorsieht.
		if ( RIICT_Servicedesk_Record_Types::REQUEST === $record_type && RIICT_Servicedesk_Approvals::is_required( $post_id ) ) {
			RIICT_Servicedesk_Approvals::request( $post_id );
		}

		$label = RIICT_Servicedesk_Record_Types::label( $record_type );

		wp_send_json_success(
			array(
				'message'    => $upload_errors
					? sprintf(
						/* translators: %s: record type */
						__( '%s created – some details could not be saved.', 'riict-servicedesk' ),
						$label
					)
					: sprintf(
						/* translators: %s: record type */
						__( '%s created.', 'riict-servicedesk' ),
						$label
					),
				'riict_servicedesk_ticket_id'  => $post_id,
				'riict_servicedesk_ticket_url' => riict_servicedesk_ticket_url( $post_id, ! $author_id ),
				'warnings'   => array_map( 'wp_strip_all_tags', $upload_errors ),
			)
		);
		// phpcs:enable WordPress.Security.NonceVerification
	}
}
