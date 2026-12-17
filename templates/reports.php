<?php
/**
 * Template: Auswertung als Dashboard.
 *
 * Erwartet: $range, $figures, $base_url, $in_admin
 *
 * @package RIICT_Servicedesk
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Wird ausschließlich aus RIICT_Servicedesk_Reports::render_body() eingebunden; die Variablen liegen im Gültigkeitsbereich der Methode.
 * phpcs:disable WordPress.Security.NonceVerification -- Nur Ausgabe; die Zeitraumwahl verändert nichts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var string $range */
/** @var array  $figures */
/** @var string $base_url */
/** @var bool   $in_admin */

$sd_tiles = array(
	array(
		'label' => __( 'Created', 'riict-servicedesk' ),
		'value' => $figures['created'],
		'hint'  => __( 'in the selected period', 'riict-servicedesk' ),
		'icon'  => 'dashicons-plus-alt',
		'tone'  => 'blue',
		'shift' => $figures['shift']['created'],
	),
	array(
		'label' => __( 'Resolved', 'riict-servicedesk' ),
		'value' => $figures['resolved'],
		'hint'  => __( 'in the selected period', 'riict-servicedesk' ),
		'icon'  => 'dashicons-yes-alt',
		'tone'  => 'green',
		'shift' => $figures['shift']['resolved'],
	),
	array(
		'label' => __( 'Resolution rate', 'riict-servicedesk' ),
		'value' => $figures['rate'] . ' %',
		'hint'  => __( 'of incoming records', 'riict-servicedesk' ),
		'icon'  => 'dashicons-chart-line',
		'tone'  => 'violet',
	),
	array(
		'label' => __( 'Open now', 'riict-servicedesk' ),
		'value' => $figures['open'],
		'hint'  => __( 'the current backlog', 'riict-servicedesk' ),
		'icon'  => 'dashicons-clock',
		'tone'  => 'amber',
	),
	array(
		'label' => __( 'Overdue', 'riict-servicedesk' ),
		'value' => $figures['overdue'],
		'hint'  => __( 'past the due date', 'riict-servicedesk' ),
		'icon'  => 'dashicons-warning',
		'tone'  => 'red',
		'warn'  => $figures['overdue'] > 0,
	),
	array(
		'label' => __( 'Overall median', 'riict-servicedesk' ),
		'value' => $figures['median'] ? esc_html( RIICT_Servicedesk_Reports::format_duration( $figures['median'] ) ) : '–',
		'hint'  => __( 'time to resolution', 'riict-servicedesk' ),
		'icon'  => 'dashicons-hourglass',
		'tone'  => 'slate',
	),
);

/**
 * Gibt eine Verteilung als Balkenliste aus.
 *
 * @param string $title berschrift.
 * @param array  $rows  slug => array( label, count ).
 * @param string $tone  Farbton der Balken.
 */
$sd_bars = static function ( $title, array $rows, $tone = 'blue' ) {
	$total = 0;

	foreach ( $rows as $row ) {
		$total += (int) $row['count'];
	}

	?>
	<section class="riict-servicedesk-report-card riict-servicedesk-report-distribution">
		<header class="riict-servicedesk-report-card-head">
			<h3><?php echo esc_html( $title ); ?></h3>
			<span><?php echo (int) $total; ?></span>
		</header>

		<?php if ( ! $total ) : ?>
			<p class="riict-servicedesk-muted"><?php esc_html_e( 'Nothing in this period.', 'riict-servicedesk' ); ?></p>
		<?php else : ?>
			<ul class="riict-servicedesk-report-bars riict-servicedesk-report-tone-<?php echo esc_attr( $tone ); ?>">
				<?php foreach ( $rows as $sd_row ) : ?>
					<?php $sd_share = $total > 0 ? round( ( (int) $sd_row['count'] / $total ) * 100 ) : 0; ?>
					<li>
						<span class="riict-servicedesk-report-bar-label" title="<?php echo esc_attr( $sd_row['label'] ); ?>"><?php echo esc_html( $sd_row['label'] ); ?></span>
						<span class="riict-servicedesk-report-bar-track">
							<span class="riict-servicedesk-report-bar-fill" style="width: <?php echo esc_attr( max( 2, $sd_share ) ); ?>%"></span>
						</span>
						<span class="riict-servicedesk-report-bar-value">
							<?php echo (int) $sd_row['count']; ?>
							<small><?php echo esc_html( sprintf( '%d%%', $sd_share ) ); ?></small>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
};

$sd_trend     = $figures['trend'];
$sd_trend_max = 1;

