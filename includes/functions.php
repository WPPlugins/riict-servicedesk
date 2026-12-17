<?php
/**
 * Globale Hilfsfunktionen.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Liefert eine Plugin-Einstellung inkl. Default.
 *
 * @param string $key     Optionsname ohne das Präfix "riict_servicedesk_".
 * @param mixed  $default Rückfallwert.
 * @return mixed
 */
function riict_servicedesk_get_option( $key, $default = null ) {
	$defaults = array(
		'allow_guest_tickets' => '0',
		'default_priority'    => 'normal',
		'default_status'      => 'neu',
		'hide_from_blog'      => '1',
		'use_builder'         => '1',
		'notifications'       => '1',
		'notify_email'        => '',
		'customer_scope'      => 'own',
		'agent_capability'    => 'riict_servicedesk_view_tickets',
		'lock_customers'      => '1',
		'protect_rest'        => '1',
		'honeypot'            => '1',
		'rate_limit'          => 5,
		'guest_links'         => '1',
		'from_name'           => '',
		'from_email'          => '',
		'auto_role'           => '',
		'match_by_email'      => '1',
		'mail_enabled'        => '0',
		'mail_host'           => '',
		'mail_port'           => 993,
		'mail_encryption'     => 'ssl',
		'mail_novalidate'     => '0',
		'mail_user'           => '',
		'mail_password'       => '',
		'mail_folder'         => 'INBOX',
		'mail_action'         => 'read',
		'mail_move_folder'    => 'Processed',
		'mail_interval'       => 'riict_servicedesk_15min',
		'mail_max_per_run'    => 25,
		'mail_unknown'        => 'guest',
		'mail_category'       => '',
		'mail_strip_quotes'   => '1',
		'auto_close_days'     => 7,
		'auto_archive_days'   => 14,
		'allow_replies'       => '1',
		'attachments'         => '1',
		'max_upload_size'     => 8,
		'max_files'           => 5,
		'allowed_types'       => 'jpg,jpeg,png,gif,webp,pdf,txt,csv,zip,doc,docx,xls,xlsx',
		'requests_enabled'    => '1',
		'changes_enabled'     => '1',
		'problems_enabled'    => '1',
		'sla_targets'         => array(),
		'sla_digest'          => '1',
		'api_enabled'         => '0',
		'api_keys'            => array(),
		'api_author'          => 0,
		'api_category'        => '',
		'default_approver'    => 0,
		'approval_reminder'   => '1',
		'brand_name'          => 'RIICT Servicedesk',
		'post_columns'        => '0',
		'post_metabox'        => '0',
	);

	if ( null === $default && isset( $defaults[ $key ] ) ) {
		$default = $defaults[ $key ];
	}

	return get_option( RIICT_SERVICEDESK_OPTION_PREFIX . $key, $default );
}

/**
 * Prüft, ob ein Beitrag ein Ticket ist.
 *
 * @param int $post_id Post-ID.
 * @return bool
 */
function riict_servicedesk_is_ticket( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return false;
	}

	if ( '1' === (string) get_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, true ) ) {
		return true;
	}

	// Fallback für Tickets aus v1, die noch kein Meta-Flag haben.
	$status = get_the_terms( $post_id, 'riict_servicedesk_status' );

	return ! empty( $status ) && ! is_wp_error( $status );
}

/**
 * Ist der Benutzer ein Servicedesk-Agent (darf alle Tickets sehen/bearbeiten)?
 *
 * @param int $user_id Optional. Default: aktueller Benutzer.
 * @return bool
 */
function riict_servicedesk_is_agent( $user_id = 0 ) {
	$cap = riict_servicedesk_get_option( 'agent_capability' );
	$cap = $cap ? $cap : 'riict_servicedesk_view_tickets';

	if ( $user_id ) {
		return user_can( $user_id, $cap );
	}

	// Gastzugänge sind niemals Agenten.
	if ( ! is_user_logged_in() ) {
		return false;
	}

	return current_user_can( $cap );
}

