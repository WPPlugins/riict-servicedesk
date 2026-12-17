<?php
/**
 * Das Anlegen eines Vorgangs — eine Stelle für alle Wege hinein.
 *
 * Vorgänge entstehen auf vier Wegen: über das Formular im Frontend, im
 * Backend, aus dem Mail-Eingang und über die REST-Schnittstelle. Die
 * Spielregeln sind jedes Mal dieselben — Startstatus der Vorgangsart,
 * Ticketkennzeichen, Priorität, Kategorie, Fälligkeit, die Aktion
 * riict_servicedesk_ticket_created —, und genau darum stehen sie hier und
 * nicht viermal nebeneinander.
 *
 * Was hier *nicht* steht, ist alles Wegspezifische: Spam-Schutz und Anhänge
 * gehören zum Formular, die Dublettenerkennung zur Schnittstelle, das Zerlegen
 * der Nachricht zum Mail-Eingang.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Records {

	/**
	 * Legt einen Vorgang an.
	 *
	 * @param array $args {
	 *     @type string $title       Pflicht.
	 *     @type string $content     Pflicht, bereits bereinigt.
	 *     @type int    $author_id   0 für einen Gastvorgang.
	 *     @type string $record_type Vorgangsart; Standard: Störung.
	 *     @type string $priority    Slug; Standard: aus den Einstellungen.
	 *     @type string $category    Slug; optional.
	 *     @type string $guest_email Mailadresse bei einem Gastvorgang.
	 *     @type string $source      Woher der Vorgang kommt: form, mail, api, admin.
	 *     @type array  $meta        Weitere Metafelder, Schlüssel => Wert.
	 * }
	 * @return int|WP_Error Vorgangs-ID.
	 */
	public static function create( array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'title'       => '',
				'content'     => '',
				'author_id'   => 0,
				'record_type' => RIICT_Servicedesk_Record_Types::INCIDENT,
				'priority'    => '',
				'category'    => '',
				'guest_email' => '',
				'source'      => 'form',
				'meta'        => array(),
			)
		);

		$title = sanitize_text_field( (string) $args['title'] );

		if ( '' === trim( $title ) ) {
			return new WP_Error( 'riict_servicedesk_no_title', __( 'Please enter a title.', 'riict-servicedesk' ) );
		}

		$record_type = (string) $args['record_type'];

		if ( ! RIICT_Servicedesk_Record_Types::exists( $record_type ) ) {
			$record_type = RIICT_Servicedesk_Record_Types::INCIDENT;
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => (string) $args['content'],
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => absint( $args['author_id'] ),
				// Keine WordPress-Kommentare auf Vorgängen; die Unterhaltung
				// läuft über die Antworten des Plugins.
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_name'    => sanitize_title( $title . '-' . wp_generate_password( 6, false, false ) ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		if ( ! $post_id ) {
			return new WP_Error( 'riict_servicedesk_insert_failed', __( 'The ticket could not be created.', 'riict-servicedesk' ) );
		}

		$post_id = (int) $post_id;

		update_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, '1' );
		update_post_meta( $post_id, '_riict_servicedesk_source', sanitize_key( $args['source'] ) );

		RIICT_Servicedesk_Record_Types::set_type( $post_id, $record_type );

		if ( $args['guest_email'] && is_email( $args['guest_email'] ) ) {
			update_post_meta( $post_id, '_riict_servicedesk_guest_email', sanitize_email( $args['guest_email'] ) );
		}

		foreach ( (array) $args['meta'] as $key => $value ) {
			if ( is_string( $key ) && 0 === strpos( $key, '_riict_servicedesk_' ) ) {
				update_post_meta( $post_id, $key, $value );
			}
		}

		$priority = sanitize_key( (string) $args['priority'] );

		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority, 'riict_servicedesk_priority' ) ) {
			$priority = (string) riict_servicedesk_get_option( 'default_priority' );
		}

		RIICT_Servicedesk_Taxonomies::set_term( $post_id, RIICT_Servicedesk_Record_Types::start_status( $record_type ), 'riict_servicedesk_status' );
		RIICT_Servicedesk_Taxonomies::set_term( $post_id, $priority, 'riict_servicedesk_priority' );

		$category = sanitize_key( (string) $args['category'] );

		if ( $category && RIICT_Servicedesk_Taxonomies::term_slug_exists( $category, 'riict_servicedesk_category' ) ) {
			RIICT_Servicedesk_Taxonomies::set_term( $post_id, $category, 'riict_servicedesk_category' );
		}

		// Fälligkeit aus dem Lösungsziel der Priorität, sofern eines hinterlegt
		// ist und der Aufrufer nichts eigenes mitgebracht hat.
		if ( ! get_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, true ) ) {
			RIICT_Servicedesk_Sla::apply_target( $post_id );
		}

		return $post_id;
	}
}
