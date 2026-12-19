<?php
/**
 * Simple builder product gallery shell (preview + designer mount point).
 *
 * @package CustomProductBuilderProWC
 *
 * @var int                  $product_id
 * @var string               $extra_class
 * @var string               $design_url
 * @var array<int, array>    $mv_entries
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="woocommerce-product-gallery cpbpwc-main-designer-container cpbpwc-is-loading cpbpwc-awaiting-placement <?php echo esc_attr( $extra_class ); ?>">
	<?php
	if ( function_exists( 'cpbpwc_render_builder_skeleton' ) ) {
		echo cpbpwc_render_builder_skeleton( 'simple' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted HTML skeleton.
	}
	?>
	<?php if ( ! empty( $design_url ) ) : ?>
		<div class="cpbpwc-design-preview-mode">
			<?php if ( ! empty( $mv_entries ) ) : ?>
				<?php
				$first = $mv_entries[0];
				?>
				<div class="cpbpwc-inline-mv">
					<img src="<?php echo esc_url( $first['url'] ); ?>" class="cpbpwc-inline-mv__main cpbpwc-design-static-image" id="cpbpwc-designed-static-img" alt="<?php echo esc_attr( $first['label'] ); ?>" />
					<div class="cpbpwc-inline-mv__strip" role="tablist">
						<?php foreach ( $mv_entries as $mi => $ent ) : ?>
							<?php
							$thumb_class = 0 === $mi ? 'cpbpwc-inline-mv__thumb is-active' : 'cpbpwc-inline-mv__thumb';
							?>
							<button type="button" class="<?php echo esc_attr( $thumb_class ); ?>" data-full="<?php echo esc_url( $ent['url'] ); ?>" aria-label="<?php echo esc_attr( $ent['label'] ); ?>" role="tab"<?php echo 0 === $mi ? ' aria-selected="true"' : ' aria-selected="false"'; ?>>
								<img src="<?php echo esc_url( $ent['url'] ); ?>" alt="" />
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php else : ?>
				<img src="<?php echo esc_url( $design_url ); ?>" class="cpbpwc-design-static-image" id="cpbpwc-designed-static-img" alt="" />
			<?php endif; ?>
			<div class="cpbpwc-reset-cross" title="Redesign" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">&times;</div>
		</div>
		<div id="product-designer"></div>
	<?php else : ?>
		<div id="product-designer"></div>
	<?php endif; ?>
</div>
