<?php
/**
 * Template: Einzelnes Ticket.
 *
 * Erwartet: $ticket_id, $ticket
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

if ( ! isset( $ticket_id ) || ! $ticket_id ) {
	$ticket_id = (int) get_the_ID();
}
if ( ! isset( $ticket ) || ! $ticket ) {
	$ticket = get_post( $ticket_id );
}

if ( ! $ticket_id || ! $ticket ) {
	echo '<p>' . esc_html__( 'No ticket given.', 'riict-servicedesk' ) . '</p>';
	return;
}

$is_agent = riict_servicedesk_is_agent();
$can_edit = riict_servicedesk_can_edit_ticket( $ticket_id );

$status_slug   = riict_servicedesk_get_status_slug( $ticket_id );
$status_name   = $status_slug ? RIICT_Servicedesk_Taxonomies::term_name( $status_slug, 'riict_servicedesk_status' ) : '';
$priority_terms = get_the_terms( $ticket_id, 'riict_servicedesk_priority' );
$category_terms = get_the_terms( $ticket_id, 'riict_servicedesk_category' );

$priority_term = ( $priority_terms && ! is_wp_error( $priority_terms ) ) ? reset( $priority_terms ) : null;
$category_term = ( $category_terms && ! is_wp_error( $category_terms ) ) ? reset( $category_terms ) : null;

$assigned = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
$due_date = get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_DUE_DATE, true );
$can_see_internal = riict_servicedesk_can_view_internal();
$internal        = $can_see_internal ? get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_INTERNAL, true ) : '';

$is_locked   = riict_servicedesk_is_locked_status( $status_slug );
$is_editable = $can_edit && ! $is_locked;

$record_type   = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );
$type_config   = RIICT_Servicedesk_Record_Types::get( $record_type );
$next_statuses = $is_editable ? RIICT_Servicedesk_Workflow::get_next_statuses_for( $ticket_id ) : array();

// Für die Schnellbearbeitung nur workflow-konforme Ziele anbieten.
$selectable_statuses = array_merge( array( $status_slug ), $next_statuses );
$selectable_statuses = array_values( array_filter( array_unique( $selectable_statuses ) ) );

$all_priorities = $is_editable ? RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' ) : array();
$all_categories = $is_editable ? RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' ) : array();
$can_assign     = $is_agent && current_user_can( 'riict_servicedesk_assign_tickets' );
$all_users      = ( $is_editable && $can_assign ) ? RIICT_Servicedesk_Admin::get_agent_users() : array();

$allow_replies = '1' === (string) riict_servicedesk_get_option( 'allow_replies' ) && ! $is_locked;

$updated = isset( $_GET['riict_servicedesk_updated'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_updated'] ) ) : '';
$error   = isset( $_GET['riict_servicedesk_error'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_error'] ) ) : '';

$success_text = $updated ? RIICT_Servicedesk_Settings::success_message( $updated ) : '';
$error_text   = $error ? RIICT_Servicedesk_Settings::error_message( $error ) : '';

/*
 * Die Schnellbearbeitung ist normalerweise zugeklappt. Sie öffnet sich, wenn
 * man über den Bearbeiten-Link aus der Liste kommt (riict_servicedesk_edit=1) oder wenn ein
 * Speichervorgang fehlgeschlagen ist – sonst müsste man sie nach jedem Fehler
 * von Hand wieder aufklappen.
 */
$edit_errors   = array( 'title', 'transition', 'save', 'window', 'locked' );
$quick_edit_on = ! empty( $_GET['riict_servicedesk_edit'] ) || in_array( $error, $edit_errors, true );

$history = RIICT_Servicedesk_Workflow::get_history( $ticket_id, $can_see_internal );

$approval_state  = RIICT_Servicedesk_Approvals::get_state( $ticket_id );
$approval_error  = RIICT_Servicedesk_Approvals::pull_message();
$catalog_item    = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Catalog::META_ITEM, true );
$is_change       = RIICT_Servicedesk_Record_Types::CHANGE === $record_type;

$attachments_on  = RIICT_Servicedesk_Attachments::enabled();
$ticket_files    = $attachments_on ? RIICT_Servicedesk_Attachments::get_attachments( $ticket_id, 0 ) : array();
$upload_warnings = RIICT_Servicedesk_Frontend::pull_upload_errors();
?>

