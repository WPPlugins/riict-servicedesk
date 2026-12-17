<?php
/**
 * Servicekatalog.
 *
 * Katalogeinträge sind ein eigener, nicht öffentlicher Beitragstyp – sie sind
 * keine Vorgänge, sondern Vorlagen. Jeder Eintrag bringt Kategorie, Priorität,
 * Genehmiger und eigene Formularfelder mit.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Catalog {

	/*
	 * Auch hier das kurze Präfix: die Spalte post_type in wp_posts ist
	 * varchar(20), "riict_servicedesk_catalog_item" hätte 30 Zeichen.
	 */
	const POST_TYPE = 'riict_sd_catalog';

	const META_CATEGORY = '_riict_servicedesk_item_category';
	const META_PRIORITY = '_riict_servicedesk_item_priority';
	const META_APPROVER = '_riict_servicedesk_item_approver';
	const META_APPROVAL = '_riict_servicedesk_item_approval';
	const META_FIELDS   = '_riict_servicedesk_item_fields';
	const META_ICON     = '_riict_servicedesk_item_icon';
	const META_ORDER    = '_riict_servicedesk_item_order';
	const META_GROUP    = '_riict_servicedesk_item_group';

	/** Am Vorgang: aus welchem Katalogeintrag stammt er? */
	const META_ITEM = '_riict_servicedesk_catalog_item';

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register' ), 6 );

		add_shortcode( 'riict_servicedesk_catalog', array( $this, 'render_catalog' ) );
		add_action( 'template_redirect', array( $this, 'process_request' ), 7 );
		add_action( 'save_post_page', array( __CLASS__, 'remember_catalog_page' ), 10, 2 );
	}

	/**
	 * Merkt sich die Seite mit [riict_servicedesk_catalog], damit darauf verlinkt werden kann.
	 *
	 * @param int     $post_id Post-ID.
	 * @param WP_Post $post    Post.
	 */
	public static function remember_catalog_page( $post_id, $post ) {
		if ( has_shortcode( (string) $post->post_content, 'riict_servicedesk_catalog' ) ) {
			update_option( 'riict_servicedesk_catalog_page_id', (int) $post_id );
		} elseif ( (int) get_option( 'riict_servicedesk_catalog_page_id' ) === (int) $post_id ) {
			delete_option( 'riict_servicedesk_catalog_page_id' );
		}
	}

	/**
	 * Registriert den Beitragstyp.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Catalogue items', 'riict-servicedesk' ),
					'singular_name' => __( 'Catalogue item', 'riict-servicedesk' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'has_archive'     => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title', 'editor', 'page-attributes' ),
				// Nur die primitiven Rechte setzen; die Meta-Rechte leitet
				// WordPress über map_meta_cap daraus ab.
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_posts'         => 'riict_servicedesk_manage_catalog',
					'edit_others_posts'  => 'riict_servicedesk_manage_catalog',
					'delete_posts'       => 'riict_servicedesk_manage_catalog',
					'delete_others_posts' => 'riict_servicedesk_manage_catalog',
					'publish_posts'      => 'riict_servicedesk_manage_catalog',
					'read_private_posts' => 'riict_servicedesk_manage_catalog',
					'create_posts'       => 'riict_servicedesk_manage_catalog',
				),
				'map_meta_cap'    => true,
			)
		);
	}

	/* =========================================================
	   ABFRAGE
	   ========================================================= */

	/**
	 * Alle aktiven Katalogeinträge.
	 *
	 * @param bool $include_inactive Auch Entwürfe liefern (Verwaltung).
	 * @return WP_Post[]
	 */
	public static function get_items( $include_inactive = false ) {
		$items = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => $include_inactive ? array( 'publish', 'draft' ) : 'publish',
				'posts_per_page' => 200,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'  => true,
			)
		);

		return is_array( $items ) ? $items : array();
	}

	/**
	 * Einträge nach Gruppe sortiert.
	 *
	 * @param bool $include_inactive Auch Entwürfe.
	 * @return array<string, WP_Post[]>
	 */
	public static function get_grouped( $include_inactive = false ) {
		$grouped = array();

		foreach ( self::get_items( $include_inactive ) as $item ) {
			$group = self::get_group( $item->ID );
			$group = $group ? $group : __( 'General', 'riict-servicedesk' );

			if ( ! isset( $grouped[ $group ] ) ) {
				$grouped[ $group ] = array();
			}

			$grouped[ $group ][] = $item;
		}

		ksort( $grouped );

		return $grouped;
	}

	/**
	 * Ist die ID ein gültiger, aktiver Katalogeintrag?
	 *
	 * @param int $item_id Eintrags-ID.
	 * @return bool
	 */
	public static function is_valid( $item_id ) {
		$item = get_post( absint( $item_id ) );

		return $item instanceof WP_Post
			&& self::POST_TYPE === $item->post_type
			&& 'publish' === $item->post_status;
	}

	/* =========================================================
	   EIGENSCHAFTEN
	   ========================================================= */

	public static function get_group( $item_id ) {
		return (string) get_post_meta( absint( $item_id ), self::META_GROUP, true );
	}

	public static function get_category( $item_id ) {
		return (string) get_post_meta( absint( $item_id ), self::META_CATEGORY, true );
	}

	public static function get_priority( $item_id ) {
		$priority = (string) get_post_meta( absint( $item_id ), self::META_PRIORITY, true );

		return $priority ? $priority : (string) riict_servicedesk_get_option( 'default_priority' );
	}

	public static function get_approver( $item_id ) {
		return absint( get_post_meta( absint( $item_id ), self::META_APPROVER, true ) );
	}

	public static function get_icon( $item_id ) {
		$icon = (string) get_post_meta( absint( $item_id ), self::META_ICON, true );

		return $icon ? $icon : 'dashicons-portfolio';
	}

	/**
	 * Braucht dieser Eintrag eine Genehmigung?
	 *
	 * @param int $item_id Eintrags-ID.
	 * @return bool
	 */
	public static function needs_approval( $item_id ) {
		return '1' === (string) get_post_meta( absint( $item_id ), self::META_APPROVAL, true );
	}

	/**
	 * Felddefinitionen eines Eintrags.
	 *
	 * @param int $item_id Eintrags-ID.
	 * @return array
	 */
	public static function get_fields( $item_id ) {
		$fields = get_post_meta( absint( $item_id ), self::META_FIELDS, true );

		return is_array( $fields ) ? $fields : array();
	}

	/* =========================================================
	   VERWALTUNG
	   ========================================================= */

	/**
	 * Legt einen Katalogeintrag an oder aktualisiert ihn.
	 *
	 * @param array $data  Formulardaten.
	 * @param int   $item_id Vorhandener Eintrag oder 0.
	 * @return int|WP_Error
	 */
	public static function save_item( $data, $item_id = 0 ) {
		if ( ! current_user_can( 'riict_servicedesk_manage_catalog' ) ) {
			return new WP_Error( 'riict_servicedesk_denied', __( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$title = isset( $data['item_title'] ) ? sanitize_text_field( wp_unslash( $data['item_title'] ) ) : '';

		if ( '' === trim( $title ) ) {
			return new WP_Error( 'riict_servicedesk_no_title', __( 'Please enter a title.', 'riict-servicedesk' ) );
		}

		$description = isset( $data['item_description'] ) ? sanitize_textarea_field( wp_unslash( $data['item_description'] ) ) : '';
		$active      = ! empty( $data['item_active'] );

		$args = array(
			'post_title'   => $title,
			'post_content' => $description,
			'post_type'    => self::POST_TYPE,
			'post_status'  => $active ? 'publish' : 'draft',
			'menu_order'   => isset( $data['item_order'] ) ? absint( $data['item_order'] ) : 0,
		);

		$item_id = absint( $item_id );

		if ( $item_id && self::POST_TYPE === get_post_type( $item_id ) ) {
			$args['ID'] = $item_id;
			$result     = wp_update_post( $args, true );
		} else {
			$result = wp_insert_post( $args, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$item_id = (int) $result;

		// --- Eigenschaften ---
		$category = isset( $data['item_category'] ) ? sanitize_key( wp_unslash( $data['item_category'] ) ) : '';

		if ( $category && ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $category, 'riict_servicedesk_category' ) ) {
			$category = '';
		}

		update_post_meta( $item_id, self::META_CATEGORY, $category );

		$priority = isset( $data['item_priority'] ) ? sanitize_key( wp_unslash( $data['item_priority'] ) ) : '';

		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority, 'riict_servicedesk_priority' ) ) {
			$priority = (string) riict_servicedesk_get_option( 'default_priority' );
		}

		update_post_meta( $item_id, self::META_PRIORITY, $priority );

		$approver = isset( $data['item_approver'] ) ? absint( $data['item_approver'] ) : 0;

		if ( $approver && ! get_userdata( $approver ) ) {
			$approver = 0;
		}

		update_post_meta( $item_id, self::META_APPROVER, $approver );
		update_post_meta( $item_id, self::META_APPROVAL, empty( $data['item_approval'] ) ? '0' : '1' );
		update_post_meta( $item_id, self::META_GROUP, isset( $data['item_group'] ) ? sanitize_text_field( wp_unslash( $data['item_group'] ) ) : '' );
		update_post_meta( $item_id, self::META_ICON, isset( $data['item_icon'] ) ? sanitize_html_class( wp_unslash( $data['item_icon'] ) ) : '' );

		// --- Felder ---
		update_post_meta( $item_id, self::META_FIELDS, RIICT_Servicedesk_Fields::sanitize_definition( $data ) );

		return $item_id;
	}

	/**
	 * Löscht einen Katalogeintrag.
	 *
	 * @param int $item_id Eintrags-ID.
	 * @return bool
	 */
	public static function delete_item( $item_id ) {
		if ( ! current_user_can( 'riict_servicedesk_manage_catalog' ) ) {
			return false;
		}

		$item_id = absint( $item_id );

		if ( ! $item_id || self::POST_TYPE !== get_post_type( $item_id ) ) {
			return false;
		}

		return (bool) wp_delete_post( $item_id, true );
	}

	/* =========================================================
	   ANFORDERUNG EINREICHEN
	   ========================================================= */

	/**
	 * Verarbeitet das Katalogformular.
	 */
	public function process_request() {
		if ( empty( $_POST['riict_servicedesk_catalog_submit'] ) ) {
			return;
		}

		$item_id = absint( $_POST['riict_servicedesk_catalog_submit'] );

		$nonce = isset( $_POST['riict_servicedesk_catalog_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_catalog_nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'riict_servicedesk_catalog_' . $item_id ) ) {
			self::redirect_back( $item_id, 'nonce' );
		}

		if ( ! is_user_logged_in() ) {
			self::redirect_back( $item_id, 'login' );
		}

		if ( ! current_user_can( 'riict_servicedesk_create_tickets' ) && ! current_user_can( 'edit_posts' ) ) {
			self::redirect_back( $item_id, 'denied' );
		}

		if ( '1' !== (string) riict_servicedesk_get_option( 'requests_enabled' ) || ! self::is_valid( $item_id ) ) {
			self::redirect_back( $item_id, 'item' );
		}

		$spam = RIICT_Servicedesk_Security::check_honeypot();

		if ( is_wp_error( $spam ) ) {
			self::store_error( $spam->get_error_message() );
			self::redirect_back( $item_id, 'spam' );
		}

		$rate = RIICT_Servicedesk_Security::check_rate_limit( 'ticket' );

		if ( is_wp_error( $rate ) ) {
			self::store_error( $rate->get_error_message() );
			self::redirect_back( $item_id, 'rate' );
		}

		$result = self::create_from_item( $item_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( is_wp_error( $result ) ) {
			self::store_error( $result->get_error_message() );
			self::redirect_back( $item_id, 'fields' );
		}

		wp_safe_redirect( add_query_arg( 'riict_servicedesk_updated', 'created', (string) get_permalink( $result ) ) );
		exit;
	}

	/**
	 * Erzeugt einen Service Request aus einem Katalogeintrag.
	 *
	 * @param int   $item_id Eintrags-ID.
	 * @param array $input   Formulardaten.
	 * @return int|WP_Error Vorgangs-ID.
	 */
	public static function create_from_item( $item_id, $input ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Wird nur aus process_request() aufgerufen, die zuvor den Nonce prüft.
		$item = get_post( $item_id );

		if ( ! $item ) {
			return new WP_Error( 'riict_servicedesk_no_item', __( 'Catalogue item not found.', 'riict-servicedesk' ) );
		}

		$fields = self::get_fields( $item_id );
		$values = isset( $input['riict_servicedesk_field'] ) ? (array) wp_unslash( $input['riict_servicedesk_field'] ) : array();

		$clean = RIICT_Servicedesk_Fields::validate( $fields, $values );

		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$note = isset( $input['riict_servicedesk_note'] ) ? sanitize_textarea_field( wp_unslash( $input['riict_servicedesk_note'] ) ) : '';

		// Inhalt aus den Feldwerten aufbauen, damit der Vorgang auch ohne
		// Feld-Momentaufnahme lesbar ist (Mail, Export, Suche).
		$body = RIICT_Servicedesk_Fields::to_text( $fields, $clean );

		if ( '' !== trim( $note ) ) {
			$body .= "\n\n" . __( 'Note:', 'riict-servicedesk' ) . "\n" . $note;
		}

		if ( '' === trim( $body ) ) {
			$body = wp_strip_all_tags( $item->post_content );
		}

		$title = sprintf(
			/* translators: %s: catalogue item name */
			__( 'Request: %s', 'riict-servicedesk' ),
			$item->post_title
		);

		$ticket_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => riict_servicedesk_sanitize_content( wpautop( esc_html( $body ) ) ),
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => get_current_user_id(),
				// Keine WordPress-Kommentare auf Vorgängen; die Unterhaltung
				// läuft über die Antworten des Plugins.
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_name'    => sanitize_title( $item->post_name . '-' . wp_generate_password( 6, false, false ) ),
			),
			true
		);

		if ( is_wp_error( $ticket_id ) ) {
			return $ticket_id;
		}

		$ticket_id = (int) $ticket_id;

		update_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, '1' );
		update_post_meta( $ticket_id, self::META_ITEM, $item_id );
		update_post_meta( $ticket_id, '_riict_servicedesk_source', 'catalog' );

		RIICT_Servicedesk_Record_Types::set_type( $ticket_id, RIICT_Servicedesk_Record_Types::REQUEST );

		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, 'neu', 'riict_servicedesk_status' );
		RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, self::get_priority( $item_id ), 'riict_servicedesk_priority' );

		$category = self::get_category( $item_id );

		if ( $category ) {
			RIICT_Servicedesk_Taxonomies::set_term( $ticket_id, $category, 'riict_servicedesk_category' );
		}

		RIICT_Servicedesk_Fields::save( $ticket_id, $fields, $clean );

		if ( RIICT_Servicedesk_Attachments::enabled() && ! empty( $_FILES['riict_servicedesk_attachments'] ) ) {
			RIICT_Servicedesk_Attachments::handle_upload( 'riict_servicedesk_attachments', $ticket_id, 0, true );
		}

		do_action( 'riict_servicedesk_ticket_created', $ticket_id );

		// Genehmigung anfordern, sofern der Eintrag das vorsieht.
		if ( self::needs_approval( $item_id ) ) {
			RIICT_Servicedesk_Approvals::request( $ticket_id );
		}

		return $ticket_id;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * [riict_servicedesk_catalog]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_catalog( $atts ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Liest nur den gewählten Katalogeintrag aus der URL.
		$atts = shortcode_atts(
			array(
				'group'   => '',
				'columns' => 3,
			),
			$atts,
			'riict_servicedesk_catalog'
		);

		if ( '1' !== (string) riict_servicedesk_get_option( 'requests_enabled' ) ) {
			return '';
		}

		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in to use the service catalogue.', 'riict-servicedesk' ) . '</p>';
		}

		$selected = isset( $_GET['riict_servicedesk_item'] ) ? absint( $_GET['riict_servicedesk_item'] ) : 0;

		ob_start();

		if ( $selected && self::is_valid( $selected ) ) {
			$item    = get_post( $selected );
			$fields  = self::get_fields( $selected );
			$message = self::pull_error();

			include RIICT_SERVICEDESK_DIR . 'templates/catalog-item.php';
		} else {
			$grouped     = self::get_grouped();
			$filter      = sanitize_text_field( $atts['group'] );
			$columns     = max( 1, min( 4, (int) $atts['columns'] ) );
			$message     = self::pull_error();

			include RIICT_SERVICEDESK_DIR . 'templates/catalog.php';
		}

		return ob_get_clean();
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Weiterleitung zurück zum Formular.
	 *
	 * @param int    $item_id Eintrags-ID.
	 * @param string $error   Fehlercode.
	 */
	private static function redirect_back( $item_id, $error ) {
		$url = wp_get_referer();
		$url = $url ? $url : home_url( '/' );
		$url = remove_query_arg( array( 'riict_servicedesk_error', 'riict_servicedesk_updated' ), $url );
		$url = add_query_arg(
			array(
				'riict_servicedesk_item'  => absint( $item_id ),
				'riict_servicedesk_error' => $error,
			),
			$url
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Merkt eine Fehlermeldung für die nächste Anzeige vor.
	 *
	 * @param string $message Meldung.
	 */
	private static function store_error( $message ) {
		set_transient( 'riict_servicedesk_catalog_err_' . get_current_user_id(), wp_strip_all_tags( $message ), MINUTE_IN_SECONDS );
	}

	/**
	 * Holt und löscht die gemerkte Fehlermeldung.
	 *
	 * @return string
	 */
	public static function pull_error() {
		$key     = 'riict_servicedesk_catalog_err_' . get_current_user_id();
		$message = get_transient( $key );

		if ( $message ) {
			delete_transient( $key );
		}

		return is_string( $message ) ? $message : '';
	}
}
