<?php
/**
 * Hält Tickets aus dem öffentlichen Blog heraus.
 *
 * Tickets sind normale Beiträge (post_type "post"), damit sie eine Permalink-
 * URL haben und nach einer Plugin-Deinstallation erhalten bleiben. Ohne
 * Gegenmaßnahme würden sie aber in der Blog-Übersicht, im Feed, in der Suche
 * und in Kategorie-Archiven auftauchen.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Query {

	public function __construct() {
		add_action( 'pre_get_posts', array( $this, 'exclude_tickets' ) );
		add_action( 'template_redirect', array( $this, 'guard_single_ticket' ) );
	}

	/**
	 * Tickets aus Listenansichten ausschließen.
	 *
	 * @param WP_Query $query Abfrage.
	 */
	public function exclude_tickets( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( '1' !== (string) riict_servicedesk_get_option( 'hide_from_blog' ) ) {
			return;
		}

		// Einzelansichten nicht anfassen – dort soll das Ticket erreichbar sein.
		if ( $query->is_singular() ) {
			return;
		}

		$relevant = $query->is_home()
			|| $query->is_feed()
			|| $query->is_search()
			|| $query->is_category()
			|| $query->is_tag()
			|| $query->is_date()
			|| $query->is_author();

		if ( ! $relevant ) {
			return;
		}

		// Eigene Ticket-Archive nicht kaputtmachen.
		foreach ( array( 'riict_servicedesk_status', 'riict_servicedesk_priority', 'riict_servicedesk_category' ) as $taxonomy ) {
			if ( $query->is_tax( $taxonomy ) ) {
				return;
			}
		}

		$tax_query = $query->get( 'tax_query' );
		if ( ! is_array( $tax_query ) ) {
			$tax_query = array();
		}

		$tax_query[] = array(
			'taxonomy' => 'riict_servicedesk_status',
			'operator' => 'NOT EXISTS',
		);

		$query->set( 'tax_query', $tax_query );
	}

	/**
	 * Zugriff auf eine einzelne Ticket-URL prüfen.
	 *
	 * Verhindert, dass Ticket-IDs von Fremden durchprobiert werden können.
	 */
	public function guard_single_ticket() {
		if ( ! is_singular( 'post' ) ) {
			return;
		}

		$post_id = get_queried_object_id();

		if ( ! $post_id || ! riict_servicedesk_is_ticket( $post_id ) ) {
			return;
		}

		if ( riict_servicedesk_can_view_ticket( $post_id ) ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}

		wp_die(
			esc_html__( 'You are not allowed to view this ticket.', 'riict-servicedesk' ),
			esc_html__( 'No access', 'riict-servicedesk' ),
			array( 'response' => 403 )
		);
	}
}
