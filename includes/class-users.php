<?php
/**
 * Benutzerverwaltung – ausgelegt auf extern bereitgestellte Konten (LDAP/SSO).
 *
 * Das Plugin bringt keine eigene LDAP-Anbindung mit. Es geht davon aus, dass
 * ein Verzeichnisdienst-Plugin echte WordPress-Benutzer anlegt, und knüpft
 * daran an: neue Konten erhalten automatisch eine Servicedesk-Rolle, und
 * eingehende Mails werden über die E-Mail-Adresse dem Konto zugeordnet.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Users {

	public function __construct() {
		// Läuft auch, wenn das Konto von einem LDAP-Plugin angelegt wird.
		add_action( 'user_register', array( __CLASS__, 'assign_default_role' ), 20, 1 );
	}

	/**
	 * Weist neuen Benutzern die konfigurierte Rolle zu.
	 *
	 * Vorhandene Rollen werden nie überschrieben – wenn das LDAP-Plugin selbst
	 * eine Rolle setzt, hat sie Vorrang.
	 *
	 * @param int $user_id Benutzer-ID.
	 */
	public static function assign_default_role( $user_id ) {
		$role = (string) riict_servicedesk_get_option( 'auto_role' );

		if ( ! $role || ! get_role( $role ) ) {
			return;
		}

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return;
		}

		// Öffentliche Registrierungen bleiben auf der WordPress-Standardrolle.
		// Andernfalls könnte ein unbekannter Absender über "Passwort vergessen"
		// ein Agentenkonto übernehmen.
		if ( get_option( 'users_can_register' ) && ! current_user_can( 'create_users' ) ) {
			return;
		}

		// Automatisch niemals eine Rolle mit administrativen Fähigkeiten setzen.
		$target = get_role( $role );

		if ( $target->has_cap( 'manage_options' ) || $target->has_cap( 'edit_users' ) || $target->has_cap( 'switch_themes' ) ) {
			return;
		}

		// Nur wenn noch keine oder nur die Standardrolle gesetzt ist.
		$default = (string) get_option( 'default_role' );
		$roles   = (array) $user->roles;

		if ( $roles && array( $default ) !== $roles ) {
			return;
		}

		$user->set_role( $role );

		/**
		 * Nach der automatischen Rollenzuweisung.
		 *
		 * @param int    $user_id Benutzer-ID.
		 * @param string $role    Zugewiesene Rolle.
		 */
		do_action( 'riict_servicedesk_user_role_assigned', $user_id, $role );
	}

	/**
	 * Findet ein Benutzerkonto zu einer E-Mail-Adresse.
	 *
	 * @param string $email Adresse.
	 * @return int Benutzer-ID oder 0.
	 */
	public static function find_by_email( $email ) {
		$email = sanitize_email( (string) $email );

		if ( ! is_email( $email ) ) {
			return 0;
		}

		$user = get_user_by( 'email', $email );

		if ( $user ) {
			return (int) $user->ID;
		}

		/**
		 * Eigene Zuordnung, z. B. über ein LDAP-Aliasfeld oder eine
		 * zweite Mailadresse im Benutzerprofil.
		 *
		 * @param int    $user_id Bisheriges Ergebnis (0).
		 * @param string $email   Gesuchte Adresse.
		 */
		return absint( apply_filters( 'riict_servicedesk_find_user_by_email', 0, $email ) );
	}

	/**
	 * Benutzerliste für die Verwaltung.
	 *
	 * @param string $search Suchbegriff.
	 * @param int    $number Anzahl.
	 * @return WP_User[]
	 */
	public static function list_users( $search = '', $number = 50 ) {
		$args = array(
			'number'  => max( 1, min( 200, (int) $number ) ),
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);

		if ( $search ) {
			$args['search']         = '*' . esc_attr( $search ) . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		$users = get_users( $args );

		return is_array( $users ) ? $users : array();
	}

	/**
	 * Setzt die Rolle eines Benutzers – mit Schutz vor Selbstaussperrung.
	 *
	 * @param int    $user_id Benutzer-ID.
	 * @param string $role    Rollen-Slug.
	 * @return true|WP_Error
	 */
	public static function set_role( $user_id, $role ) {
		$user_id = absint( $user_id );
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			return new WP_Error( 'riict_servicedesk_no_user', __( 'User not found.', 'riict-servicedesk' ) );
		}

		if (
			! current_user_can( 'edit_users' )
			|| ! current_user_can( 'edit_user', $user_id )
			|| ! current_user_can( 'promote_user', $user_id )
		) {
			return new WP_Error( 'riict_servicedesk_no_permission', __( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$allowed = array(
			RIICT_Servicedesk_Roles::ROLE_CUSTOMER,
			RIICT_Servicedesk_Roles::ROLE_AGENT,
			RIICT_Servicedesk_Roles::ROLE_MANAGER,
		);

		if ( ! in_array( $role, $allowed, true ) || ! get_role( $role ) ) {
			return new WP_Error( 'riict_servicedesk_role_forbidden', __( 'This role cannot be assigned here.', 'riict-servicedesk' ) );
		}

		if ( $user_id === get_current_user_id() ) {
			return new WP_Error( 'riict_servicedesk_self', __( 'You cannot change your own role here.', 'riict-servicedesk' ) );
		}

		if ( user_can( $user_id, 'manage_options' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'riict_servicedesk_admin', __( 'Administrators cannot be changed here.', 'riict-servicedesk' ) );
		}

		$user->set_role( $role );

		return true;
	}
}
