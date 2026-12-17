<?php
/**
 * Problem-Block am Vorgang.
 *
 * Zwei Gesichter, je nachdem, was der Vorgang ist:
 *
 *   Am Problem selbst   Ursache, Workaround, behebender Change, die Liste der
 *                       verknüpften Vorgänge und die Sammelaktion.
 *   An einer Störung    Die Verknüpfung zum Problem und, sobald das Problem im
 *                       Status "Known Error" steht, der Workaround.
 *
 * @package RIICT_Servicedesk
 *
 * phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Die Datei wird ausschließlich aus RIICT_Servicedesk_Problems::render_panel()
 * eingebunden; die Variablen hier sind daher methodenlokal, nicht global.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var int $ticket_id */
/** @var bool $editable */
/** @var bool $is_problem */

$details = RIICT_Servicedesk_Problems::get_details( $ticket_id );
?>

<div class="riict-servicedesk-change-panel riict-servicedesk-problem-panel">

	<?php if ( $is_problem ) : ?>

		<h3><span class="dashicons dashicons-search"></span> <?php esc_html_e( 'Problem analysis', 'riict-servicedesk' ); ?></h3>

		<?php
		$linked      = RIICT_Servicedesk_Problems::linked_tickets( $ticket_id );
		$open_linked = RIICT_Servicedesk_Problems::linked_tickets( $ticket_id, true );
		$status      = riict_servicedesk_get_status_slug( $ticket_id );
		?>

		<?php if ( $details['cause'] || $details['workaround'] || ! $editable ) : ?>
			<ul class="riict-servicedesk-problem-facts">
				<?php if ( $details['cause'] ) : ?>
					<li>
						<strong><?php esc_html_e( 'Root cause:', 'riict-servicedesk' ); ?></strong>
						<?php echo esc_html( $details['cause'] ); ?>
					</li>
				<?php endif; ?>

				<?php if ( $details['workaround'] ) : ?>
					<li>
						<strong><?php esc_html_e( 'Workaround:', 'riict-servicedesk' ); ?></strong>
						<?php echo esc_html( $details['workaround'] ); ?>
						<?php if ( RIICT_Servicedesk_Problems::STATUS_KNOWN_ERROR !== $status ) : ?>
							<em class="riict-servicedesk-hint">
								<?php esc_html_e( 'Not shown to reporters yet — the problem has to be in status "Known error" for that.', 'riict-servicedesk' ); ?>
							</em>
						<?php endif; ?>
					</li>
				<?php endif; ?>

				<?php if ( $details['fixed_by'] && get_post( $details['fixed_by'] ) ) : ?>
					<li>
						<strong><?php esc_html_e( 'Fixed by:', 'riict-servicedesk' ); ?></strong>
						<a href="<?php echo esc_url( riict_servicedesk_ticket_url( $details['fixed_by'] ) ); ?>">
							<?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $details['fixed_by'] ) ); ?>
						</a>
						<?php echo esc_html( get_the_title( $details['fixed_by'] ) ); ?>
					</li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>

		<?php if ( $editable ) : ?>
			<details class="riict-servicedesk-quick-edit riict-servicedesk-problem-edit">
				<summary>
					<span class="dashicons dashicons-arrow-right-alt2 riict-servicedesk-summary-arrow"></span>
					<span class="dashicons dashicons-edit"></span>
					<span class="riict-servicedesk-summary-label"><?php esc_html_e( 'Edit problem details', 'riict-servicedesk' ); ?></span>
					<span class="riict-servicedesk-summary-hint"><?php esc_html_e( 'Root cause, workaround, fixing change', 'riict-servicedesk' ); ?></span>
				</summary>
				<div class="riict-servicedesk-quick-edit-inner">

				<form method="post" action="">
					<input type="hidden" name="riict_servicedesk_problem_action" value="save">
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
					<?php wp_nonce_field( 'riict_servicedesk_problem_save_' . $ticket_id, 'riict_servicedesk_problem_nonce' ); ?>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_root_cause"><?php esc_html_e( 'Root cause', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_root_cause" id="riict_servicedesk_root_cause" rows="3"
							placeholder="<?php esc_attr_e( 'What is actually broken, and why?', 'riict-servicedesk' ); ?>"><?php echo esc_textarea( $details['cause'] ); ?></textarea>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_workaround"><?php esc_html_e( 'Workaround', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_workaround" id="riict_servicedesk_workaround" rows="3"
							placeholder="<?php esc_attr_e( 'What can those affected do in the meantime?', 'riict-servicedesk' ); ?>"><?php echo esc_textarea( $details['workaround'] ); ?></textarea>
						<small><?php esc_html_e( 'Reporters of the linked records see this text once the problem is in status "Known error".', 'riict-servicedesk' ); ?></small>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_fixed_by"><?php esc_html_e( 'Fixed by change', 'riict-servicedesk' ); ?></label>
						<select name="riict_servicedesk_fixed_by" id="riict_servicedesk_fixed_by">
							<option value="0"><?php esc_html_e( '-- None --', 'riict-servicedesk' ); ?></option>
							<?php foreach ( RIICT_Servicedesk_Problems::open_changes() as $change_id => $label ) : ?>
								<option value="<?php echo (int) $change_id; ?>" <?php selected( $details['fixed_by'], $change_id ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<button type="submit" class="riict-servicedesk-btn-primary">
						<?php esc_html_e( 'Save problem details', 'riict-servicedesk' ); ?>
					</button>
				</form>
				</div>
			</details>
		<?php endif; ?>

		<h4>
			<?php
			printf(
				/* translators: %d: number of linked records */
				esc_html( _n( '%d linked record', '%d linked records', count( $linked ), 'riict-servicedesk' ) ),
				count( $linked )
			);
			?>
		</h4>

		<?php if ( empty( $linked ) ) : ?>
			<p class="riict-servicedesk-muted">
				<?php esc_html_e( 'No record is linked to this problem yet. You create the link on the record itself.', 'riict-servicedesk' ); ?>
			</p>
		<?php else : ?>
			<table class="riict-servicedesk-table riict-servicedesk-problem-linked">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $linked as $linked_id ) : ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( riict_servicedesk_ticket_url( $linked_id ) ); ?>">
									<?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $linked_id ) ); ?>
								</a>
							</td>
							<td><?php echo esc_html( get_the_title( $linked_id ) ); ?></td>
							<td>
								<?php
								$linked_status = riict_servicedesk_get_status_slug( $linked_id );
								echo esc_html( RIICT_Servicedesk_Taxonomies::term_name( $linked_status, 'riict_servicedesk_status' ) );
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( $editable && ! empty( $open_linked ) ) : ?>
			<details class="riict-servicedesk-quick-edit riict-servicedesk-problem-resolve">
				<summary>
					<span class="dashicons dashicons-arrow-right-alt2 riict-servicedesk-summary-arrow"></span>
					<span class="dashicons dashicons-yes"></span>
					<span class="riict-servicedesk-summary-label">
					<?php
					printf(
						/* translators: %d: number of records still open */
						esc_html( _n( 'Resolve %d open linked record', 'Resolve %d open linked records', count( $open_linked ), 'riict-servicedesk' ) ),
						count( $open_linked )
					);
					?>
					</span>
				</summary>
				<div class="riict-servicedesk-quick-edit-inner">

				<form method="post" action="">
					<input type="hidden" name="riict_servicedesk_problem_action" value="resolve_all">
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
					<?php wp_nonce_field( 'riict_servicedesk_problem_resolve_' . $ticket_id, 'riict_servicedesk_problem_nonce' ); ?>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_reply_content"><?php esc_html_e( 'Message to the reporters', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_reply_content" id="riict_servicedesk_reply_content" rows="4" required
							placeholder="<?php esc_attr_e( 'The cause has been removed. Please check whether everything works for you again.', 'riict-servicedesk' ); ?>"></textarea>
						<small><?php esc_html_e( 'Goes to every reporter as a reply. Records whose workflow does not allow the step are skipped.', 'riict-servicedesk' ); ?></small>
					</div>

					<button type="submit" class="riict-servicedesk-btn-primary">
						<?php esc_html_e( 'Resolve linked records', 'riict-servicedesk' ); ?>
					</button>
				</form>
				</div>
			</details>
		<?php endif; ?>

	<?php else : ?>

		<?php
		$problem_id = RIICT_Servicedesk_Problems::get_problem( $ticket_id );
		$workaround = RIICT_Servicedesk_Problems::workaround_for( $ticket_id );
		$candidates = $editable ? RIICT_Servicedesk_Problems::open_problems() : array();
		?>

		<?php if ( ! $problem_id && empty( $candidates ) ) : ?>
			<?php return; ?>
		<?php endif; ?>

		<h3><span class="dashicons dashicons-search"></span> <?php esc_html_e( 'Known problem', 'riict-servicedesk' ); ?></h3>

		<?php if ( $problem_id ) : ?>
			<ul class="riict-servicedesk-problem-facts">
				<li>
					<strong><?php esc_html_e( 'Belongs to:', 'riict-servicedesk' ); ?></strong>
					<a href="<?php echo esc_url( riict_servicedesk_ticket_url( $problem_id ) ); ?>">
						<?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $problem_id ) ); ?>
					</a>
					<?php echo esc_html( get_the_title( $problem_id ) ); ?>
				</li>
			</ul>

			<?php if ( $workaround ) : ?>
				<div class="riict-servicedesk-alert riict-servicedesk-alert-info">
					<strong><?php esc_html_e( 'Workaround', 'riict-servicedesk' ); ?></strong>
					<p><?php echo esc_html( $workaround ); ?></p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $editable && ! empty( $candidates ) ) : ?>
			<form method="post" action="" class="riict-servicedesk-inline-form">
				<input type="hidden" name="riict_servicedesk_problem_action" value="link">
				<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
				<?php wp_nonce_field( 'riict_servicedesk_problem_link_' . $ticket_id, 'riict_servicedesk_problem_nonce' ); ?>

				<label for="riict_servicedesk_problem" class="screen-reader-text"><?php esc_html_e( 'Problem', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_problem" id="riict_servicedesk_problem">
					<option value="0"><?php esc_html_e( '-- Not linked --', 'riict-servicedesk' ); ?></option>
					<?php foreach ( $candidates as $candidate_id => $label ) : ?>
						<option value="<?php echo (int) $candidate_id; ?>" <?php selected( $problem_id, $candidate_id ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Apply', 'riict-servicedesk' ); ?></button>
			</form>
		<?php endif; ?>

	<?php endif; ?>
</div>
