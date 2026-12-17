<?php
/**
 * Einrichtungssetup für eine neue Installation.
 *
 * Vier Schritte, die zusammen die Arbeit abnehmen, die bei einer Neueinrichtung
 * sonst von Hand und in der falschen Reihenfolge geschieht: entscheiden, welche
 * Vorgangsarten gebraucht werden, die Seiten anlegen, den Mailversand richtig
 * stellen und am Ende sehen, was noch offen ist.
 *
 * Bewusst kein Assistent, der den Bildschirm übernimmt: Jeder Schritt ist eine
 * eigene Seite im Backend, jederzeit erneut aufrufbar, und keiner ist Pflicht.
 * Wer das Plugin kennt, überspringt das Ganze und arbeitet in den
 * Einstellungen — es gibt nichts, was nur hier einstellbar wäre.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Setup {

	/** Vermerk, dass das Setup abgeschlossen oder weggeklickt wurde. */
	const OPTION_DONE = 'riict_servicedesk_setup_done';

	/** Slug der Seite im Backend. */
	const SLUG = 'riict-servicedesk-setup';

	public function __construct() {
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect_after_activation' ), 20 );
	}

	/* =========================================================
	   ZUSTAND
	   ========================================================= */

	/**
	 * Ist das Setup abgeschlossen oder weggeklickt?
	 *
	 * @return bool
	 */
	public static function is_done() {
		return (bool) get_option( self::OPTION_DONE );
	}

	/**
	 * Die Adresse eines Schrittes.
	 *
	 * @param int $step Schritt.
	 * @return string
	 */
	public static function url( $step = 1 ) {
		return add_query_arg(
			array(
				'page' => self::SLUG,
				'step' => absint( $step ),
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Die Schritte mit ihren Titeln.
	 *
	 * @return array<int, string>
	 */
	public static function steps() {
		return array(
			1 => __( 'Scope', 'riict-servicedesk' ),
			2 => __( 'Pages', 'riict-servicedesk' ),
			3 => __( 'Email', 'riict-servicedesk' ),
			4 => __( 'Done', 'riict-servicedesk' ),
		);
	}

	/* =========================================================
	   HINWEIS UND WEITERLEITUNG
	   ========================================================= */

	/**
	 * Nach der Aktivierung einmal auf das Setup zeigen.
	 *
	 * Nur bei einer echten Neuinstallation: Wer von einer früheren Version
	 * kommt, hat seine Einrichtung schon und wird nicht behelligt.
	 */
	public static function maybe_redirect_after_activation() {
		if ( ! get_transient( 'riict_servicedesk_just_activated' ) ) {
			return;
		}

		delete_transient( 'riict_servicedesk_just_activated' );

		if ( self::is_done() || ! current_user_can( 'riict_servicedesk_manage_settings' ) ) {
			return;
		}

		// Bei einer Mehrfachaktivierung oder im Netzwerk nicht weiterleiten.
		if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		wp_safe_redirect( self::url( 1 ) );
		exit;
	}

	/**
	 * Hinweis im Backend, solange das Setup offen ist.
	 */
	public static function notice() {
		if ( self::is_done() || ! current_user_can( 'riict_servicedesk_manage_settings' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( $screen instanceof WP_Screen && false !== strpos( $screen->id, self::SLUG ) ) {
			return; // Auf der Setup-Seite selbst wäre er albern.
		}

		$missing = count( RIICT_Servicedesk_Pages::missing() );
		?>
		<div class="notice notice-info">
			<p>
				<strong>
					<?php
					printf(
						/* translators: %s: the plugin display name */
						esc_html__( '%s is installed — a few minutes of setup and it is ready.', 'riict-servicedesk' ),
						esc_html( riict_servicedesk_brand_name() )
					);
					?>
				</strong>
			</p>
			<?php if ( $missing ) : ?>
				<p>
					<?php
					printf(
						esc_html(
							/* translators: %d: number of pages */
							_n(
								'%d page is still missing. Without it the matching shortcode is nowhere on the site.',
								'%d pages are still missing. Without them the matching shortcodes are nowhere on the site.',
								$missing,
								'riict-servicedesk'
							)
						),
						(int) $missing
					);
					?>
				</p>
			<?php endif; ?>
			<p>
				<a href="<?php echo esc_url( self::url( 1 ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Start setup', 'riict-servicedesk' ); ?>
				</a>
				<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'riict_servicedesk_skip_setup', '1', admin_url() ), 'riict_servicedesk_skip_setup' ) ); ?>" class="button-link">
					<?php esc_html_e( 'I will do it myself — hide this', 'riict-servicedesk' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/* =========================================================
	   FORMULARE
	   ========================================================= */

	/**
	 * Nimmt die Eingaben der Schritte entgegen.
	 */
	public static function handle_post() {
		if ( isset( $_GET['riict_servicedesk_skip_setup'] ) ) {
			check_admin_referer( 'riict_servicedesk_skip_setup' );
			self::require_permission();

			update_option( self::OPTION_DONE, gmdate( 'c' ) );

			wp_safe_redirect( remove_query_arg( array( 'riict_servicedesk_skip_setup', '_wpnonce' ) ) );
			exit;
		}

		if ( ! isset( $_POST['riict_servicedesk_setup_step'] ) ) {
			return;
		}

		check_admin_referer( 'riict_servicedesk_setup' );
		self::require_permission();

		$step = absint( $_POST['riict_servicedesk_setup_step'] );

		if ( 1 === $step ) {
			self::save_scope();
			wp_safe_redirect( self::url( 2 ) );
			exit;
		}

		if ( 2 === $step ) {
			$created = self::save_pages();

			wp_safe_redirect( add_query_arg( 'created', count( $created ), self::url( 3 ) ) );
			exit;
		}

		if ( 3 === $step ) {
			self::save_mail();
			wp_safe_redirect( self::url( 4 ) );
			exit;
		}

		if ( 4 === $step ) {
			update_option( self::OPTION_DONE, gmdate( 'c' ) );
			wp_safe_redirect( admin_url( 'admin.php?page=' . RIICT_Servicedesk_Admin::MENU_SLUG ) );
			exit;
		}
	}

	/**
	 * Bricht ab, wenn die Berechtigung fehlt.
	 */
	private static function require_permission() {
		if ( ! current_user_can( 'riict_servicedesk_manage_settings' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}
	}

	/**
	 * Schritt 1: welche Vorgangsarten, wer darf melden.
	 */
	private static function save_scope() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- in handle_post() geprüft.
		$keys = array( 'requests_enabled', 'changes_enabled', 'problems_enabled', 'allow_guest_tickets' );

		foreach ( $keys as $key ) {
			update_option( RIICT_SERVICEDESK_OPTION_PREFIX . $key, empty( $_POST[ $key ] ) ? '0' : '1' );
		}

		$brand = isset( $_POST['brand_name'] ) ? sanitize_text_field( wp_unslash( $_POST['brand_name'] ) ) : '';

		if ( '' !== $brand ) {
			update_option( RIICT_SERVICEDESK_OPTION_PREFIX . 'brand_name', $brand );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Schritt 2: die ausgewählten Seiten anlegen.
	 *
	 * @return string[] Angelegte Schlüssel.
	 */
	private static function save_pages() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- in handle_post() geprüft, nächste Zeile bereinigt die Werte.
		$wanted = isset( $_POST['riict_servicedesk_create_pages'] ) ? (array) wp_unslash( $_POST['riict_servicedesk_create_pages'] ) : array();
		$wanted = array_map( 'sanitize_key', $wanted );

		$parent = empty( $_POST['riict_servicedesk_group_pages'] ) ? 0 : RIICT_Servicedesk_Pages::create_parent();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! $wanted ) {
			return array();
		}

		$report = RIICT_Servicedesk_Pages::create( $wanted, $parent );

		return $report['created'];
	}

	/**
	 * Schritt 3: Absender und Sammel-Adresse.
	 */
	private static function save_mail() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- in handle_post() geprüft.
		foreach ( array( 'from_email', 'notify_email' ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_email( wp_unslash( $_POST[ $key ] ) ) : '';

			update_option( RIICT_SERVICEDESK_OPTION_PREFIX . $key, is_email( $value ) ? $value : '' );
		}

		update_option( RIICT_SERVICEDESK_OPTION_PREFIX . 'notifications', empty( $_POST['notifications'] ) ? '0' : '1' );

		$name = isset( $_POST['from_name'] ) ? sanitize_text_field( wp_unslash( $_POST['from_name'] ) ) : '';

		update_option( RIICT_SERVICEDESK_OPTION_PREFIX . 'from_name', $name );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/* =========================================================
	   DARSTELLUNG
	   ========================================================= */

	/**
	 * Die Setup-Seite.
	 */
	public static function render_page() {
		self::require_permission();

		$step  = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$steps = self::steps();

		if ( ! isset( $steps[ $step ] ) ) {
			$step = 1;
		}

		include RIICT_SERVICEDESK_DIR . 'templates/setup.php';
	}
}
