<?php
/**
 * Taxonomien inkl. Validierung.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Taxonomies {

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		self::register_tax(
			'riict_servicedesk_status',
			__( 'Ticket statuses', 'riict-servicedesk' ),
			__( 'Status', 'riict-servicedesk' ),
			'ticket-status',
			false
		);

		self::register_tax(
			'riict_servicedesk_priority',
			__( 'Priorities', 'riict-servicedesk' ),
			__( 'Priority', 'riict-servicedesk' ),
			'ticket-priority',
			false
		);

		self::register_tax(
			'riict_servicedesk_category',
			__( 'Ticket categories', 'riict-servicedesk' ),
			__( 'Category', 'riict-servicedesk' ),
			'ticket-category',
			true
		);
	}

	private static function register_tax( $taxonomy, $plural, $singular, $slug, $hierarchical ) {
		$labels = array(
			'name'          => $plural,
			'singular_name' => $singular,
			'search_items'  => sprintf( /* translators: %s: taxonomy name */ __( 'Search %s', 'riict-servicedesk' ), $singular ),
			'all_items'     => sprintf( /* translators: %s: taxonomy name */ __( 'All %s', 'riict-servicedesk' ), $plural ),
			'edit_item'     => sprintf( /* translators: %s: taxonomy name */ __( 'Edit %s', 'riict-servicedesk' ), $singular ),
			'update_item'   => sprintf( /* translators: %s: taxonomy name */ __( 'Update %s', 'riict-servicedesk' ), $singular ),
			'add_new_item'  => sprintf( /* translators: %s: taxonomy name */ __( 'Add new %s', 'riict-servicedesk' ), $singular ),
			'menu_name'     => $singular,
		);

		register_taxonomy(
			$taxonomy,
			array( 'post' ),
			array(
				'hierarchical'      => $hierarchical,
				'labels'            => $labels,

				// Die Bearbeitungsmasken bleiben erreichbar …
				'show_ui'           => true,

				// … erscheinen aber nicht mehr unter "Beiträge". Eingehängt
				// werden sie von RIICT_Servicedesk_Admin unter dem Servicedesk-Menü.
				'show_in_menu'      => false,

				'show_admin_column' => false, // Wir haben eigene Spalten.
				'show_in_nav_menus' => false,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => $slug ),
				'show_in_rest'      => true,
				'capabilities'      => array(
					'manage_terms' => 'riict_servicedesk_manage_settings',
					'edit_terms'   => 'riict_servicedesk_manage_settings',
					'delete_terms' => 'riict_servicedesk_manage_settings',
					'assign_terms' => 'riict_servicedesk_create_tickets',
				),
			)
		);
	}

	/**
	 * Standard-Terms anlegen (Aktivierung).
	 */
	public static function install_default_terms() {
		$sets = array(
			'riict_servicedesk_status'   => array(
				// Gemeinsam.
				'neu'            => __( 'New', 'riict-servicedesk' ),
				'in-bearbeitung' => __( 'In progress', 'riict-servicedesk' ),
				'warten'         => __( 'Waiting', 'riict-servicedesk' ),
				'geschlossen'    => __( 'Closed', 'riict-servicedesk' ),
				'archiviert'     => __( 'Archived', 'riict-servicedesk' ),
				// Störung.
				'geloest'        => __( 'Resolved', 'riict-servicedesk' ),
				// Problem.
				'known-error'    => __( 'Known error', 'riict-servicedesk' ),
				// Genehmigung (Service Request und Change).
				'genehmigung'    => __( 'Approval pending', 'riict-servicedesk' ),
				'genehmigt'      => __( 'Approved', 'riict-servicedesk' ),
				'abgelehnt'      => __( 'Rejected', 'riict-servicedesk' ),
				// Service Request.
				'in-umsetzung'   => __( 'Implementing', 'riict-servicedesk' ),
				'erledigt'       => __( 'Done', 'riict-servicedesk' ),
				// Change.
				'entwurf'        => __( 'Draft', 'riict-servicedesk' ),
				'bewertung'      => __( 'Assessment', 'riict-servicedesk' ),
				'geplant'        => __( 'Scheduled', 'riict-servicedesk' ),
				'zurueckgerollt' => __( 'Rolled back', 'riict-servicedesk' ),
				'review'         => __( 'Review', 'riict-servicedesk' ),
				'abgeschlossen'  => __( 'Completed', 'riict-servicedesk' ),
			),
			'riict_servicedesk_priority' => array(
				'niedrig'  => __( 'Low', 'riict-servicedesk' ),
				'normal'   => __( 'Normal', 'riict-servicedesk' ),
				'hoch'     => __( 'High', 'riict-servicedesk' ),
				'kritisch' => __( 'Critical', 'riict-servicedesk' ),
			),
			'riict_servicedesk_category' => array(
				'technik'     => __( 'Technology', 'riict-servicedesk' ),
				'buchhaltung' => __( 'Accounting', 'riict-servicedesk' ),
				'allgemein'   => __( 'General', 'riict-servicedesk' ),
				'support'     => __( 'Support', 'riict-servicedesk' ),
			),
		);

		foreach ( $sets as $taxonomy => $terms ) {
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
				}
			}
		}
	}

	/**
	 * Holt alle Terms einer Taxonomie – immer als Array, nie als WP_Error.
	 *
	 * @param string $taxonomy Taxonomie.
	 * @return WP_Term[]
	 */
	public static function get_terms_safe( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		return $terms;
	}

	/**
	 * Slug => Name einer Taxonomie, für Auswahlfelder.
	 *
	 * @param string $taxonomy Taxonomie.
	 * @return array<string, string>
	 */
	public static function term_options( $taxonomy ) {
		$options = array();

		foreach ( self::get_terms_safe( $taxonomy ) as $term ) {
			$options[ $term->slug ] = $term->name;
		}

		return $options;
	}

	/**
	 * Prüft, ob ein Slug in der Taxonomie existiert.
	 *
	 * Wichtig: riict_servicedesk_status und riict_servicedesk_priority sind
	 * nicht-hierarchisch. wp_set_object_terms() würde einen unbekannten String
	 * sonst als NEUEN Term anlegen. Deshalb wird jeder eingehende Slug hier
	 * geprüft.
	 *
	 * @param string $slug     Slug.
	 * @param string $taxonomy Taxonomie.
	 * @return bool
	 */
	public static function term_slug_exists( $slug, $taxonomy ) {
		if ( '' === $slug || ! is_string( $slug ) ) {
			return false;
		}

		$term = get_term_by( 'slug', $slug, $taxonomy );

		return $term instanceof WP_Term;
	}

	/**
	 * Setzt einen Term nur, wenn der Slug wirklich existiert.
	 *
	 * Verwendet die term_id statt des Slugs, damit auch bei Race Conditions
	 * kein neuer Term entstehen kann.
	 *
	 * @param int    $object_id Post-ID.
	 * @param string $slug      Term-Slug.
	 * @param string $taxonomy  Taxonomie.
	 * @return bool True bei Erfolg.
	 */
	public static function set_term( $object_id, $slug, $taxonomy ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			return false;
		}

		$result = wp_set_object_terms( $object_id, array( (int) $term->term_id ), $taxonomy, false );

		return ! is_wp_error( $result );
	}

	/**
	 * Entfernt alle Terms einer Taxonomie vom Objekt.
	 *
	 * @param int    $object_id Post-ID.
	 * @param string $taxonomy  Taxonomie.
	 */
	public static function clear_terms( $object_id, $taxonomy ) {
		wp_set_object_terms( $object_id, array(), $taxonomy, false );
	}

	/**
	 * Term-Name zu einem Slug.
	 *
	 * @param string $slug     Slug.
	 * @param string $taxonomy Taxonomie.
	 * @return string
	 */
	public static function term_name( $slug, $taxonomy ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );

		return $term instanceof WP_Term ? $term->name : $slug;
	}
}