/**
 * Darf der aktuelle Benutzer das Ticket ansehen?
 *
 * Agenten sehen alles. Andere nur eigene Tickets oder Tickets, die ihnen
 * zugewiesen sind. Ist "customer_scope" auf "all" gesetzt, dürfen alle
 * eingeloggten Benutzer alle Tickets lesen.
 *
 * @param int $ticket_id Ticket-ID.
 * @return bool
 */
function riict_servicedesk_can_view_ticket( $ticket_id ) {
	$ticket = get_post( $ticket_id );
	if ( ! $ticket ) {
		return false;
	}

	if ( riict_servicedesk_is_agent() ) {
		return true;
	}

	// Entwürfe, private und passwortgeschützte Tickets nur für Berechtigte.
	if ( 'publish' !== $ticket->post_status && ! current_user_can( 'read_post', $ticket->ID ) ) {
		return false;
	}

	// Gast mit signiertem Zugangslink.
	if ( RIICT_Servicedesk_Security::has_guest_access( $ticket->ID ) ) {
		return true;
	}

	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	if ( (int) $ticket->post_author === $user_id ) {
		return true;
	}

	if ( (int) get_post_meta( $ticket->ID, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true ) === $user_id ) {
		return true;
	}

	return 'all' === riict_servicedesk_get_option( 'customer_scope' );
}

/**
 * Darf der aktuelle Benutzer das Ticket bearbeiten?
 *
 * @param int $ticket_id Ticket-ID.
 * @return bool
 */
function riict_servicedesk_can_edit_ticket( $ticket_id ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( ! current_user_can( 'edit_post', $ticket_id ) ) {
		return false;
	}

	return riict_servicedesk_can_view_ticket( $ticket_id );
}

/**
 * Ist der Vorgang gesperrt, also endgültig abgeschlossen?
 *
 * @param string $status_slug Status-Slug.
 * @return bool
 */
function riict_servicedesk_is_locked_status( $status_slug ) {
	$locked = array( 'geschlossen', 'archiviert', 'abgeschlossen' );

	/**
	 * Gesperrte Status filtern.
	 *
	 * @param string[] $locked Status-Slugs.
	 */
	return in_array( $status_slug, (array) apply_filters( 'riict_servicedesk_locked_statuses', $locked ), true );
}

/**
 * Wartet der Vorgang auf eine Genehmigung?
 *
 * @param string $status_slug Status-Slug.
 * @return bool
 */
function riict_servicedesk_is_pending_approval( $status_slug ) {
	return 'genehmigung' === $status_slug;
}

/**
 * Vorgangstyp eines Beitrags.
 *
 * @param int $post_id Post-ID.
 * @return string incident|request|change
 */
function riict_servicedesk_get_record_type( $post_id ) {
	return RIICT_Servicedesk_Record_Types::get_type( $post_id );
}

/**
 * Ist der Vorgang ein Change?
 *
 * @param int $post_id Post-ID.
 * @return bool
 */
function riict_servicedesk_is_change( $post_id ) {
	return RIICT_Servicedesk_Record_Types::CHANGE === RIICT_Servicedesk_Record_Types::get_type( $post_id );
}

/**
 * Ist der Vorgang ein Service Request?
 *
 * @param int $post_id Post-ID.
 * @return bool
 */
function riict_servicedesk_is_request( $post_id ) {
	return RIICT_Servicedesk_Record_Types::REQUEST === RIICT_Servicedesk_Record_Types::get_type( $post_id );
}

/**
 * Liefert den Status-Slug eines Tickets.
 *
 * @param int $ticket_id Ticket-ID.
 * @return string
 */
/**
 * Prioritäts-Slug eines Vorgangs.
 *
 * @param int $ticket_id Vorgangs-ID.
 * @return string Leer, wenn keine gesetzt ist.
 */
function riict_servicedesk_get_priority_slug( $ticket_id ) {
	$terms = get_the_terms( $ticket_id, 'riict_servicedesk_priority' );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	$term = reset( $terms );

	return $term->slug;
}

/**
 * Status-Slug eines Vorgangs.
 *
 * @param int $ticket_id Vorgangs-ID.
 * @return string Leer, wenn keiner gesetzt ist.
 */
