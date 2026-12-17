<?php
/**
 * Template: Change erfassen [riict_servicedesk_change_form]
 *
 * Erwartet: $categories, $priorities, $message
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$categories = isset( $categories ) ? (array) $categories : array();
$priorities = isset( $priorities ) ? (array) $priorities : array();
$message    = isset( $message ) ? (string) $message : '';

$default_priority = (string) riict_servicedesk_get_option( 'default_priority' );
?>

<div class="riict-servicedesk-ticket-form-wrapper riict-servicedesk-change-form<?php echo riict_servicedesk_builder_active() ? ' riict-servicedesk-has-builder' : ''; ?>">

	<h2><?php esc_html_e( 'Submit a new change', 'riict-servicedesk' ); ?></h2>

	<?php if ( $message ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error"><?php echo esc_html( $message ); ?></div>
	<?php endif; ?>

	<form method="post" action="" enctype="multipart/form-data">
		<?php wp_nonce_field( 'riict_servicedesk_change_new', 'riict_servicedesk_change_nonce' ); ?>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_title"><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?> <span class="riict-servicedesk-required">*</span></label>
			<input type="text" name="riict_servicedesk_change_title" id="riict_servicedesk_change_title" required>
		</div>

		<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
			<div>
				<label for="riict_servicedesk_change_kind"><?php esc_html_e( 'Change type', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_change_kind" id="riict_servicedesk_change_kind">
					<?php foreach ( RIICT_Servicedesk_Changes::kinds() as $sd_key => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_key ); ?>" <?php selected( $sd_key, 'normal' ); ?>>
							<?php echo esc_html( $sd_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="riict-servicedesk-hint"><?php esc_html_e( 'Standard changes count as pre-approved and skip the approval.', 'riict-servicedesk' ); ?></span>
			</div>
			<div>
				<label for="riict_servicedesk_change_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_change_priority" id="riict_servicedesk_change_priority">
					<?php foreach ( $priorities as $sd_prio ) : ?>
						<option value="<?php echo esc_attr( $sd_prio->slug ); ?>" <?php selected( $sd_prio->slug, $default_priority ); ?>>
							<?php echo esc_html( $sd_prio->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
			<div>
				<label for="riict_servicedesk_change_risk"><?php esc_html_e( 'Risk', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_change_risk" id="riict_servicedesk_change_risk">
					<?php foreach ( RIICT_Servicedesk_Changes::levels() as $sd_key => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_key ); ?>"><?php echo esc_html( $sd_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="riict-servicedesk-hint"><?php esc_html_e( 'How likely is a failure?', 'riict-servicedesk' ); ?></span>
			</div>
			<div>
				<label for="riict_servicedesk_change_impact"><?php esc_html_e( 'Impact', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_change_impact" id="riict_servicedesk_change_impact">
					<?php foreach ( RIICT_Servicedesk_Changes::levels() as $sd_key => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_key ); ?>"><?php echo esc_html( $sd_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="riict-servicedesk-hint"><?php esc_html_e( 'Who is affected if something goes wrong?', 'riict-servicedesk' ); ?></span>
			</div>
		</div>

		<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
			<div>
				<label for="riict_servicedesk_change_start"><?php esc_html_e( 'Start of the window', 'riict-servicedesk' ); ?></label>
				<input type="datetime-local" name="riict_servicedesk_change_start" id="riict_servicedesk_change_start">
			</div>
			<div>
				<label for="riict_servicedesk_change_end"><?php esc_html_e( 'End of the window', 'riict-servicedesk' ); ?></label>
				<input type="datetime-local" name="riict_servicedesk_change_end" id="riict_servicedesk_change_end">
			</div>
		</div>

		<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
			<div>
				<label for="riict_servicedesk_change_category"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_change_category" id="riict_servicedesk_change_category">
					<option value=""><?php esc_html_e( '-- Please choose --', 'riict-servicedesk' ); ?></option>
					<?php foreach ( $categories as $sd_cat ) : ?>
						<option value="<?php echo esc_attr( $sd_cat->slug ); ?>"><?php echo esc_html( $sd_cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="riict_servicedesk_change_downtime"><?php esc_html_e( 'Expected downtime', 'riict-servicedesk' ); ?></label>
				<input type="text" name="riict_servicedesk_change_downtime" id="riict_servicedesk_change_downtime"
				       placeholder="<?php esc_attr_e( 'e.g. 15 minutes, or none', 'riict-servicedesk' ); ?>">
			</div>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_systems"><?php esc_html_e( 'Affected systems', 'riict-servicedesk' ); ?></label>
			<input type="text" name="riict_servicedesk_change_systems" id="riict_servicedesk_change_systems"
			       placeholder="<?php esc_attr_e( 'Separated by commas, e.g. file server, VPN, mail gateway', 'riict-servicedesk' ); ?>">
			<span class="riict-servicedesk-hint"><?php esc_html_e( 'Used to spot overlaps in the change calendar.', 'riict-servicedesk' ); ?></span>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_description"><?php esc_html_e( 'Description and justification', 'riict-servicedesk' ); ?></label>
			<?php
			riict_servicedesk_editor(
				'',
				'riict_servicedesk_change_description_editor',
				array(
					'textarea_name' => 'riict_servicedesk_change_description',
					'height'        => '360px',
					'rows'          => 6,
				)
			);
			?>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_plan"><?php esc_html_e( 'Implementation plan', 'riict-servicedesk' ); ?></label>
			<textarea name="riict_servicedesk_change_plan" id="riict_servicedesk_change_plan" rows="5"
			          placeholder="<?php esc_attr_e( 'Which steps are carried out in which order?', 'riict-servicedesk' ); ?>"></textarea>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_test"><?php esc_html_e( 'Test plan', 'riict-servicedesk' ); ?></label>
			<textarea name="riict_servicedesk_change_test" id="riict_servicedesk_change_test" rows="4"
			          placeholder="<?php esc_attr_e( 'How will you know the change has succeeded?', 'riict-servicedesk' ); ?>"></textarea>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_change_rollback"><?php esc_html_e( 'Rollback plan', 'riict-servicedesk' ); ?></label>
			<textarea name="riict_servicedesk_change_rollback" id="riict_servicedesk_change_rollback" rows="4"
			          placeholder="<?php esc_attr_e( 'How is the previous state restored?', 'riict-servicedesk' ); ?>"></textarea>
		</div>

		<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_attachments' ); ?>

		<?php RIICT_Servicedesk_Security::render_honeypot(); ?>

		<div class="riict-servicedesk-form-row">
			<button type="submit" name="riict_servicedesk_change_submit" value="1" class="riict-servicedesk-btn-primary">
				<?php esc_html_e( 'Create change', 'riict-servicedesk' ); ?>
			</button>
		</div>
	</form>
</div>
