<?php
/**
 * Die Seiten des Servicedesks: anlegen, finden, kenntlich machen.
 *
 * Das Plugin bringt seine Oberfläche über Shortcodes mit, braucht dafür aber
 * WordPress-Seiten. Die von Hand anzulegen ist bei einer Neueinrichtung die
 * lästigste Arbeit und die fehleranfälligste: ein Tippfehler im Shortcode, und
 * die Seite bleibt leer, ohne eine Fehlermeldung.
 *
 * Darum legt diese Klasse sie an. Jede angelegte Seite trägt ein Metafeld mit
 * ihrem Schlüssel — daran erkennt das Plugin sie wieder, auch wenn jemand
 * Titel oder Adresse ändert, und daran hängt auch die Kennzeichnung in der
 * Seitenliste von WordPress.
 *
 * Angefasst wird nichts, was schon existiert: Eine Seite, die der Kunde selbst
 * angelegt hat, wird erkannt und übernommen, nicht überschrieben.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Pages {

	/** Metafeld mit dem Schlüssel der Seite. */
	const META_KEY = '_riict_servicedesk_page';

	/** Option mit der Zuordnung Schlüssel => Seiten-ID. */
	const OPTION = 'riict_servicedesk_pages';

	public function __construct() {
		add_action( 'admin_post_riict_servicedesk_create_pages', array( __CLASS__, 'handle_create_missing' ) );

		// Kennzeichnung in der Seitenliste.
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
		add_filter( 'views_edit-page', array( __CLASS__, 'list_view_link' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_page_list' ) );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
	}

	/* =========================================================
	   DEFINITION
	   ========================================================= */

	/**
	 * Alle Seiten, die das Plugin kennt.
	 *
	 * Der Schlüssel ist dauerhaft und darf sich nie ändern — er steht in der
	 * Datenbank. Titel und Slug sind nur die Vorschläge für die Neuanlage.
	 *
	 * @return array<string, array>
	 */
	public static function definitions() {
		$pages = array(

			'incident' => array(
				'title'     => __( 'Report an incident', 'riict-servicedesk' ),
				'slug'      => 'stoerung-melden',
				'shortcode' => '[riict_servicedesk_ticket_form type="incident"]',
				'audience'  => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'The quickest route for a user who has a problem.', 'riict-servicedesk' ),
				'menu'      => true,
			),

			'catalog' => array(
				'title'     => __( 'Service catalogue', 'riict-servicedesk' ),
				'slug'      => 'servicekatalog',
				'shortcode' => '[riict_servicedesk_catalog]',
				'audience'  => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'For everything that is requested rather than reported.', 'riict-servicedesk' ),
				'menu'      => true,
				'requires'  => 'requests_enabled',
				'option'    => 'riict_servicedesk_catalog_page_id',
			),

			'list' => array(
				'title'     => __( 'My records', 'riict-servicedesk' ),
				'slug'      => 'meine-vorgaenge',
				'shortcode' => '[riict_servicedesk_ticket_list show_filters="true"]',
				'audience'  => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'Everybody only sees what concerns them.', 'riict-servicedesk' ),
				'menu'      => true,
			),

			'approvals' => array(
				'title'     => __( 'My approvals', 'riict-servicedesk' ),
				'slug'      => 'meine-genehmigungen',
				'shortcode' => '[riict_servicedesk_approvals]',
				'audience'  => __( 'Approvers only', 'riict-servicedesk' ),
				'note'      => __( 'Empty while nothing is pending – it can stay linked.', 'riict-servicedesk' ),
				'menu'      => true,
			),

			'change_form' => array(
				'title'     => __( 'Submit a change', 'riict-servicedesk' ),
				'slug'      => 'change-erfassen',
				'shortcode' => '[riict_servicedesk_change_form]',
				'audience'  => __( 'Internal', 'riict-servicedesk' ),
				'note'      => __( 'For the IT team only.', 'riict-servicedesk' ),
				'menu'      => false,
				'requires'  => 'changes_enabled',
			),

			'change_calendar' => array(
				'title'     => __( 'Change calendar', 'riict-servicedesk' ),
				'slug'      => 'change-kalender',
				'shortcode' => '[riict_servicedesk_change_calendar]',
				'audience'  => __( 'Internal', 'riict-servicedesk' ),
				'note'      => __( 'Shows overlaps and freeze periods at a glance.', 'riict-servicedesk' ),
				'menu'      => false,
				'requires'  => 'changes_enabled',
			),

			'admin' => array(
				'title'     => __( 'Servicedesk administration', 'riict-servicedesk' ),
				'slug'      => 'servicedesk-verwaltung',
				'shortcode' => '[riict_servicedesk_admin]',
				'audience'  => __( 'Do not link', 'riict-servicedesk' ),
				'note'      => __( 'Give the URL to the customer administrators directly.', 'riict-servicedesk' ),
				'menu'      => false,
				'option'    => 'riict_servicedesk_admin_page_id',
			),
		);

		/**
		 * Die Seiten, die das Plugin anlegen und erkennen kann.
		 *
		 * @param array<string, array> $pages Schlüssel => Definition.
		 */
		return apply_filters( 'riict_servicedesk_pages', $pages );
	}

	/**
	 * Ist diese Seite nach den Einstellungen überhaupt sinnvoll?
	 *
	 * @param array $definition Definition.
	 * @return bool
	 */
	public static function is_relevant( array $definition ) {
		if ( empty( $definition['requires'] ) ) {
			return true;
		}

		return '1' === (string) riict_servicedesk_get_option( $definition['requires'] );
	}

	/* =========================================================
	   FINDEN
	   ========================================================= */

	/**
	 * Die Zuordnung Schlüssel => Seiten-ID, um gelöschte Einträge bereinigt.
	 *
	 * @return array<string, int>
	 */
	public static function map() {
		$stored = get_option( self::OPTION );
		$stored = is_array( $stored ) ? $stored : array();
		$clean  = array();

		foreach ( $stored as $key => $page_id ) {
			$page_id = absint( $page_id );
			$post    = $page_id ? get_post( $page_id ) : null;

			if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
				continue;
			}

			$clean[ (string) $key ] = $page_id;
		}

		if ( count( $clean ) !== count( $stored ) ) {
			update_option( self::OPTION, $clean );
		}

		return $clean;
	}

	/**
	 * Die Seiten-ID zu einem Schlüssel.
	 *
	 * Zuerst die Zuordnung, dann das Metafeld, dann der Shortcode im Inhalt —
	 * so wird auch eine Seite gefunden, die der Kunde selbst angelegt hat.
	 *
	 * @param string $key Schlüssel.
	 * @return int 0, wenn es keine gibt.
	 */
	public static function page_id( $key ) {
		$map = self::map();

		if ( isset( $map[ $key ] ) ) {
			return $map[ $key ];
		}

		$found = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		if ( $found ) {
			self::remember( $key, (int) $found[0] );

			return (int) $found[0];
		}

		$definitions = self::definitions();

		if ( ! isset( $definitions[ $key ] ) ) {
			return 0;
		}

		$page_id = self::find_by_shortcode( $definitions[ $key ]['shortcode'] );

		if ( $page_id ) {
			// Übernehmen, nicht überschreiben: nur markieren.
			update_post_meta( $page_id, self::META_KEY, $key );
			self::remember( $key, $page_id );
		}

		return $page_id;
	}

	/**
	 * Sucht eine Seite, die diesen Shortcode enthält.
	 *
	 * @param string $shortcode Shortcode mit Klammern und Attributen.
	 * @return int
	 */
	private static function find_by_shortcode( $shortcode ) {
		if ( ! preg_match( '/\[([a-z0-9_]+)/', $shortcode, $m ) ) {
			return 0;
		}

		$needle = '[' . $m[1];

		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				's'              => $needle,
			)
		);

		foreach ( $pages as $page ) {
			if ( has_shortcode( $page->post_content, $m[1] ) ) {
				return (int) $page->ID;
			}
		}

		return 0;
	}

	/**
	 * Merkt sich eine Zuordnung und pflegt die Einzeloption, falls es eine gibt.
	 *
	 * @param string $key     Schlüssel.
	 * @param int    $page_id Seiten-ID.
	 */
	private static function remember( $key, $page_id ) {
		$map         = self::map();
		$map[ $key ] = absint( $page_id );

		update_option( self::OPTION, $map );

		$definitions = self::definitions();

		if ( ! empty( $definitions[ $key ]['option'] ) ) {
			update_option( $definitions[ $key ]['option'], absint( $page_id ) );
		}
	}

	/**
	 * Der Zustand jeder Seite — für die Übersicht und das Einrichtungssetup.
	 *
	 * @return array<string, array> Schlüssel => Definition plus id, url, exists, relevant.
	 */
	public static function status() {
		$out = array();

		foreach ( self::definitions() as $key => $definition ) {
			$page_id = self::page_id( $key );

			$out[ $key ] = array_merge(
				$definition,
				array(
					'id'       => $page_id,
					'url'      => $page_id ? (string) get_permalink( $page_id ) : '',
					'edit_url' => $page_id ? (string) get_edit_post_link( $page_id, 'raw' ) : '',
					'exists'   => (bool) $page_id,
					'relevant' => self::is_relevant( $definition ),
				)
			);
		}

		return $out;
	}

	/**
	 * Welche Seiten fehlen, obwohl sie nach den Einstellungen gebraucht werden.
	 *
	 * @return string[] Schlüssel.
	 */
	public static function missing() {
		$missing = array();

		foreach ( self::status() as $key => $page ) {
			if ( ! $page['exists'] && $page['relevant'] ) {
				$missing[] = $key;
			}
		}

		return $missing;
	}

	/* =========================================================
	   ANLEGEN
	   ========================================================= */

	/**
	 * Legt die angegebenen Seiten an, sofern sie fehlen.
	 *
	 * @param string[]|null $keys   Schlüssel; null bedeutet alle sinnvollen.
	 * @param int           $parent Übergeordnete Seite; 0 für keine.
	 * @return array{created: string[], existed: string[], failed: string[]}
	 */
	public static function create( $keys = null, $parent = 0 ) {
		$definitions = self::definitions();
		$keys        = null === $keys ? array_keys( $definitions ) : (array) $keys;

		$report = array(
			'created' => array(),
			'existed' => array(),
			'failed'  => array(),
		);

		foreach ( $keys as $key ) {
			$key = (string) $key;

			if ( ! isset( $definitions[ $key ] ) ) {
				continue;
			}

			if ( self::page_id( $key ) ) {
				$report['existed'][] = $key;
				continue;
			}

			$definition = $definitions[ $key ];

			$page_id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $definition['title'],
					'post_name'      => self::free_slug( $definition['slug'] ),
					'post_content'   => $definition['shortcode'],
					'post_parent'    => absint( $parent ),
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				),
				true
			);

			if ( is_wp_error( $page_id ) || ! $page_id ) {
				$report['failed'][] = $key;
				continue;
			}

			update_post_meta( $page_id, self::META_KEY, $key );
			self::remember( $key, (int) $page_id );

			$report['created'][] = $key;
		}

		/**
		 * Nach dem Anlegen von Seiten.
		 *
		 * @param array $report Was angelegt wurde, was schon da war.
		 */
		do_action( 'riict_servicedesk_pages_created', $report );

		return $report;
	}

	/**
	 * Ein Slug, der noch frei ist.
	 *
	 * wp_insert_post() würde selbst anhängen, aber dann hieße die Seite
	 * "servicekatalog-2", ohne dass jemand erfährt warum. Lieber selbst
	 * zählen und es in der Rückmeldung zeigen.
	 *
	 * @param string $slug Wunsch-Slug.
	 * @return string
	 */
	private static function free_slug( $slug ) {
		$slug = sanitize_title( $slug );
		$try  = $slug;
		$i    = 2;

		while ( get_page_by_path( $try ) instanceof WP_Post ) {
			$try = $slug . '-' . $i;
			++$i;

			if ( $i > 20 ) {
				break;
			}
		}

		return $try;
	}

	/**
	 * Legt eine übergeordnete Seite an, unter der die anderen einsortiert werden.
	 *
	 * @return int Seiten-ID oder 0.
	 */
	public static function create_parent() {
		$existing = self::page_id( 'parent' );

		if ( $existing ) {
			return $existing;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => riict_servicedesk_brand_name(),
				'post_name'      => self::free_slug( 'servicedesk' ),
				'post_content'   => '[riict_servicedesk_ticket_list show_filters="true"]',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return 0;
		}

		update_post_meta( $page_id, self::META_KEY, 'parent' );
		self::remember( 'parent', (int) $page_id );

		return (int) $page_id;
	}

	/**
	 * Legt über die Schaltfläche in der Dokumentation die fehlenden Seiten an.
	 */
	public static function handle_create_missing() {
		if ( ! current_user_can( 'riict_servicedesk_manage_settings' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		check_admin_referer( 'riict_servicedesk_create_pages' );

		$report = self::create( self::missing() );

		wp_safe_redirect(
			add_query_arg(
				'riict_servicedesk_pages_created',
				count( $report['created'] ),
				admin_url( 'admin.php?page=riict-servicedesk-docs' )
			)
		);
		exit;
	}

	/* =========================================================
	   KENNTLICH MACHEN IN DER SEITENLISTE
	   ========================================================= */

	/**
	 * Hängt "Servicedesk" hinter den Titel in der Seitenliste.
	 *
	 * Genau dafür gibt es display_post_states — so steht die Zugehörigkeit
	 * dort, wo WordPress sie erwartet, und nicht in einer eigenen Spalte, die
	 * die Liste bei anderen Beitragstypen verbreitert.
	 *
	 * @param string[] $states Bestehende Hinweise.
	 * @param WP_Post  $post   Beitrag.
	 * @return string[]
	 */
	public static function post_state( $states, $post ) {
		if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
			return $states;
		}

		$key = (string) get_post_meta( $post->ID, self::META_KEY, true );

		if ( '' === $key ) {
			return $states;
		}

		$definitions = self::definitions();
		$label       = isset( $definitions[ $key ]['audience'] ) ? $definitions[ $key ]['audience'] : '';

		$states['riict_servicedesk'] = '' === $label
			? riict_servicedesk_brand_name()
			: sprintf(
				/* translators: 1: the plugin display name, 2: who the page is for */
				_x( '%1$s – %2$s', 'page marker in the page list', 'riict-servicedesk' ),
				riict_servicedesk_brand_name(),
				$label
			);

		return $states;
	}

	/**
	 * Fügt der Seitenliste einen eigenen Filter hinzu.
	 *
	 * @param string[] $views Bestehende Ansichten.
	 * @return string[]
	 */
	public static function list_view_link( $views ) {
		$count = self::count_pages();

		if ( ! $count ) {
			return $views;
		}

		$active = isset( $_GET['riict_servicedesk_only'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$views['riict_servicedesk'] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
			esc_url( add_query_arg( array( 'post_type' => 'page', 'riict_servicedesk_only' => '1' ), admin_url( 'edit.php' ) ) ),
			$active ? ' class="current" aria-current="page"' : '',
			esc_html( riict_servicedesk_brand_name() ),
			(int) $count
		);

		return $views;
	}

	/**
	 * Schränkt die Seitenliste auf die Seiten des Plugins ein.
	 *
	 * @param WP_Query $query Abfrage.
	 */
	public static function filter_page_list( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! isset( $_GET['riict_servicedesk_only'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen instanceof WP_Screen || 'edit-page' !== $screen->id ) {
			return;
		}

		$query->set(
			'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				array(
					'key'     => self::META_KEY,
					'compare' => 'EXISTS',
				),
			)
		);
	}

	/**
	 * Wie viele Seiten des Plugins es gibt.
	 *
	 * @return int
	 */
	private static function count_pages() {
		$ids = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);

		return count( $ids );
	}

	/**
	 * Ergänzt in der Seitenliste einen Hinweis, welcher Shortcode darin steckt.
	 *
	 * @param string[] $actions Zeilenaktionen.
	 * @param WP_Post  $post    Beitrag.
	 * @return string[]
	 */
	public static function row_actions( $actions, $post ) {
		if ( ! $post instanceof WP_Post ) {
			return $actions;
		}

		$key = (string) get_post_meta( $post->ID, self::META_KEY, true );

		if ( '' === $key ) {
			return $actions;
		}

		$definitions = self::definitions();

		if ( empty( $definitions[ $key ]['shortcode'] ) ) {
			return $actions;
		}

		$actions['riict_servicedesk'] = '<span class="riict-servicedesk-muted"><code>' . esc_html( $definitions[ $key ]['shortcode'] ) . '</code></span>';

		return $actions;
	}
}