function riict_servicedesk_get_status_slug( $ticket_id ) {
	$terms = get_the_terms( $ticket_id, 'riict_servicedesk_status' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$term = reset( $terms );

	return $term->slug;
}

/**
 * Prüft ein Datum im Format Y-m-d.
 *
 * @param string $value Eingabe.
 * @return string Gültiges Datum oder leerer String.
 */
function riict_servicedesk_sanitize_date( $value ) {
	$value = sanitize_text_field( (string) $value );

	if ( '' === $value ) {
		return '';
	}

	$date = DateTime::createFromFormat( 'Y-m-d', $value );

	if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
		return '';
	}

	return $value;
}

/* =========================================================
   EDITOR-BRÜCKE (Frontend Page Builder)
   ========================================================= */

/**
 * Steht der Frontend Page Builder zur Verfügung und ist er aktiviert?
 *
 * @return bool
 */
function riict_servicedesk_builder_active() {
	return function_exists( 'fpb_editor' )
		&& function_exists( 'fpb_sanitize_content' )
		&& '1' === (string) riict_servicedesk_get_option( 'use_builder' );
}

/**
 * Gibt einen Inhalts-Editor aus – Page Builder, wp_editor oder Textarea.
 *
 * @param string $content Bestehender Inhalt.
 * @param string $id      Eindeutige Editor-ID.
 * @param array  $args    'textarea_name', 'height', 'rows', 'context' ('frontend'|'admin').
 */
function riict_servicedesk_editor( $content, $id, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'textarea_name' => $id,
			'height'        => '420px',
			'rows'          => 8,
			'context'       => 'frontend',
		)
	);

	if ( riict_servicedesk_builder_active() ) {
		fpb_editor(
			$content,
			$id,
			array(
				'textarea_name' => $args['textarea_name'],
				'height'        => $args['height'],
			)
		);
		return;
	}

	if ( 'admin' === $args['context'] && function_exists( 'wp_editor' ) ) {
		wp_editor(
			$content,
			$id,
			array(
				'textarea_name' => $args['textarea_name'],
				'textarea_rows' => (int) $args['rows'],
				'teeny'         => true,
			)
		);
		return;
	}

	printf(
		'<textarea name="%1$s" id="%2$s" rows="%3$d" class="riict-servicedesk-plain-editor">%4$s</textarea>',
		esc_attr( $args['textarea_name'] ),
		esc_attr( $id ),
		(int) $args['rows'],
		esc_textarea( $content )
	);
}

/**
 * Bereinigt Inhalte aus dem Editor vor dem Speichern.
 *
 * Nutzt die erweiterte Whitelist des Page Builders (class, style, data-icon,
 * data-value, contenteditable …), sonst wp_kses_post().
 *
 * @param string $html Roh-HTML.
 * @return string
 */
function riict_servicedesk_sanitize_content( $html ) {
	$html = (string) $html;

	if ( function_exists( 'fpb_sanitize_content' ) ) {
		return fpb_sanitize_content( $html );
	}

	return wp_kses_post( $html );
}

/**
 * Enthält der Inhalt Page-Builder-Markup?
 *
 * @param string $html Inhalt.
 * @return bool
 */
function riict_servicedesk_is_builder_content( $html ) {
	return false !== strpos( (string) $html, 'fpb-widget' );
}

/**
 * Gibt gespeicherten Ticket-Inhalt sicher aus.
 *
 * - Builder-Inhalte werden NICHT durch wpautop() geschickt (das würde die
 *   Struktur zerstören) und behalten ihre data-/style-Attribute.
 * - contenteditable wird entfernt, damit der Text im Lesemodus nicht
 *   versehentlich editierbar wirkt.
 *
 * @param string $html Inhalt.
 * @return string
 */
function riict_servicedesk_render_content( $html ) {
	$html = (string) $html;

	if ( riict_servicedesk_is_builder_content( $html ) ) {
		$html = riict_servicedesk_sanitize_content( $html );
		$html = preg_replace( '/\s+contenteditable=(["\'])[^"\']*\1/i', '', $html );

		return '<div class="riict-servicedesk-fpb-content">' . $html . '</div>';
	}

	return wp_kses_post( wpautop( $html ) );
}

