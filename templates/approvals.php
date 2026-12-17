<?php
/**
 * Template: Offene Genehmigungen [riict_servicedesk_approvals]
 *
 * Erwartet: $ids
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$ids = isset( $ids ) ? (array) $ids : array();
?>

<div class="riict-servicedesk-approval-list">

	<?php if ( ! $ids ) : ?>

		<p class="riict-servicedesk-no-results">
			<span class="dashicons dashicons-yes-alt"></span>
			<?php esc_html_e( 'No records are waiting for your decision right now.', 'riict-servicedesk' ); ?>
		</p>

	<?php else : ?>

		<table class="riict-servicedesk-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Type', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Reporter', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Submitted', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Action', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $ids as $sd_id ) :
					$sd_post = get_post( $sd_id );

					if ( ! $sd_post ) {
						continue;
					}

					$sd_author = get_userdata( (int) $sd_post->post_author );
					?>
					<tr>
						<td><code><?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $sd_id ) ); ?></code></td>
						<td><?php RIICT_Servicedesk_Record_Types::badge( RIICT_Servicedesk_Record_Types::get_type( $sd_id ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( (string) get_permalink( $sd_id ) ); ?>">
								<?php echo esc_html( $sd_post->post_title ); ?>
							</a>
						</td>
						<td>
							<?php
							echo esc_html(
								$sd_author
									? $sd_author->display_name
									: (string) get_post_meta( $sd_id, '_riict_servicedesk_guest_email', true )
							);
							?>
						</td>
						<td><?php echo esc_html( get_the_date( '', $sd_post ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( (string) get_permalink( $sd_id ) ); ?>" class="riict-servicedesk-btn-secondary">
								<?php esc_html_e( 'Check', 'riict-servicedesk' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

	<?php endif; ?>

</div>
