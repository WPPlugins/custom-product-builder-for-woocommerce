<?php
/**
 * Customer order line item — custom design preview grid.
 *
 * @package CustomProductBuilderProWC
 *
 * @var array<int, array{url: string, label: string}> $entries
 * @var string                                         $preview_icon_svg
 * @var string                                         $zoom_icon_svg
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $entries ) || ! is_array( $entries ) ) {
	return;
}
?>
<div class="cpbpwc-order-design">
	<div class="cpbpwc-order-design__header">
		<span class="cpbpwc-order-design__badge"><?php echo $preview_icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
		<span class="cpbpwc-order-design__title"><?php esc_html_e( 'Your Custom Design', 'cpbpwc' ); ?></span>
	</div>
	<div class="cpbpwc-order-design__grid">
		<?php foreach ( $entries as $ent ) : ?>
			<?php if ( empty( $ent['url'] ) ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<?php
			$label = isset( $ent['label'] ) ? (string) $ent['label'] : '';
			$alt   = '' !== $label ? $label : __( 'Custom design', 'cpbpwc' );
			?>
			<figure class="cpbpwc-order-design__item">
				<a class="cpbpwc-order-design__link" href="<?php echo esc_url( $ent['url'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'View full size', 'cpbpwc' ); ?>">
					<img class="cpbpwc-order-design__img" src="<?php echo esc_url( $ent['url'] ); ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" />
					<span class="cpbpwc-order-design__zoom"><?php echo $zoom_icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				</a>
				<?php if ( '' !== $label ) : ?>
					<figcaption class="cpbpwc-order-design__label"><?php echo esc_html( $label ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endforeach; ?>
	</div>
	<p class="cpbpwc-order-design__hint"><?php esc_html_e( 'Tap image to view full size', 'cpbpwc' ); ?></p>
</div>
