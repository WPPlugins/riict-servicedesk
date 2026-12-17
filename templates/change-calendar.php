<?php
/**
 * Template: Change-Kalender [riict_servicedesk_change_calendar]
 *
 * Erwartet: $grid
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Diese Datei wird ausschließlich aus einer Methode heraus per include eingebunden. Ihre Variablen liegen damit im Gültigkeitsbereich dieser Methode und nicht im globalen Namensraum; die statische Analyse kann das nicht erkennen.
// phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe. Alle schreibenden Vorgänge laufen über die Handler in den includes/, die den Nonce vor jeder Änderung prüfen.

$grid = isset( $grid ) ? (array) $grid : array();

if ( ! $grid ) {
	return;
}

$base_url = remove_query_arg( 'riict_servicedesk_month' );
$today    = wp_date( 'Y-m-d' );
$time_fmt = 'H:i';

$weekdays = array(
	__( 'Mon', 'riict-servicedesk' ),
	__( 'Tue', 'riict-servicedesk' ),
	__( 'Wed', 'riict-servicedesk' ),
	__( 'Thu', 'riict-servicedesk' ),
	__( 'Fri', 'riict-servicedesk' ),
	__( 'Sat', 'riict-servicedesk' ),
	__( 'Sun', 'riict-servicedesk' ),
);
?>

<div class="riict-servicedesk-calendar">

	<div class="riict-servicedesk-calendar-head">
		<a class="riict-servicedesk-btn-secondary" href="<?php echo esc_url( add_query_arg( 'riict_servicedesk_month', $grid['prev'], $base_url ) ); ?>">
			<span class="dashicons dashicons-arrow-left-alt2"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Previous month', 'riict-servicedesk' ); ?></span>
		</a>

		<h3><?php echo esc_html( $grid['label'] ); ?></h3>

		<a class="riict-servicedesk-btn-secondary" href="<?php echo esc_url( add_query_arg( 'riict_servicedesk_month', $grid['next'], $base_url ) ); ?>">
			<span class="dashicons dashicons-arrow-right-alt2"></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Next month', 'riict-servicedesk' ); ?></span>
		</a>
	</div>

	<div class="riict-servicedesk-calendar-grid" role="grid">

		<?php foreach ( $weekdays as $sd_day ) : ?>
			<div class="riict-servicedesk-calendar-weekday"><?php echo esc_html( $sd_day ); ?></div>
		<?php endforeach; ?>

		<?php for ( $sd_i = 0; $sd_i < (int) $grid['offset']; $sd_i++ ) : ?>
			<div class="riict-servicedesk-calendar-cell is-empty"></div>
		<?php endfor; ?>

		<?php
		for ( $sd_day_num = 1; $sd_day_num <= (int) $grid['days']; $sd_day_num++ ) :
			$sd_date   = sprintf( '%s-%02d', $grid['month'], $sd_day_num );
			$sd_items  = isset( $grid['by_day'][ $sd_date ] ) ? $grid['by_day'][ $sd_date ] : array();
			$sd_freeze = isset( $grid['frozen'][ $sd_date ] ) ? $grid['frozen'][ $sd_date ] : '';

			$sd_classes = array( 'riict-servicedesk-calendar-cell' );

			if ( $sd_date === $today ) {
				$sd_classes[] = 'is-today';
			}

			if ( $sd_freeze ) {
				$sd_classes[] = 'is-frozen';
			}
			?>
			<div class="<?php echo esc_attr( implode( ' ', $sd_classes ) ); ?>">
				<div class="riict-servicedesk-calendar-daynum">
					<?php echo (int) $sd_day_num; ?>
					<?php if ( $sd_freeze ) : ?>
						<span class="dashicons dashicons-lock" title="<?php echo esc_attr( $sd_freeze ); ?>"></span>
					<?php endif; ?>
				</div>

				<?php foreach ( $sd_items as $sd_change ) : ?>
					<a class="riict-servicedesk-calendar-event riict-servicedesk-risk-<?php echo esc_attr( $sd_change['risk'] ); ?> riict-servicedesk-kind-<?php echo esc_attr( $sd_change['kind'] ); ?>"
					   href="<?php echo esc_url( (string) get_permalink( $sd_change['id'] ) ); ?>"
					   title="<?php echo esc_attr( $sd_change['title'] ); ?>">
						<span class="riict-servicedesk-calendar-time"><?php echo esc_html( date_i18n( $time_fmt, strtotime( $sd_change['start'] ) ) ); ?></span>
						<span class="riict-servicedesk-calendar-label"><?php echo esc_html( wp_trim_words( $sd_change['title'], 4 ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endfor; ?>

	</div>

	<?php if ( $grid['changes'] ) : ?>
		<h4 class="riict-servicedesk-calendar-listhead"><?php esc_html_e( 'Changes this month', 'riict-servicedesk' ); ?></h4>

		<table class="riict-servicedesk-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Window', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Type', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Assessment', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$sd_kinds = RIICT_Servicedesk_Changes::kinds();
				$sd_fmt   = get_option( 'date_format' ) . ' H:i';

				foreach ( $grid['changes'] as $sd_change ) :
					?>
					<tr>
						<td><code><?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $sd_change['id'] ) ); ?></code></td>
						<td>
							<a href="<?php echo esc_url( (string) get_permalink( $sd_change['id'] ) ); ?>">
								<?php echo esc_html( $sd_change['title'] ); ?>
							</a>
						</td>
						<td>
							<?php
							echo esc_html(
								date_i18n( $sd_fmt, strtotime( $sd_change['start'] ) )
								. ' – '
								. date_i18n( $sd_fmt, strtotime( $sd_change['end'] ) )
							);
							?>
						</td>
						<td><?php echo esc_html( isset( $sd_kinds[ $sd_change['kind'] ] ) ? $sd_kinds[ $sd_change['kind'] ] : '—' ); ?></td>
						<td>
							<span class="riict-servicedesk-risk riict-servicedesk-risk-<?php echo esc_attr( $sd_change['risk'] ); ?>">
								<?php echo esc_html( ucfirst( $sd_change['risk'] ) ); ?>
							</span>
						</td>
						<td>
							<span class="riict-servicedesk-status riict-servicedesk-status-<?php echo esc_attr( $sd_change['status'] ); ?>">
								<?php echo esc_html( RIICT_Servicedesk_Taxonomies::term_name( $sd_change['status'], 'riict_servicedesk_status' ) ); ?>
							</span>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p class="riict-servicedesk-no-results"><?php esc_html_e( 'No change is planned for this month.', 'riict-servicedesk' ); ?></p>
	<?php endif; ?>

	<?php $sd_freezes = RIICT_Servicedesk_Calendar::get_freezes(); ?>

	<?php if ( $sd_freezes ) : ?>
		<div class="riict-servicedesk-admin-note">
			<strong><?php esc_html_e( 'Freeze periods', 'riict-servicedesk' ); ?></strong>
			<ul class="riict-servicedesk-freeze-list">
				<?php foreach ( $sd_freezes as $sd_freeze ) : ?>
					<li>
						<span class="dashicons dashicons-lock"></span>
						<?php
						printf(
							'%1$s – %2$s: %3$s',
							esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sd_freeze['from'] ) ) ),
							esc_html( date_i18n( get_option( 'date_format' ), strtotime( $sd_freeze['to'] ) ) ),
							esc_html( $sd_freeze['label'] )
						);
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

</div>
