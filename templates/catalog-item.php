<?php
/**
 * Template: Servicekatalog – Anforderungsformular eines Eintrags
 *
 * Erwartet: $item, $fields, $message
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

if ( ! isset( $item ) || ! $item instanceof WP_Post ) {
	return;
}

$fields  = isset( $fields ) ? (array) $fields : array();
$message = isset( $message ) ? (string) $message : '';

$back_url = remove_query_arg( array( 'riict_servicedesk_item', 'riict_servicedesk_error', 'riict_servicedesk_updated' ) );
$approver = RIICT_Servicedesk_Catalog::get_approver( $item->ID );

if ( ! $approver ) {
	$category = RIICT_Servicedesk_Catalog::get_category( $item->ID );
	$term     = $category ? get_term_by( 'slug', $category, 'riict_servicedesk_category' ) : null;
	$approver = $term instanceof WP_Term ? RIICT_Servicedesk_Approvals::get_category_approver( $term->term_id ) : 0;
}

$approver_user = $approver ? get_userdata( $approver ) : false;
?>

<div class="riict-servicedesk-catalog-form">

	<p class="riict-servicedesk-catalog-back">
		<a href="<?php echo esc_url( $back_url ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2"></span>
			<?php esc_html_e( 'Back to the catalogue', 'riict-servicedesk' ); ?>
		</a>
	</p>

	<?php if ( $message ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error"><?php echo esc_html( $message ); ?></div>
	<?php endif; ?>

	<div class="riict-servicedesk-catalog-head">
		<span class="riict-servicedesk-catalog-icon dashicons <?php echo esc_attr( RIICT_Servicedesk_Catalog::get_icon( $item->ID ) ); ?>"></span>
		<div>
			<h2><?php echo esc_html( $item->post_title ); ?></h2>

			<?php if ( $item->post_content ) : ?>
				<p class="riict-servicedesk-catalog-lead"><?php echo esc_html( wp_strip_all_tags( $item->post_content ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( RIICT_Servicedesk_Catalog::needs_approval( $item->ID ) ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-info">
			<span class="dashicons dashicons-info-outline"></span>
			<?php
			if ( $approver_user ) {
				printf(
					/* translators: %s: approver name */
					esc_html__( 'Once submitted, this request goes to %s for approval.', 'riict-servicedesk' ),
					'<strong>' . esc_html( $approver_user->display_name ) . '</strong>'
				);
			} else {
				esc_html_e( 'Once submitted, this request goes for approval.', 'riict-servicedesk' );
			}
			?>
		</div>
	<?php endif; ?>

	<form method="post" action="" enctype="multipart/form-data">
		<?php wp_nonce_field( 'riict_servicedesk_catalog_' . $item->ID, 'riict_servicedesk_catalog_nonce' ); ?>

		<?php RIICT_Servicedesk_Fields::render_form( $fields ); ?>

		<div class="riict-servicedesk-form-row">
			<label for="riict_servicedesk_note"><?php esc_html_e( 'Note', 'riict-servicedesk' ); ?></label>
			<textarea name="riict_servicedesk_note" id="riict_servicedesk_note" rows="4"
			          placeholder="<?php esc_attr_e( 'Optional: anything else that matters', 'riict-servicedesk' ); ?>"></textarea>
		</div>

		<?php RIICT_Servicedesk_Attachments::render_field( 'riict_servicedesk_attachments' ); ?>

		<?php RIICT_Servicedesk_Security::render_honeypot(); ?>

		<div class="riict-servicedesk-form-row">
			<button type="submit" name="riict_servicedesk_catalog_submit" value="<?php echo (int) $item->ID; ?>" class="riict-servicedesk-btn-primary">
				<?php esc_html_e( 'Send the request', 'riict-servicedesk' ); ?>
			</button>
		</div>
	</form>

</div>
