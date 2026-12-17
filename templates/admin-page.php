<?php
/**
 * Template: Frontend-Verwaltung [riict_servicedesk_admin]
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$sd_sections = RIICT_Servicedesk_Schema::sections();
$sd_notices  = RIICT_Servicedesk_Frontend_Admin::notices();

$sd_tabs = array();

foreach ( $sd_sections as $sd_key => $sd_section ) {
	$sd_tabs[ $sd_key ] = $sd_section['label'];
}

$sd_tabs['terms']     = __( 'Statuses & categories', 'riict-servicedesk' );

if ( '1' === (string) riict_servicedesk_get_option( 'requests_enabled' ) && current_user_can( 'riict_servicedesk_manage_catalog' ) ) {
	$sd_tabs['catalog'] = __( 'Service catalogue', 'riict-servicedesk' );
}

$sd_tabs['approvers'] = __( 'Approver', 'riict-servicedesk' );

if ( '1' === (string) riict_servicedesk_get_option( 'changes_enabled' ) ) {
	$sd_tabs['freeze'] = __( 'Freeze periods', 'riict-servicedesk' );
}

$sd_tabs['reports']   = __( 'Reporting', 'riict-servicedesk' );
$sd_tabs['usermgmt']  = __( 'User', 'riict-servicedesk' );
$sd_tabs['shortcodes'] = __( 'Shortcodes', 'riict-servicedesk' );
$sd_tabs['diagnose']  = __( 'Diagnosis', 'riict-servicedesk' );

$sd_active = 'general';
?>

<div class="riict-servicedesk-admin-app" id="riict-servicedesk-admin">

	<div class="riict-servicedesk-admin-head">
		<h2>
			<?php
			printf(
				/* translators: %s: the plugin display name */
				esc_html__( '%s – administration', 'riict-servicedesk' ),
				esc_html( riict_servicedesk_brand_name() )
			);
			?>
		</h2>
		<p class="riict-servicedesk-hint">
			<?php
			printf(
				/* translators: %s: user name */
				esc_html__( 'Logged in as %s', 'riict-servicedesk' ),
				esc_html( wp_get_current_user()->display_name )
			);
			?>
		</p>
	</div>

	<?php foreach ( $sd_notices as $sd_notice ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-<?php echo esc_attr( $sd_notice['type'] ); ?>">
			<?php echo esc_html( $sd_notice['text'] ); ?>
		</div>
	<?php endforeach; ?>

	<nav class="riict-servicedesk-admin-tabs" role="tablist">
		<?php foreach ( $sd_tabs as $sd_key => $sd_label ) : ?>
			<button type="button"
			        class="riict-servicedesk-admin-tab<?php echo $sd_key === $sd_active ? ' is-active' : ''; ?>"
			        data-riict-servicedesk-target="<?php echo esc_attr( $sd_key ); ?>"
			        role="tab">
				<?php echo esc_html( $sd_label ); ?>
			</button>
		<?php endforeach; ?>
	</nav>

	<?php /* ---------- Einstellungs-Abschnitte aus dem Schema ---------- */ ?>
	<?php foreach ( $sd_sections as $sd_key => $sd_section ) : ?>
		<section class="riict-servicedesk-admin-panel<?php echo $sd_key === $sd_active ? ' is-active' : ''; ?>" id="riict-servicedesk-tab-<?php echo esc_attr( $sd_key ); ?>">
			<h3><?php echo esc_html( $sd_section['label'] ); ?></h3>

			<form method="post" action="">
				<?php wp_nonce_field( 'riict_servicedesk_admin_save_settings', 'riict_servicedesk_admin_nonce' ); ?>
				<input type="hidden" name="riict_servicedesk_admin_action" value="save_settings">
				<input type="hidden" name="riict_servicedesk_section" value="<?php echo esc_attr( $sd_key ); ?>">
				<input type="hidden" name="riict_servicedesk_tab" value="<?php echo esc_attr( $sd_key ); ?>">

				<div class="riict-servicedesk-admin-grid">
					<?php foreach ( $sd_section['fields'] as $sd_field_key => $sd_field ) : ?>
						<?php RIICT_Servicedesk_Frontend_Admin::render_field( $sd_field_key, $sd_field ); ?>
					<?php endforeach; ?>
				</div>

				<?php if ( 'mail' === $sd_key ) : ?>
					<?php $sd_last = RIICT_Servicedesk_Mail_Inbox::last_run(); ?>

					<?php if ( $sd_last ) : ?>
						<p class="riict-servicedesk-hint">
							<?php
							printf(
								/* translators: 1: date and time, 2: number processed, 3: number of new tickets, 4: number of replies */
								esc_html__( 'Last run on %1$s: %2$d processed, %3$d new tickets, %4$d replies.', 'riict-servicedesk' ),
								esc_html( isset( $sd_last['time'] ) ? $sd_last['time'] : '–' ),
								(int) $sd_last['processed'],
								(int) $sd_last['created'],
								(int) $sd_last['replies']
							);
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>

				<div class="riict-servicedesk-admin-actions">
					<button type="submit" class="riict-servicedesk-btn-primary"><?php esc_html_e( 'Save', 'riict-servicedesk' ); ?></button>
				</div>
			</form>

			<?php if ( 'mail' === $sd_key ) : ?>
				<div class="riict-servicedesk-admin-subactions">
					<form method="post" action="">
						<?php wp_nonce_field( 'riict_servicedesk_admin_mail_test', 'riict_servicedesk_admin_nonce' ); ?>
						<input type="hidden" name="riict_servicedesk_admin_action" value="mail_test">
						<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Test the connection', 'riict-servicedesk' ); ?></button>
					</form>

					<form method="post" action="">
						<?php wp_nonce_field( 'riict_servicedesk_admin_mail_fetch', 'riict_servicedesk_admin_nonce' ); ?>
						<input type="hidden" name="riict_servicedesk_admin_action" value="mail_fetch">
						<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Fetch now', 'riict-servicedesk' ); ?></button>
					</form>
				</div>

				<div class="riict-servicedesk-admin-note">
					<p>
						<strong><?php esc_html_e( 'How the matching works:', 'riict-servicedesk' ); ?></strong>
						<?php esc_html_e( 'Outgoing notifications carry a reference such as [#SD-42] in the subject. When the customer replies to one, the text ends up as a reply on the right ticket. Without that reference the plugin looks at In-Reply-To; only then does a new ticket come into being.', 'riict-servicedesk' ); ?>
					</p>
					<p>
						<?php esc_html_e( 'The sender is matched to a user account by email address – with LDAP in place therefore automatically to the directory account with the same address.', 'riict-servicedesk' ); ?>
					</p>
				</div>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>

	<?php /* ---------- Status, Prioritäten, Kategorien ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-terms">
		<h3><?php esc_html_e( 'Statuses, priorities and categories', 'riict-servicedesk' ); ?></h3>

		<?php
		$sd_taxonomies = array(
			'riict_servicedesk_status'   => __( 'Status', 'riict-servicedesk' ),
			'riict_servicedesk_priority' => __( 'Priorities', 'riict-servicedesk' ),
			'riict_servicedesk_category' => __( 'Categories', 'riict-servicedesk' ),
		);

		$sd_protected = RIICT_Servicedesk_Record_Types::workflow_statuses();
		?>

		<?php foreach ( $sd_taxonomies as $sd_tax => $sd_tax_label ) : ?>
			<div class="riict-servicedesk-admin-termblock">
				<h4><?php echo esc_html( $sd_tax_label ); ?></h4>

				<ul class="riict-servicedesk-term-list">
					<?php foreach ( RIICT_Servicedesk_Taxonomies::get_terms_safe( $sd_tax ) as $sd_term ) : ?>
						<li>
							<span class="riict-servicedesk-term-name"><?php echo esc_html( $sd_term->name ); ?></span>
							<code><?php echo esc_html( $sd_term->slug ); ?></code>
							<span class="riict-servicedesk-term-count">
								<?php
								printf(
									/* translators: %d: count */
									esc_html__( '%d tickets', 'riict-servicedesk' ),
									(int) $sd_term->count
								);
								?>
							</span>

							<?php if ( 'riict_servicedesk_status' === $sd_tax && in_array( $sd_term->slug, $sd_protected, true ) ) : ?>
								<span class="riict-servicedesk-term-locked" title="<?php esc_attr_e( 'Required by the workflow', 'riict-servicedesk' ); ?>">
									<span class="dashicons dashicons-lock"></span>
								</span>
							<?php else : ?>
								<form method="post" action="" class="riict-servicedesk-inline-form">
									<?php wp_nonce_field( 'riict_servicedesk_admin_delete_term', 'riict_servicedesk_admin_nonce' ); ?>
									<input type="hidden" name="riict_servicedesk_admin_action" value="delete_term">
									<input type="hidden" name="riict_servicedesk_taxonomy" value="<?php echo esc_attr( $sd_tax ); ?>">
									<input type="hidden" name="riict_servicedesk_term_id" value="<?php echo (int) $sd_term->term_id; ?>">
									<button type="submit" class="riict-servicedesk-attachment-del" title="<?php esc_attr_e( 'Delete', 'riict-servicedesk' ); ?>">
										<span class="dashicons dashicons-no-alt"></span>
									</button>
								</form>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>

				<form method="post" action="" class="riict-servicedesk-term-add">
					<?php wp_nonce_field( 'riict_servicedesk_admin_add_term', 'riict_servicedesk_admin_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_admin_action" value="add_term">
					<input type="hidden" name="riict_servicedesk_taxonomy" value="<?php echo esc_attr( $sd_tax ); ?>">
					<input type="text" name="riict_servicedesk_term_name" placeholder="<?php esc_attr_e( 'New entry', 'riict-servicedesk' ); ?>" required>
					<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Add', 'riict-servicedesk' ); ?></button>
				</form>
			</div>
		<?php endforeach; ?>

		<div class="riict-servicedesk-admin-note">
			<p>
				<?php esc_html_e( 'New statuses widen the selection, but not the workflow – which transitions are allowed is steered by the filter riict_servicedesk_status_transitions. Every status a workflow names is therefore locked against deletion.', 'riict-servicedesk' ); ?>
			</p>
		</div>
	</section>

	<?php /* ---------- Servicekatalog ---------- */ ?>
	<?php if ( isset( $sd_tabs['catalog'] ) ) : ?>
		<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-catalog">
			<?php include RIICT_SERVICEDESK_DIR . 'templates/admin-catalog.php'; ?>
		</section>
	<?php endif; ?>

	<?php /* ---------- Genehmiger je Kategorie ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-approvers">
		<h3><?php esc_html_e( 'Approver per category', 'riict-servicedesk' ); ?></h3>

		<p class="description" style="max-width:800px;">
			<?php esc_html_e( 'Whoever is on file here decides on the service requests and changes of that category. Catalogue items may bring an approver of their own, which takes precedence.', 'riict-servicedesk' ); ?>
		</p>

		<table class="riict-servicedesk-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Approver', 'riict-servicedesk' ); ?></th>
					<th style="width:120px;"></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' ) as $sd_cat ) : ?>
					<?php $sd_current = RIICT_Servicedesk_Approvals::get_category_approver( $sd_cat->term_id ); ?>
					<tr>
						<td><strong><?php echo esc_html( $sd_cat->name ); ?></strong></td>
						<td colspan="2">
							<form method="post" action="" class="riict-servicedesk-inline-form">
								<?php wp_nonce_field( 'riict_servicedesk_admin_set_approver', 'riict_servicedesk_admin_nonce' ); ?>
								<input type="hidden" name="riict_servicedesk_admin_action" value="set_approver">
								<input type="hidden" name="riict_servicedesk_term_id" value="<?php echo (int) $sd_cat->term_id; ?>">

								<select name="riict_servicedesk_approver">
									<option value="0"><?php esc_html_e( '-- Nobody --', 'riict-servicedesk' ); ?></option>
									<?php foreach ( RIICT_Servicedesk_Users::list_users( '', 200 ) as $sd_user ) : ?>
										<option value="<?php echo (int) $sd_user->ID; ?>" <?php selected( $sd_current, (int) $sd_user->ID ); ?>>
											<?php echo esc_html( $sd_user->display_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>

								<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Apply', 'riict-servicedesk' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="riict-servicedesk-admin-note">
			<p>
				<?php esc_html_e( 'When nobody is on file for a category, the default approver from the settings under "Record types" applies. Users holding the riict_servicedesk_approve capability (Servicedesk manager role) can decide any approval as a stand-in.', 'riict-servicedesk' ); ?>
			</p>
		</div>
	</section>

	<?php /* ---------- Freeze-Perioden ---------- */ ?>
	<?php if ( isset( $sd_tabs['freeze'] ) ) : ?>
		<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-freeze">
			<h3><?php esc_html_e( 'Freeze periods', 'riict-servicedesk' ); ?></h3>

			<p class="description" style="max-width:800px;">
				<?php esc_html_e( 'During a freeze period changes can neither be approved nor scheduled nor implemented. Emergency changes are exempt.', 'riict-servicedesk' ); ?>
			</p>

			<?php $sd_freezes = RIICT_Servicedesk_Calendar::get_freezes(); ?>

			<?php if ( $sd_freezes ) : ?>
				<table class="riict-servicedesk-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Label', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'From', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'To', 'riict-servicedesk' ); ?></th>
							<th style="width:80px;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sd_freezes as $sd_index => $sd_freeze ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $sd_freeze['label'] ); ?></strong></td>
								<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sd_freeze['from'] ) ) ); ?></td>
								<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sd_freeze['to'] ) ) ); ?></td>
								<td>
									<form method="post" action="" class="riict-servicedesk-inline-form">
										<?php wp_nonce_field( 'riict_servicedesk_admin_delete_freeze', 'riict_servicedesk_admin_nonce' ); ?>
										<input type="hidden" name="riict_servicedesk_admin_action" value="delete_freeze">
										<input type="hidden" name="riict_servicedesk_freeze_index" value="<?php echo (int) $sd_index; ?>">
										<button type="submit" class="riict-servicedesk-attachment-del" title="<?php esc_attr_e( 'Remove', 'riict-servicedesk' ); ?>">
											<span class="dashicons dashicons-no-alt"></span>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="riict-servicedesk-no-results"><?php esc_html_e( 'No freeze period has been entered.', 'riict-servicedesk' ); ?></p>
			<?php endif; ?>

			<form method="post" action="" class="riict-servicedesk-admin-grid" style="margin-top:20px;">
				<?php wp_nonce_field( 'riict_servicedesk_admin_add_freeze', 'riict_servicedesk_admin_nonce' ); ?>
				<input type="hidden" name="riict_servicedesk_admin_action" value="add_freeze">

				<div class="riict-servicedesk-admin-field">
					<label for="riict_servicedesk_freeze_label"><?php esc_html_e( 'Label', 'riict-servicedesk' ); ?></label>
					<input type="text" name="riict_servicedesk_freeze_label" id="riict_servicedesk_freeze_label"
					       placeholder="<?php esc_attr_e( 'e.g. Year-end closing', 'riict-servicedesk' ); ?>">
				</div>

				<div class="riict-servicedesk-admin-field">
					<label for="riict_servicedesk_freeze_from"><?php esc_html_e( 'From', 'riict-servicedesk' ); ?></label>
					<input type="date" name="riict_servicedesk_freeze_from" id="riict_servicedesk_freeze_from" required>
				</div>

				<div class="riict-servicedesk-admin-field">
					<label for="riict_servicedesk_freeze_to"><?php esc_html_e( 'To', 'riict-servicedesk' ); ?></label>
					<input type="date" name="riict_servicedesk_freeze_to" id="riict_servicedesk_freeze_to" required>
				</div>

				<div class="riict-servicedesk-admin-field riict-servicedesk-admin-actions">
					<button type="submit" class="riict-servicedesk-btn-primary"><?php esc_html_e( 'Add', 'riict-servicedesk' ); ?></button>
				</div>
			</form>
		</section>
	<?php endif; ?>

	<?php /* ---------- Benutzer ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-usermgmt">
		<h3><?php esc_html_e( 'Users and roles', 'riict-servicedesk' ); ?></h3>

		<?php
		$sd_search         = isset( $_GET['riict_servicedesk_user_search'] ) ? sanitize_text_field( wp_unslash( $_GET['riict_servicedesk_user_search'] ) ) : '';
		$sd_users          = RIICT_Servicedesk_Users::list_users( $sd_search, 50 );
		$sd_roles          = wp_roles()->get_names();
		$sd_can_edit_users = current_user_can( 'edit_users' ) && current_user_can( 'promote_users' );
		$sd_manageable     = array();

		foreach ( array( RIICT_Servicedesk_Roles::ROLE_CUSTOMER, RIICT_Servicedesk_Roles::ROLE_AGENT, RIICT_Servicedesk_Roles::ROLE_MANAGER ) as $sd_role_key ) {
			if ( isset( $sd_roles[ $sd_role_key ] ) ) {
				$sd_manageable[ $sd_role_key ] = $sd_roles[ $sd_role_key ];
			}
		}
		?>

		<form method="get" action="" class="riict-servicedesk-admin-search">
			<input type="search" name="riict_servicedesk_user_search" value="<?php echo esc_attr( $sd_search ); ?>"
			       placeholder="<?php esc_attr_e( 'Name or email', 'riict-servicedesk' ); ?>">
			<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Search', 'riict-servicedesk' ); ?></button>
		</form>

		<table class="riict-servicedesk-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Email', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Role', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sd_users as $sd_user ) : ?>
					<?php $sd_current_role = $sd_user->roles ? reset( $sd_user->roles ) : ''; ?>
					<tr>
						<td><?php echo esc_html( $sd_user->display_name ); ?></td>
						<td><?php echo esc_html( $sd_user->user_email ); ?></td>
						<td>
							<?php if ( (int) $sd_user->ID === get_current_user_id() || ! $sd_can_edit_users || ! current_user_can( 'edit_user', $sd_user->ID ) || ! current_user_can( 'promote_user', $sd_user->ID ) ) : ?>
								<em><?php echo esc_html( isset( $sd_roles[ $sd_current_role ] ) ? translate_user_role( $sd_roles[ $sd_current_role ] ) : $sd_current_role ); ?></em>
							<?php else : ?>
								<form method="post" action="" class="riict-servicedesk-inline-form">
									<?php wp_nonce_field( 'riict_servicedesk_admin_set_role', 'riict_servicedesk_admin_nonce' ); ?>
									<input type="hidden" name="riict_servicedesk_admin_action" value="set_role">
									<input type="hidden" name="riict_servicedesk_user_id" value="<?php echo (int) $sd_user->ID; ?>">
									<select name="riict_servicedesk_role">
										<?php foreach ( $sd_manageable as $sd_role_key => $sd_role_name ) : ?>
											<option value="<?php echo esc_attr( $sd_role_key ); ?>" <?php selected( $sd_current_role, $sd_role_key ); ?>>
												<?php echo esc_html( translate_user_role( $sd_role_name ) ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Apply', 'riict-servicedesk' ); ?></button>
								</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="riict-servicedesk-admin-note">
			<p>
				<?php esc_html_e( 'Users from the directory service appear here as soon as they have logged in for the first time. Which role they get automatically is set under "Users & LDAP".', 'riict-servicedesk' ); ?>
			</p>
		</div>
	</section>

	<?php /* ---------- Auswertung ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-reports">
		<?php RIICT_Servicedesk_Reports::render_body( riict_servicedesk_admin_page_url() ); ?>
	</section>

	<?php /* ---------- Shortcodes ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-shortcodes">
		<?php RIICT_Servicedesk_Docs::render_body(); ?>
	</section>

	<?php /* ---------- Diagnose ---------- */ ?>
	<section class="riict-servicedesk-admin-panel" id="riict-servicedesk-tab-diagnose">
		<h3><?php esc_html_e( 'Diagnosis', 'riict-servicedesk' ); ?></h3>

		<ul class="riict-servicedesk-diagnostics">
			<?php foreach ( RIICT_Servicedesk_Frontend_Admin::diagnostics() as $sd_check ) : ?>
				<li class="<?php echo $sd_check['ok'] ? 'is-ok' : 'is-warn'; ?>">
					<span class="dashicons <?php echo $sd_check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
					<div>
						<strong><?php echo esc_html( $sd_check['label'] ); ?></strong>
						<span><?php echo esc_html( $sd_check['text'] ); ?></span>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>


	</section>

</div>
