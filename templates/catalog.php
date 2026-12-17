<?php
/**
 * Template: Servicekatalog – Übersicht
 *
 * Erwartet: $grouped, $filter, $columns, $message
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$grouped = isset( $grouped ) ? (array) $grouped : array();
$filter  = isset( $filter ) ? (string) $filter : '';
$columns = isset( $columns ) ? (int) $columns : 3;
$message = isset( $message ) ? (string) $message : '';

$base_url = remove_query_arg( array( 'riict_servicedesk_item', 'riict_servicedesk_error', 'riict_servicedesk_updated' ) );
?>

<div class="riict-servicedesk-catalog">

	<?php if ( $message ) : ?>
		<div class="riict-servicedesk-alert riict-servicedesk-alert-error"><?php echo esc_html( $message ); ?></div>
	<?php endif; ?>

	<?php if ( ! $grouped ) : ?>

		<p class="riict-servicedesk-no-results">
			<?php esc_html_e( 'The service catalogue is still empty.', 'riict-servicedesk' ); ?>
			<?php if ( current_user_can( 'riict_servicedesk_manage_catalog' ) ) : ?>
				<?php esc_html_e( 'You create the items in the Servicedesk administration under "Catalogue".', 'riict-servicedesk' ); ?>
			<?php endif; ?>
		</p>

	<?php else : ?>

		<?php foreach ( $grouped as $sd_group => $sd_items ) : ?>
			<?php
			if ( $filter && strtolower( $filter ) !== strtolower( $sd_group ) ) {
				continue;
			}
			?>
			<section class="riict-servicedesk-catalog-group">
				<h3><?php echo esc_html( $sd_group ); ?></h3>

				<div class="riict-servicedesk-catalog-grid riict-servicedesk-cols-<?php echo (int) $columns; ?>">
					<?php foreach ( $sd_items as $sd_item ) : ?>
						<?php
						$sd_link = add_query_arg( 'riict_servicedesk_item', $sd_item->ID, $base_url );
						$sd_desc = wp_trim_words( wp_strip_all_tags( $sd_item->post_content ), 22 );
						?>
						<a class="riict-servicedesk-catalog-card" href="<?php echo esc_url( $sd_link ); ?>">
							<span class="riict-servicedesk-catalog-icon dashicons <?php echo esc_attr( RIICT_Servicedesk_Catalog::get_icon( $sd_item->ID ) ); ?>"></span>
							<span class="riict-servicedesk-catalog-title"><?php echo esc_html( $sd_item->post_title ); ?></span>

							<?php if ( $sd_desc ) : ?>
								<span class="riict-servicedesk-catalog-desc"><?php echo esc_html( $sd_desc ); ?></span>
							<?php endif; ?>

							<?php if ( RIICT_Servicedesk_Catalog::needs_approval( $sd_item->ID ) ) : ?>
								<span class="riict-servicedesk-catalog-flag">
									<span class="dashicons dashicons-yes-alt"></span>
									<?php esc_html_e( 'Needs approval', 'riict-servicedesk' ); ?>
								</span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>

	<?php endif; ?>

</div>
