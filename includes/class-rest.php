<?php
/**
 * Schutz der REST-API, der Sitemap und von oEmbed.
 *
 * pre_get_posts greift nur in der Hauptabfrage. Die REST-Controller bauen ihre
 * eigene WP_Query, und wp-sitemap.xml ebenfalls – Tickets wären dort also
 * weiterhin öffentlich abrufbar, inklusive post_content.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Rest {

	public function __construct() {
		// Sammelabfragen: /wp-json/wp/v2/posts
		add_filter( 'rest_post_query', array( __CLASS__, 'filter_post_query' ), 10, 2 );

		// Einzelabrufe: /wp-json/wp/v2/posts/123
		add_filter( 'rest_prepare_post', array( __CLASS__, 'filter_post_response' ), 10, 3 );
		add_filter( 'rest_prepare_attachment', array( __CLASS__, 'filter_attachment_response' ), 10, 3 );

		// Anhänge aus /wp-json/wp/v2/media heraushalten.
		add_filter( 'rest_attachment_query', array( __CLASS__, 'filter_attachment_query' ), 10, 2 );

		// Sitemap.
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'filter_sitemap_query' ), 10, 2 );

		// oEmbed-Vorschau von Ticket-URLs unterbinden.
		add_filter( 'oembed_response_data', array( __CLASS__, 'filter_oembed' ), 10, 2 );
	}

	/**
	 * Ist der Schutz aktiv?
	 *
	 * @return bool
	 */
	private static function active() {
		return '1' === (string) riict_servicedesk_get_option( 'protect_rest' );
	}

	/**
	 * Tax-Query, die Tickets ausschließt.
	 *
	 * @param array $args Query-Argumente.
	 * @return array
	 */
	private static function exclude_tickets( $args ) {
		$tax_query = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();

		$tax_query[] = array(
			'taxonomy' => 'riict_servicedesk_status',
			'operator' => 'NOT EXISTS',
		);

		$args['tax_query'] = $tax_query;

		return $args;
	}

	/* =========================================================
	   REST
	   ========================================================= */

	/**
	 * Blendet Tickets aus Beitragslisten der REST-API aus.
	 *
	 * Agenten behalten den vollen Zugriff, damit Blockeditor und eigene
	 * Integrationen weiter funktionieren.
	 *
	 * @param array           $args    Query-Argumente.
	 * @param WP_REST_Request $request Anfrage.
	 * @return array
	 */
	public static function filter_post_query( $args, $request ) {
		if ( ! self::active() || riict_servicedesk_is_agent() ) {
			return $args;
		}

		return self::exclude_tickets( $args );
	}

	/**
	 * Verweigert Einzelabrufe von Tickets ohne Berechtigung.
	 *
	 * @param WP_REST_Response $response Antwort.
	 * @param WP_Post          $post     Beitrag.
	 * @param WP_REST_Request  $request  Anfrage.
	 * @return WP_REST_Response
	 */
	public static function filter_post_response( $response, $post, $request ) {
		if ( ! self::active() || ! $post || ! riict_servicedesk_is_ticket( $post->ID ) ) {
			return $response;
		}

		if ( riict_servicedesk_can_view_ticket( $post->ID ) ) {
			return $response;
		}

		return self::forbidden( $response );
	}

	/**
	 * Blendet Ticket-Anhänge aus /wp/v2/media aus.
	 *
	 * @param array           $args    Query-Argumente.
	 * @param WP_REST_Request $request Anfrage.
	 * @return array
	 */
	public static function filter_attachment_query( $args, $request ) {
		if ( ! self::active() || riict_servicedesk_is_agent() ) {
			return $args;
		}

		$meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'key'     => RIICT_Servicedesk_Attachments::META_FLAG,
			'compare' => 'NOT EXISTS',
		);

		$args['meta_query'] = $meta_query;

		return $args;
	}

	/**
	 * Verweigert Einzelabrufe von Ticket-Anhängen ohne Berechtigung.
	 *
	 * @param WP_REST_Response $response   Antwort.
	 * @param WP_Post          $attachment Anhang.
	 * @param WP_REST_Request  $request    Anfrage.
	 * @return WP_REST_Response
	 */
	public static function filter_attachment_response( $response, $attachment, $request ) {
		if ( ! self::active() || ! $attachment ) {
			return $response;
		}

		if ( '1' !== (string) get_post_meta( $attachment->ID, RIICT_Servicedesk_Attachments::META_FLAG, true ) ) {
			return $response;
		}

		$ticket_id = (int) get_post_meta( $attachment->ID, RIICT_Servicedesk_Attachments::META_TICKET, true );

		if ( $ticket_id && riict_servicedesk_can_view_ticket( $ticket_id ) ) {
			return $response;
		}

		return self::forbidden( $response );
	}

	/**
	 * Ersetzt eine Antwort durch 403.
	 *
	 * @param WP_REST_Response $response Antwort.
	 * @return WP_REST_Response
	 */
	private static function forbidden( $response ) {
		if ( ! $response instanceof WP_REST_Response ) {
			return $response;
		}

		$response->set_status( 403 );
		$response->set_data(
			array(
				'code'    => 'riict_servicedesk_forbidden',
				'message' => __( 'You are not allowed to view this ticket.', 'riict-servicedesk' ),
				'data'    => array( 'status' => 403 ),
			)
		);

		return $response;
	}

	/* =========================================================
	   SITEMAP & OEMBED
	   ========================================================= */

	/**
	 * Hält Tickets aus wp-sitemap.xml.
	 *
	 * @param array  $args      Query-Argumente.
	 * @param string $post_type Beitragstyp.
	 * @return array
	 */
	public static function filter_sitemap_query( $args, $post_type ) {
		if ( 'post' !== $post_type || '1' !== (string) riict_servicedesk_get_option( 'hide_from_blog' ) ) {
			return $args;
		}

		return self::exclude_tickets( $args );
	}

	/**
	 * Unterbindet oEmbed-Vorschauen von Tickets.
	 *
	 * @param array   $data Daten.
	 * @param WP_Post $post Beitrag.
	 * @return array
	 */
	public static function filter_oembed( $data, $post ) {
		if ( ! self::active() || ! $post || ! riict_servicedesk_is_ticket( $post->ID ) ) {
			return $data;
		}

		if ( riict_servicedesk_can_view_ticket( $post->ID ) ) {
			return $data;
		}

		return array();
	}
}
