<?php
/**
 * Rollen & Berechtigungen.
 *
 * Bis v2.1 hing der Agentenstatus an "edit_others_posts" – wer Tickets
 * bearbeiten sollte, brauchte also die Rolle Redakteur und damit Zugriff auf
 * sämtliche Beiträge, Seiten und die Mediathek. Ab v2.2 gibt es eigene
 * Capabilities und eigene Rollen; die Meta-Caps edit_post/read_post/delete_post
 * werden für Tickets darauf abgebildet.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Roles {

	const ROLE_CUSTOMER = 'riict_servicedesk_customer';
	const ROLE_AGENT    = 'riict_servicedesk_agent';
	const ROLE_MANAGER  = 'riict_servicedesk_manager';

	public function __construct() {
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_meta_cap' ), 10, 4 );
		add_action( 'admin_init', array( __CLASS__, 'lock_customers_out' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'filter_admin_bar' ) );
	}

	/* =========================================================
	   DEFINITION
	   ========================================================= */

	/**
	 * Alle Plugin-Capabilities.
	 *
	 * @return string[]
	 */
	public static function capabilities() {
		return array(
			'riict_servicedesk_create_tickets',  // Vorgänge anlegen
			'riict_servicedesk_view_tickets',    // Agentenansicht: alle Vorgänge sehen
			'riict_servicedesk_edit_tickets',    // Vorgänge bearbeiten
			'riict_servicedesk_assign_tickets',  // Bearbeiter zuweisen
			'riict_servicedesk_view_internal',   // Interne Notizen sehen
			'riict_servicedesk_create_changes',  // Changes erfassen
			'riict_servicedesk_approve',         // Genehmigungen entscheiden (auch als Vertretung)
			'riict_servicedesk_manage_catalog',  // Servicekatalog pflegen
			'riict_servicedesk_delete_tickets',  // Vorgänge/Anhänge löschen
			'riict_servicedesk_manage_settings', // Einstellungen ändern
		);
	}

	/**
	 * Capability-Sets je Rolle.
	 *
	 * @return array<string, string[]>
	 */
	public static function role_capabilities() {
		$customer = array( 'riict_servicedesk_create_tickets' );

		$agent = array_merge(
			$customer,
			array( 'riict_servicedesk_view_tickets', 'riict_servicedesk_edit_tickets', 'riict_servicedesk_assign_tickets', 'riict_servicedesk_view_internal', 'riict_servicedesk_create_changes' )
		);

		// Genehmigen darf ein Manager auch dann, wenn er nicht als Genehmiger
		// einer Kategorie hinterlegt ist – das ist die Vertretungsregelung.
		$manager = array_merge(
			$agent,
			array( 'riict_servicedesk_approve', 'riict_servicedesk_manage_catalog', 'riict_servicedesk_delete_tickets', 'riict_servicedesk_manage_settings' )
		);

		return array(
			self::ROLE_CUSTOMER => $customer,
			self::ROLE_AGENT    => $agent,
			self::ROLE_MANAGER  => $manager,
		);
	}

	/**
	 * Legt Rollen an und verteilt Capabilities auf bestehende Rollen.
	 *
	 * Idempotent – kann bei jeder Aktivierung und jedem Upgrade laufen.
	 */
	public static function install() {
		$sets = self::role_capabilities();

		$labels = array(
			self::ROLE_CUSTOMER => __( 'Servicedesk customer', 'riict-servicedesk' ),
			self::ROLE_AGENT    => __( 'Servicedesk agent', 'riict-servicedesk' ),
			self::ROLE_MANAGER  => __( 'Servicedesk manager', 'riict-servicedesk' ),
		);

		foreach ( $sets as $role_key => $caps ) {
			$caps_map = array( 'read' => true );

			foreach ( $caps as $cap ) {
				$caps_map[ $cap ] = true;
			}

			$role = get_role( $role_key );

			if ( ! $role ) {
				add_role( $role_key, $labels[ $role_key ], $caps_map );
				continue;
			}

			foreach ( $caps_map as $cap => $grant ) {
				$role->add_cap( $cap );
			}
		}

		// Bestandsrollen: Administratoren bekommen alles, Redakteure die
		// Agentenrechte – damit bestehende Installationen weiterlaufen.
		$admin = get_role( 'administrator' );

		if ( $admin ) {
			foreach ( self::capabilities() as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		$editor = get_role( 'editor' );

		if ( $editor ) {
			foreach ( $sets[ self::ROLE_AGENT ] as $cap ) {
				$editor->add_cap( $cap );
			}
		}
	}

	/**
	 * Entfernt die Plugin-Rollen und -Capabilities (Deinstallation).
	 */
	public static function uninstall() {
		foreach ( array( self::ROLE_CUSTOMER, self::ROLE_AGENT, self::ROLE_MANAGER ) as $role_key ) {
			remove_role( $role_key );
		}

		foreach ( wp_roles()->role_objects as $role ) {
			foreach ( self::capabilities() as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}

	/* =========================================================
	   META-CAP-MAPPING
	   ========================================================= */

	/**
	 * Bildet edit_post/read_post/delete_post auf die Ticket-Capabilities ab.
	 *
	 * Ohne dieses Mapping könnte ein riict_servicedesk_agent zwar riict_servicedesk_edit_tickets, aber kein
	 * current_user_can( 'edit_post', $ticket_id ), weil ihm edit_others_posts
	 * fehlt.
	 *
	 * @param string[] $caps    Ermittelte Primitive Caps.
	 * @param string   $cap     Angefragte Cap.
	 * @param int      $user_id Benutzer.
	 * @param array    $args    Argumente, [0] = Post-ID.
	 * @return string[]
	 */
	public static function map_meta_cap( $caps, $cap, $user_id, $args ) {
		$relevant = array( 'edit_post', 'read_post', 'delete_post', 'publish_post' );

		if ( ! in_array( $cap, $relevant, true ) || empty( $args[0] ) ) {
			return $caps;
		}

		$post_id = absint( $args[0] );
		$post    = get_post( $post_id );

		if ( ! $post || 'post' !== $post->post_type || ! riict_servicedesk_is_ticket( $post_id ) ) {
			return $caps;
		}

		$is_author = $user_id && (int) $post->post_author === (int) $user_id;

		switch ( $cap ) {
			case 'edit_post':
			case 'publish_post':
				if ( user_can( $user_id, 'riict_servicedesk_edit_tickets' ) ) {
					return array( 'riict_servicedesk_edit_tickets' );
				}
				break;

			case 'delete_post':
				if ( user_can( $user_id, 'riict_servicedesk_delete_tickets' ) ) {
					return array( 'riict_servicedesk_delete_tickets' );
				}
				break;

			case 'read_post':
				if ( user_can( $user_id, 'riict_servicedesk_view_tickets' ) ) {
					return array( 'riict_servicedesk_view_tickets' );
				}

				if ( $is_author ) {
					return array( 'read' );
				}

				$assigned = (int) get_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );

				if ( $assigned && $assigned === (int) $user_id ) {
					return array( 'read' );
				}
				break;
		}

		return $caps;
	}

	/* =========================================================
	   BACKEND-SPERRE
	   ========================================================= */

	/**
	 * Darf der Benutzer das Backend sehen?
	 *
	 * @return bool
	 */
	public static function may_use_admin() {
		return current_user_can( 'riict_servicedesk_view_tickets' )
			|| current_user_can( 'edit_posts' )
			|| current_user_can( 'manage_options' );
	}

	/**
	 * Sperrt reine Kunden aus wp-admin aus.
	 */
	public static function lock_customers_out() {
		if ( '1' !== (string) riict_servicedesk_get_option( 'lock_customers' ) ) {
			return;
		}

		if ( wp_doing_ajax() || wp_doing_cron() || ! is_user_logged_in() ) {
			return;
		}

		if ( self::may_use_admin() ) {
			return;
		}

		/**
		 * Zielseite für ausgesperrte Kunden.
		 *
		 * @param string $url
		 */
		$url = apply_filters( 'riict_servicedesk_customer_redirect_url', home_url( '/' ) );

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Blendet die Adminleiste für reine Kunden aus.
	 *
	 * @param bool $show Anzeigen?
	 * @return bool
	 */
	public static function filter_admin_bar( $show ) {
		if ( '1' !== (string) riict_servicedesk_get_option( 'lock_customers' ) || ! is_user_logged_in() ) {
			return $show;
		}

		return self::may_use_admin() ? $show : false;
	}
}