foreach ( $sd_trend as $sd_point ) {
	$sd_trend_max = max( $sd_trend_max, (int) $sd_point['created'], (int) $sd_point['resolved'] );
}

$sd_due        = $figures['due'];
$sd_due_total  = max( 1, (int) $sd_due['open'] );
$sd_due_on     = (int) round( ( $sd_due['on_time'] / $sd_due_total ) * 100 );
$sd_due_late   = (int) round( ( $sd_due['overdue'] / $sd_due_total ) * 100 );
$sd_due_none   = max( 0, 100 - $sd_due_on - $sd_due_late );

$sd_max_median = 1;

foreach ( $figures['duration'] as $sd_key => $sd_row ) {
	if ( 'all' !== $sd_key ) {
		$sd_max_median = max( $sd_max_median, (int) $sd_row['median'] );
	}
}
?>

<div class="riict-servicedesk-report">

	<header class="riict-servicedesk-report-head">
		<div class="riict-servicedesk-report-intro">
			<span class="riict-servicedesk-report-kicker dashicons dashicons-chart-bar" aria-hidden="true"></span>
			<?php if ( ! $in_admin ) : ?>
				<h2><?php esc_html_e( 'Reporting', 'riict-servicedesk' ); ?></h2>
			<?php endif; ?>
			<p><?php esc_html_e( 'A compact view of intake, throughput, backlog and resolution time.', 'riict-servicedesk' ); ?></p>
		</div>

		<div class="riict-servicedesk-report-tools">
			<form method="get" action="<?php echo esc_url( $base_url ); ?>" class="riict-servicedesk-report-range">
				<?php if ( $in_admin ) : ?>
					<input type="hidden" name="page" value="riict-servicedesk-reports">
				<?php endif; ?>

				<label for="riict_servicedesk_range"><?php esc_html_e( 'Period', 'riict-servicedesk' ); ?></label>
				<select name="riict_servicedesk_range" id="riict_servicedesk_range" onchange="this.form.submit()">
					<?php foreach ( RIICT_Servicedesk_Reports::ranges() as $sd_key => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_key ); ?>" <?php selected( $range, $sd_key ); ?>>
							<?php echo esc_html( $sd_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<noscript><button type="submit" class="riict-servicedesk-btn-secondary"><?php esc_html_e( 'Apply', 'riict-servicedesk' ); ?></button></noscript>
			</form>

			<?php if ( $in_admin ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="riict-servicedesk-report-export">
					<?php wp_nonce_field( 'riict_servicedesk_export_report' ); ?>
					<input type="hidden" name="action" value="riict_servicedesk_export_report">
					<input type="hidden" name="riict_servicedesk_range" value="<?php echo esc_attr( $range ); ?>">
					<button type="submit" class="riict-servicedesk-btn-secondary">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<?php esc_html_e( 'Download the records as CSV', 'riict-servicedesk' ); ?>
					</button>
				</form>
			<?php else : ?>
				<form method="post" action="" class="riict-servicedesk-report-export">
					<?php wp_nonce_field( 'riict_servicedesk_admin_export_report', 'riict_servicedesk_admin_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_admin_action" value="export_report">
					<input type="hidden" name="riict_servicedesk_range" value="<?php echo esc_attr( $range ); ?>">
					<button type="submit" class="riict-servicedesk-btn-secondary">
						<span class="dashicons dashicons-download" aria-hidden="true"></span>
						<?php esc_html_e( 'Download the records as CSV', 'riict-servicedesk' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>
	</header>

	<div class="riict-servicedesk-report-tiles">
		<?php foreach ( $sd_tiles as $sd_tile ) : ?>
			<div class="riict-servicedesk-report-tile riict-servicedesk-report-tone-<?php echo esc_attr( $sd_tile['tone'] ); ?><?php echo ! empty( $sd_tile['warn'] ) ? ' is-warn' : ''; ?>">
				<?php if ( isset( $sd_tile['shift'] ) && null !== $sd_tile['shift'] ) : ?>
					<?php
					$sd_value = (int) $sd_tile['shift'];
					$sd_class = $sd_value > 0 ? 'is-up' : ( $sd_value < 0 ? 'is-down' : 'is-flat' );
					$sd_sign  = $sd_value > 0 ? '+' : ( $sd_value < 0 ? '−' : '' );
					?>
					<span class="riict-servicedesk-report-tile-shift <?php echo esc_attr( $sd_class ); ?>" title="<?php echo esc_attr__( 'vs. previous period', 'riict-servicedesk' ); ?>">
						<?php echo esc_html( $sd_sign . abs( $sd_value ) . ' %' ); ?>
					</span>
				<?php endif; ?>

				<span class="riict-servicedesk-report-tile-icon dashicons <?php echo esc_attr( $sd_tile['icon'] ); ?>" aria-hidden="true"></span>
				<span class="riict-servicedesk-report-tile-value"><?php echo $sd_tile['value']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Zahlen bzw. bereits esc_html() formatierte Dauer. ?></span>
				<span class="riict-servicedesk-report-tile-label"><?php echo esc_html( $sd_tile['label'] ); ?></span>
				<span class="riict-servicedesk-report-tile-hint"><?php echo esc_html( $sd_tile['hint'] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( $figures['created'] > 0 || $figures['resolved'] > 0 ) : ?>
		<div class="riict-servicedesk-report-insight">
			<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
			<p>
				<?php
				$sd_delta = (int) $figures['created'] - (int) $figures['resolved'];

				if ( 0 === $sd_delta ) {
					esc_html_e( 'As many records were resolved as came in — the backlog is holding.', 'riict-servicedesk' );
				} elseif ( $sd_delta > 0 ) {
					printf(
						/* translators: %d: number of records */
						esc_html( _n( '%d more record came in than was resolved — the backlog is growing.', '%d more records came in than were resolved — the backlog is growing.', $sd_delta, 'riict-servicedesk' ) ),
						(int) $sd_delta
					);
				} else {
					printf(
						/* translators: %d: number of records */
						esc_html( _n( '%d more record was resolved than came in — the backlog is shrinking.', '%d more records were resolved than came in — the backlog is shrinking.', abs( $sd_delta ), 'riict-servicedesk' ) ),
						(int) abs( $sd_delta )
					);
				}
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="riict-servicedesk-report-main">
		<section class="riict-servicedesk-report-card riict-servicedesk-report-trend-card">
			<header class="riict-servicedesk-report-card-head">
				<h3><?php esc_html_e( 'Incoming vs. resolved', 'riict-servicedesk' ); ?></h3>
				<span><?php echo esc_html( RIICT_Servicedesk_Reports::ranges()[ $range ] ); ?></span>
			</header>

			<?php if ( ! $sd_trend || ( ! $figures['created'] && ! $figures['resolved'] ) ) : ?>
				<p class="riict-servicedesk-muted"><?php esc_html_e( 'No trend data in this period.', 'riict-servicedesk' ); ?></p>
			<?php else : ?>
				<div class="riict-servicedesk-report-chart" role="img" aria-label="<?php echo esc_attr__( 'Incoming vs. resolved', 'riict-servicedesk' ); ?>">
					<?php foreach ( $sd_trend as $sd_index => $sd_point ) : ?>
						<?php
						$sd_count    = count( $sd_trend );
						$sd_show     = $sd_count <= 12 || 0 === $sd_index % 5 || $sd_index === $sd_count - 1;
						$sd_h_create = max( 2, (int) round( ( $sd_point['created'] / $sd_trend_max ) * 100 ) );
						$sd_h_solve  = max( 2, (int) round( ( $sd_point['resolved'] / $sd_trend_max ) * 100 ) );
						?>
						<div class="riict-servicedesk-report-chart-col">
							<span class="riict-servicedesk-report-chart-bar is-created" style="height: <?php echo esc_attr( $sd_h_create ); ?>%" title="<?php echo esc_attr( $sd_point['label'] . ': ' . $sd_point['created'] . ' ' . __( 'Created', 'riict-servicedesk' ) ); ?>"></span>
							<span class="riict-servicedesk-report-chart-bar is-resolved" style="height: <?php echo esc_attr( $sd_h_solve ); ?>%" title="<?php echo esc_attr( $sd_point['label'] . ': ' . $sd_point['resolved'] . ' ' . __( 'Resolved', 'riict-servicedesk' ) ); ?>"></span>
							<span class="riict-servicedesk-report-chart-label<?php echo $sd_show ? '' : ' is-hidden'; ?>"><?php echo esc_html( $sd_point['label'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="riict-servicedesk-report-legend">
					<span><i class="is-created"></i><?php esc_html_e( 'Created', 'riict-servicedesk' ); ?></span>
					<span><i class="is-resolved"></i><?php esc_html_e( 'Resolved', 'riict-servicedesk' ); ?></span>
				</div>
			<?php endif; ?>
		</section>

		<section class="riict-servicedesk-report-card riict-servicedesk-report-due-card">
			<header class="riict-servicedesk-report-card-head">
				<h3><?php esc_html_e( 'Current backlog', 'riict-servicedesk' ); ?></h3>
				<span><?php echo (int) $sd_due['open']; ?></span>
			</header>

			<div class="riict-servicedesk-report-due-bar" role="img" aria-label="<?php echo esc_attr__( 'Current backlog', 'riict-servicedesk' ); ?>">
				<span class="is-on-time" style="width: <?php echo esc_attr( $sd_due_on ); ?>%"></span>
				<span class="is-overdue" style="width: <?php echo esc_attr( $sd_due_late ); ?>%"></span>
				<span class="is-no-due" style="width: <?php echo esc_attr( $sd_due_none ); ?>%"></span>
			</div>

			<ul class="riict-servicedesk-report-due-legend">
				<li><span><i class="is-on-time"></i><?php esc_html_e( 'In time', 'riict-servicedesk' ); ?></span><strong><?php echo (int) $sd_due['on_time']; ?></strong></li>
				<li><span><i class="is-overdue"></i><?php esc_html_e( 'Overdue', 'riict-servicedesk' ); ?></span><strong><?php echo (int) $sd_due['overdue']; ?></strong></li>
				<li><span><i class="is-no-due"></i><?php esc_html_e( 'Without due date', 'riict-servicedesk' ); ?></span><strong><?php echo (int) $sd_due['no_due']; ?></strong></li>
			</ul>
		</section>
	</div>

	<div class="riict-servicedesk-report-grid">
		<?php $sd_bars( __( 'By record type', 'riict-servicedesk' ), $figures['by_type'], 'blue' ); ?>
		<?php $sd_bars( __( 'By status', 'riict-servicedesk' ), $figures['by_status'], 'green' ); ?>
		<?php $sd_bars( __( 'By category', 'riict-servicedesk' ), $figures['by_category'], 'violet' ); ?>
		<?php $sd_bars( __( 'By priority', 'riict-servicedesk' ), $figures['by_priority'], 'amber' ); ?>
	</div>

	<section class="riict-servicedesk-report-card riict-servicedesk-report-duration-card">
		<header class="riict-servicedesk-report-card-head">
			<h3><?php esc_html_e( 'Time to resolution', 'riict-servicedesk' ); ?></h3>
			<span><?php echo esc_html( __( 'Median', 'riict-servicedesk' ) . ' / ' . __( 'Mean', 'riict-servicedesk' ) ); ?></span>
		</header>

		<?php if ( empty( $figures['duration'] ) ) : ?>
			<p class="riict-servicedesk-muted"><?php esc_html_e( 'Nothing has been resolved in this period yet.', 'riict-servicedesk' ); ?></p>
		<?php else : ?>
			<div class="riict-servicedesk-report-table-wrap">
				<table class="riict-servicedesk-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Record type', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Median', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Mean', 'riict-servicedesk' ); ?></th>
							<th><?php esc_html_e( 'Resolved', 'riict-servicedesk' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $figures['duration'] as $sd_key => $sd_row ) : ?>
							<?php if ( 'all' === $sd_key ) : ?>
								<tr class="is-total">
									<td><strong><?php echo esc_html( $sd_row['label'] ); ?></strong></td>
									<td><strong><?php echo esc_html( RIICT_Servicedesk_Reports::format_duration( $sd_row['median'] ) ); ?></strong></td>
									<td><strong><?php echo esc_html( RIICT_Servicedesk_Reports::format_duration( $sd_row['mean'] ) ); ?></strong></td>
									<td><strong><?php echo (int) $sd_row['count']; ?></strong></td>
								</tr>
							<?php else : ?>
								<?php $sd_width = max( 3, (int) round( ( $sd_row['median'] / $sd_max_median ) * 100 ) ); ?>
								<tr>
									<td><?php echo esc_html( $sd_row['label'] ); ?></td>
									<td>
										<span class="riict-servicedesk-report-duration">
											<span class="riict-servicedesk-report-duration-track"><span style="width: <?php echo esc_attr( $sd_width ); ?>%"></span></span>
											<?php echo esc_html( RIICT_Servicedesk_Reports::format_duration( $sd_row['median'] ) ); ?>
										</span>
									</td>
									<td><?php echo esc_html( RIICT_Servicedesk_Reports::format_duration( $sd_row['mean'] ) ); ?></td>
									<td><?php echo (int) $sd_row['count']; ?></td>
								</tr>
							<?php endif; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<p class="riict-servicedesk-hint">
				<?php esc_html_e( 'The median is the more honest figure: a single record left lying for months pulls the mean far away from everyday experience.', 'riict-servicedesk' ); ?>
			</p>
		<?php endif; ?>
	</section>

	<p class="riict-servicedesk-report-footnote">
		<?php esc_html_e( 'One row per record, semicolon separated, with a byte order mark so Excel reads the accents correctly.', 'riict-servicedesk' ); ?>
	</p>
</div>
