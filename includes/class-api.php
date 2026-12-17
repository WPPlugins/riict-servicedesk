<?php
/**
 * REST-Schnittstelle für Überwachungssysteme.
 *
 * Gedacht für Zabbix, Checkmk, Nagios und Verwandte: Das Überwachungssystem
 * eröffnet selbst eine Störung, hängt Folgemeldungen an denselben Vorgang und
 * löst ihn bei Entwarnung wieder.
 *
 *   POST  /wp-json/riict-servicedesk/v1/incidents           Störung anlegen
 *   POST  /wp-json/riict-servicedesk/v1/incidents/reply     Nachtrag anhängen
 *   POST  /wp-json/riict-servicedesk/v1/incidents/resolve   Entwarnung
 *   GET   /wp-json/riict-servicedesk/v1/incidents           offene Störungen
 *   GET   /wp-json/riict-servicedesk/v1/ping                Schlüssel prüfen
 *
 * Angemeldet wird mit einem Schlüssel im Kopf X-RIICT-Key. Die Schlüssel
 * entstehen in den Einstellungen; gespeichert wird nur ihr Hash, der Klartext
 * ist genau einmal zu sehen.
 *
 * Der Kniff, ohne den eine solche Anbindung in Arbeit umkippt, ist
 * external_id: die Ereigniskennung des Überwachungssystems. Kommt zu einer
 * bereits offenen Störung dieselbe Kennung erneut, entsteht kein zweiter
 * Vorgang, sondern ein Nachtrag am ersten. Ein Dienst, der im Minutentakt
 * flattert, erzeugt damit einen Vorgang und nicht vierhundert.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Api {

	const NAMESPACE_V1 = 'riict-servicedesk/v1';

	/** Kennung des Überwachungssystems am Vorgang. */
	const META_EXTERNAL = '_riict_servicedesk_external_id';

	/** Betroffenes System, wie es das Überwachungssystem nennt. */
	const META_HOST = '_riict_servicedesk_host';

	/** Kopfzeile, in der der Schlüssel erwartet wird. */
	const HEADER = 'X-RIICT-Key';

	public function __construct() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/* =========================================================
	   SCHLÜSSEL
	   ========================================================= */

	/**
	 * Die hinterlegten Schlüssel.
	 *
	 * Aufbau je Eintrag: id, label, hash, created, last_used.
	 *
	 * @return array<int, array>
	 */
	public static function keys() {
		$keys = riict_servicedesk_get_option( 'api_keys' );

		return is_array( $keys ) ? $keys : array();
	}

	/**
	 * Legt einen Schlüssel an.
	 *
	 * @param string $label Bezeichnung, etwa "Zabbix Produktion".
	 * @return string Der Klartext. Danach nicht mehr ermittelbar.
	 */
	public static function create_key( $label ) {
		$plain = wp_generate_password( 40, false, false );
		$keys  = self::keys();

		$keys[] = array(
			'id'        => wp_generate_uuid4(),
			'label'     => sanitize_text_field( $label ),
			'hash'      => wp_hash_password( $plain ),
			'created'   => gmdate( 'Y-m-d H:i:s' ),
			'last_used' => '',
		);

		update_option( 'riict_servicedesk_api_keys', $keys );

		return $plain;
	}

	/**
	 * Entfernt einen Schlüssel.
	 *
	 * @param string $id Schlüssel-ID.
	 * @return bool
	 */
	public static function delete_key( $id ) {
		$keys = self::keys();
		$next = array();

		foreach ( $keys as $key ) {
			if ( isset( $key['id'] ) && $key['id'] === $id ) {
				continue;
			}

			$next[] = $key;
		}

		if ( count( $next ) === count( $keys ) ) {
			return false;
		}

		update_option( 'riict_servicedesk_api_keys', $next );

		return true;
	}

	/**
	 * Nimmt Anlegen und Entfernen aus dem Einstellungsformular entgegen.
	 *
	 * Die Berechtigung und der Nonce sind beim Aufrufer schon geprüft – diese
	 * Methode wird ausschließlich aus RIICT_Servicedesk_Schema::save() heraus
	 * aufgerufen, und das geschieht nur nach bestandener Prüfung.
	 *
	 * @param array $input Rohdaten des Formulars.
	 * @return bool Ob sich etwas geändert hat.
	 */
	public static function handle_form( $input ) {
		$changed = false;

		$remove = isset( $input['riict_servicedesk_api_delete_key'] ) ? (array) $input['riict_servicedesk_api_delete_key'] : array();

		foreach ( $remove as $id ) {
			if ( self::delete_key( sanitize_text_field( wp_unslash( (string) $id ) ) ) ) {
				$changed = true;
			}
		}

		$label = isset( $input['riict_servicedesk_api_new_key'] ) ? sanitize_text_field( wp_unslash( (string) $input['riict_servicedesk_api_new_key'] ) ) : '';

		if ( '' !== trim( $label ) ) {
			self::flash_key( self::create_key( $label ), $label );
			$changed = true;
		}

		return $changed;
	}

	/**
	 * Legt den Klartext eines frisch erzeugten Schlüssels kurz beiseite.
	 *
	 * Er lässt sich nur einmal anzeigen – gespeichert ist bloß der Hash.
	 *
	 * @param string $plain Klartext.
	 * @param string $label Bezeichnung.
	 */
	private static function flash_key( $plain, $label ) {
		set_transient(
			'riict_servicedesk_api_new_key_' . get_current_user_id(),
			array(
				'key'   => $plain,
				'label' => $label,
			),
			5 * MINUTE_IN_SECONDS
		);
	}

	/**
	 * Holt einen eben erzeugten Schlüssel ab und verwirft ihn dabei.
	 *
	 * @return array{key: string, label: string}|null
	 */
	private static function take_flash_key() {
		$name  = 'riict_servicedesk_api_new_key_' . get_current_user_id();
		$value = get_transient( $name );

		if ( ! is_array( $value ) || empty( $value['key'] ) ) {
			return null;
		}

		delete_transient( $name );

		return $value;
	}

	/**
	 * Die Schlüsselverwaltung für die Einstellungsseiten.
	 */
	public static function render_key_manager() {
		$fresh = self::take_flash_key();
		$keys  = self::keys();
		?>
		<div class="riict-servicedesk-api-keys">
			<?php if ( $fresh ) : ?>
				<div class="riict-servicedesk-alert riict-servicedesk-alert-success">
					<p>
						<strong><?php esc_html_e( 'Copy this key now — it is not shown again.', 'riict-servicedesk' ); ?></strong>
					</p>
					<p><code class="riict-servicedesk-api-key"><?php echo esc_html( $fresh['key'] ); ?></code></p>
					<p class="riict-servicedesk-hint">
						<?php
						printf(
							/* translators: 1: key label, 2: the name of an HTTP header */
							esc_html__( 'Belongs to "%1$s". The monitoring system sends it in the %2$s header.', 'riict-servicedesk' ),
							esc_html( $fresh['label'] ),
							esc_html( self::HEADER )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $keys ) : ?>
				<table class="riict-servicedesk-table riict-servicedesk-table-compact">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Created', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Last used', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Remove', 'riict-servicedesk' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $keys as $key ) : ?>
							<tr>
								<td><?php echo esc_html( isset( $key['label'] ) ? $key['label'] : '' ); ?></td>
								<td><?php echo esc_html( self::format_stamp( isset( $key['created'] ) ? $key['created'] : '' ) ); ?></td>
								<td><?php echo esc_html( empty( $key['last_used'] ) ? __( 'never', 'riict-servicedesk' ) : self::format_stamp( $key['last_used'] ) ); ?></td>
								<td>
									<label>
										<input type="checkbox"
										       name="riict_servicedesk_api_delete_key[]"
										       value="<?php echo esc_attr( isset( $key['id'] ) ? $key['id'] : '' ); ?>">
										<span class="riict-servicedesk-muted"><?php esc_html_e( 'remove on save', 'riict-servicedesk' ); ?></span>
									</label>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="riict-servicedesk-muted"><?php esc_html_e( 'No key has been created yet.', 'riict-servicedesk' ); ?></p>
			<?php endif; ?>

			<p>
				<label for="riict-servicedesk-api-new-key"><?php esc_html_e( 'Create a new key, named', 'riict-servicedesk' ); ?></label>
				<input type="text"
				       name="riict_servicedesk_api_new_key"
				       id="riict-servicedesk-api-new-key"
				       value=""
				       placeholder="<?php esc_attr_e( 'e.g. Zabbix production', 'riict-servicedesk' ); ?>">
			</p>
			<p class="riict-servicedesk-hint">
				<?php esc_html_e( 'One key per connected system, so a single one can be withdrawn without stopping the others. Only the hash is stored.', 'riict-servicedesk' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Zeitpunkt in der Zeitzone der Website.
	 *
	 * @param string $stamp Zeitpunkt in UTC.
	 * @return string
	 */
	private static function format_stamp( $stamp ) {
		$stamp = (string) $stamp;

		if ( '' === $stamp ) {
			return '';
		}

		return get_date_from_gmt( $stamp, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	/**
	 * Prüft den Schlüssel einer Anfrage.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return true|WP_Error
	 */
	public static function authorize( $request ) {
		if ( '1' !== (string) riict_servicedesk_get_option( 'api_enabled' ) ) {
			return new WP_Error(
				'riict_servicedesk_api_disabled',
				__( 'The interface is switched off.', 'riict-servicedesk' ),
				array( 'status' => 403 )
			);
		}

		$presented = (string) $request->get_header( self::HEADER );

		if ( '' === $presented ) {
			return new WP_Error(
				'riict_servicedesk_api_no_key',
				sprintf(
					/* translators: %s: the name of an HTTP header */
					__( 'The %s header is missing.', 'riict-servicedesk' ),
					self::HEADER
				),
				array( 'status' => 401 )
			);
		}

		// Drosselung vor der Prüfung: ein Schlüssel lässt sich sonst raten.
		$rate = RIICT_Servicedesk_Security::check_rate_limit( 'api', 120 );

		if ( is_wp_error( $rate ) ) {
			return new WP_Error(
				'riict_servicedesk_api_rate',
				$rate->get_error_message(),
				array( 'status' => 429 )
			);
		}

		$keys = self::keys();

		foreach ( $keys as $index => $key ) {
			if ( empty( $key['hash'] ) ) {
				continue;
			}

			if ( ! wp_check_password( $presented, $key['hash'] ) ) {
				continue;
			}

			// Letzte Verwendung vermerken, aber höchstens stündlich schreiben –
			// sonst schreibt jede Abfrage in wp_options.
			$last = isset( $key['last_used'] ) ? strtotime( (string) $key['last_used'] ) : 0;

			if ( ! $last || ( time() - $last ) > HOUR_IN_SECONDS ) {
				$keys[ $index ]['last_used'] = gmdate( 'Y-m-d H:i:s' );
				update_option( 'riict_servicedesk_api_keys', $keys );
			}

			return true;
		}

		return new WP_Error(
			'riict_servicedesk_api_bad_key',
			__( 'Unknown key.', 'riict-servicedesk' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Prüft den Schlüssel und beschränkt Schreibzugriffe auf Störungen.
	 *
	 * Ein gültiger Monitoring-Schlüssel darf nur auf Störungen antworten oder
	 * sie auflösen – nicht auf Anfragen, Änderungen oder Problem-Einträge.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return true|WP_Error
	 */
	public static function authorize_incident( $request ) {
		$authorized = self::authorize( $request );

		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}

		$ticket_id = self::resolve_ticket( $request );

		if ( is_wp_error( $ticket_id ) ) {
			return $ticket_id;
		}

		if ( RIICT_Servicedesk_Record_Types::INCIDENT !== riict_servicedesk_get_record_type( $ticket_id ) ) {
			return new WP_Error(
				'riict_servicedesk_api_not_incident',
				__( 'This interface only accepts incidents.', 'riict-servicedesk' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/* =========================================================
	   ROUTEN
	   ========================================================= */

	/**
	 * Meldet die Endpunkte an.
	 */
	public static function register_routes() {
		$auth          = array( __CLASS__, 'authorize' );
		$auth_incident = array( __CLASS__, 'authorize_incident' );

		register_rest_route(
			self::NAMESPACE_V1,
			'/ping',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'handle_ping' ),
				'permission_callback' => $auth,
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/incidents',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'handle_create' ),
					'permission_callback' => $auth,
					'args'                => array(
						'title'       => array(
							'required'          => true,
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'description' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_textarea_field',
						),
						'priority'    => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
						'category'    => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
						'external_id' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'host'        => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'reporter'    => array(
							'type'              => 'string',
							'format'            => 'email',
							'sanitize_callback' => 'sanitize_email',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'handle_list' ),
					'permission_callback' => $auth,
					'args'                => array(
						'external_id' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'per_page'    => array(
							'type'    => 'integer',
							'default' => 20,
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/incidents/reply',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_reply' ),
				'permission_callback' => $auth_incident,
				'args'                => array(
					'message'     => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
					'id'          => array(
						'type' => 'integer',
					),
					'external_id' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/incidents/resolve',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_resolve' ),
				'permission_callback' => $auth_incident,
				'args'                => array(
					'id'          => array(
						'type' => 'integer',
					),
					'external_id' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'message'     => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
					),
				),
			)
		);
	}

	/* =========================================================
	   ENDPUNKTE
	   ========================================================= */

	/**
	 * Lebenszeichen, zum Prüfen eines Schlüssels.
	 *
	 * @return WP_REST_Response
	 */
	public static function handle_ping() {
		return new WP_REST_Response(
			array(
				'ok'      => true,
				'plugin'  => 'riict-servicedesk',
				'version' => RIICT_SERVICEDESK_VERSION,
				'site'    => home_url( '/' ),
			)
		);
	}

	/**
	 * Störung anlegen – oder an die offene mit derselben Kennung anhängen.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_create( $request ) {
		$external = (string) $request->get_param( 'external_id' );
		$message  = (string) $request->get_param( 'description' );
		$host     = (string) $request->get_param( 'host' );

		// Dublette? Dann ein Nachtrag statt eines zweiten Vorgangs.
		if ( '' !== $external ) {
			$existing = self::find_by_external_id( $external );

			if ( $existing ) {
				RIICT_Servicedesk_Comments::add_entry(
					$existing,
					self::compose_note(
						__( 'The monitoring system reported this again.', 'riict-servicedesk' ),
						$message,
						$host
					),
					RIICT_Servicedesk_Comments::TYPE_NOTE,
					0,
					self::author_name()
				);

				return new WP_REST_Response(
					array(
						'id'        => $existing,
						'reference' => RIICT_Servicedesk_Record_Types::reference( $existing ),
						'created'   => false,
						'url'       => riict_servicedesk_ticket_url( $existing ),
					),
					200
				);
			}
		}

		$body = $message;

		if ( '' !== $host ) {
			$body = sprintf(
				/* translators: %s: the affected host or service */
				__( 'Affected system: %s', 'riict-servicedesk' ),
				$host
			) . "\n\n" . $body;
		}

		$meta = array();

		if ( '' !== $external ) {
			$meta[ self::META_EXTERNAL ] = $external;
		}

		if ( '' !== $host ) {
			$meta[ self::META_HOST ] = $host;
		}

		$category = (string) $request->get_param( 'category' );

		if ( '' === $category ) {
			$category = (string) riict_servicedesk_get_option( 'api_category' );
		}

		$post_id = RIICT_Servicedesk_Records::create(
			array(
				'title'       => (string) $request->get_param( 'title' ),
				'content'     => wpautop( esc_html( $body ) ),
				'author_id'   => self::resolve_author( (string) $request->get_param( 'reporter' ) ),
				'record_type' => RIICT_Servicedesk_Record_Types::INCIDENT,
				'priority'    => (string) $request->get_param( 'priority' ),
				'category'    => $category,
				'source'      => 'api',
				'meta'        => $meta,
			)
		);

		if ( is_wp_error( $post_id ) ) {
			return new WP_Error(
				'riict_servicedesk_api_create_failed',
				$post_id->get_error_message(),
				array( 'status' => 400 )
			);
		}

		do_action( 'riict_servicedesk_ticket_created', $post_id );

		return new WP_REST_Response(
			array(
				'id'        => $post_id,
				'reference' => RIICT_Servicedesk_Record_Types::reference( $post_id ),
				'created'   => true,
				'url'       => riict_servicedesk_ticket_url( $post_id ),
			),
			201
		);
	}

	/**
	 * Nachtrag an eine bestehende Störung.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_reply( $request ) {
		$ticket_id = self::resolve_ticket( $request );

		if ( is_wp_error( $ticket_id ) ) {
			return $ticket_id;
		}

		RIICT_Servicedesk_Comments::add_entry(
			$ticket_id,
			self::compose_note( '', (string) $request->get_param( 'message' ), '' ),
			RIICT_Servicedesk_Comments::TYPE_NOTE,
			0,
			self::author_name()
		);

		return new WP_REST_Response(
			array(
				'id'        => $ticket_id,
				'reference' => RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
			)
		);
	}

	/**
	 * Entwarnung: Störung auf Gelöst setzen.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_resolve( $request ) {
		$ticket_id = self::resolve_ticket( $request );

		if ( is_wp_error( $ticket_id ) ) {
			return $ticket_id;
		}

		$message = (string) $request->get_param( 'message' );

		RIICT_Servicedesk_Comments::add_entry(
			$ticket_id,
			self::compose_note(
				__( 'The monitoring system reports that the condition has cleared.', 'riict-servicedesk' ),
				$message,
				''
			),
			RIICT_Servicedesk_Comments::TYPE_NOTE,
			0,
			self::author_name()
		);

		$changed = RIICT_Servicedesk_Workflow::change_status( $ticket_id, 'geloest' );

		if ( is_wp_error( $changed ) ) {
			// Der Vorgang bleibt stehen, der Hinweis ist aber notiert. Das ist
			// kein Fehler der Anfrage: der Workflow lässt den Schritt gerade
			// nicht zu, etwa weil jemand den Vorgang schon geschlossen hat.
			return new WP_REST_Response(
				array(
					'id'        => $ticket_id,
					'reference' => RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
					'resolved'  => false,
					'reason'    => $changed->get_error_message(),
				),
				200
			);
		}

		return new WP_REST_Response(
			array(
				'id'        => $ticket_id,
				'reference' => RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
				'resolved'  => true,
			)
		);
	}

	/**
	 * Offene Störungen auflisten.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return WP_REST_Response
	 */
	public static function handle_list( $request ) {
		$external = (string) $request->get_param( 'external_id' );

		if ( '' !== $external ) {
			$found = self::find_by_external_id( $external );
			$ids   = $found ? array( $found ) : array();
		} else {
			$ids = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'any',
					'posts_per_page' => min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) ),
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
							'field'    => 'slug',
							'terms'    => RIICT_Servicedesk_Record_Types::INCIDENT,
						),
					),
				)
			);
		}

		$out = array();

		foreach ( $ids as $id ) {
			$status = riict_servicedesk_get_status_slug( $id );

			if ( in_array( $status, array( 'geschlossen', 'archiviert' ), true ) ) {
				continue;
			}

			$out[] = array(
				'id'          => (int) $id,
				'reference'   => RIICT_Servicedesk_Record_Types::reference( $id ),
				'title'       => get_the_title( $id ),
				'status'      => $status,
				'priority'    => riict_servicedesk_get_priority_slug( $id ),
				'external_id' => (string) get_post_meta( $id, self::META_EXTERNAL, true ),
				'host'        => (string) get_post_meta( $id, self::META_HOST, true ),
				'created'     => get_post_time( 'c', true, $id ),
				'overdue'     => RIICT_Servicedesk_Sla::is_overdue( $id ),
			);
		}

		return new WP_REST_Response( $out );
	}

	/* =========================================================
	   HILFEN
	   ========================================================= */

	/**
	 * Sucht die offene Störung zu einer Ereigniskennung.
	 *
	 * Geschlossene und archivierte Vorgänge zählen nicht mit: tritt dieselbe
	 * Störung Wochen später erneut auf, soll ein neuer Vorgang entstehen.
	 *
	 * @param string $external Kennung.
	 * @return int 0, wenn es keine gibt.
	 */
	public static function find_by_external_id( $external ) {
		if ( '' === $external ) {
			return 0;
		}

		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => 10,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => self::META_EXTERNAL, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $external, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		foreach ( $ids as $id ) {
			if ( ! in_array( riict_servicedesk_get_status_slug( $id ), array( 'geloest', 'geschlossen', 'archiviert' ), true ) ) {
				return (int) $id;
			}
		}

		return 0;
	}

	/**
	 * Ermittelt den gemeinten Vorgang aus id oder external_id.
	 *
	 * @param WP_REST_Request $request Anfrage.
	 * @return int|WP_Error
	 */
	private static function resolve_ticket( $request ) {
		$id = absint( $request->get_param( 'id' ) );

		if ( ! $id ) {
			$id = self::find_by_external_id( (string) $request->get_param( 'external_id' ) );
		}

		if ( ! $id || ! riict_servicedesk_is_ticket( $id ) ) {
			return new WP_Error(
				'riict_servicedesk_api_not_found',
				__( 'No open record found for this id or external_id.', 'riict-servicedesk' ),
				array( 'status' => 404 )
			);
		}

		return $id;
	}

	/**
	 * Baut den Text einer internen Notiz.
	 *
	 * @param string $lead    Einleitung, optional.
	 * @param string $message Nachricht des Überwachungssystems.
	 * @param string $host    Betroffenes System, optional.
	 * @return string
	 */
	private static function compose_note( $lead, $message, $host ) {
		$parts = array_filter( array( $lead, $host, $message ) );

		return wpautop( esc_html( implode( "\n\n", $parts ) ) );
	}

	/**
	 * Unter welchem Namen die Schnittstelle schreibt.
	 *
	 * @return string
	 */
	private static function author_name() {
		return __( 'Monitoring', 'riict-servicedesk' );
	}

	/**
	 * Wem der Vorgang zugeschrieben wird.
	 *
	 * Reihenfolge: die mitgeschickte Mailadresse, sonst der in den
	 * Einstellungen hinterlegte Benutzer, sonst niemand – dann ist es ein
	 * Vorgang ohne Melder, den nur Agenten sehen.
	 *
	 * @param string $reporter Mailadresse aus der Anfrage.
	 * @return int
	 */
	private static function resolve_author( $reporter ) {
		if ( $reporter && is_email( $reporter ) ) {
			$user = RIICT_Servicedesk_Users::find_by_email( $reporter );

			if ( $user instanceof WP_User ) {
				return (int) $user->ID;
			}
		}

		return absint( riict_servicedesk_get_option( 'api_author' ) );
	}
}
