<?php
/**
 * Template: Ticket-Liste mit optionalem Filter.
 *
 * Erwartet: $query, $paged, $detail_page_id, $show_filters, $filter_status, $filter_priority
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$detail_page_id  = isset( $detail_page_id ) ? absint( $detail_page_id ) : 0;
$show_filters    = ! empty( $show_filters );
$filter_status   = isset( $filter_status ) ? $filter_status : '';
$filter_priority = isset( $filter_priority ) ? $filter_priority : '';
$filter_type     = isset( $filter_type ) ? $filter_type : '';
$lock_type       = ! empty( $lock_type );
$paged           = isset( $paged ) ? max( 1, (int) $paged ) : 1;

$current_url = remove_query_arg( array( 'riict_servicedesk_status', 'riict_servicedesk_priority', 'riict_servicedesk_type', 'paged', 'page' ) );
?>

<div class="riict-servicedesk-ticket-list">

	<?php if ( $show_filters ) : ?>
		<form method="get" action="<?php echo esc_url( $current_url ); ?>" class="riict-servicedesk-filter-form">
			<?php
			// Bestehende Query-Parameter erhalten. Arrays werden übersprungen,
			// weil sanitize_text_field() darauf in PHP 8 einen TypeError wirft.
			$skip = array( 'riict_servicedesk_status', 'riict_servicedesk_priority', 'riict_servicedesk_type', 'paged', 'page' );

			foreach ( $_GET as $key => $value ) {
				if ( in_array( $key, $skip, true ) || is_array( $value ) ) {
					continue;
				}

				printf(
					'<input type="hidden" name="%1$s" value="%2$s">',
					esc_attr( sanitize_key( $key ) ),
					esc_attr( sanitize_text_field( wp_unslash( $value ) ) )
				);
			}

			$all_statuses   = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_status' );
			$all_priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
			?>

			<div class="riict-servicedesk-filter-row">
				<?php if ( ! $lock_type ) : ?>
					<div class="riict-servicedesk-filter-field">
						<label for="riict_servicedesk_type"><?php esc_html_e( 'Record type', 'riict-servicedesk' ); ?></label>
						<select name="riict_servicedesk_type" id="riict_servicedesk_type">
							<option value=""><?php esc_html_e( 'All', 'riict-servicedesk' ); ?></option>
							<?php foreach ( RIICT_Servicedesk_Record_Types::options() as $sd_slug => $sd_label ) : ?>
								<option value="<?php echo esc_attr( $sd_slug ); ?>" <?php selected( $filter_type, $sd_slug ); ?>>
									<?php echo esc_html( $sd_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>

				<div class="riict-servicedesk-filter-field">
					<label for="riict_servicedesk_status"><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></label>
					<select name="riict_servicedesk_status" id="riict_servicedesk_status">
						<option value=""><?php esc_html_e( 'All', 'riict-servicedesk' ); ?></option>
						<?php foreach ( $all_statuses as $st ) : ?>
							<option value="<?php echo esc_attr( $st->slug ); ?>" <?php selected( $filter_status, $st->slug ); ?>>
								<?php echo esc_html( $st->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="riict-servicedesk-filter-field">
					<label for="riict_servicedesk_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label>
					<select name="riict_servicedesk_priority" id="riict_servicedesk_priority">
						<option value=""><?php esc_html_e( 'All', 'riict-servicedesk' ); ?></option>
						<?php foreach ( $all_priorities as $pr ) : ?>
							<option value="<?php echo esc_attr( $pr->slug ); ?>" <?php selected( $filter_priority, $pr->slug ); ?>>
								<?php echo esc_html( $pr->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="riict-servicedesk-filter-field riict-servicedesk-filter-buttons">
					<button type="submit" class="riict-servicedesk-btn-primary"><?php esc_html_e( 'Filter', 'riict-servicedesk' ); ?></button>

					<?php if ( $filter_status || $filter_priority ) : ?>
						<a href="<?php echo esc_url( $current_url ); ?>" class="riict-servicedesk-btn-secondary">
							<?php esc_html_e( 'Reset', 'riict-servicedesk' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</form>
	<?php endif; ?>

	<?php if ( $query->have_posts() ) : ?>

		<table class="riict-servicedesk-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Type', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Date', 'riict-servicedesk' ); ?></th>
					<th class="riict-servicedesk-col-actions"><?php esc_html_e( 'Actions', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();

				$row_id = get_the_ID();

				$ticket_link = $detail_page_id
					? add_query_arg( 'riict_servicedesk_ticket_id', $row_id, get_permalink( $detail_page_id ) )
					: get_permalink();

				// Bearbeiten nur anbieten, wenn der Vorgang offen ist und der
				// Benutzer ihn tatsächlich bearbeiten darf.
				$row_editable = riict_servicedesk_can_edit_ticket( $row_id )
					&& ! riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $row_id ) );

				// riict_servicedesk_edit=1 klappt die Schnellbearbeitung auf der Zielseite auf.
				$row_edit_link = $row_editable
					? add_query_arg( 'riict_servicedesk_edit', 1, (string) $ticket_link ) . '#riict-servicedesk-quick-edit'
					: '';
				?>
				<tr data-riict-servicedesk-href="<?php echo esc_url( (string) $ticket_link ); ?>">
					<td><code><?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $row_id ) ); ?></code></td>
					<td><?php RIICT_Servicedesk_Record_Types::badge( RIICT_Servicedesk_Record_Types::get_type( $row_id ) ); ?></td>
					<td>
						<a href="<?php echo esc_url( (string) $ticket_link ); ?>"><?php the_title(); ?></a>
					</td>
					<td>
						<?php
						$status_terms = get_the_terms( $row_id, 'riict_servicedesk_status' );
						if ( $status_terms && ! is_wp_error( $status_terms ) ) {
							$term = reset( $status_terms );
							printf(
								'<span class="riict-servicedesk-status riict-servicedesk-status-%s">%s</span>',
								esc_attr( $term->slug ),
								esc_html( $term->name )
							);
						}
						?>
					</td>
					<td>
						<?php
						$priority_terms = get_the_terms( $row_id, 'riict_servicedesk_priority' );
						if ( $priority_terms && ! is_wp_error( $priority_terms ) ) {
							$term = reset( $priority_terms );
							printf(
								'<span class="riict-servicedesk-priority riict-servicedesk-priority-%s">%s</span>',
								esc_attr( $term->slug ),
								esc_html( $term->name )
							);
						}
						?>
					</td>
					<td><?php echo esc_html( get_the_date() ); ?></td>
					<td class="riict-servicedesk-col-actions">
						<a class="riict-servicedesk-row-action" href="<?php echo esc_url( (string) $ticket_link ); ?>">
							<span class="dashicons dashicons-visibility"></span>
							<?php esc_html_e( 'Open', 'riict-servicedesk' ); ?>
						</a>

						<?php if ( $row_edit_link ) : ?>
							<a class="riict-servicedesk-row-action" href="<?php echo esc_url( $row_edit_link ); ?>">
								<span class="dashicons dashicons-edit"></span>
								<?php esc_html_e( 'Edit', 'riict-servicedesk' ); ?>
							</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endwhile; ?>
			</tbody>
		</table>

		<?php
		// Leere Filterwerte nicht als "?riict_servicedesk_status=" an jede Seiten-URL hängen.
		$add_args = array_filter(
			array(
				'riict_servicedesk_status'   => $filter_status,
				'riict_servicedesk_priority' => $filter_priority,
				'riict_servicedesk_type'     => $lock_type ? '' : $filter_type,
			)
		);

		$links = paginate_links(
			array(
				'base'      => str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) ),
				'format'    => '?paged=%#%',
				'prev_text' => __( '&laquo;', 'riict-servicedesk' ),
				'next_text' => __( '&raquo;', 'riict-servicedesk' ),
				'total'     => $query->max_num_pages,
				'current'   => $paged,
				'add_args'  => $add_args,
			)
		);

		if ( $links ) {
			echo '<nav class="riict-servicedesk-pagination">' . wp_kses_post( $links ) . '</nav>';
		}
		?>

	<?php else : ?>

		<p class="riict-servicedesk-no-results">
			<?php
			if ( $filter_status || $filter_priority || $filter_type ) {
				esc_html_e( 'No records match these filters.', 'riict-servicedesk' );
			} else {
				esc_html_e( 'No records found.', 'riict-servicedesk' );
			}
			?>
		</p>

	<?php endif; ?>

</div>