<div class="riict-servicedesk-ticket-single" id="riict-servicedesk-ticket">

	<?php if ( $success_text ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-success"><?php echo esc_html( $success_text ); ?></div>
	<?php elseif ( $error_text ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error"><?php echo esc_html( $error_text ); ?></div>
	<?php endif; ?>

	<?php if ( $approval_error ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error"><?php echo esc_html( $approval_error ); ?></div>
	<?php endif; ?>

	<?php if ( $upload_warnings ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error">
			<ul class="riict-servicedesk-alert-list">
				<?php foreach ( $upload_warnings as $warning ) : ?>
					<li><?php echo esc_html( $warning ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="riict-servicedesk-ticket-header">
		<?php
		/*
		 * Den Titel nur dort ausgeben, wo ihn sonst niemand ausgibt. Auf der
		 * Beitragsseite selbst hat das Theme ihn schon über dem Inhalt
		 * gezeigt — ein zweiter wäre eine Dopplung. Beim Shortcode auf einer
		 * eigenen Seite trägt die Seite ihren eigenen Titel ("Meine
		 * Vorgänge"), dort fehlt er also noch.
		 */
		if ( ! empty( $sd_show_title ) ) :
			?>
			<h1><?php echo esc_html( $ticket->post_title ); ?></h1>
		<?php endif; ?>
		<div class="riict-servicedesk-ticket-meta">
			<span class="riict-servicedesk-ticket-number"><?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $ticket_id ) ); ?></span>

			<?php RIICT_Servicedesk_Record_Types::badge( $record_type ); ?>

			<?php if ( $status_name ) : ?>
				<span class="riict-servicedesk-status riict-servicedesk-status-<?php echo esc_attr( $status_slug ); ?>"><?php echo esc_html( $status_name ); ?></span>
			<?php endif; ?>

			<?php if ( $priority_term ) : ?>
				<span class="riict-servicedesk-priority riict-servicedesk-priority-<?php echo esc_attr( $priority_term->slug ); ?>">
					<?php echo esc_html( $priority_term->name ); ?>
				</span>
			<?php endif; ?>

			<span class="riict-servicedesk-date"><?php echo esc_html( get_the_date( '', $ticket ) ); ?></span>
		</div>
	</div>

	<div class="riict-servicedesk-ticket-content">
		<?php echo wp_kses_post( riict_servicedesk_render_content( $ticket->post_content ) ); ?>
	</div>

	<?php if ( $catalog_item ) : ?>
		<?php RIICT_Servicedesk_Fields::render_snapshot( $ticket_id ); ?>
	<?php endif; ?>

	<?php if ( $is_change ) : ?>
		<?php RIICT_Servicedesk_Changes::render_panel( $ticket_id, $is_editable ); ?>
	<?php endif; ?>

	<?php if ( RIICT_Servicedesk_Record_Types::is_enabled( RIICT_Servicedesk_Record_Types::PROBLEM ) ) : ?>
		<?php RIICT_Servicedesk_Problems::render_panel( $ticket_id, $is_editable ); ?>
	<?php endif; ?>

	<?php if ( $approval_state ) : ?>
		<?php RIICT_Servicedesk_Approvals::render_box( $ticket_id ); ?>
	<?php endif; ?>

	<div class="riict-servicedesk-ticket-details">
		<h3><?php esc_html_e( 'Details', 'riict-servicedesk' ); ?></h3>
		<ul>
			<li>
				<strong><?php esc_html_e( 'Record type:', 'riict-servicedesk' ); ?></strong>
				<?php echo esc_html( $type_config['label'] ); ?>
			</li>

			<?php if ( $catalog_item && get_post( $catalog_item ) ) : ?>
				<li>
					<strong><?php esc_html_e( 'Catalogue item:', 'riict-servicedesk' ); ?></strong>
					<?php echo esc_html( get_the_title( $catalog_item ) ); ?>
				</li>
			<?php endif; ?>

			<?php if ( $category_term ) : ?>
				<li>
					<strong><?php esc_html_e( 'Category:', 'riict-servicedesk' ); ?></strong>
					<?php echo esc_html( $category_term->name ); ?>
				</li>
			<?php endif; ?>

			<?php
			$author = get_userdata( (int) $ticket->post_author );
			$guest  = get_post_meta( $ticket_id, '_riict_servicedesk_guest_email', true );
			?>
			<li>
				<strong><?php esc_html_e( 'Reporter:', 'riict-servicedesk' ); ?></strong>
				<?php
				if ( $author ) {
					echo esc_html( $author->display_name );
				} elseif ( $guest && $is_agent ) {
					echo esc_html( $guest );
				} else {
					esc_html_e( 'Guest', 'riict-servicedesk' );
				}
				?>
			</li>

			<?php if ( $assigned ) : ?>
				<?php $agent_user = get_user_by( 'id', $assigned ); ?>
				<?php if ( $agent_user ) : ?>
					<li>
						<strong><?php esc_html_e( 'Assignee:', 'riict-servicedesk' ); ?></strong>
						<?php echo esc_html( $agent_user->display_name ); ?>
					</li>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $due_date ) : ?>
				<li>
					<strong><?php esc_html_e( 'Due by:', 'riict-servicedesk' ); ?></strong>
					<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $due_date ) ) ); ?>
				</li>
			<?php endif; ?>
		</ul>
	</div>

	<?php if ( $attachments_on && ( $ticket_files || ( $can_edit && ! $is_locked ) ) ) : ?>
		<div class="riict-servicedesk-ticket-attachments">
			<h3><span class="dashicons dashicons-paperclip"></span> <?php esc_html_e( 'Attachments', 'riict-servicedesk' ); ?></h3>

			<form method="post" action="" enctype="multipart/form-data">
				<?php wp_nonce_field( 'riict_servicedesk_attachments_' . $ticket_id, 'riict_servicedesk_attachment_nonce' ); ?>
				<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
				<?php RIICT_Servicedesk_Security::render_token_field( $ticket_id ); ?>

				<?php if ( $ticket_files ) : ?>
					<?php RIICT_Servicedesk_Attachments::render_list( $ticket_files, ! $is_locked ); ?>
				<?php else : ?>
					<p class="riict-servicedesk-hint"><?php esc_html_e( 'There are no attachments yet.', 'riict-servicedesk' ); ?></p>
				<?php endif; ?>

				<?php if ( ! $is_locked && riict_servicedesk_can_view_ticket( $ticket_id ) ) : ?>
					<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_attachments', __( 'Add files', 'riict-servicedesk' ) ); ?>

					<div class="riict-servicedesk-form-row">
						<button type="submit" name="riict_servicedesk_add_attachments" value="1" class="riict-servicedesk-btn-secondary">
							<?php esc_html_e( 'Upload', 'riict-servicedesk' ); ?>
						</button>
					</div>
				<?php endif; ?>
			</form>
		</div>
	<?php endif; ?>

	<?php if ( $can_see_internal && $internal ) : ?>
		<div class="riict-servicedesk-internal-notes">
			<h3><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Internal notes', 'riict-servicedesk' ); ?></h3>
			<p><?php echo nl2br( esc_html( $internal ) ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $is_editable ) : ?>

		<!-- STATUS ÄNDERN -->
		<div class="riict-servicedesk-ticket-actions">
			<h3><?php esc_html_e( 'Change status', 'riict-servicedesk' ); ?></h3>

			<?php if ( $next_statuses ) : ?>
				<form method="post" action="">
					<?php wp_nonce_field( 'riict_servicedesk_change_status_' . $ticket_id, 'riict_servicedesk_status_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
					<?php RIICT_Servicedesk_Security::render_token_field( $ticket_id ); ?>

					<select name="riict_servicedesk_new_status">
						<?php foreach ( $next_statuses as $next ) : ?>
							<option value="<?php echo esc_attr( $next ); ?>">
								<?php echo esc_html( RIICT_Servicedesk_Taxonomies::term_name( $next, 'riict_servicedesk_status' ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<button type="submit" name="riict_servicedesk_change_status" value="1" class="riict-servicedesk-btn-primary">
						<?php esc_html_e( 'Change status', 'riict-servicedesk' ); ?>
					</button>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'No further status changes are possible.', 'riict-servicedesk' ); ?></p>
			<?php endif; ?>
		</div>

		<!-- SCHNELLBEARBEITUNG -->
		<details class="riict-servicedesk-quick-edit" id="riict-servicedesk-quick-edit" <?php echo $quick_edit_on ? 'open' : ''; ?>>
			<summary>
				<span class="dashicons dashicons-arrow-right-alt2 riict-servicedesk-summary-arrow"></span>
				<span class="dashicons dashicons-edit"></span>
				<span class="riict-servicedesk-summary-label"><?php esc_html_e( 'Quick edit', 'riict-servicedesk' ); ?></span>
				<span class="riict-servicedesk-summary-hint"><?php esc_html_e( 'Title, description, status, assignment', 'riict-servicedesk' ); ?></span>
			</summary>
			<div class="riict-servicedesk-quick-edit-inner">
				<form method="post" action="" enctype="multipart/form-data">
					<?php wp_nonce_field( 'riict_servicedesk_quick_edit_' . $ticket_id, 'riict_servicedesk_quick_edit_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
					<?php RIICT_Servicedesk_Security::render_token_field( $ticket_id ); ?>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_title"><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></label>
						<input type="text" name="riict_servicedesk_title" id="riict_servicedesk_title" value="<?php echo esc_attr( $ticket->post_title ); ?>" required>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_quick_content"><?php esc_html_e( 'Description', 'riict-servicedesk' ); ?></label>
						<?php
						riict_servicedesk_editor(
							$ticket->post_content,
							'riict_servicedesk_quick_content_' . $ticket_id,
							array(
								'textarea_name' => 'riict_servicedesk_content',
								'height'        => '460px',
								'rows'          => 8,
							)
						);
						?>
					</div>

					<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
						<div>
							<label for="riict_servicedesk_status"><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_status" id="riict_servicedesk_status">
								<?php foreach ( $selectable_statuses as $slug ) : ?>
									<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $status_slug, $slug ); ?>>
										<?php echo esc_html( RIICT_Servicedesk_Taxonomies::term_name( $slug, 'riict_servicedesk_status' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<span class="riict-servicedesk-hint"><?php esc_html_e( 'Only the targets allowed by the workflow are offered.', 'riict-servicedesk' ); ?></span>
						</div>
						<div>
							<label for="riict_servicedesk_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_priority" id="riict_servicedesk_priority">
								<?php foreach ( $all_priorities as $pr ) : ?>
									<option value="<?php echo esc_attr( $pr->slug ); ?>" <?php selected( $priority_term ? $priority_term->slug : '', $pr->slug ); ?>>
										<?php echo esc_html( $pr->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
						<div>
							<label for="riict_servicedesk_category"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_category" id="riict_servicedesk_category">
								<option value=""><?php esc_html_e( '-- None --', 'riict-servicedesk' ); ?></option>
								<?php foreach ( $all_categories as $cat ) : ?>
									<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $category_term ? $category_term->slug : '', $cat->slug ); ?>>
										<?php echo esc_html( $cat->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<?php if ( $can_assign ) : ?>
							<div>
								<label for="riict_servicedesk_assigned"><?php esc_html_e( 'Assigned to', 'riict-servicedesk' ); ?></label>
								<select name="riict_servicedesk_assigned" id="riict_servicedesk_assigned">
									<option value="0"><?php esc_html_e( '-- Unassigned --', 'riict-servicedesk' ); ?></option>
									<?php foreach ( $all_users as $user ) : ?>
										<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $assigned, (int) $user->ID ); ?>>
											<?php echo esc_html( $user->display_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $can_assign ) : ?>
						<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
							<div>
								<label for="riict_servicedesk_due_date"><?php esc_html_e( 'Due date', 'riict-servicedesk' ); ?></label>
								<input type="date" name="riict_servicedesk_due_date" id="riict_servicedesk_due_date" value="<?php echo esc_attr( $due_date ); ?>">
							</div>
						</div>

						<div class="riict-servicedesk-form-row">
							<label for="riict_servicedesk_internal"><?php esc_html_e( 'Internal notes', 'riict-servicedesk' ); ?></label>
							<textarea name="riict_servicedesk_internal" id="riict_servicedesk_internal" rows="3"><?php echo esc_textarea( $internal ); ?></textarea>
							<span class="riict-servicedesk-hint"><?php esc_html_e( 'Visible to agents only.', 'riict-servicedesk' ); ?></span>
						</div>
					<?php endif; ?>

					<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_attachments', __( 'Add attachments', 'riict-servicedesk' ) ); ?>

					<div class="riict-servicedesk-form-row">
						<button type="submit" name="riict_servicedesk_quick_edit" value="1" class="riict-servicedesk-btn-primary">
							<?php esc_html_e( 'Save changes', 'riict-servicedesk' ); ?>
						</button>
					</div>
				</form>
			</div>
		</details>

	<?php elseif ( $can_edit && $is_locked ) : ?>

		<div class="riict-servicedesk-ticket-locked">
			<p>
				<span class="dashicons dashicons-lock"></span>
				<?php esc_html_e( 'This ticket is locked and can no longer be edited.', 'riict-servicedesk' ); ?>
			</p>
		</div>

	<?php endif; ?>

	<!-- VERLAUF & KONVERSATION -->
	<?php if ( $history ) : ?>
		<div class="riict-servicedesk-ticket-history">
			<h3><?php esc_html_e( 'History', 'riict-servicedesk' ); ?></h3>
			<ul>
				<?php foreach ( $history as $entry ) : ?>
					<li class="riict-servicedesk-history-item riict-servicedesk-history-<?php echo esc_attr( str_replace( 'sd_', '', $entry->comment_type ) ); ?>">
						<div class="riict-servicedesk-history-head">
							<span class="riict-servicedesk-history-type"><?php echo esc_html( RIICT_Servicedesk_Comments::type_label( $entry->comment_type ) ); ?></span>
							<span class="riict-servicedesk-history-author"><?php echo esc_html( $entry->comment_author ); ?></span>
							<span class="riict-servicedesk-history-date">
								<?php echo esc_html( get_comment_date( '', $entry ) . ' ' . get_comment_time( '', false, true, $entry ) ); ?>
							</span>
						</div>
						<div class="riict-servicedesk-history-body">
							<?php
							if ( RIICT_Servicedesk_Comments::TYPE_HISTORY === $entry->comment_type ) {
								echo esc_html( $entry->comment_content );
							} else {
								echo wp_kses_post( riict_servicedesk_render_content( $entry->comment_content ) );
							}

							if ( $attachments_on ) {
								RIICT_Servicedesk_Attachments::render_list( RIICT_Servicedesk_Attachments::get_attachments( $ticket_id, (int) $entry->comment_ID ) );
							}
							?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<!-- ANTWORTEN -->
	<?php if ( $allow_replies ) : ?>
		<div class="riict-servicedesk-reply-box">
			<h3><?php esc_html_e( 'Write a reply', 'riict-servicedesk' ); ?></h3>

			<form method="post" action="" enctype="multipart/form-data">
				<?php wp_nonce_field( 'riict_servicedesk_reply_' . $ticket_id, 'riict_servicedesk_reply_nonce' ); ?>
				<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
				<?php RIICT_Servicedesk_Security::render_token_field( $ticket_id ); ?>

				<div class="riict-servicedesk-form-row">
					<?php
					riict_servicedesk_editor(
						'',
						'riict_servicedesk_reply_content_' . $ticket_id,
						array(
							'textarea_name' => 'riict_servicedesk_reply_content',
							'height'        => '340px',
							'rows'          => 5,
						)
					);
					?>
				</div>

				<?php if ( $can_see_internal ) : ?>
					<div class="riict-servicedesk-form-row">
						<label class="riict-servicedesk-checkbox">
							<input type="checkbox" name="riict_servicedesk_reply_internal" value="1">
							<?php esc_html_e( 'Save as an internal note (invisible to the reporter)', 'riict-servicedesk' ); ?>
						</label>
					</div>
				<?php endif; ?>

				<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_reply_attachments' ); ?>

				<?php RIICT_Servicedesk_Security::render_honeypot(); ?>

				<div class="riict-servicedesk-form-row">
					<button type="submit" name="riict_servicedesk_add_reply" value="1" class="riict-servicedesk-btn-primary">
						<?php esc_html_e( 'Send the reply', 'riict-servicedesk' ); ?>
					</button>
				</div>
			</form>
		</div>
	<?php endif; ?>

</div>
