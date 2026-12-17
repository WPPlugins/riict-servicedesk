<?php
/**
 * Template: Servicekatalog verwalten (Teil der Frontend-Verwaltung).
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$sd_edit_id = isset( $_GET['riict_servicedesk_edit_item'] ) ? absint( $_GET['riict_servicedesk_edit_item'] ) : 0;
$sd_editing = $sd_edit_id ? get_post( $sd_edit_id ) : null;

if ( $sd_editing && RIICT_Servicedesk_Catalog::POST_TYPE !== $sd_editing->post_type ) {
	$sd_editing = null;
	$sd_edit_id = 0;
}

$sd_fields     = $sd_edit_id ? RIICT_Servicedesk_Catalog::get_fields( $sd_edit_id ) : array();
$sd_categories = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' );
$sd_priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
$sd_users      = RIICT_Servicedesk_Users::list_users( '', 200 );
$sd_base       = remove_query_arg( array( 'riict_servicedesk_edit_item', 'riict_servicedesk_updated', 'riict_servicedesk_error' ) );
?>

<h3><?php esc_html_e( 'Service catalogue', 'riict-servicedesk' ); ?></h3>

<p class="description" style="max-width:800px;">
	<?php esc_html_e( 'Every catalogue item is a template for service requests: it decides the category, the priority, the approver and the fields the reporter fills in. The catalogue is embedded with the shortcode [riict_servicedesk_catalog].', 'riict-servicedesk' ); ?>
</p>

<?php /* ---------- Bestehende Einträge ---------- */ ?>
<?php $sd_items = RIICT_Servicedesk_Catalog::get_items( true ); ?>

<?php if ( $sd_items ) : ?>
	<table class="riict-servicedesk-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Item', 'riict-servicedesk' ); ?></th>
				<th><?php esc_html_e( 'Group', 'riict-servicedesk' ); ?></th>
				<th><?php esc_html_e( 'Approval', 'riict-servicedesk' ); ?></th>
				<th><?php esc_html_e( 'Fields', 'riict-servicedesk' ); ?></th>
				<th><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
				<th style="width:140px;"></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $sd_items as $sd_item ) : ?>
				<tr>
					<td>
						<span class="dashicons <?php echo esc_attr( RIICT_Servicedesk_Catalog::get_icon( $sd_item->ID ) ); ?>"></span>
						<strong><?php echo esc_html( $sd_item->post_title ); ?></strong>
					</td>
					<td><?php echo esc_html( RIICT_Servicedesk_Catalog::get_group( $sd_item->ID ) ? RIICT_Servicedesk_Catalog::get_group( $sd_item->ID ) : '—' ); ?></td>
					<td>
						<?php
						if ( RIICT_Servicedesk_Catalog::needs_approval( $sd_item->ID ) ) {
							$sd_appr = RIICT_Servicedesk_Catalog::get_approver( $sd_item->ID );
							$sd_user = $sd_appr ? get_userdata( $sd_appr ) : false;

							echo esc_html( $sd_user ? $sd_user->display_name : __( 'from the category', 'riict-servicedesk' ) );
						} else {
							echo '&mdash;';
						}
						?>
					</td>
					<td><?php echo (int) count( RIICT_Servicedesk_Catalog::get_fields( $sd_item->ID ) ); ?></td>
					<td>
						<?php if ( 'publish' === $sd_item->post_status ) : ?>
							<span class="riict-servicedesk-status riict-servicedesk-status-geloest"><?php esc_html_e( 'Active', 'riict-servicedesk' ); ?></span>
						<?php else : ?>
							<span class="riict-servicedesk-status riict-servicedesk-status-geschlossen"><?php esc_html_e( 'Inactive', 'riict-servicedesk' ); ?></span>
						<?php endif; ?>
					</td>
					<td>
						<a class="riict-servicedesk-btn-secondary" href="<?php echo esc_url( add_query_arg( 'riict_servicedesk_edit_item', $sd_item->ID, $sd_base ) . '#riict-servicedesk-tab-catalog' ); ?>">
							<?php esc_html_e( 'Edit', 'riict-servicedesk' ); ?>
						</a>

						<form method="post" action="" class="riict-servicedesk-inline-form">
							<?php wp_nonce_field( 'riict_servicedesk_admin_delete_item', 'riict_servicedesk_admin_nonce' ); ?>
							<input type="hidden" name="riict_servicedesk_admin_action" value="delete_item">
							<input type="hidden" name="riict_servicedesk_item_id" value="<?php echo (int) $sd_item->ID; ?>">
							<button type="submit" class="riict-servicedesk-attachment-del" title="<?php esc_attr_e( 'Delete', 'riict-servicedesk' ); ?>">
								<span class="dashicons dashicons-no-alt"></span>
							</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php else : ?>
	<p class="riict-servicedesk-no-results"><?php esc_html_e( 'There are no catalogue items yet.', 'riict-servicedesk' ); ?></p>
