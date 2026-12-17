<?php
/**
 * Hauptklasse.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Servicedesk {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->init();
	}

	private function init() {
		new RIICT_Servicedesk_Compat();
		new RIICT_Servicedesk_Pages();
		new RIICT_Servicedesk_Setup();
		new RIICT_Servicedesk_Roles();
		new RIICT_Servicedesk_Users();
		new RIICT_Servicedesk_Record_Types();
		new RIICT_Servicedesk_Taxonomies();
		new RIICT_Servicedesk_Meta_Boxes();
		new RIICT_Servicedesk_Comments();
		new RIICT_Servicedesk_Workflow();
		new RIICT_Servicedesk_Query();
		new RIICT_Servicedesk_Notifications();
		new RIICT_Servicedesk_Attachments();
		new RIICT_Servicedesk_Rest();
		new RIICT_Servicedesk_Mail_Inbox();
		new RIICT_Servicedesk_Catalog();
		new RIICT_Servicedesk_Approvals();
		new RIICT_Servicedesk_Changes();
		new RIICT_Servicedesk_Problems();
		new RIICT_Servicedesk_Sla();
		new RIICT_Servicedesk_Api();
		new RIICT_Servicedesk_Reports();
		new RIICT_Servicedesk_Calendar();
		new RIICT_Servicedesk_Frontend_Admin();
		new RIICT_Servicedesk_Docs();
		new RIICT_Servicedesk_Doc_Content();
		new RIICT_Servicedesk_Frontend();

		if ( is_admin() ) {
			new RIICT_Servicedesk_Admin();
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
		add_filter( 'body_class', array( $this, 'add_body_classes' ) );
	}

	/**
	 * Body-Klassen für Servicedesk-Seiten.
	 *
	 * Das Theme kann darüber seinen Inhaltsbereich gezielt breiter machen,
	 * ohne alle anderen Seiten der Website zu beeinflussen. Zusätzlich gibt es
	 * eine Klasse je Shortcode, damit einzelne Ansichten gezielt gestylt
	 * werden können.
	 *
	 * @param array $classes Vorhandene Body-Klassen.
	 * @return array
	 */
	public function add_body_classes( $classes ) {
		if ( ! $this->needs_assets() ) {
			return $classes;
		}

		$classes[] = 'riict-servicedesk-page';

		$post = get_post();

		if ( $post instanceof WP_Post ) {
			foreach ( $this->frontend_shortcodes() as $shortcode ) {
				if ( has_shortcode( $post->post_content, $shortcode ) ) {
					$view = str_replace( array( 'riict_servicedesk_', '_' ), array( '', '-' ), $shortcode );
					$classes[] = 'riict-servicedesk-view-' . $view;
				}
			}
		}

		return array_values( array_unique( $classes ) );
	}

	/**
	 * Shortcodes, die eine Servicedesk-Ansicht erzeugen.
	 *
	 * @return array
	 */
	private function frontend_shortcodes() {
		return array(
			'riict_servicedesk_ticket_form',
			'riict_servicedesk_ticket_list',
			'riict_servicedesk_ticket_single',
			'riict_servicedesk_admin',
			'riict_servicedesk_catalog',
			'riict_servicedesk_change_form',
			'riict_servicedesk_change_calendar',
			'riict_servicedesk_approvals',
			'riict_servicedesk_docs',
			'riict_servicedesk_quickstart',
			'riict_servicedesk_kurzanleitung',
			'riict_servicedesk_bedienung',
			'riict_servicedesk_konfiguration',
			'riict_servicedesk_installation',
			'riict_servicedesk_shortcodes_doc',
			'riict_servicedesk_uebersetzung',
			'riict_servicedesk_wordpress_beschreibung',
			'riict_servicedesk_beschreibung',
			'riict_servicedesk_anwender',
			'riict_servicedesk_schnellstart',
		);
	}

	/**
	 * Frontend-Assets.
	 *
	 * Werden nur geladen, wenn auf der Seite tatsächlich ein Ticket bzw. ein
	 * Servicedesk-Shortcode vorkommt.
	 */
	public function enqueue_frontend_assets() {
		if ( ! $this->needs_assets() ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style(
			'riict-servicedesk',
			RIICT_SERVICEDESK_URL . 'assets/css/servicedesk.css',
			array( 'dashicons' ),
			RIICT_SERVICEDESK_VERSION
		);

		if ( self::dark_mode_enabled() ) {
			wp_enqueue_style(
				'riict-servicedesk-dark',
				RIICT_SERVICEDESK_URL . 'assets/css/servicedesk-dark.css',
				array( 'riict-servicedesk' ),
				RIICT_SERVICEDESK_VERSION
			);

			// Das Farbschema muss vor dem ersten Paint stehen. Ein inhaltsloses,
			// im Header ausgegebenes Handle erlaubt wp_add_inline_script() ohne
			// eigenes Script-Tag im Template.
			wp_register_script( 'riict-servicedesk-theme-init', false, array(), RIICT_SERVICEDESK_VERSION, false );
			wp_enqueue_script( 'riict-servicedesk-theme-init' );
			wp_add_inline_script(
				'riict-servicedesk-theme-init',
				'(function(){try{var s=localStorage.getItem("riict-servicedesk-theme")||"auto";var d=s==="dark"||(s!=="light"&&window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches);document.documentElement.setAttribute("data-riict-servicedesk-theme",d?"dark":"light");}catch(e){}})();'
			);
		}

		wp_enqueue_script(
			'riict-servicedesk',
			RIICT_SERVICEDESK_URL . 'assets/js/servicedesk.js',
			array( 'jquery' ),
			RIICT_SERVICEDESK_VERSION,
			true
		);

		$post = get_post();

		if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'riict_servicedesk_admin' ) ) {
			wp_enqueue_script( 'riict-servicedesk-admin', RIICT_SERVICEDESK_URL . 'assets/js/servicedesk-admin.js', array(), RIICT_SERVICEDESK_VERSION, true );
		}

		wp_localize_script(
			'riict-servicedesk',
			'riict_servicedesk_ajax',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'riict_servicedesk_nonce' ),
				'i18n'     => array(
					'required'   => __( 'Please fill in every required field.', 'riict-servicedesk' ),
					'sending'    => __( 'Sending …', 'riict-servicedesk' ),
					'submit'     => __( 'Create ticket', 'riict-servicedesk' ),
					'generic'    => __( 'Something went wrong.', 'riict-servicedesk' ),
					'connection' => __( 'Connection error. Please try again.', 'riict-servicedesk' ),
					'themeLabel'  => __( 'Colour scheme', 'riict-servicedesk' ),
					'themeSystem' => __( 'System', 'riict-servicedesk' ),
					'themeLight'  => __( 'Light', 'riict-servicedesk' ),
					'themeDark'   => __( 'Dark', 'riict-servicedesk' ),
					'confirm'      => __( 'Really save the changes?', 'riict-servicedesk' ),
					/* translators: %d: the highest number of files allowed. Please keep the placeholder. */
					'tooManyFiles' => __( 'At most %d files are allowed.', 'riict-servicedesk' ),
					/* translators: %s: file name, %m: the largest file size allowed. Please keep both placeholders. */
					'fileTooLarge' => __( 'The file "%s" is too large (at most %m).', 'riict-servicedesk' ),
				),
			)
		);
	}

	/**
	 * Ist der Dark-Mode aktiv?
	 *
	 * @return bool
	 */
	private static function dark_mode_enabled() {
		/**
		 * Dark-Mode abschalten (z. B. wenn das Theme ihn selbst regelt).
		 *
		 * @param bool $enabled
		 */
		return (bool) apply_filters( 'riict_servicedesk_dark_mode', true );
	}

	/**
	 * Braucht die aktuelle Seite die Assets?
	 *
	 * @return bool
	 */
	private function needs_assets() {
		if ( is_singular( 'post' ) && riict_servicedesk_is_ticket( get_queried_object_id() ) ) {
			return true;
		}

		$post = get_post();

		if ( $post instanceof WP_Post ) {
			foreach ( $this->frontend_shortcodes() as $shortcode ) {
				if ( has_shortcode( $post->post_content, $shortcode ) ) {
					return true;
				}
			}
		}

		/**
		 * Assets erzwingen (z. B. bei Einbindung über Widgets oder Templates).
		 *
		 * @param bool $needed
		 */
		return (bool) apply_filters( 'riict_servicedesk_enqueue_frontend_assets', false );
	}

	/**
	 * Admin-Assets.
	 *
	 * @param string $hook Aktuelle Admin-Seite.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Welche Bildschirme dem Plugin gehören, weiß die Admin-Klasse: sie hat
		// die Hook-Suffixe bei der Registrierung des Menüs eingesammelt. Feste
		// Namen wären hier falsch, weil WordPress den Namen einer Unterseite aus
		// dem Titel des Hauptmenüs bildet – und der ist frei benennbar.
		$is_plugin_page = RIICT_Servicedesk_Admin::is_plugin_screen( $hook );
		$is_post_screen = in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true );

		if ( ! $is_plugin_page && ! $is_post_screen ) {
			return;
		}

		wp_enqueue_style( 'riict-servicedesk-admin', RIICT_SERVICEDESK_URL . 'assets/css/servicedesk.css', array(), RIICT_SERVICEDESK_VERSION );

		// Der Feldbaukasten des Katalogs wird im Backend nicht verwendet;
		// das Skript dient dort nur noch möglichen künftigen Reitern.
		if ( $is_plugin_page ) {
			wp_enqueue_script( 'riict-servicedesk-admin', RIICT_SERVICEDESK_URL . 'assets/js/servicedesk-admin.js', array(), RIICT_SERVICEDESK_VERSION, true );
		}
	}

	/**
	 * Upgrade-Routine.
	 */
	public function maybe_upgrade() {
		/*
		 * Zweiter Anlauf für die Übernahme aus Version 3.x: Wer den
		 * Plugin-Ordner per FTP ersetzt, löst keinen Aktivierungshaken aus.
		 */
		if ( RIICT_Servicedesk_Migrate::is_pending() ) {
			RIICT_Servicedesk_Migrate::run();
		}

		// Nachbesserung für alle, die 4.0 schon installiert hatten: dort
		// wurden Einstellungen unter dem alten Präfix abgelegt.
		RIICT_Servicedesk_Migrate::reconcile_option_prefix();

		$installed = get_option( 'riict_servicedesk_version', '0' );

		if ( version_compare( $installed, RIICT_SERVICEDESK_VERSION, '>=' ) ) {
			return;
		}

		// v1 hat Verlaufskommentare mitgezählt – Zähler neu berechnen lassen.
		if ( version_compare( $installed, '2.0.0', '<' ) ) {
			$this->recount_ticket_comments();
		}

		// 4.1 hält den ersten Abschluss dauerhaft fest; für den Bestand wird
		// er aus den vorhandenen Zeitstempeln nachgetragen, sonst fehlte der
		// Auswertung die ganze Vergangenheit.
		if ( version_compare( $installed, '4.1.0', '<' ) ) {
			$this->backfill_first_resolved();
		}

		RIICT_Servicedesk_Taxonomies::install_default_terms();
		RIICT_Servicedesk_Attachments::protect_directory();
		RIICT_Servicedesk_Roles::install();
		RIICT_Servicedesk_Record_Types::install_terms();
		RIICT_Servicedesk_Mail_Inbox::reschedule();

		update_option( 'riict_servicedesk_version', RIICT_SERVICEDESK_VERSION );
	}

	/**
	 * Trägt den ersten Abschluss für vorhandene Vorgänge nach.
	 *
	 * Quelle ist der jeweils vorhandene Zeitstempel: ein noch gelöster
	 * Vorgang trägt resolved_date, ein geschlossener closed_date.
	 */
	private function backfill_first_resolved() {
		global $wpdb;

		foreach ( array( '_riict_servicedesk_resolved_date', '_riict_servicedesk_closed_date' ) as $source ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->postmeta} ( post_id, meta_key, meta_value )
					 SELECT src.post_id, %s, src.meta_value
					   FROM {$wpdb->postmeta} src
					  WHERE src.meta_key = %s
					    AND src.meta_value <> ''
					    AND NOT EXISTS (
					        SELECT 1 FROM {$wpdb->postmeta} have
					         WHERE have.post_id = src.post_id
					           AND have.meta_key = %s
					    )",
					RIICT_Servicedesk_Workflow::META_FIRST_RESOLVED,
					$source,
					RIICT_Servicedesk_Workflow::META_FIRST_RESOLVED
				)
			);
		}
	}

	/**
	 * Kommentarzähler aller Tickets neu berechnen.
	 */
	private function recount_ticket_comments() {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array(
					array(
						'taxonomy' => 'riict_servicedesk_status',
						'operator' => 'EXISTS',
					),
				),
			)
		);

		foreach ( $ids as $id ) {
			wp_update_comment_count_now( $id );
		}
	}
}
