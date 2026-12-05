<?php
// Included only inside render(); no settings are fetched by this file.
if ( ! defined( 'ABSPATH' ) ) { exit; }

use Elementor\Group_Control_Image_Size as Image_Size;
use Elementor\Icons_Manager;

$text = static function ( $value, $fallback = '' ) {
	return is_scalar( $value ) ? (string) $value : $fallback;
};
$value = static function ( $key, $fallback = '' ) use ( $settings, $text ) {
	return $text( $settings[ $key ] ?? $fallback, $fallback );
};
$on = static function ( $key, $source = null ) use ( $settings ) {
	$source = is_array( $source ) ? $source : $settings;
	return ! array_key_exists( $key, $source ) || 'yes' === $source[ $key ];
};
$safe_tag = static function ( $candidate, $fallback ) {
	return in_array( $candidate, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), true ) ? $candidate : $fallback;
};
$image_data = static function ( $slide, $key, $fallback = array() ) use ( $text ) {
	$media = isset( $slide[ $key ] ) && is_array( $slide[ $key ] ) ? $slide[ $key ] : array();
	$id = absint( $media['id'] ?? 0 );
	$url = $text( $media['url'] ?? '' );
	$width = 2400;
	$height = 1600;
	if ( $id ) {
		$slide[ $key . '_size' ] = ! empty( $slide[ $key . '_size' ] ) && is_string( $slide[ $key . '_size' ] ) ? $slide[ $key . '_size' ] : 'full';
		$slide[ $key . '_custom_dimension' ] = is_array( $slide[ $key . '_custom_dimension' ] ?? null ) ? $slide[ $key . '_custom_dimension' ] : array();
		$resolved = Image_Size::get_attachment_image_src( $id, $key, $slide );
		$url = $resolved ? $resolved : $url;
		$metadata = wp_get_attachment_metadata( $id );
		if ( is_array( $metadata ) ) {
			$size = $text( $slide[ $key . '_size' ] ?? 'full' );
			$dimensions = isset( $metadata['sizes'][ $size ] ) ? $metadata['sizes'][ $size ] : $metadata;
			$width = max( 1, absint( $dimensions['width'] ?? 2400 ) );
			$height = max( 1, absint( $dimensions['height'] ?? 1600 ) );
		}
	}
	if ( ! $url && $fallback ) { return $fallback; }
	$alt = $text( $slide['image_alt'] ?? '' );
	if ( '' === $alt && $id ) { $alt = $text( get_post_meta( $id, '_wp_attachment_image_alt', true ) ); }
	if ( '' === $alt ) { $alt = $text( $slide['name'] ?? '' ); }
	return array( 'url' => esc_url( $url ), 'alt' => $alt, 'width' => $width, 'height' => $height );
};
$slides = array();
foreach ( is_array( $settings['slides'] ?? null ) ? $settings['slides'] : array() as $slide ) {
	if ( ! is_array( $slide ) ) { continue; }
	$slide['_id'] = sanitize_html_class( $text( $slide['_id'] ?? 'nova-' . count( $slides ) ) );
	$slide['_background'] = $image_data( $slide, 'image' );
	$slide['_card'] = ! empty( $slide['use_card_image'] ) && 'yes' === $slide['use_card_image'] ? $image_data( $slide, 'card_image', $slide['_background'] ) : $slide['_background'];
	$slides[] = $slide;
}
if ( ! $slides ) {
	echo '<div class="nova-slider__empty" role="status">' . esc_html__( 'Add a destination to display Nova Slider.', 'nova-slider' ) . '</div>';
	return;
}
$count = count( $slides );
$current = max( 0, min( $count - 1, (int) $value( 'initial_slide', '2' ) - 1 ) );
$direction = $value( 'direction', 'ltr' );
$direction = in_array( $direction, array( 'ltr', 'rtl' ), true ) ? $direction : ( is_rtl() ? 'rtl' : 'ltr' );
$classes = 'nova-slider' . ( $on( 'zoom' ) ? ' nova-slider--zoom' : '' ) . ( $on( 'card_hover' ) ? ' nova-slider--card-hover' : '' ) . ( $on( 'show_card_overlay' ) ? '' : ' nova-slider--no-card-overlay' );
$classes .= ( $on( 'show_card_dot' ) ? '' : ' nova-slider--no-card-dot' ) . ( $on( 'show_location_divider' ) ? '' : ' nova-slider--no-location-divider' );
$config = array( 'initial' => $current, 'autoplay' => $on( 'autoplay' ), 'delay' => max( 2000, (int) $value( 'autoplay_delay', '7000' ) ), 'duration' => max( 0, min( 3000, (int) $value( 'animation_duration', '850' ) ) ), 'expand' => $on( 'card_expand' ), 'playLabel' => $value( 'play_label', __( 'Play slideshow', 'nova-slider' ) ), 'pauseLabel' => $value( 'pause_label', __( 'Pause autoplay', 'nova-slider' ) ) );
$this->add_render_attribute( 'nova_root', array( 'class' => $classes, 'dir' => $direction, 'tabindex' => '0', 'role' => 'region', 'aria-roledescription' => __( 'carousel', 'nova-slider' ), 'aria-label' => $value( 'slider_label', __( 'Explore destinations', 'nova-slider' ) ), 'data-nova-config' => wp_json_encode( $config ) ), null, true );
$render_icon = function ( $key, $extra_class = '' ) use ( $settings ) {
	if ( empty( $settings[ $key ]['value'] ) ) { return; }
	echo '<span class="nova-slider__icon ' . esc_attr( $extra_class ) . '" aria-hidden="true">';
	Icons_Manager::render_icon( $settings[ $key ], array( 'aria-hidden' => 'true' ) );
	echo '</span>';
};
?>
<section <?php $this->print_render_attribute_string( 'nova_root' ); ?>>
	<div class="nova-slider__background" aria-hidden="true">
		<?php foreach ( $slides as $index => $slide ) : $image = $slide['_background']; ?>
			<?php if ( $on( 'show_image', $slide ) && $image['url'] ) : ?>
				<img class="nova-slider__background-image elementor-repeater-item-<?php echo esc_attr( $slide['_id'] ); ?>" data-index="<?php echo esc_attr( $index ); ?>" src="<?php echo esc_url( $image['url'] ); ?>" alt="" width="<?php echo esc_attr( $image['width'] ); ?>" height="<?php echo esc_attr( $image['height'] ); ?>" loading="<?php echo $index === $current && $on( 'eager_image' ) ? 'eager' : 'lazy'; ?>" fetchpriority="<?php echo $index === $current && $on( 'eager_image' ) ? 'high' : 'auto'; ?>" decoding="async" draggable="false"<?php if ( $index !== $current ) : ?> hidden<?php endif; ?>>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php if ( $on( 'show_overlay' ) ) : ?><div class="nova-slider__overlay" aria-hidden="true"></div><?php endif; ?>
	<div class="nova-slider__header">
		<?php foreach ( array( 'logo' => 'logo', 'header_label' => 'header-label' ) as $key => $class ) : ?>
			<?php if ( $on( 'show_' . $key ) && '' !== $value( $key ) ) : $tag = $safe_tag( $value( $key . '_tag', 'span' ), 'span' ); ?>
				<<?php echo esc_html( $tag ); ?> class="nova-slider__<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $value( $key ) ); ?></<?php echo esc_html( $tag ); ?>>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<div class="nova-slider__main">
		<div class="nova-slider__content" aria-live="polite" aria-atomic="true">
			<?php foreach ( $slides as $index => $slide ) : $item_class = 'elementor-repeater-item-' . $slide['_id']; ?>
				<div class="nova-slider__panel <?php echo esc_attr( $item_class ); ?>" data-index="<?php echo esc_attr( $index ); ?>"<?php if ( $index !== $current ) : ?> hidden<?php endif; ?>>
					<?php foreach ( array( 'region' => array( 'location', 'div' ), 'title' => array( 'title', 'h2' ), 'description' => array( 'description', 'p' ) ) as $key => $element ) : ?>
						<?php if ( $on( 'show_' . $key ) && $on( 'show_' . $key, $slide ) && '' !== $text( $slide[ $key ] ?? '' ) ) : $tag = 'description' === $key ? 'p' : $safe_tag( $value( $key . '_tag', $element[1] ), $element[1] ); ?>
							<<?php echo esc_html( $tag ); ?> class="nova-slider__<?php echo esc_attr( $element[0] ); ?>"><?php echo esc_html( $text( $slide[ $key ] ) ); ?></<?php echo esc_html( $tag ); ?>>
						<?php endif; ?>
					<?php endforeach; ?>
					<?php if ( $on( 'show_button', $slide ) && '' !== $text( $slide['button_text'] ?? '' ) ) :
						$link = isset( $slide['link'] ) && is_array( $slide['link'] ) ? $slide['link'] : array();
						if ( empty( $link['url'] ) || ! is_string( $link['url'] ) ) { $link['url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $text( $slide['name'] ?? '' ) . ' ' . $text( $slide['region'] ?? '' ) ); }
						// Only inert custom attributes can be passed through to the link.
						$custom = array();
						foreach ( explode( ',', $text( $link['custom_attributes'] ?? '' ) ) as $pair ) {
							$parts = array_map( 'trim', explode( '|', $pair, 2 ) );
							if ( 2 === count( $parts ) && preg_match( '/^(?:data-[a-z0-9_-]+|aria-[a-z0-9_-]+|title|download)$/i', $parts[0] ) ) { $custom[] = $parts[0] . '|' . $parts[1]; }
						}
						$link['custom_attributes'] = implode( ',', $custom );
						$link_key = 'nova_link_' . $index;
						$this->add_render_attribute( $link_key, array( 'class' => 'nova-slider__discover nova-slider__discover--' . ( 'after' === $value( 'icon_position' ) ? 'after' : 'before' ) ), null, true );
						$this->add_link_attributes( $link_key, $link );
						if ( ! empty( $link['is_external'] ) ) { $this->add_render_attribute( $link_key, 'rel', 'noopener noreferrer' ); }
					?>
						<a <?php $this->print_render_attribute_string( $link_key ); ?>><?php if ( $on( 'show_discover_icon' ) ) { $render_icon( 'discover_icon', 'nova-slider__discover-icon nova-slider__directional' ); } ?><span class="nova-slider__discover-text"><?php echo esc_html( $text( $slide['button_text'] ) ); ?></span></a>
					<?php endif; ?>
					<?php if ( $on( 'show_coordinates' ) && $on( 'show_coordinates', $slide ) ) : $coordinate = $text( $slide['coordinates'] ?? '' ); $coordinate = '' !== $coordinate ? $coordinate : $text( $slide['region'] ?? '' ); ?>
						<?php if ( '' !== $coordinate ) : ?><div class="nova-slider__coordinates"><?php echo esc_html( $value( 'coordinate_prefix', '⌖  ' ) . $coordinate ); ?></div><?php endif; ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $on( 'show_carousel' ) && $count > 1 ) : ?>
			<div class="nova-slider__carousel"><div class="nova-slider__track">
				<?php for ( $offset = 1; $offset <= $count; $offset++ ) : $index = ( $current + $offset ) % $count; $slide = $slides[ $index ]; $image = $slide['_card']; ?>
					<article class="nova-slider__card elementor-repeater-item-<?php echo esc_attr( $slide['_id'] ); ?>" data-index="<?php echo esc_attr( $index ); ?>"<?php if ( $index === $current ) : ?> hidden<?php endif; ?>>
						<?php if ( $on( 'show_card_image' ) && $image['url'] ) : ?><img class="nova-slider__card-image" src="<?php echo esc_url( $image['url'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" width="<?php echo esc_attr( $image['width'] ); ?>" height="<?php echo esc_attr( $image['height'] ); ?>" loading="lazy" decoding="async" draggable="false"><?php endif; ?>
						<?php if ( $on( 'show_card_region' ) && '' !== $text( $slide['region'] ?? '' ) ) : ?><span class="nova-slider__card-region"><?php echo esc_html( $text( $slide['region'] ) ); ?></span><?php endif; ?>
						<?php if ( $on( 'show_card_name' ) && '' !== $text( $slide['name'] ?? '' ) ) : $tag = $safe_tag( $value( 'card_name_tag', 'span' ), 'span' ); ?><<?php echo esc_html( $tag ); ?> class="nova-slider__card-name"><?php echo esc_html( $text( $slide['name'] ) ); ?></<?php echo esc_html( $tag ); ?>><?php endif; ?>
						<button type="button" class="nova-slider__card-trigger" aria-label="<?php echo esc_attr( trim( $value( 'show_label', __( 'Show', 'nova-slider' ) ) . ' ' . $text( $slide['name'] ?? (string) ( $index + 1 ) ) ) ); ?>"></button>
					</article>
				<?php endfor; ?>
			</div></div>
		<?php endif; ?>
	</div>
	<div class="nova-slider__footer">
		<div class="nova-slider__controls">
			<?php foreach ( array( 'prev', 'next', 'play' ) as $key ) : ?>
				<?php if ( $on( 'show_' . $key ) ) : $label = 'play' === $key ? $config[ $config['autoplay'] ? 'pauseLabel' : 'playLabel' ] : $value( $key . '_label', 'prev' === $key ? __( 'Previous slide', 'nova-slider' ) : __( 'Next slide', 'nova-slider' ) ); ?>
					<button type="button" class="nova-slider__<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php if ( 'play' === $key ) : ?> aria-pressed="<?php echo $config['autoplay'] ? 'true' : 'false'; ?>"<?php endif; ?><?php if ( $count < 2 ) : ?> disabled<?php endif; ?>><?php if ( 'play' === $key ) { $render_icon( 'play_icon', 'nova-slider__play-symbol' ); $render_icon( 'pause_icon', 'nova-slider__pause-symbol' ); } else { $render_icon( $key . '_icon', 'nova-slider__directional' ); } ?></button>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $on( 'show_progress' ) ) : ?><progress class="nova-slider__progress" max="<?php echo esc_attr( $count ); ?>" value="<?php echo esc_attr( $current + 1 ); ?>" aria-label="<?php echo esc_attr( $value( 'progress_label', __( 'Slide progress', 'nova-slider' ) ) ); ?>"></progress><?php endif; ?>
		<?php if ( $on( 'show_counter' ) ) : ?><div class="nova-slider__counter" aria-hidden="true"><span class="nova-slider__current"><?php echo esc_html( str_pad( (string) ( $current + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span><span class="nova-slider__total"><?php echo esc_html( $value( 'counter_separator', '/' ) . ' ' . str_pad( (string) $count, 2, '0', STR_PAD_LEFT ) ); ?></span></div><?php endif; ?>
	</div>
</section>