/**
 * Ticket-URL für einen Empfänger.
 *
 * Für Gäste wird der signierte Zugangslink zurückgegeben, für angemeldete
 * Benutzer der normale Permalink.
 *
 * @param int  $ticket_id Ticket-ID.
 * @param bool $for_guest Gastlink erzeugen?
 * @return string
 */
function riict_servicedesk_ticket_url( $ticket_id, $for_guest = false ) {
	if ( $for_guest ) {
		return RIICT_Servicedesk_Security::guest_ticket_url( $ticket_id );
	}

	return (string) get_permalink( $ticket_id );
}

/**
 * Darf der aktuelle Besucher interne Notizen sehen?
 *
 * @return bool
 */
function riict_servicedesk_can_view_internal() {
	return is_user_logged_in() && current_user_can( 'riict_servicedesk_view_internal' );
}

/**
 * Referenz eines Vorgangs für Mail-Betreffzeilen.
 *
 * Das Präfix richtet sich nach dem Vorgangstyp: INC, REQ oder CHG.
 *
 * @param int $ticket_id Vorgangs-ID.
 * @return string z. B. "[#REQ-42]"
 */
function riict_servicedesk_mail_reference( $ticket_id ) {
	return '[#' . RIICT_Servicedesk_Record_Types::reference( $ticket_id ) . ']';
}

/**
 * Liest eine Vorgangs-ID aus einer Betreffzeile.
 *
 * Akzeptiert alle Typ-Präfixe sowie das alte "SD" aus Versionen vor 3.1.
 *
 * @param string $subject Betreff.
 * @return int 0, wenn keine Referenz gefunden wurde.
 */
function riict_servicedesk_parse_mail_reference( $subject ) {
	$prefixes = array_map(
		static function ( $prefix ) {
			return preg_quote( $prefix, '/' );
		},
		RIICT_Servicedesk_Record_Types::prefixes()
	);

	$pattern = '/\[#(?:' . implode( '|', $prefixes ) . ')-(\d+)\]/i';

	if ( preg_match( $pattern, (string) $subject, $m ) ) {
		return absint( $m[1] );
	}

	return 0;
}

/**
 * URL der Frontend-Verwaltung, sofern eine Seite mit [riict_servicedesk_admin] existiert.
 *
 * @return string
 */
function riict_servicedesk_admin_page_url() {
	$page_id = (int) get_option( 'riict_servicedesk_admin_page_id' );

	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/**
 * URL der Katalogseite, sofern eine Seite mit [riict_servicedesk_catalog] existiert.
 *
 * @return string
 */
function riict_servicedesk_catalog_page_url() {
	$page_id = (int) get_option( 'riict_servicedesk_catalog_page_id' );

	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/**
 * Anzeigename des Plugins im Backend und in E-Mails.
 *
 * Lässt sich unter "Darstellung" ändern, damit das Plugin bei jedem Kunden
 * unter dessen eigenem Namen auftritt.
 *
 * @return string
 */
function riict_servicedesk_brand_name() {
	$name = trim( (string) riict_servicedesk_get_option( 'brand_name' ) );
	$name = $name ? $name : 'RIICT Servicedesk';

	/**
	 * Anzeigename überschreiben.
	 *
	 * @param string $name Anzeigename.
	 */
	return (string) apply_filters( 'riict_servicedesk_brand_name', $name );
}

/**
 * Soll der Servicedesk in der Beitragsliste erscheinen?
 *
 * @return bool
 */
function riict_servicedesk_show_in_posts_list() {
	return '1' === (string) riict_servicedesk_get_option( 'post_columns' );
}

/**
 * Soll die Ticket-Meta-Box auch bei normalen Beiträgen erscheinen?
 *
 * @return bool
 */
function riict_servicedesk_show_metabox_everywhere() {
	return '1' === (string) riict_servicedesk_get_option( 'post_metabox' );
}
