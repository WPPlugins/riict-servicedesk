<?php
/**
 * Frontend-Verwaltung: [riict_servicedesk_admin]
 *
 * Erlaubt Kundenadministratoren, den Servicedesk vollständig im Frontend zu
 * konfigurieren – ohne Zugriff auf wp-admin. Gerendert wird aus demselben
 * Schema wie die Backend-Seite.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Frontend_Admin {

	/**
	 * Meldungen für die aktuelle Anzeige.
	 *
	 * @var array<int, array{type:string,text:string}>
	 */
	private static $notices = array();

	public function __construct() {
		add_shortcode( 'riict_servicedesk_admin', array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'process' ), 5 );
		add_action( 'save_post_page', array( __CLASS__, 'remember_admin_page' ), 10, 2 );
	}

	/**
	 * Merkt sich die Seite mit dem Shortcode, damit darauf verlinkt werden kann.
	 *
	 * @param int     $post_id Post-ID.
	 * @param WP_Post $post    Post.
	 */
	public static function remember_admin_page( $post_id, $post ) {
		if ( has_shortcode( (string) $post->post_content, 'riict_servicedesk_admin' ) ) {
			update_option( 'riict_servicedesk_admin_page_id', (int) $post_id );
		} elseif ( (int) get_option( 'riict_servicedesk_admin_page_id' ) === (int) $post_id ) {
			delete_option( 'riict_servicedesk_admin_page_id' );
		}
	}

	/**
	 * Darf der aktuelle Benutzer die Verwaltung nutzen?
	 *
	 * @return bool
	 */
	private static function allowed() {
		return is_user_logged_in()
			&& ( current_user_can( 'riict_servicedesk_manage_settings' ) || current_user_can( 'manage_options' ) );
	}

	/* =========================================================
	   VERARBEITUNG
	   ========================================================= */

	/**
	 * Verarbeitet die Formulare der Verwaltungsseite.
	 */
	public function process() {
		if ( empty( $_POST['riict_servicedesk_admin_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['riict_servicedesk_admin_action'] ) );

		if ( ! self::allowed() ) {
			self::redirect( 'denied', '' );
		}

		if ( ! isset( $_POST['riict_servicedesk_admin_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_admin_nonce'] ) ), 'riict_servicedesk_admin_' . $action ) ) {
			self::redirect( 'nonce', '' );
		}

		$capabilities = array(
			'save_settings' => 'riict_servicedesk_manage_settings',
			'add_term'      => 'riict_servicedesk_manage_settings',
			'delete_term'   => 'riict_servicedesk_manage_settings',
			'set_role'      => 'promote_users',
			'save_item'     => 'riict_servicedesk_manage_catalog',
			'delete_item'   => 'riict_servicedesk_manage_catalog',
			'set_approver'  => 'riict_servicedesk_manage_settings',
			'add_freeze'    => 'riict_servicedesk_manage_settings',
			'delete_freeze' => 'riict_servicedesk_manage_settings',
			'mail_test'     => 'riict_servicedesk_manage_settings',
			'mail_fetch'    => 'riict_servicedesk_manage_settings',
		);

		if ( isset( $capabilities[ $action ] ) && ! current_user_can( $capabilities[ $action ] ) ) {
			self::redirect( 'denied', '' );
		}

		$tab = isset( $_POST['riict_servicedesk_tab'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_tab'] ) ) : 'general';

		switch ( $action ) {
			case 'save_settings':
				$section = isset( $_POST['riict_servicedesk_section'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_section'] ) ) : null;
				RIICT_Servicedesk_Schema::save( $_POST, $section ); // phpcs:ignore WordPress.Security.NonceVerification
				self::redirect( '', 'saved', $tab );
				break;

			case 'add_term':
				self::handle_add_term();
				break;

			case 'delete_term':
				self::handle_delete_term();
				break;

			case 'set_role':
				self::handle_set_role();
				break;

			case 'save_item':
				self::handle_save_item();
				break;

			case 'delete_item':
				self::handle_delete_item();
				break;

			case 'set_approver':
				self::handle_set_approver();
				break;

			case 'add_freeze':
				self::handle_add_freeze();
				break;

			case 'delete_freeze':
				self::handle_delete_freeze();
				break;

			case 'mail_test':
				$test = RIICT_Servicedesk_Mail_Inbox::test_connection();
				set_transient( self::notice_key(), is_wp_error( $test ) ? array( 'error', $test->get_error_message() ) : array( 'success', __( 'Connected successfully.', 'riict-servicedesk' ) ), MINUTE_IN_SECONDS );
				self::redirect( '', '', 'mail' );
				break;

			case 'mail_fetch':
				$result = RIICT_Servicedesk_Mail_Inbox::fetch();
				$text   = sprintf(
					/* translators: 1: number processed, 2: new tickets, 3: replies, 4: skipped */
					__( '%1$d messages processed: %2$d new tickets, %3$d replies, %4$d skipped.', 'riict-servicedesk' ),
					$result['processed'],
					$result['created'],
					$result['replies'],
					$result['skipped']
				);

				if ( $result['errors'] ) {
					$text .= ' ' . implode( ' ', $result['errors'] );
				}

				set_transient( self::notice_key(), array( $result['errors'] ? 'error' : 'success', $text ), MINUTE_IN_SECONDS );
				self::redirect( '', '', 'mail' );
				break;
		}
	}

	private static function notice_key() {
		return 'riict_servicedesk_admin_notice_' . get_current_user_id();
	}

	/**
	 * Weiterleitung mit Rückmeldung.
	 *
	 * @param string $error   Fehlercode.
	 * @param string $updated Erfolgscode.
	 * @param string $tab     Ziel-Tab.
	 */
	private static function redirect( $error = '', $updated = '', $tab = 'general' ) {
		$url = wp_get_referer();
		$url = $url ? $url : home_url( '/' );
		$url = remove_query_arg( array( 'riict_servicedesk_error', 'riict_servicedesk_updated' ), $url );

		if ( $error ) {
			$url = add_query_arg( 'riict_servicedesk_error', $error, $url );
		}

		if ( $updated ) {
			$url = add_query_arg( 'riict_servicedesk_updated', $updated, $url );
		}

		wp_safe_redirect( $url . '#riict-servicedesk-tab-' . $tab );
		exit;
	}

	/**
	 * Taxonomien, die die Verwaltung ändern darf.
	 *
	 * @return string[]
	 */
	private static function managed_taxonomies() {
		return array( 'riict_servicedesk_status', 'riict_servicedesk_priority', 'riict_servicedesk_category' );
	}

	private static function handle_add_term() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		$taxonomy = isset( $_POST['riict_servicedesk_taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_taxonomy'] ) ) : '';
		$name     = isset( $_POST['riict_servicedesk_term_name'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_term_name'] ) ) : '';

		if ( ! in_array( $taxonomy, self::managed_taxonomies(), true ) || '' === $name ) {
			self::redirect( 'term', '', 'terms' );
		}

		$result = wp_insert_term( $name, $taxonomy );

		self::redirect( is_wp_error( $result ) ? 'term' : '', is_wp_error( $result ) ? '' : 'term_added', 'terms' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	private static function handle_delete_term() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		$taxonomy = isset( $_POST['riict_servicedesk_taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_taxonomy'] ) ) : '';
		$term_id  = isset( $_POST['riict_servicedesk_term_id'] ) ? absint( $_POST['riict_servicedesk_term_id'] ) : 0;

		if ( ! in_array( $taxonomy, self::managed_taxonomies(), true ) || ! $term_id ) {
			self::redirect( 'term', '', 'terms' );
		}

		$term = get_term( $term_id, $taxonomy );

		if ( ! $term instanceof WP_Term ) {
			self::redirect( 'term', '', 'terms' );
		}

		// Die vom Workflow vorausgesetzten Status dürfen nicht verschwinden.
		$protected = RIICT_Servicedesk_Record_Types::workflow_statuses();

		if ( $term instanceof WP_Term && 'riict_servicedesk_status' === $taxonomy && in_array( $term->slug, $protected, true ) ) {
			self::redirect( 'term_protected', '', 'terms' );
		}

		wp_delete_term( $term_id, $taxonomy );

		self::redirect( '', 'term_deleted', 'terms' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* ---------- Servicekatalog ---------- */

	private static function handle_save_item() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		if ( ! current_user_can( 'riict_servicedesk_manage_catalog' ) ) {
			self::redirect( 'denied', '', 'catalog' );
		}

		$item_id = isset( $_POST['riict_servicedesk_item_id'] ) ? absint( $_POST['riict_servicedesk_item_id'] ) : 0;

		$result = RIICT_Servicedesk_Catalog::save_item( $_POST, $item_id ); // phpcs:ignore WordPress.Security.NonceVerification

		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key(), array( 'error', $result->get_error_message() ), MINUTE_IN_SECONDS );
			self::redirect( '', '', 'catalog' );
		}

		self::redirect( '', 'item_saved', 'catalog' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	private static function handle_delete_item() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		if ( ! current_user_can( 'riict_servicedesk_manage_catalog' ) ) {
			self::redirect( 'denied', '', 'catalog' );
		}

		$item_id = isset( $_POST['riict_servicedesk_item_id'] ) ? absint( $_POST['riict_servicedesk_item_id'] ) : 0;

		RIICT_Servicedesk_Catalog::delete_item( $item_id );

		self::redirect( '', 'item_deleted', 'catalog' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* ---------- Genehmiger je Kategorie ---------- */

	private static function handle_set_approver() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		$term_id = isset( $_POST['riict_servicedesk_term_id'] ) ? absint( $_POST['riict_servicedesk_term_id'] ) : 0;
		$user_id = isset( $_POST['riict_servicedesk_approver'] ) ? absint( $_POST['riict_servicedesk_approver'] ) : 0;

		if ( ! $term_id ) {
			self::redirect( 'term', '', 'approvers' );
		}

		if ( $user_id && ! get_userdata( $user_id ) ) {
			self::redirect( 'term', '', 'approvers' );
		}

		RIICT_Servicedesk_Approvals::set_category_approver( $term_id, $user_id );

		self::redirect( '', 'approver_set', 'approvers' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* ---------- Freeze-Perioden ---------- */

	private static function handle_add_freeze() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- RIICT_Servicedesk_Calendar::add_freeze() bereinigt die Datumswerte mit riict_servicedesk_sanitize_date() und die Bezeichnung mit sanitize_text_field().
		$from  = isset( $_POST['riict_servicedesk_freeze_from'] ) ? wp_unslash( $_POST['riict_servicedesk_freeze_from'] ) : '';
		$to    = isset( $_POST['riict_servicedesk_freeze_to'] ) ? wp_unslash( $_POST['riict_servicedesk_freeze_to'] ) : '';
		$label = isset( $_POST['riict_servicedesk_freeze_label'] ) ? wp_unslash( $_POST['riict_servicedesk_freeze_label'] ) : '';
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$result = RIICT_Servicedesk_Calendar::add_freeze( $from, $to, $label );

		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key(), array( 'error', $result->get_error_message() ), MINUTE_IN_SECONDS );
			self::redirect( '', '', 'freeze' );
		}

		self::redirect( '', 'freeze_added', 'freeze' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	private static function handle_delete_freeze() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		$index = isset( $_POST['riict_servicedesk_freeze_index'] ) ? absint( $_POST['riict_servicedesk_freeze_index'] ) : -1;

		RIICT_Servicedesk_Calendar::delete_freeze( $index );

		self::redirect( '', 'freeze_deleted', 'freeze' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	private static function handle_set_role() {
		// phpcs:disable WordPress.Security.NonceVerification -- Der Nonce wird in process() geprüft, bevor delegiert wird.
		$user_id = isset( $_POST['riict_servicedesk_user_id'] ) ? absint( $_POST['riict_servicedesk_user_id'] ) : 0;
		$role    = isset( $_POST['riict_servicedesk_role'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_role'] ) ) : '';

		$result = RIICT_Servicedesk_Users::set_role( $user_id, $role );

		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key(), array( 'error', $result->get_error_message() ), MINUTE_IN_SECONDS );
			self::redirect( '', '', 'users' );
		}

		self::redirect( '', 'role_set', 'users' );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * [riict_servicedesk_admin]
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in.', 'riict-servicedesk' ) . '</p>';
		}

		if ( ! self::allowed() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'You are not allowed to use the Servicedesk administration.', 'riict-servicedesk' ) . '</p>';
		}

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/admin-page.php';

		return ob_get_clean();
	}

	/**
	 * Aktuelle Rückmeldungen einsammeln.
	 *
	 * @return array<int, array{type:string,text:string}>
	 */
	public static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification -- Zeigt nur die Rückmeldung einer bereits abgeschlossenen Aktion an.
		$notices = array();

		$updated = isset( $_GET['riict_servicedesk_updated'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_updated'] ) ) : '';
		$error   = isset( $_GET['riict_servicedesk_error'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_error'] ) ) : '';

		$success_map = array(
			'saved'          => __( 'Settings saved.', 'riict-servicedesk' ),
			'term_added'     => __( 'Entry added.', 'riict-servicedesk' ),
			'term_deleted'   => __( 'Entry deleted.', 'riict-servicedesk' ),
			'role_set'       => __( 'Role changed.', 'riict-servicedesk' ),
			'item_saved'     => __( 'Catalogue item saved.', 'riict-servicedesk' ),
			'item_deleted'   => __( 'Catalogue item deleted.', 'riict-servicedesk' ),
			'approver_set'   => __( 'Approver saved.', 'riict-servicedesk' ),
			'freeze_added'   => __( 'Freeze period added.', 'riict-servicedesk' ),
			'freeze_deleted' => __( 'Freeze period removed.', 'riict-servicedesk' ),
		);

		$error_map = array(
			'denied'         => __( 'Permission denied.', 'riict-servicedesk' ),
			'nonce'          => __( 'The security check failed. Please reload the page.', 'riict-servicedesk' ),
			'term'           => __( 'The entry could not be saved.', 'riict-servicedesk' ),
			'term_protected' => __( 'This status is required by the workflow and cannot be deleted.', 'riict-servicedesk' ),
		);

		if ( isset( $success_map[ $updated ] ) ) {
			$notices[] = array(
				'type' => 'success',
				'text' => $success_map[ $updated ],
			);
		}

		if ( isset( $error_map[ $error ] ) ) {
			$notices[] = array(
				'type' => 'error',
				'text' => $error_map[ $error ],
			);
		}

		$transient = get_transient( self::notice_key() );

		if ( is_array( $transient ) && 2 === count( $transient ) ) {
			delete_transient( self::notice_key() );

			$notices[] = array(
				'type' => 'error' === $transient[0] ? 'error' : 'success',
				'text' => $transient[1],
			);
		}

		return $notices;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Rendert ein Feld aus dem Schema.
	 *
	 * @param string $key   Schlüssel.
	 * @param array  $field Definition.
	 */
	public static function render_field( $key, $field ) {
		$type     = isset( $field['type'] ) ? $field['type'] : 'text';
		$value    = riict_servicedesk_get_option( $key );
		$help     = RIICT_Servicedesk_Schema::resolve( $field, 'help' );
		$disabled = (bool) RIICT_Servicedesk_Schema::resolve( $field, 'disabled' );
		$id       = 'riict-servicedesk-field-' . $key;

		if ( RIICT_Servicedesk_Schema::is_widget( $type ) ) {
			?>
			<div class="riict-servicedesk-admin-field">
				<span class="riict-servicedesk-admin-field-label"><?php echo esc_html( $field['label'] ); ?></span>
				<?php RIICT_Servicedesk_Schema::render_widget( $type ); ?>
				<?php if ( $help ) : ?>
					<span class="riict-servicedesk-hint"><?php echo esc_html( $help ); ?></span>
				<?php endif; ?>
			</div>
			<?php
			return;
		}
		?>
		<div class="riict-servicedesk-admin-field<?php echo $disabled ? ' is-disabled' : ''; ?>">
			<?php if ( 'bool' === $type ) : ?>
				<label class="riict-servicedesk-admin-toggle" for="<?php echo esc_attr( $id ); ?>">
					<input type="checkbox"
					       name="<?php echo esc_attr( $key ); ?>"
					       id="<?php echo esc_attr( $id ); ?>"
					       value="1"
						<?php checked( $value, '1' ); ?>
						<?php disabled( $disabled ); ?>>
					<span><?php echo esc_html( $field['label'] ); ?></span>
				</label>
			<?php else : ?>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>

				<?php if ( 'select' === $type ) : ?>
					<select name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php disabled( $disabled ); ?>>
						<?php foreach ( (array) RIICT_Servicedesk_Schema::resolve( $field, 'options' ) as $option_value => $label ) : ?>
							<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( (string) $value, (string) $option_value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

				<?php elseif ( 'password' === $type ) : ?>
					<input type="password"
					       name="<?php echo esc_attr( $key ); ?>"
					       id="<?php echo esc_attr( $id ); ?>"
					       value=""
					       autocomplete="new-password"
					       placeholder="<?php echo $value ? esc_attr__( '•••••••• (leave unchanged)', 'riict-servicedesk' ) : ''; ?>">

				<?php elseif ( 'number' === $type ) : ?>
					<input type="number"
					       name="<?php echo esc_attr( $key ); ?>"
					       id="<?php echo esc_attr( $id ); ?>"
					       value="<?php echo esc_attr( $value ); ?>"
					       min="<?php echo esc_attr( isset( $field['min'] ) ? $field['min'] : 0 ); ?>"
					       max="<?php echo esc_attr( isset( $field['max'] ) ? $field['max'] : 9999 ); ?>"
					       class="riict-servicedesk-input-small">

				<?php else : ?>
					<input type="<?php echo 'email' === $type ? 'email' : 'text'; ?>"
					       name="<?php echo esc_attr( $key ); ?>"
					       id="<?php echo esc_attr( $id ); ?>"
					       value="<?php echo esc_attr( $value ); ?>"
					       placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ); ?>">
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $help ) : ?>
				<span class="riict-servicedesk-hint"><?php echo esc_html( $help ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/* =========================================================
	   DIAGNOSE
	   ========================================================= */

	/**
	 * Systemprüfungen für die Diagnose-Ansicht.
	 *
	 * @return array<int, array{label:string,ok:bool,text:string}>
	 */
	public static function diagnostics() {
		$checks = array();

		// IMAP.
		$checks[] = array(
			'label' => __( 'PHP extension imap', 'riict-servicedesk' ),
			'ok'    => function_exists( 'imap_open' ),
			'text'  => function_exists( 'imap_open' )
				? __( 'Available.', 'riict-servicedesk' )
				: __( 'Missing – inbound mail does not work without it.', 'riict-servicedesk' ),
		);

		// Cron.
		$disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$next     = wp_next_scheduled( RIICT_Servicedesk_Mail_Inbox::CRON_HOOK );

		$checks[] = array(
			'label' => __( 'Scheduled mail fetch', 'riict-servicedesk' ),
			'ok'    => (bool) $next || ! RIICT_Servicedesk_Mail_Inbox::enabled(),
			'text'  => $next
				? sprintf(
					/* translators: %s: date and time */
					__( 'Next run: %s', 'riict-servicedesk' ),
					wp_date( 'd.m.Y H:i', $next )
				)
				: __( 'Not scheduled.', 'riict-servicedesk' ),
		);

		$checks[] = array(
			'label' => __( 'WP-Cron', 'riict-servicedesk' ),
			'ok'    => true,
			'text'  => $disabled
				? __( 'Driven by a system cron (recommended).', 'riict-servicedesk' )
				: __( 'Driven by page views. On a low-traffic site please set up a system cron.', 'riict-servicedesk' ),
		);

		// Archivierung.
		$archive = wp_next_scheduled( 'riict_servicedesk_auto_archive_cron' );

		$checks[] = array(
			'label' => __( 'Auto archiving', 'riict-servicedesk' ),
			'ok'    => (bool) $archive,
			'text'  => $archive
				? sprintf(
					/* translators: %s: date and time */
					__( 'Next run: %s', 'riict-servicedesk' ),
					wp_date( 'd.m.Y H:i', $archive )
				)
				: __( 'Not scheduled – deactivate and reactivate the plugin once.', 'riict-servicedesk' ),
		);

		// Anhangsverzeichnis.
		$base      = RIICT_Servicedesk_Attachments::base_dir();
		$htaccess  = trailingslashit( $base['path'] ) . '.htaccess';
		$protected = file_exists( $htaccess );

		$checks[] = array(
			'label' => __( 'Attachment directory', 'riict-servicedesk' ),
			'ok'    => $protected,
			'text'  => $protected
				? __( 'Present and locked by .htaccess. On nginx please add a deny rule as well.', 'riict-servicedesk' )
				: __( 'Not locked – reactivate the plugin once.', 'riict-servicedesk' ),
		);

		// REST.
		$rest = '1' === (string) riict_servicedesk_get_option( 'protect_rest' );

		$checks[] = array(
			'label' => __( 'REST API protection', 'riict-servicedesk' ),
			'ok'    => $rest,
			'text'  => $rest
				? __( 'Active.', 'riict-servicedesk' )
				: __( 'Switched off – ticket content can be read through /wp-json.', 'riict-servicedesk' ),
		);

		// Absenderadresse.
		$from = (string) riict_servicedesk_get_option( 'from_email' );

		$checks[] = array(
			'label' => __( 'Sender address', 'riict-servicedesk' ),
			'ok'    => (bool) $from,
			'text'  => $from
				? $from
				: __( 'Not set – otherwise replies to notifications will not find the mailbox.', 'riict-servicedesk' ),
		);

		/**
		 * Eigene Prüfungen ergänzen.
		 *
		 * @param array $checks Prüfungen.
		 */
		return apply_filters( 'riict_servicedesk_diagnostics', $checks );
	}
}
