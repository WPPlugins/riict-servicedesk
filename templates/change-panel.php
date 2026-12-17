<?php
/**
 * Template: Change-Daten in der Vorgangsansicht.
 *
 * Erwartet: $ticket_id, $data, $kinds, $levels, $conflict, $editable
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$data     = isset( $data ) ? (array) $data : array();
$kinds    = isset( $kinds ) ? (array) $kinds : array();
$levels   = isset( $levels ) ? (array) $levels : array();
$conflict = isset( $conflict ) ? (array) $conflict : array();
$editable = ! empty( $editable );

$kind_label = isset( $kinds[ $data['kind'] ] ) ? $kinds[ $data['kind'] ] : $kinds['normal'];
$date_fmt   = get_option( 'date_format' ) . ' H:i';
?>

<div class="riict-servicedesk-change-panel">

	<h3>
		<span class="dashicons dashicons-randomize"></span>
		<?php esc_html_e( 'Change data', 'riict-servicedesk' ); ?>
		<span class="riict-servicedesk-risk riict-servicedesk-risk-<?php echo esc_attr( $data['matrix']['level'] ); ?>">
			<?php
			printf(
				/* translators: %s: risk level */
				esc_html__( 'Assessment: %s', 'riict-servicedesk' ),
				esc_html( $data['matrix']['label'] )
			);
			?>
		</span>
	</h3>

	<?php if ( $conflict ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-warn">
			<strong><?php esc_html_e( 'Overlap in the window:', 'riict-servicedesk' ); ?></strong>
			<ul class="riict-servicedesk-alert-list">
				<?php foreach ( $conflict as $sd_other ) : ?>
					<li>
						<a href="<?php echo esc_url( (string) get_permalink( $sd_other['id'] ) ); ?>">
							<?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $sd_other['id'] ) . ' – ' . $sd_other['title'] ); ?>
						</a>
						<?php if ( ! empty( $sd_other['systems'] ) ) : ?>
							<em>(<?php echo esc_html( implode( ', ', $sd_other['systems'] ) ); ?>)</em>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<dl class="riict-servicedesk-change-grid">
		<div>
			<dt><?php esc_html_e( 'Change type', 'riict-servicedesk' ); ?></dt>
			<dd><?php echo esc_html( $kind_label ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Risk', 'riict-servicedesk' ); ?></dt>
			<dd><?php echo esc_html( isset( $levels[ $data['risk'] ] ) ? $levels[ $data['risk'] ] : '—' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Impact', 'riict-servicedesk' ); ?></dt>
			<dd><?php echo esc_html( isset( $levels[ $data['impact'] ] ) ? $levels[ $data['impact'] ] : '—' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Window', 'riict-servicedesk' ); ?></dt>
			<dd>
				<?php
				if ( $data['start'] && $data['end'] ) {
					echo esc_html(
						date_i18n( $date_fmt, strtotime( $data['start'] ) )
						. ' – '
						. date_i18n( $date_fmt, strtotime( $data['end'] ) )
					);
				} else {
					esc_html_e( 'not scheduled yet', 'riict-servicedesk' );
				}
				?>
			</dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Downtime', 'riict-servicedesk' ); ?></dt>
			<dd><?php echo esc_html( $data['downtime'] ? $data['downtime'] : '—' ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Affected systems', 'riict-servicedesk' ); ?></dt>
			<dd><?php echo esc_html( $data['systems'] ? $data['systems'] : '—' ); ?></dd>
		</div>
	</dl>

	<?php
	$sd_plans = array(
		'plan'     => __( 'Implementation plan', 'riict-servicedesk' ),
		'test'     => __( 'Test plan', 'riict-servicedesk' ),
		'rollback' => __( 'Rollback plan', 'riict-servicedesk' ),
		'outcome'  => __( 'Outcome of the implementation', 'riict-servicedesk' ),
	);
	?>

	<?php foreach ( $sd_plans as $sd_key => $sd_label ) : ?>
		<?php if ( ! empty( $data[ $sd_key ] ) ) : ?>
			<div class="riict-servicedesk-change-plan">
				<h4><?php echo esc_html( $sd_label ); ?></h4>
				<p><?php echo nl2br( esc_html( $data[ $sd_key ] ) ); ?></p>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php if ( $editable ) : ?>
		<details class="riict-servicedesk-quick-edit riict-servicedesk-change-edit">
			<summary>
				<span class="dashicons dashicons-arrow-right-alt2 riict-servicedesk-summary-arrow"></span>
				<span class="dashicons dashicons-randomize"></span>
				<span class="riict-servicedesk-summary-label"><?php esc_html_e( 'Edit change data', 'riict-servicedesk' ); ?></span>
				<span class="riict-servicedesk-summary-hint"><?php esc_html_e( 'Window, risk, plans', 'riict-servicedesk' ); ?></span>
			</summary>
			<div class="riict-servicedesk-quick-edit-inner">
				<form method="post" action="">
					<?php wp_nonce_field( 'riict_servicedesk_change_edit_' . $ticket_id, 'riict_servicedesk_change_edit_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
					<?php RIICT_Servicedesk_Security::render_token_field( $ticket_id ); ?>

					<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
						<div>
							<label for="riict_servicedesk_change_kind_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Change type', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_change_kind" id="riict_servicedesk_change_kind_<?php echo (int) $ticket_id; ?>">
								<?php foreach ( $kinds as $sd_key => $sd_label ) : ?>
									<option value="<?php echo esc_attr( $sd_key ); ?>" <?php selected( $data['kind'], $sd_key ); ?>>
										<?php echo esc_html( $sd_label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div>
							<label for="riict_servicedesk_change_downtime_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Expected downtime', 'riict-servicedesk' ); ?></label>
							<input type="text" name="riict_servicedesk_change_downtime" id="riict_servicedesk_change_downtime_<?php echo (int) $ticket_id; ?>"
							       value="<?php echo esc_attr( $data['downtime'] ); ?>">
						</div>
					</div>

					<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
						<div>
							<label for="riict_servicedesk_change_risk_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Risk', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_change_risk" id="riict_servicedesk_change_risk_<?php echo (int) $ticket_id; ?>">
								<?php foreach ( $levels as $sd_key => $sd_label ) : ?>
									<option value="<?php echo esc_attr( $sd_key ); ?>" <?php selected( $data['risk'], $sd_key ); ?>>
										<?php echo esc_html( $sd_label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div>
							<label for="riict_servicedesk_change_impact_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Impact', 'riict-servicedesk' ); ?></label>
							<select name="riict_servicedesk_change_impact" id="riict_servicedesk_change_impact_<?php echo (int) $ticket_id; ?>">
								<?php foreach ( $levels as $sd_key => $sd_label ) : ?>
									<option value="<?php echo esc_attr( $sd_key ); ?>" <?php selected( $data['impact'], $sd_key ); ?>>
										<?php echo esc_html( $sd_label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
						<div>
							<label for="riict_servicedesk_change_start_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Start', 'riict-servicedesk' ); ?></label>
							<input type="datetime-local" name="riict_servicedesk_change_start" id="riict_servicedesk_change_start_<?php echo (int) $ticket_id; ?>"
							       value="<?php echo esc_attr( RIICT_Servicedesk_Changes::to_input( $data['start'] ) ); ?>">
						</div>
						<div>
							<label for="riict_servicedesk_change_end_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'End', 'riict-servicedesk' ); ?></label>
							<input type="datetime-local" name="riict_servicedesk_change_end" id="riict_servicedesk_change_end_<?php echo (int) $ticket_id; ?>"
							       value="<?php echo esc_attr( RIICT_Servicedesk_Changes::to_input( $data['end'] ) ); ?>">
						</div>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_change_systems_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Affected systems', 'riict-servicedesk' ); ?></label>
						<input type="text" name="riict_servicedesk_change_systems" id="riict_servicedesk_change_systems_<?php echo (int) $ticket_id; ?>"
						       value="<?php echo esc_attr( $data['systems'] ); ?>">
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_change_plan_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Implementation plan', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_change_plan" id="riict_servicedesk_change_plan_<?php echo (int) $ticket_id; ?>" rows="5"><?php echo esc_textarea( $data['plan'] ); ?></textarea>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_change_test_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Test plan', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_change_test" id="riict_servicedesk_change_test_<?php echo (int) $ticket_id; ?>" rows="4"><?php echo esc_textarea( $data['test'] ); ?></textarea>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_change_rollback_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Rollback plan', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_change_rollback" id="riict_servicedesk_change_rollback_<?php echo (int) $ticket_id; ?>" rows="4"><?php echo esc_textarea( $data['rollback'] ); ?></textarea>
					</div>

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_change_outcome_<?php echo (int) $ticket_id; ?>"><?php esc_html_e( 'Outcome of the implementation', 'riict-servicedesk' ); ?></label>
						<textarea name="riict_servicedesk_change_outcome" id="riict_servicedesk_change_outcome_<?php echo (int) $ticket_id; ?>" rows="4"><?php echo esc_textarea( $data['outcome'] ); ?></textarea>
						<span class="riict-servicedesk-hint"><?php esc_html_e( 'Filled in at the review: what happened, what was noticed?', 'riict-servicedesk' ); ?></span>
					</div>

					<div class="riict-servicedesk-form-row">
						<button type="submit" name="riict_servicedesk_change_edit" value="1" class="riict-servicedesk-btn-primary">
							<?php esc_html_e( 'Save change data', 'riict-servicedesk' ); ?>
						</button>
					</div>
				</form>
			</div>
		</details>
	<?php endif; ?>

</div>
