<?php
/**
 * Vorgangstypen: Störung, Problem, Service Request und Change.
 *
 * Alle drei sind weiterhin normale Beiträge mit einem Ticket-Status – dadurch
 * erben sie Sichtbarkeitsprüfung, REST-Schutz, Anhänge, Konversation, Rollen-
 * Mapping und Mail-Eingang unverändert. Unterschieden werden sie über die
 * Taxonomie riict_servicedesk_record_type, an der auch das jeweilige Statusset und der
 * Workflow hängen.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Record_Types {

	const TAXONOMY = 'riict_servicedesk_record_type';

	const INCIDENT = 'incident';
	const PROBLEM  = 'problem';
	const REQUEST  = 'request';
	const CHANGE   = 'change';

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	/**
	 * Registriert die Taxonomie.
	 *
	 * Nicht öffentlich abfragbar: Der Typ ist ein internes Ordnungsmerkmal,
	 * kein Archiv.
	 */
	public static function register() {
		register_taxonomy(
			self::TAXONOMY,
			array( 'post' ),
			array(
				'hierarchical'      => false,
				'labels'            => array(
					'name'          => __( 'Record types', 'riict-servicedesk' ),
					'singular_name' => __( 'Record type', 'riict-servicedesk' ),
					'menu_name'     => __( 'Record type', 'riict-servicedesk' ),
				),
				'public'            => false,
				'show_ui'           => false,
				'show_admin_column' => false,
				'query_var'         => false,
				'rewrite'           => false,
				'show_in_rest'      => false,
				'capabilities'      => array(
					'manage_terms' => 'riict_servicedesk_manage_settings',
					'edit_terms'   => 'riict_servicedesk_manage_settings',
					'delete_terms' => 'riict_servicedesk_manage_settings',
					'assign_terms' => 'riict_servicedesk_create_tickets',
				),
			)
		);
	}

	/* =========================================================
	   DEFINITION
	   ========================================================= */

	/**
	 * Alle Vorgangstypen mit ihrer Konfiguration.
	 *
	 * @return array<string, array>
	 */
	public static function all() {
		$types = array(

			self::INCIDENT => array(
				'label'        => __( 'Incident', 'riict-servicedesk' ),
				'plural'       => __( 'Incidents', 'riict-servicedesk' ),
				'prefix'       => 'INC',
				'icon'         => 'dashicons-warning',
				'description'  => __( 'Something does not work as expected and should be restored.', 'riict-servicedesk' ),
				'default'      => 'neu',
				'needs_approval' => false,
				'statuses'     => array( 'neu', 'in-bearbeitung', 'warten', 'geloest', 'geschlossen', 'archiviert' ),
				'transitions'  => array(
					''               => array( 'neu' ),
					'neu'            => array( 'in-bearbeitung', 'warten', 'geloest', 'geschlossen' ),
					'in-bearbeitung' => array( 'warten', 'geloest', 'geschlossen' ),
					'warten'         => array( 'in-bearbeitung', 'geloest', 'geschlossen' ),
					'geloest'        => array( 'geschlossen', 'in-bearbeitung', 'neu' ),
					'geschlossen'    => array( 'neu', 'archiviert' ),
					'archiviert'     => array(),
				),
			),

			self::PROBLEM => array(
				'label'        => __( 'Problem', 'riict-servicedesk' ),
				'plural'       => __( 'Problems', 'riict-servicedesk' ),
				'prefix'       => 'PRB',
				'icon'         => 'dashicons-search',
				'description'  => __( 'The common cause behind several incidents. Collects them, carries the workaround and is closed once the cause is gone.', 'riict-servicedesk' ),
				'default'      => 'neu',
				'needs_approval' => false,
				'statuses'     => array( 'neu', 'in-bearbeitung', 'known-error', 'warten', 'geloest', 'geschlossen', 'archiviert' ),
				'transitions'  => array(
					''               => array( 'neu' ),
					'neu'            => array( 'in-bearbeitung', 'geschlossen' ),
					// Known Error: die Ursache ist bekannt, es gibt einen
					// Workaround, eine endgültige Behebung steht aus.
					'in-bearbeitung' => array( 'known-error', 'warten', 'geloest', 'geschlossen' ),
					'known-error'    => array( 'in-bearbeitung', 'warten', 'geloest', 'geschlossen' ),
					'warten'         => array( 'in-bearbeitung', 'known-error', 'geloest' ),
					'geloest'        => array( 'geschlossen', 'in-bearbeitung' ),
					'geschlossen'    => array( 'in-bearbeitung', 'archiviert' ),
					'archiviert'     => array(),
				),
			),

			self::REQUEST => array(
				'label'        => __( 'Service request', 'riict-servicedesk' ),
				'plural'       => __( 'Service requests', 'riict-servicedesk' ),
				'prefix'       => 'REQ',
				'icon'         => 'dashicons-cart',
				'description'  => __( 'A request from the service catalogue – something new, a change to an account or a piece of information.', 'riict-servicedesk' ),
				'default'      => 'neu',
				'needs_approval' => true,
				'statuses'     => array( 'neu', 'genehmigung', 'genehmigt', 'abgelehnt', 'in-umsetzung', 'warten', 'erledigt', 'geschlossen', 'archiviert' ),
				'transitions'  => array(
					''             => array( 'neu' ),
					'neu'          => array( 'genehmigung', 'in-umsetzung', 'abgelehnt', 'geschlossen' ),
					'genehmigung'  => array( 'genehmigt', 'abgelehnt' ),
					'genehmigt'    => array( 'in-umsetzung', 'geschlossen' ),
					'abgelehnt'    => array( 'neu', 'geschlossen' ),
					'in-umsetzung' => array( 'warten', 'erledigt', 'geschlossen' ),
					'warten'       => array( 'in-umsetzung', 'erledigt' ),
					'erledigt'     => array( 'geschlossen', 'in-umsetzung' ),
					'geschlossen'  => array( 'neu', 'archiviert' ),
					'archiviert'   => array(),
				),
			),

			self::CHANGE => array(
				'label'        => __( 'Change', 'riict-servicedesk' ),
				'plural'       => __( 'Changes', 'riict-servicedesk' ),
				'prefix'       => 'CHG',
				'icon'         => 'dashicons-randomize',
				'description'  => __( 'A planned change to the IT environment with a risk assessment, a window and a rollback plan.', 'riict-servicedesk' ),
				'default'      => 'entwurf',
				'needs_approval' => true,
				'statuses'     => array( 'entwurf', 'bewertung', 'genehmigung', 'genehmigt', 'abgelehnt', 'geplant', 'in-umsetzung', 'zurueckgerollt', 'review', 'abgeschlossen', 'archiviert' ),
				'transitions'  => array(
					''               => array( 'entwurf' ),
					'entwurf'        => array( 'bewertung', 'geschlossen' ),
					// "geplant" steht hier für vorab genehmigte Standard-Changes;
					// bei genehmigungspflichtigen Changes blendet RIICT_Servicedesk_Approvals
					// diesen Schritt aus.
					'bewertung'      => array( 'genehmigung', 'geplant', 'entwurf', 'abgelehnt' ),
					'genehmigung'    => array( 'genehmigt', 'abgelehnt', 'bewertung' ),
					'genehmigt'      => array( 'geplant', 'abgelehnt' ),
					'abgelehnt'      => array( 'entwurf', 'geschlossen' ),
					'geplant'        => array( 'in-umsetzung', 'entwurf', 'abgelehnt' ),
					'in-umsetzung'   => array( 'review', 'zurueckgerollt' ),
					'zurueckgerollt' => array( 'review', 'entwurf' ),
					'review'         => array( 'abgeschlossen' ),
					'abgeschlossen'  => array( 'archiviert' ),
					'archiviert'     => array(),
				),
			),
		);

		/**
		 * Vorgangstypen filtern.
		 *
		 * @param array $types Typdefinitionen.
		 */
		return apply_filters( 'riict_servicedesk_record_types', $types );
	}

	/**
	 * Konfiguration eines Typs.
	 *
	 * @param string $type Typ-Slug.
	 * @return array
	 */
	public static function get( $type ) {
		$all = self::all();

		if ( isset( $all[ $type ] ) ) {
			return $all[ $type ];
		}

		return $all[ self::INCIDENT ];
	}

	/**
	 * Existiert der Typ?
	 *
	 * @param string $type Typ-Slug.
	 * @return bool
	 */
	public static function exists( $type ) {
		return array_key_exists( $type, self::all() );
	}

	/**
	 * Typ-Slug => Label, z. B. für Auswahlfelder.
	 *
	 * @return array<string, string>
	 */
	public static function options() {
		$options = array();

		foreach ( self::all() as $slug => $type ) {
			if ( ! self::is_enabled( $slug ) ) {
				continue;
			}

			$options[ $slug ] = $type['label'];
		}

		return $options;
	}

	/**
	 * Vorgangsarten, die der aktuelle Benutzer anlegen darf.
	 *
	 * Gäste dürfen ausschließlich Störungen melden; Changes setzen das Recht
	 * riict_servicedesk_create_changes voraus, Probleme die Agentenrolle.
	 *
	 * @return array<string, string> Slug => Label.
	 */
	public static function creatable_options() {
		$options = array();

		foreach ( self::all() as $slug => $type ) {
			if ( ! self::is_enabled( $slug ) ) {
				continue;
			}

			if ( self::INCIDENT !== $slug && ! is_user_logged_in() ) {
				continue;
			}

			if ( self::CHANGE === $slug && ! current_user_can( 'riict_servicedesk_create_changes' ) ) {
				continue;
			}

			// Ein Problem erfasst das IT-Team, nicht der Melder.
			if ( self::PROBLEM === $slug && ! riict_servicedesk_is_agent() ) {
				continue;
			}

			$options[ $slug ] = $type['label'];
		}

		/**
		 * Auswählbare Vorgangsarten im Erfassungsformular filtern.
		 *
		 * @param array $options Slug => Label.
		 */
		return apply_filters( 'riict_servicedesk_creatable_record_types', $options );
	}

	/**
	 * Darf der aktuelle Benutzer diese Vorgangsart anlegen?
	 *
	 * @param string $type Typ-Slug.
	 * @return bool
	 */
	public static function can_create( $type ) {
		return array_key_exists( $type, self::creatable_options() );
	}

	/**
	 * Startstatus einer Vorgangsart.
	 *
	 * @param string $type Typ-Slug.
	 * @return string
	 */
	public static function start_status( $type ) {
		$config = self::get( $type );

		// Für Störungen bleibt der konfigurierbare Startstatus maßgeblich.
		if ( self::INCIDENT === $type ) {
			$configured = (string) riict_servicedesk_get_option( 'default_status' );

			if ( $configured && RIICT_Servicedesk_Taxonomies::term_slug_exists( $configured, 'riict_servicedesk_status' ) ) {
				return $configured;
			}
		}

		return $config['default'];
	}

	/**
	 * Ist dieser Vorgangstyp in den Einstellungen aktiviert?
	 *
	 * Störungen lassen sich nicht abschalten.
	 *
	 * @param string $type Typ-Slug.
	 * @return bool
	 */
	public static function is_enabled( $type ) {
		if ( self::REQUEST === $type ) {
			return '1' === (string) riict_servicedesk_get_option( 'requests_enabled' );
		}

		if ( self::CHANGE === $type ) {
			return '1' === (string) riict_servicedesk_get_option( 'changes_enabled' );
		}

		if ( self::PROBLEM === $type ) {
			return '1' === (string) riict_servicedesk_get_option( 'problems_enabled' );
		}

		return true;
	}

	/**
	 * Alle Status, die irgendein Workflow braucht.
	 *
	 * Einzige Quelle für die Frage, welche Status sich nicht löschen lassen.
	 * Eine feste Liste wäre hier falsch: sie würde die Status der Service
	 * Requests, der Changes und der Probleme übersehen, und ein gelöschter
	 * Status bricht den Workflow, der ihn als Ziel nennt.
	 *
	 * @return string[]
	 */
	public static function workflow_statuses() {
		$slugs = array();

		foreach ( self::all() as $type ) {
			if ( ! empty( $type['statuses'] ) ) {
				$slugs = array_merge( $slugs, (array) $type['statuses'] );
			}

			foreach ( (array) $type['transitions'] as $from => $targets ) {
				if ( '' !== $from ) {
					$slugs[] = $from;
				}

				$slugs = array_merge( $slugs, (array) $targets );
			}
		}

		sort( $slugs );

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Legt die Typ-Terms an (Aktivierung).
	 */
	public static function install_terms() {
		foreach ( self::all() as $slug => $type ) {
			if ( ! term_exists( $slug, self::TAXONOMY ) ) {
				wp_insert_term( $type['label'], self::TAXONOMY, array( 'slug' => $slug ) );
			}
		}
	}

	/* =========================================================
	   ZUORDNUNG
	   ========================================================= */

	/**
	 * Typ eines Vorgangs.
	 *
	 * Vorgänge ohne Typ gelten als Störung – damit bleiben alle Tickets aus
	 * Versionen vor 3.1 unverändert nutzbar.
	 *
	 * @param int $post_id Post-ID.
	 * @return string
	 */
	public static function get_type( $post_id ) {
		$terms = get_the_terms( absint( $post_id ), self::TAXONOMY );

		if ( ! $terms || is_wp_error( $terms ) ) {
			return self::INCIDENT;
		}

		$term = reset( $terms );

		return self::exists( $term->slug ) ? $term->slug : self::INCIDENT;
	}

	/**
	 * Setzt den Typ eines Vorgangs.
	 *
	 * @param int    $post_id Post-ID.
	 * @param string $type    Typ-Slug.
	 * @return bool
	 */
	public static function set_type( $post_id, $type ) {
		if ( ! self::exists( $type ) ) {
			return false;
		}

		$term = get_term_by( 'slug', $type, self::TAXONOMY );

		if ( ! $term instanceof WP_Term ) {
			$created = wp_insert_term( self::get( $type )['label'], self::TAXONOMY, array( 'slug' => $type ) );

			if ( is_wp_error( $created ) ) {
				return false;
			}

			$term_id = (int) $created['term_id'];
		} else {
			$term_id = (int) $term->term_id;
		}

		$result = wp_set_object_terms( absint( $post_id ), array( $term_id ), self::TAXONOMY, false );

		return ! is_wp_error( $result );
	}

	/* =========================================================
	   DARSTELLUNG
	   ========================================================= */

	/**
	 * Label eines Typs.
	 *
	 * @param string $type Typ-Slug.
	 * @return string
	 */
	public static function label( $type ) {
		$config = self::get( $type );

		return $config['label'];
	}

	/**
	 * Referenznummer eines Vorgangs, z. B. "REQ-142".
	 *
	 * @param int $post_id Post-ID.
	 * @return string
	 */
	public static function reference( $post_id ) {
		$config = self::get( self::get_type( $post_id ) );

		return sprintf( '%s-%d', $config['prefix'], absint( $post_id ) );
	}

	/**
	 * Alle bekannten Präfixe – für das Auslesen von Mail-Betreffzeilen.
	 *
	 * SD bleibt für Vorgänge aus Versionen vor 3.1 enthalten.
	 *
	 * @return string[]
	 */
	public static function prefixes() {
		$prefixes = array( 'SD' );

		foreach ( self::all() as $type ) {
			$prefixes[] = $type['prefix'];
		}

		return array_values( array_unique( $prefixes ) );
	}

	/**
	 * Gibt eine Typ-Plakette aus.
	 *
	 * @param string $type Typ-Slug.
	 */
	public static function badge( $type ) {
		$config = self::get( $type );

		printf(
			'<span class="riict-servicedesk-type riict-servicedesk-type-%1$s"><span class="dashicons %2$s"></span>%3$s</span>',
			esc_attr( $type ),
			esc_attr( $config['icon'] ),
			esc_html( $config['label'] )
		);
	}
}
