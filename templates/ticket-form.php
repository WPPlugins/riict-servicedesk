<?php
/**
 * Template: Erfassungsformular.
 *
 * Erwartet: $categories, $priorities, $default_priority, $is_guest,
 *           $types, $selected_type, $catalog_url
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$categories       = isset( $categories ) ? (array) $categories : array();
$priorities       = isset( $priorities ) ? (array) $priorities : array();
$default_priority = isset( $default_priority ) ? $default_priority : 'normal';
$is_guest         = ! empty( $is_guest );
$types            = isset( $types ) ? (array) $types : array();
$selected_type    = isset( $selected_type ) ? (string) $selected_type : RIICT_Servicedesk_Record_Types::INCIDENT;
$catalog_url      = isset( $catalog_url ) ? (string) $catalog_url : '';

$use_builder = riict_servicedesk_builder_active();
$single_type = count( $types ) < 2;
$has_change  = array_key_exists( RIICT_Servicedesk_Record_Types::CHANGE, $types );
$has_request = array_key_exists( RIICT_Servicedesk_Record_Types::REQUEST, $types );
?>

<div class="riict-servicedesk-ticket-form-wrapper<?php echo $use_builder ? ' riict-servicedesk-has-builder' : ''; ?>">

	<h2>
		<?php
		if ( $single_type ) {
			printf(
				/* translators: %s: record type */
				esc_html__( 'Submit a new %s', 'riict-servicedesk' ),
				esc_html( reset( $types ) )
			);
		} else {
			esc_html_e( 'Submit a new record', 'riict-servicedesk' );
		}
		?>
	</h2>

	<form id="riict-servicedesk-ticket-form" method="post" enctype="multipart/form-data" novalidate>

		<?php /* ---------- Vorgangsart ---------- */ ?>
		<?php if ( $single_type ) : ?>
			<input type="hidden" name="riict_servicedesk_type" value="<?php echo esc_attr( $selected_type ); ?>">
		<?php else : ?>
			<div class="riict-servicedesk-form-row">
				<label for="riict_servicedesk_type"><?php esc_html_e( 'Record type', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_type" id="riict_servicedesk_type" data-riict-servicedesk-type-select>
					<?php foreach ( $types as $sd_slug => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_slug ); ?>"
						        data-riict-servicedesk-hint="<?php echo esc_attr( RIICT_Servicedesk_Record_Types::get( $sd_slug )['description'] ); ?>"
							<?php selected( $selected_type, $sd_slug ); ?>>
							<?php echo esc_html( $sd_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<span class="riict-servicedesk-hint" data-riict-servicedesk-type-hint>
					<?php echo esc_html( RIICT_Servicedesk_Record_Types::get( $selected_type )['description'] ); ?>
				</span>
			</div>
		<?php endif; ?>

		<?php if ( $has_request && $catalog_url ) : ?>
			<div class="riict-servicedesk-alert riict-servicedesk-alert-info riict-servicedesk-type-note" data-riict-servicedesk-for="request">
				<span class="dashicons dashicons-info-outline"></span>
				<span>
					<?php esc_html_e( 'There are guided forms for the most common requests:', 'riict-servicedesk' ); ?>
					<a href="<?php echo esc_url( $catalog_url ); ?>"><?php esc_html_e( 'to the service catalogue', 'riict-servicedesk' ); ?></a>
				</span>
			</div>
		<?php endif; ?>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_title"><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?> <span class="riict-servicedesk-required">*</span></label>
			<input type="text" name="riict_servicedesk_title" id="riict_servicedesk_title" required>
		</div>

		<?php if ( $is_guest ) : ?>
			<div class="riict-servicedesk-form-row">
				<label for="riict_servicedesk_email"><?php esc_html_e( 'Your email address', 'riict-servicedesk' ); ?> <span class="riict-servicedesk-required">*</span></label>
				<input type="email" name="riict_servicedesk_email" id="riict_servicedesk_email" required>
				<span class="riict-servicedesk-hint"><?php esc_html_e( 'We will keep you posted on the progress by email.', 'riict-servicedesk' ); ?></span>
			</div>
		<?php endif; ?>

		<div class="riict-servicedesk-form-row riict-servicedesk-form-row-half">
			<div>
				<label for="riict_servicedesk_category"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_category" id="riict_servicedesk_category">
					<option value=""><?php esc_html_e( '-- Please choose --', 'riict-servicedesk' ); ?></option>
					<?php foreach ( $categories as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="riict_servicedesk_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_priority" id="riict_servicedesk_priority">
					<?php foreach ( $priorities as $prio ) : ?>
						<option value="<?php echo esc_attr( $prio->slug ); ?>" <?php selected( $prio->slug, $default_priority ); ?>>
							<?php echo esc_html( $prio->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_new_ticket_content"><?php esc_html_e( 'Description', 'riict-servicedesk' ); ?> <span class="riict-servicedesk-required">*</span></label>
			<?php
			// Der Page Builder erzeugt hier ein verstecktes <textarea name="riict_servicedesk_content">
			// und synchronisiert es beim Absenden automatisch (capture-Phase).
			riict_servicedesk_editor(
				'',
				'riict_servicedesk_new_ticket_content',
				array(
					'textarea_name' => 'riict_servicedesk_content',
					'height'        => '420px',
					'rows'          => 8,
				)
			);
			?>
		</div>

		<?php /* ---------- Zusatzfelder für Changes ---------- */ ?>
		<?php if ( $has_change ) : ?>
			<fieldset class="riict-servicedesk-type-fields" data-riict-servicedesk-for="change">
				<legend><?php esc_html_e( 'Change details', 'riict-servicedesk' ); ?></legend>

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
						<span class="riict-servicedesk-hint"><?php esc_html_e( 'Standard changes count as pre-approved.', 'riict-servicedesk' ); ?></span>
					</div>
					<div>
						<label for="riict_servicedesk_change_systems"><?php esc_html_e( 'Affected systems', 'riict-servicedesk' ); ?></label>
						<input type="text" name="riict_servicedesk_change_systems" id="riict_servicedesk_change_systems"
						       placeholder="<?php esc_attr_e( 'Separated by commas, e.g. file server, VPN', 'riict-servicedesk' ); ?>">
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
					</div>
					<div>
						<label for="riict_servicedesk_change_impact"><?php esc_html_e( 'Impact', 'riict-servicedesk' ); ?></label>
						<select name="riict_servicedesk_change_impact" id="riict_servicedesk_change_impact">
							<?php foreach ( RIICT_Servicedesk_Changes::levels() as $sd_key => $sd_label ) : ?>
								<option value="<?php echo esc_attr( $sd_key ); ?>"><?php echo esc_html( $sd_label ); ?></option>
							<?php endforeach; ?>
						</select>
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

				<div class="riict-servicedesk-form-row">
					<label for="riict_servicedesk_change_plan"><?php esc_html_e( 'Implementation plan', 'riict-servicedesk' ); ?></label>
					<textarea name="riict_servicedesk_change_plan" id="riict_servicedesk_change_plan" rows="4"
					          placeholder="<?php esc_attr_e( 'Which steps in which order?', 'riict-servicedesk' ); ?>"></textarea>
				</div>

				<div class="riict-servicedesk-form-row">
					<label for="riict_servicedesk_change_rollback"><?php esc_html_e( 'Rollback plan', 'riict-servicedesk' ); ?></label>
					<textarea name="riict_servicedesk_change_rollback" id="riict_servicedesk_change_rollback" rows="3"
					          placeholder="<?php esc_attr_e( 'How is the previous state restored?', 'riict-servicedesk' ); ?>"></textarea>
				</div>

				<p class="riict-servicedesk-hint">
					<?php esc_html_e( 'The window, the test plan and the rollback plan can be added on the record later. Without a window, though, the change cannot be scheduled.', 'riict-servicedesk' ); ?>
				</p>
			</fieldset>
		<?php endif; ?>

		<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_attachments' ); ?>

		<?php RIICT_Servicedesk_Security::render_honeypot(); ?>

		<div class="riict-servicedesk-form-row">
			<button type="submit" class="riict-servicedesk-btn-primary">
				<?php esc_html_e( 'Create record', 'riict-servicedesk' ); ?>
			</button>
		</div>

		<div class="riict-servicedesk-form-message" style="display:none;" role="status" aria-live="polite"></div>
	</form>
</div>
