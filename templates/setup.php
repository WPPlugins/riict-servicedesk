<?php
/**
 * Das Einrichtungssetup.
 *
 * Vorgaben: $step (int), $steps (array<int,string>).
 *
 * @package RIICT_Servicedesk
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Die Datei wird aus einer Methode heraus eingebunden; die Variablen sind damit methodenlokal und nicht global.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Hier wird nur angezeigt; die Formulare prüfen ihren Nonce beim Absenden.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Die Datei wird aus einer Methode eingebunden; die Variablen sind methodenlokal.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sd_pages   = RIICT_Servicedesk_Pages::status();
$sd_created = isset( $_GET['created'] ) ? absint( $_GET['created'] ) : -1;
?>

<div class="wrap riict-servicedesk-admin riict-servicedesk-setup">

	<h1>
		<?php
		printf(
			/* translators: %s: the plugin display name */
			esc_html__( 'Setting up %s', 'riict-servicedesk' ),
			esc_html( riict_servicedesk_brand_name() )
		);
		?>
	</h1>

	<ol class="riict-servicedesk-setup-steps">
		<?php foreach ( $steps as $sd_number => $sd_label ) : ?>
			<li class="<?php echo $sd_number === $step ? 'is-active' : ( $sd_number < $step ? 'is-done' : '' ); ?>">
				<span class="riict-servicedesk-setup-num"><?php echo (int) $sd_number; ?></span>
				<span><?php echo esc_html( $sd_label ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php /* ================================================= Schritt 1 */ ?>
	<?php if ( 1 === $step ) : ?>

		<form method="post" class="riict-servicedesk-setup-panel">
			<?php wp_nonce_field( 'riict_servicedesk_setup' ); ?>
			<input type="hidden" name="riict_servicedesk_setup_step" value="1">

			<h2><?php esc_html_e( 'What does this service desk need to do?', 'riict-servicedesk' ); ?></h2>

			<p class="description">
				<?php esc_html_e( 'Every answer can be changed later under Settings. Switching something off here only hides it — nothing is deleted.', 'riict-servicedesk' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="riict-servicedesk-setup-brand"><?php esc_html_e( 'Name for the service desk', 'riict-servicedesk' ); ?></label>
					</th>
					<td>
						<input type="text"
						       name="brand_name"
						       id="riict-servicedesk-setup-brand"
						       class="regular-text"
						       value="<?php echo esc_attr( riict_servicedesk_brand_name() ); ?>">
						<p class="description">
							<?php esc_html_e( 'Appears in the admin menu, on the administration pages and as the sender name of notifications.', 'riict-servicedesk' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Record types', 'riict-servicedesk' ); ?></th>
					<td>
						<p>
							<label>
								<input type="checkbox" checked disabled>
								<strong><?php esc_html_e( 'Incidents', 'riict-servicedesk' ); ?></strong>
								— <?php esc_html_e( 'something is broken. Always on, this is the core.', 'riict-servicedesk' ); ?>
							</label>
						</p>
						<p>
							<label>
								<input type="checkbox" name="requests_enabled" value="1" <?php checked( '1', (string) riict_servicedesk_get_option( 'requests_enabled' ) ); ?>>
								<strong><?php esc_html_e( 'Service requests', 'riict-servicedesk' ); ?></strong>
								— <?php esc_html_e( 'things people ask for, guided by a catalogue, with approval.', 'riict-servicedesk' ); ?>
							</label>
						</p>
						<p>
							<label>
								<input type="checkbox" name="changes_enabled" value="1" <?php checked( '1', (string) riict_servicedesk_get_option( 'changes_enabled' ) ); ?>>
								<strong><?php esc_html_e( 'Changes', 'riict-servicedesk' ); ?></strong>
								— <?php esc_html_e( 'planned work with risk, time window and a rollback plan. For the IT team.', 'riict-servicedesk' ); ?>
							</label>
						</p>
						<p>
							<label>
								<input type="checkbox" name="problems_enabled" value="1" <?php checked( '1', (string) riict_servicedesk_get_option( 'problems_enabled' ) ); ?>>
								<strong><?php esc_html_e( 'Problems', 'riict-servicedesk' ); ?></strong>
								— <?php esc_html_e( 'collect several incidents under one cause and resolve them together.', 'riict-servicedesk' ); ?>
							</label>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Who may report?', 'riict-servicedesk' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="allow_guest_tickets" value="1" <?php checked( '1', (string) riict_servicedesk_get_option( 'allow_guest_tickets' ) ); ?>>
							<?php esc_html_e( 'Visitors without an account, by giving an email address', 'riict-servicedesk' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Off is the right answer whenever everyone who reports has an account — through your directory service, for instance. Then nobody can submit anonymously.', 'riict-servicedesk' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Continue to the pages', 'riict-servicedesk' ); ?></button>
			</p>
		</form>

	<?php /* ================================================= Schritt 2 */ ?>
	<?php elseif ( 2 === $step ) : ?>

		<form method="post" class="riict-servicedesk-setup-panel">
			<?php wp_nonce_field( 'riict_servicedesk_setup' ); ?>
			<input type="hidden" name="riict_servicedesk_setup_step" value="2">

			<h2><?php esc_html_e( 'Create the pages', 'riict-servicedesk' ); ?></h2>

			<p class="description">
				<?php esc_html_e( 'The plugin shows itself through shortcodes and therefore needs a page per view. Pages that already carry the right shortcode are recognised and left alone.', 'riict-servicedesk' ); ?>
			</p>

			<table class="widefat striped">
				<thead>
					<tr>
						<th style="width:30px;"></th>
						<th><?php esc_html_e( 'Page', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Content', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'For whom', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $sd_pages as $sd_key => $sd_page ) : ?>
						<?php if ( ! $sd_page['relevant'] ) : ?>
							<?php continue; ?>
						<?php endif; ?>
						<tr>
							<td>
								<?php if ( ! $sd_page['exists'] ) : ?>
									<input type="checkbox"
									       name="riict_servicedesk_create_pages[]"
									       id="riict-servicedesk-page-<?php echo esc_attr( $sd_key ); ?>"
									       value="<?php echo esc_attr( $sd_key ); ?>"
									       checked>
								<?php endif; ?>
							</td>
							<td>
								<label for="riict-servicedesk-page-<?php echo esc_attr( $sd_key ); ?>">
									<strong><?php echo esc_html( $sd_page['title'] ); ?></strong>
								</label>
								<p class="description"><?php echo esc_html( $sd_page['note'] ); ?></p>
							</td>
							<td><code><?php echo esc_html( $sd_page['shortcode'] ); ?></code></td>
							<td><?php echo esc_html( $sd_page['audience'] ); ?></td>
							<td>
								<?php if ( $sd_page['exists'] ) : ?>
									<span class="riict-servicedesk-setup-ok">
										<span class="dashicons dashicons-yes-alt"></span>
										<?php esc_html_e( 'exists', 'riict-servicedesk' ); ?>
									</span>
									<br>
									<a href="<?php echo esc_url( $sd_page['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'riict-servicedesk' ); ?></a>
								<?php else : ?>
									<span class="riict-servicedesk-muted"><?php esc_html_e( 'will be created', 'riict-servicedesk' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p style="margin-top:14px;">
				<label>
					<input type="checkbox" name="riict_servicedesk_group_pages" value="1" checked>
					<?php esc_html_e( 'Group the new pages under one parent page', 'riict-servicedesk' ); ?>
				</label>
			</p>
			<p class="description">
				<?php esc_html_e( 'Keeps them together in the page list and gives the addresses a common path. Recommended whenever the site has other content as well.', 'riict-servicedesk' ); ?>
			</p>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Create the pages and continue', 'riict-servicedesk' ); ?></button>
				<a href="<?php echo esc_url( RIICT_Servicedesk_Setup::url( 3 ) ); ?>" class="button"><?php esc_html_e( 'Skip', 'riict-servicedesk' ); ?></a>
			</p>
		</form>

	<?php /* ================================================= Schritt 3 */ ?>
	<?php elseif ( 3 === $step ) : ?>

		<form method="post" class="riict-servicedesk-setup-panel">
			<?php wp_nonce_field( 'riict_servicedesk_setup' ); ?>
			<input type="hidden" name="riict_servicedesk_setup_step" value="3">

			<h2><?php esc_html_e( 'Notifications', 'riict-servicedesk' ); ?></h2>

			<?php if ( $sd_created > 0 ) : ?>
				<div class="notice notice-success inline">
					<p>
						<?php
						printf(
							esc_html(
								/* translators: %d: number of pages */
								_n( '%d page created.', '%d pages created.', $sd_created, 'riict-servicedesk' )
							),
							(int) $sd_created
						);
						?>
					</p>
				</div>
			<?php elseif ( 0 === $sd_created ) : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'No page was created — everything needed was already there.', 'riict-servicedesk' ); ?></p>
				</div>
			<?php endif; ?>

			<p class="description">
				<?php esc_html_e( 'Without a sender address of your own, WordPress sends as wordpress@your-domain. Replies to that address usually land nowhere.', 'riict-servicedesk' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Send emails', 'riict-servicedesk' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="notifications" value="1" <?php checked( '1', (string) riict_servicedesk_get_option( 'notifications' ) ); ?>>
							<?php esc_html_e( 'On a new record, a status change, an assignment and a reply', 'riict-servicedesk' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="riict-servicedesk-setup-from"><?php esc_html_e( 'Sender address', 'riict-servicedesk' ); ?></label>
					</th>
					<td>
						<input type="email"
						       name="from_email"
						       id="riict-servicedesk-setup-from"
						       class="regular-text"
						       value="<?php echo esc_attr( riict_servicedesk_get_option( 'from_email' ) ); ?>"
						       placeholder="support@<?php echo esc_attr( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Use the mailbox you want replies to arrive in. If you later switch on inbound mail, use that same mailbox — then a reply to a notification lands on the right record by itself.', 'riict-servicedesk' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="riict-servicedesk-setup-name"><?php esc_html_e( 'Sender name', 'riict-servicedesk' ); ?></label>
					</th>
					<td>
						<input type="text"
						       name="from_name"
						       id="riict-servicedesk-setup-name"
						       class="regular-text"
						       value="<?php echo esc_attr( riict_servicedesk_get_option( 'from_name' ) ); ?>"
						       placeholder="<?php echo esc_attr( riict_servicedesk_brand_name() ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="riict-servicedesk-setup-group"><?php esc_html_e( 'Group address', 'riict-servicedesk' ); ?></label>
					</th>
					<td>
						<input type="email"
						       name="notify_email"
						       id="riict-servicedesk-setup-group"
						       class="regular-text"
						       value="<?php echo esc_attr( riict_servicedesk_get_option( 'notify_email' ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Where a new record is announced. Leave empty to notify every agent individually.', 'riict-servicedesk' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save and finish', 'riict-servicedesk' ); ?></button>
			</p>
		</form>

	<?php /* ================================================= Schritt 4 */ ?>
	<?php else : ?>

		<div class="riict-servicedesk-setup-panel">

			<h2><?php esc_html_e( 'That is the groundwork done', 'riict-servicedesk' ); ?></h2>

			<p class="description">
				<?php esc_html_e( 'What follows is optional. Each of these can wait until you actually need it.', 'riict-servicedesk' ); ?>
			</p>

			<table class="widefat striped riict-servicedesk-setup-next">
				<tbody>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Link the pages in your menu', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'The pages exist but are not linked anywhere. The administration page deliberately belongs in no menu — hand that address to the customer administrators directly.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="button"><?php esc_html_e( 'Menus', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Give people their roles', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Agents need the Servicedesk agent role, approvers the manager role. Everyone else needs nothing — reporting works for every logged-in user.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-roles' ) ); ?>" class="button"><?php esc_html_e( 'Roles', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Set due dates', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'A resolution target in hours per priority. Without one no record ever counts as overdue.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-settings#sla' ) ); ?>" class="button"><?php esc_html_e( 'Settings', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Accept records by email', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Fetches a mailbox over IMAP. Replies to notifications land on the right record, new mails become new records.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-settings#mail' ) ); ?>" class="button"><?php esc_html_e( 'Settings', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
					<?php if ( '1' === (string) riict_servicedesk_get_option( 'requests_enabled' ) ) : ?>
						<tr>
							<td>
								<strong><?php esc_html_e( 'Fill the service catalogue', 'riict-servicedesk' ); ?></strong>
								<p class="description">
									<?php esc_html_e( 'Until there is an entry, the catalogue page stays empty. Each entry is a guided form with fields of its own.', 'riict-servicedesk' ); ?>
								</p>
							</td>
							<td class="riict-servicedesk-setup-action">
								<?php $sd_admin_url = riict_servicedesk_admin_page_url(); ?>
								<?php if ( $sd_admin_url ) : ?>
									<a href="<?php echo esc_url( $sd_admin_url . '#riict-servicedesk-tab-catalog' ); ?>" class="button" target="_blank" rel="noopener"><?php esc_html_e( 'Catalogue', 'riict-servicedesk' ); ?></a>
								<?php else : ?>
									<span class="riict-servicedesk-muted"><?php esc_html_e( 'needs the administration page', 'riict-servicedesk' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endif; ?>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Connect the monitoring system', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Zabbix, Checkmk and the like can open incidents themselves. Needs the interface switched on and a key.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-settings#api' ) ); ?>" class="button"><?php esc_html_e( 'Settings', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
					<tr>
						<td>
							<strong><?php esc_html_e( 'Run the diagnosis', 'riict-servicedesk' ); ?></strong>
							<p class="description">
								<?php esc_html_e( 'Checks cron, the attachment directory, the REST protection and the sender address — the things that fail quietly.', 'riict-servicedesk' ); ?>
							</p>
						</td>
						<td class="riict-servicedesk-setup-action">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-docs#diagnosis' ) ); ?>" class="button"><?php esc_html_e( 'Documentation', 'riict-servicedesk' ); ?></a>
						</td>
					</tr>
				</tbody>
			</table>

			<form method="post" style="margin-top:18px;">
				<?php wp_nonce_field( 'riict_servicedesk_setup' ); ?>
				<input type="hidden" name="riict_servicedesk_setup_step" value="4">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Finish setup', 'riict-servicedesk' ); ?></button>
				<span class="description"><?php esc_html_e( 'Hides the reminder. This page stays available under the Servicedesk menu.', 'riict-servicedesk' ); ?></span>
			</form>

		</div>

	<?php endif; ?>

</div>
