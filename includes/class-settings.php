<?php
/**
 * Einstellungsseite (Einstellungen + Shortcode-Dokumentation).
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Settings {

	/**
	 * Alle Optionen mit Typ.
	 *
	 * @return array<string, string>
	 */
	/**
	 * Fehlertexte für Query-Parameter.
	 *
	 * @param string $code Fehlercode.
	 * @return string
	 */
	public static function error_message( $code ) {
		$map = array(
			'nonce'      => __( 'The security check failed. Please reload the page.', 'riict-servicedesk' ),
			'denied'     => __( 'You are not allowed to do this.', 'riict-servicedesk' ),
			'locked'     => __( 'This ticket is locked and can no longer be edited.', 'riict-servicedesk' ),
			'transition' => __( 'The workflow does not allow this status transition.', 'riict-servicedesk' ),
			'title'      => __( 'Please enter a title.', 'riict-servicedesk' ),
			'empty'      => __( 'Please enter some text.', 'riict-servicedesk' ),
			'save'       => __( 'Saving failed. Please try again.', 'riict-servicedesk' ),
			'upload'     => __( 'None of the selected files could be accepted.', 'riict-servicedesk' ),
			'spam'       => __( 'Your input could not be processed. Please try again.', 'riict-servicedesk' ),
			'rate'       => __( 'Too many records in a short time. Please try again later.', 'riict-servicedesk' ),
		);

		return isset( $map[ $code ] ) ? $map[ $code ] : __( 'Unknown error.', 'riict-servicedesk' );
	}

	/**
	 * Erfolgsmeldungen.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function success_message( $code ) {
		$map = array(
			'status'    => __( 'Status updated successfully.', 'riict-servicedesk' ),
			'quickedit' => __( 'Ticket saved.', 'riict-servicedesk' ),
			'reply'     => __( 'Reply added.', 'riict-servicedesk' ),
			'note'      => __( 'Internal note saved.', 'riict-servicedesk' ),
			'attachment' => __( 'Attachments uploaded.', 'riict-servicedesk' ),
			'attachment_deleted' => __( 'Attachment removed.', 'riict-servicedesk' ),
		);

		return isset( $map[ $code ] ) ? $map[ $code ] : '';
	}

	/**
	 * Einstellungsseite im Backend – rendert aus dem gemeinsamen Schema.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'riict_servicedesk_manage_settings' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$saved = false;

		if ( isset( $_POST['riict_servicedesk_save_settings'] ) && check_admin_referer( 'riict_servicedesk_save_settings', 'riict_servicedesk_settings_nonce' ) ) {
			self::save();
			$saved = true;
		}

		$frontend_url = riict_servicedesk_admin_page_url();
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'riict-servicedesk' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $frontend_url ) : ?>
				<div class="notice notice-info inline">
					<p>
						<?php esc_html_e( 'The same settings are available to your customer administrators in the front end:', 'riict-servicedesk' ); ?>
						<a href="<?php echo esc_url( $frontend_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $frontend_url ); ?></a>
					</p>
				</div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'riict_servicedesk_save_settings', 'riict_servicedesk_settings_nonce' ); ?>

				<?php foreach ( RIICT_Servicedesk_Schema::sections() as $sd_key => $section ) : ?>
					<?php /* Der Anker macht Verweise wie …settings#api möglich. */ ?>
					<h2 id="<?php echo esc_attr( $sd_key ); ?>"><?php echo esc_html( $section['label'] ); ?></h2>
					<table class="form-table" role="presentation">
						<?php foreach ( $section['fields'] as $key => $field ) : ?>
							<?php self::render_admin_field( $key, $field ); ?>
						<?php endforeach; ?>
					</table>
				<?php endforeach; ?>

				<?php submit_button( __( 'Save', 'riict-servicedesk' ), 'primary', 'riict_servicedesk_save_settings' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Rendert ein Schema-Feld als Zeile der WordPress-Formulartabelle.
	 *
	 * @param string $key   Schlüssel.
	 * @param array  $field Definition.
	 */
	private static function render_admin_field( $key, $field ) {
		$type     = isset( $field['type'] ) ? $field['type'] : 'text';
		$value    = riict_servicedesk_get_option( $key );
		$help     = RIICT_Servicedesk_Schema::resolve( $field, 'help' );
		$disabled = (bool) RIICT_Servicedesk_Schema::resolve( $field, 'disabled' );
		$id       = 'riict-servicedesk-' . str_replace( '_', '-', $key );

		if ( RIICT_Servicedesk_Schema::is_widget( $type ) ) {
			?>
			<tr>
				<th scope="row"><?php echo esc_html( $field['label'] ); ?></th>
				<td>
					<?php RIICT_Servicedesk_Schema::render_widget( $type ); ?>
					<?php if ( $help ) : ?>
						<p class="description"><?php echo esc_html( $help ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<?php
			return;
		}
		?>
		<tr>
			<th scope="row">
				<?php if ( 'bool' !== $type ) : ?>
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<?php else : ?>
					<?php echo esc_html( $field['label'] ); ?>
				<?php endif; ?>
			</th>
			<td>
				<?php if ( 'bool' === $type ) : ?>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>" value="1" <?php checked( $value, '1' ); ?> <?php disabled( $disabled ); ?>>
						<?php esc_html_e( 'Active', 'riict-servicedesk' ); ?>
					</label>

				<?php elseif ( 'select' === $type ) : ?>
					<select name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php disabled( $disabled ); ?>>
						<?php foreach ( (array) RIICT_Servicedesk_Schema::resolve( $field, 'options' ) as $option_value => $label ) : ?>
							<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( (string) $value, (string) $option_value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

				<?php elseif ( 'password' === $type ) : ?>
					<input type="password" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>" value="" autocomplete="new-password" class="regular-text"
						placeholder="<?php echo $value ? esc_attr__( '•••••••• (leave unchanged)', 'riict-servicedesk' ) : ''; ?>">

				<?php elseif ( 'number' === $type ) : ?>
					<input type="number" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>"
						min="<?php echo esc_attr( isset( $field['min'] ) ? $field['min'] : 0 ); ?>"
						max="<?php echo esc_attr( isset( $field['max'] ) ? $field['max'] : 9999 ); ?>" class="small-text">

				<?php else : ?>
					<input type="<?php echo 'email' === $type ? 'email' : 'text'; ?>" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $id ); ?>"
						value="<?php echo esc_attr( $value ); ?>" class="regular-text"
						placeholder="<?php echo esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ); ?>">
				<?php endif; ?>

				<?php if ( $help ) : ?>
					<p class="description"><?php echo esc_html( $help ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Einstellungen über das gemeinsame Schema speichern.
	 */
	private static function save() {
		RIICT_Servicedesk_Schema::save( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/**
	 * Eigene Backend-Seite: Rollen und Rechte.
	 *
	 * Bleibt erhalten, damit alte Lesezeichen nicht ins Leere führen; im Menü
	 * steht die Übersicht jetzt als Lasche der Dokumentation.
	 */
	public static function render_roles_page() {
		if ( ! current_user_can( 'riict_servicedesk_manage_settings' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php esc_html_e( 'Roles & permissions', 'riict-servicedesk' ); ?></h1>
			<?php self::render_role_docs(); ?>
		</div>
		<?php
	}

	public static function render_role_docs() {
		$sets = RIICT_Servicedesk_Roles::role_capabilities();

		$labels = array(
			RIICT_Servicedesk_Roles::ROLE_CUSTOMER => __( 'Servicedesk customer', 'riict-servicedesk' ),
			RIICT_Servicedesk_Roles::ROLE_AGENT    => __( 'Servicedesk agent', 'riict-servicedesk' ),
			RIICT_Servicedesk_Roles::ROLE_MANAGER  => __( 'Servicedesk manager', 'riict-servicedesk' ),
		);

		$descriptions = array(
			'riict_servicedesk_create_tickets'  => __( 'Create tickets', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets'    => __( 'See every ticket (the agent view)', 'riict-servicedesk' ),
			'riict_servicedesk_edit_tickets'    => __( 'Edit tickets', 'riict-servicedesk' ),
			'riict_servicedesk_assign_tickets'  => __( 'Set the assignee, the due date and internal notes', 'riict-servicedesk' ),
			'riict_servicedesk_view_internal'   => __( 'See internal notes', 'riict-servicedesk' ),
			'riict_servicedesk_delete_tickets'  => __( 'Delete tickets and attachments', 'riict-servicedesk' ),
			'riict_servicedesk_manage_settings' => __( 'Change settings', 'riict-servicedesk' ),
		);
		?>
		<h2><?php esc_html_e( 'Roles and permissions', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:900px;">
			<?php esc_html_e( 'The plugin brings roles of its own, so that agents no longer need editor rights for posts, pages and the media library. Administrators get every right, editors get the agent rights – existing installations therefore keep running unchanged.', 'riict-servicedesk' ); ?>
		</p>

		<table class="widefat striped" style="max-width:900px;margin-top:15px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Permission', 'riict-servicedesk' ); ?></th>
					<?php foreach ( $labels as $label ) : ?>
						<th style="width:150px;"><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $descriptions as $cap => $text ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $text ); ?></strong><br>
							<code><?php echo esc_html( $cap ); ?></code>
						</td>
						<?php foreach ( $sets as $caps ) : ?>
							<td><?php echo in_array( $cap, $caps, true ) ? '&#10003;' : '&mdash;'; ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="notice notice-info inline" style="margin-top:25px;max-width:900px;">
			<p>
				<?php
				printf(
					/* translators: %s: capability name */
					esc_html__( 'An agent is whoever holds the %s permission. The filter riict_servicedesk_status_transitions and the option riict_servicedesk_agent_capability let you adjust that.', 'riict-servicedesk' ),
					'<code>' . esc_html( riict_servicedesk_get_option( 'agent_capability' ) ) . '</code>'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Shortcode-Dokumentation.
	 */
}