<?php endif; ?>

<?php /* ---------- Eintrag anlegen oder bearbeiten ---------- */ ?>
<h4 class="riict-servicedesk-catalog-formhead">
	<?php
	echo $sd_editing
		? esc_html__( 'Edit catalogue item', 'riict-servicedesk' )
		: esc_html__( 'Create a catalogue item', 'riict-servicedesk' );
	?>

	<?php if ( $sd_editing ) : ?>
		<a class="riict-servicedesk-btn-secondary" href="<?php echo esc_url( $sd_base . '#riict-servicedesk-tab-catalog' ); ?>">
			<?php esc_html_e( 'Cancel', 'riict-servicedesk' ); ?>
		</a>
	<?php endif; ?>
</h4>

<form method="post" action="" class="riict-servicedesk-catalog-editor">
	<?php wp_nonce_field( 'riict_servicedesk_admin_save_item', 'riict_servicedesk_admin_nonce' ); ?>
	<input type="hidden" name="riict_servicedesk_admin_action" value="save_item">
	<input type="hidden" name="riict_servicedesk_item_id" value="<?php echo (int) $sd_edit_id; ?>">

	<div class="riict-servicedesk-admin-grid">
		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_title"><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></label>
			<input type="text" name="item_title" id="riict_servicedesk_item_title" required
			       value="<?php echo esc_attr( $sd_editing ? $sd_editing->post_title : '' ); ?>">
		</div>

		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_group"><?php esc_html_e( 'Group', 'riict-servicedesk' ); ?></label>
			<input type="text" name="item_group" id="riict_servicedesk_item_group"
			       value="<?php echo esc_attr( $sd_edit_id ? RIICT_Servicedesk_Catalog::get_group( $sd_edit_id ) : '' ); ?>"
			       placeholder="<?php esc_attr_e( 'e.g. Workplace', 'riict-servicedesk' ); ?>">
			<span class="riict-servicedesk-hint"><?php esc_html_e( 'Identical group names appear together in the catalogue.', 'riict-servicedesk' ); ?></span>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_category"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></label>
			<select name="item_category" id="riict_servicedesk_item_category">
				<option value=""><?php esc_html_e( '-- None --', 'riict-servicedesk' ); ?></option>
				<?php foreach ( $sd_categories as $sd_cat ) : ?>
					<option value="<?php echo esc_attr( $sd_cat->slug ); ?>"
						<?php selected( $sd_edit_id ? RIICT_Servicedesk_Catalog::get_category( $sd_edit_id ) : '', $sd_cat->slug ); ?>>
						<?php echo esc_html( $sd_cat->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label>
			<select name="item_priority" id="riict_servicedesk_item_priority">
				<?php foreach ( $sd_priorities as $sd_prio ) : ?>
					<option value="<?php echo esc_attr( $sd_prio->slug ); ?>"
						<?php selected( $sd_edit_id ? RIICT_Servicedesk_Catalog::get_priority( $sd_edit_id ) : riict_servicedesk_get_option( 'default_priority' ), $sd_prio->slug ); ?>>
						<?php echo esc_html( $sd_prio->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_approver"><?php esc_html_e( 'Approver', 'riict-servicedesk' ); ?></label>
			<select name="item_approver" id="riict_servicedesk_item_approver">
				<option value="0"><?php esc_html_e( '-- Use the category\'s approver --', 'riict-servicedesk' ); ?></option>
				<?php foreach ( $sd_users as $sd_user ) : ?>
					<option value="<?php echo (int) $sd_user->ID; ?>"
						<?php selected( $sd_edit_id ? RIICT_Servicedesk_Catalog::get_approver( $sd_edit_id ) : 0, (int) $sd_user->ID ); ?>>
						<?php echo esc_html( $sd_user->display_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label for="riict_servicedesk_item_icon"><?php esc_html_e( 'Icon', 'riict-servicedesk' ); ?></label>
			<input type="text" name="item_icon" id="riict_servicedesk_item_icon"
			       value="<?php echo esc_attr( $sd_edit_id ? RIICT_Servicedesk_Catalog::get_icon( $sd_edit_id ) : '' ); ?>"
			       placeholder="dashicons-laptop">
			<span class="riict-servicedesk-hint"><?php esc_html_e( 'The name of a Dashicon, e.g. dashicons-laptop or dashicons-admin-users.', 'riict-servicedesk' ); ?></span>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label class="riict-servicedesk-admin-toggle" for="riict_servicedesk_item_approval">
				<input type="checkbox" name="item_approval" id="riict_servicedesk_item_approval" value="1"
					<?php checked( $sd_edit_id ? RIICT_Servicedesk_Catalog::needs_approval( $sd_edit_id ) : false ); ?>>
				<span><?php esc_html_e( 'Needs approval', 'riict-servicedesk' ); ?></span>
			</label>
		</div>

		<div class="riict-servicedesk-admin-field">
			<label class="riict-servicedesk-admin-toggle" for="riict_servicedesk_item_active">
				<input type="checkbox" name="item_active" id="riict_servicedesk_item_active" value="1"
					<?php checked( $sd_editing ? 'publish' === $sd_editing->post_status : true ); ?>>
				<span><?php esc_html_e( 'Visible in the catalogue', 'riict-servicedesk' ); ?></span>
			</label>
		</div>
	</div>

	<div class="riict-servicedesk-admin-field">
		<label for="riict_servicedesk_item_description"><?php esc_html_e( 'Description', 'riict-servicedesk' ); ?></label>
		<textarea name="item_description" id="riict_servicedesk_item_description" rows="3"><?php echo esc_textarea( $sd_editing ? $sd_editing->post_content : '' ); ?></textarea>
	</div>

	<?php /* ---------- Feldbaukasten ---------- */ ?>
	<h4><?php esc_html_e( 'Form fields', 'riict-servicedesk' ); ?></h4>

	<p class="description">
		<?php esc_html_e( 'The reporter fills in these fields. A field without a label is discarded when saving.', 'riict-servicedesk' ); ?>
	</p>

	<div class="riict-servicedesk-field-builder" data-riict-servicedesk-field-builder>
		<?php
		$sd_rows = $sd_fields;

		// Immer eine leere Zeile zum Anlegen anbieten.
		$sd_rows[] = array(
			'label'    => '',
			'type'     => 'text',
			'required' => false,
			'help'     => '',
			'options'  => array(),
		);

		foreach ( $sd_rows as $sd_i => $sd_field ) :
			?>
			<div class="riict-servicedesk-field-row" data-riict-servicedesk-row>
				<div class="riict-servicedesk-field-row-main">
					<input type="text" name="field_label[<?php echo (int) $sd_i; ?>]"
					       value="<?php echo esc_attr( $sd_field['label'] ); ?>"
					       placeholder="<?php esc_attr_e( 'Label', 'riict-servicedesk' ); ?>">

					<select name="field_type[<?php echo (int) $sd_i; ?>]" class="riict-servicedesk-field-type">
						<?php foreach ( RIICT_Servicedesk_Fields::types() as $sd_type => $sd_type_label ) : ?>
							<option value="<?php echo esc_attr( $sd_type ); ?>" <?php selected( $sd_field['type'], $sd_type ); ?>>
								<?php echo esc_html( $sd_type_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label class="riict-servicedesk-checkbox">
						<input type="checkbox" name="field_required[<?php echo (int) $sd_i; ?>]" value="1"
							<?php checked( ! empty( $sd_field['required'] ) ); ?>>
						<?php esc_html_e( 'Required', 'riict-servicedesk' ); ?>
					</label>

					<button type="button" class="riict-servicedesk-attachment-del" data-riict-servicedesk-remove-field
					        title="<?php esc_attr_e( 'Remove field', 'riict-servicedesk' ); ?>">
						<span class="dashicons dashicons-no-alt"></span>
					</button>
				</div>

				<div class="riict-servicedesk-field-row-extra">
					<input type="text" name="field_help[<?php echo (int) $sd_i; ?>]"
					       value="<?php echo esc_attr( $sd_field['help'] ); ?>"
					       placeholder="<?php esc_attr_e( 'Help text (optional)', 'riict-servicedesk' ); ?>">

					<textarea name="field_options[<?php echo (int) $sd_i; ?>]" rows="2"
					          placeholder="<?php esc_attr_e( 'Options, one per line (dropdowns only)', 'riict-servicedesk' ); ?>"><?php echo esc_textarea( implode( "\n", (array) $sd_field['options'] ) ); ?></textarea>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<p>
		<button type="button" class="riict-servicedesk-btn-secondary" data-riict-servicedesk-add-field>
			<?php esc_html_e( 'Another field', 'riict-servicedesk' ); ?>
		</button>
	</p>

	<div class="riict-servicedesk-admin-actions">
		<button type="submit" class="riict-servicedesk-btn-primary">
			<?php
			echo $sd_editing
				? esc_html__( 'Save changes', 'riict-servicedesk' )
				: esc_html__( 'Create catalogue item', 'riict-servicedesk' );
			?>
		</button>
	</div>
</form>
