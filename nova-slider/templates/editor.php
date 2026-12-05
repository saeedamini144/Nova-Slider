<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<#
var scalar = function (v, fallback) { return typeof v === 'string' || typeof v === 'number' || typeof v === 'boolean' ? String(v) : (fallback || ''); };
var val = function (key, fallback) { return scalar(settings[key] === undefined ? fallback : settings[key], fallback); };
var on = function (key, source) { source = source || settings; return source[key] === undefined || source[key] === 'yes'; };
var safeTag = function (candidate, fallback) { return ['h1','h2','h3','h4','h5','h6','div','span','p'].indexOf(candidate) !== -1 ? candidate : fallback; };
var safeUrl = function (url) {
	url = scalar(url).trim();
	if (window.elementor && elementor.helpers.sanitizeUrl) { return elementor.helpers.sanitizeUrl(url).replace(/%25([0-9a-f]{2})/gi, '%$1'); } // sanitizeUrl encodes existing escapes again.
	return /^(?:https?:|mailto:|tel:|\/|#|\?|\.\/|\.\.\/)/i.test(url) || (url && !/^[a-z][a-z0-9+.-]*:/i.test(url)) ? url : '';
};
var imageData = function (slide, key, fallback) {
	var media = slide[key] && typeof slide[key] === 'object' ? slide[key] : {};
	var id = parseInt(media.id, 10) || 0, url = scalar(media.url), width = 2400, height = 1600, alt = scalar(slide.image_alt);
	if (id) {
		var resolved = elementor.imagesManager.getImageUrl({id:id, url:url, size:slide[key + '_size'] || 'full', dimension:slide[key + '_custom_dimension'], model:view.getEditModel()});
		url = resolved || url;
		var attachment = window.wp && wp.media ? wp.media.attachment(id).attributes : {};
		var dimensions = attachment.sizes && attachment.sizes[slide[key + '_size']] ? attachment.sizes[slide[key + '_size']] : attachment;
		width = parseInt(dimensions.width, 10) || 2400;
		height = parseInt(dimensions.height, 10) || 1600;
		alt = alt || scalar(attachment.alt);
	}
	if (!url && fallback) { return fallback; }
	return {url:safeUrl(url), alt:alt || scalar(slide.name), width:width, height:height};
};
var slides = (Array.isArray(settings.slides) ? settings.slides : []).filter(function(s) { return s && typeof s === 'object' && !Array.isArray(s); }).map(function(s, index) {
	var slide = Object.assign({}, s);
	slide._id = scalar(slide._id, 'nova-' + index).replace(/[^a-zA-Z0-9_-]/g, '');
	slide._background = imageData(slide, 'image');
	slide._card = slide.use_card_image === 'yes' ? imageData(slide, 'card_image', slide._background) : slide._background;
	return slide;
});
if (!slides.length) { #>
<div class="nova-slider__empty" role="status"><?php echo esc_html__( 'Add a destination to display Nova Slider.', 'nova-slider' ); ?></div>
<# } else {
var count = slides.length, current = Math.max(0, Math.min(count - 1, (parseInt(val('initial_slide', '2'), 10) || 0) - 1));
var direction = val('direction','ltr');
direction = ['ltr','rtl'].indexOf(direction) !== -1 ? direction : (elementor.config.is_rtl ? 'rtl' : 'ltr');
var classes = 'nova-slider' + (on('zoom') ? ' nova-slider--zoom' : '') + (on('card_hover') ? ' nova-slider--card-hover' : '') + (on('show_card_overlay') ? '' : ' nova-slider--no-card-overlay');
classes += (on('show_card_dot') ? '' : ' nova-slider--no-card-dot') + (on('show_location_divider') ? '' : ' nova-slider--no-location-divider');
var config = {initial:current, autoplay:on('autoplay'), delay:Math.max(2000, parseInt(val('autoplay_delay', '7000'), 10) || 0), duration:Math.max(0, Math.min(3000, parseInt(val('animation_duration', '850'), 10) || 0)), expand:on('card_expand'), playLabel:val('play_label', <?php echo wp_json_encode( __( 'Play slideshow', 'nova-slider' ) ); ?>), pauseLabel:val('pause_label', <?php echo wp_json_encode( __( 'Pause autoplay', 'nova-slider' ) ); ?>)};
var iconHTML = function (key, extra) {
	if (!settings[key] || !settings[key].value) { return ''; }
	var icon = elementor.helpers.renderIcon(view, settings[key], {'aria-hidden':'true'}, 'i', 'object');
	return '<span class="nova-slider__icon ' + _.escape(extra || '') + '" aria-hidden="true">' + (icon ? icon.value : '') + '</span>';
};
var linkAttrs = function (slide) {
	var link = slide.link && typeof slide.link === 'object' ? slide.link : {};
	var url = scalar(link.url) || 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(scalar(slide.name) + ' ' + scalar(slide.region)).replace(/[!'()*]/g, function(c) { return '%' + c.charCodeAt(0).toString(16).toUpperCase(); });
	var attrs = 'href="' + _.escape(safeUrl(url)) + '"';
	if (link.is_external) { attrs += ' target="_blank"'; }
	var rel = (link.is_external ? 'noopener noreferrer' : '') + (link.nofollow ? ' nofollow' : '');
	if (rel.trim()) { attrs += ' rel="' + _.escape(rel.trim()) + '"'; }
	scalar(link.custom_attributes).split(',').forEach(function(pair) {
		var separator = pair.indexOf('|');
		if (separator < 0) { return; }
		var key = pair.slice(0, separator).trim(), value = pair.slice(separator + 1).trim();
		if (/^(?:data-[a-z0-9_-]+|aria-[a-z0-9_-]+|title|download)$/i.test(key)) { attrs += ' ' + key + '="' + _.escape(value) + '"'; }
	});
	return attrs;
};
#>
<section class="{{ classes }}" dir="{{ direction }}" tabindex="0" role="region" aria-roledescription="<?php echo esc_attr__( 'carousel', 'nova-slider' ); ?>" aria-label="{{ val('slider_label', <?php echo wp_json_encode( __( 'Explore destinations', 'nova-slider' ) ); ?>) }}" data-nova-config="{{ JSON.stringify(config) }}">
	<div class="nova-slider__background" aria-hidden="true">
		<# slides.forEach(function(slide, index) { var image = slide._background; if (on('show_image', slide) && image.url) { #>
			<img class="nova-slider__background-image elementor-repeater-item-{{ slide._id }}" data-index="{{ index }}" src="{{ image.url }}" alt="" width="{{ image.width }}" height="{{ image.height }}" loading="{{ index === current && on('eager_image') ? 'eager' : 'lazy' }}" fetchpriority="{{ index === current && on('eager_image') ? 'high' : 'auto' }}" decoding="async" draggable="false" <# if (index !== current) { #>hidden<# } #>>
		<# } }); #>
	</div>
	<# if (on('show_overlay')) { #><div class="nova-slider__overlay" aria-hidden="true"></div><# } #>
	<div class="nova-slider__header">
		<# Object.entries({logo:'logo', header_label:'header-label'}).forEach(function(entry) { var key = entry[0], cssClass = entry[1]; if (on('show_' + key) && val(key) !== '') { var tag = safeTag(val(key + '_tag', 'span'), 'span'); #>
			<{{{ tag }}} class="nova-slider__{{ cssClass }}">{{ val(key) }}</{{{ tag }}}>
		<# } }); #>
	</div>
	<div class="nova-slider__main">
		<div class="nova-slider__content" aria-live="polite" aria-atomic="true">
			<# slides.forEach(function(slide, index) { #>
				<div class="nova-slider__panel elementor-repeater-item-{{ slide._id }}" data-index="{{ index }}" <# if (index !== current) { #>hidden<# } #>>
					<# Object.entries({region:['location','div'], title:['title','h2'], description:['description','p']}).forEach(function(entry) { var key = entry[0], element = entry[1]; if (on('show_' + key) && on('show_' + key, slide) && scalar(slide[key]) !== '') { var tag = key === 'description' ? 'p' : safeTag(val(key + '_tag', element[1]), element[1]); #>
						<{{{ tag }}} class="nova-slider__{{ element[0] }}">{{ scalar(slide[key]) }}</{{{ tag }}}>
					<# } }); #>
					<# if (on('show_button', slide) && scalar(slide.button_text) !== '') { #>
						<a class="nova-slider__discover nova-slider__discover--{{ val('icon_position') === 'after' ? 'after' : 'before' }}" {{{ linkAttrs(slide) }}}>{{{ on('show_discover_icon') ? iconHTML('discover_icon', 'nova-slider__discover-icon nova-slider__directional') : '' }}}<span class="nova-slider__discover-text">{{ scalar(slide.button_text) }}</span></a>
					<# } #>
					<# if (on('show_coordinates') && on('show_coordinates', slide)) { var coordinate = scalar(slide.coordinates) || scalar(slide.region); if (coordinate !== '') { #>
						<div class="nova-slider__coordinates">{{ val('coordinate_prefix', '⌖  ') + coordinate }}</div>
					<# } } #>
				</div>
			<# }); #>
		</div>
		<# if (on('show_carousel') && count > 1) { #>
			<div class="nova-slider__carousel"><div class="nova-slider__track">
				<# for (var offset = 1; offset <= count; offset++) { var index = (current + offset) % count, slide = slides[index], image = slide._card; #>
					<article class="nova-slider__card elementor-repeater-item-{{ slide._id }}" data-index="{{ index }}" <# if (index === current) { #>hidden<# } #>>
						<# if (on('show_card_image') && image.url) { #><img class="nova-slider__card-image" src="{{ image.url }}" alt="{{ image.alt }}" width="{{ image.width }}" height="{{ image.height }}" loading="lazy" decoding="async" draggable="false"><# } #>
						<# if (on('show_card_region') && scalar(slide.region) !== '') { #><span class="nova-slider__card-region">{{ scalar(slide.region) }}</span><# } #>
						<# if (on('show_card_name') && scalar(slide.name) !== '') { var tag = safeTag(val('card_name_tag', 'span'), 'span'); #><{{{ tag }}} class="nova-slider__card-name">{{ scalar(slide.name) }}</{{{ tag }}}><# } #>
						<button type="button" class="nova-slider__card-trigger" aria-label="{{ (val('show_label', <?php echo wp_json_encode( __( 'Show', 'nova-slider' ) ); ?>) + ' ' + scalar(slide.name === undefined ? String(index + 1) : slide.name)).trim() }}"></button>
					</article>
				<# } #>
			</div></div>
		<# } #>
	</div>
	<div class="nova-slider__footer">
		<div class="nova-slider__controls">
			<# ['prev','next','play'].forEach(function(key) { if (on('show_' + key)) { var label = key === 'play' ? config[config.autoplay ? 'pauseLabel' : 'playLabel'] : val(key + '_label', key === 'prev' ? <?php echo wp_json_encode( __( 'Previous slide', 'nova-slider' ) ); ?> : <?php echo wp_json_encode( __( 'Next slide', 'nova-slider' ) ); ?>); #>
				<button type="button" class="nova-slider__{{ key }}" aria-label="{{ label }}" <# if (key === 'play') { #>aria-pressed="{{ config.autoplay ? 'true' : 'false' }}"<# } #> <# if (count < 2) { #>disabled<# } #>>{{{ key === 'play' ? iconHTML('play_icon', 'nova-slider__play-symbol') + iconHTML('pause_icon', 'nova-slider__pause-symbol') : iconHTML(key + '_icon', 'nova-slider__directional') }}}</button>
			<# } }); #>
		</div>
		<# if (on('show_progress')) { #><progress class="nova-slider__progress" max="{{ count }}" value="{{ current + 1 }}" aria-label="{{ val('progress_label', <?php echo wp_json_encode( __( 'Slide progress', 'nova-slider' ) ); ?>) }}"></progress><# } #>
		<# if (on('show_counter')) { #><div class="nova-slider__counter" aria-hidden="true"><span class="nova-slider__current">{{ String(current + 1).padStart(2,'0') }}</span><span class="nova-slider__total">{{ val('counter_separator', '/') + ' ' + String(count).padStart(2,'0') }}</span></div><# } #>
	</div>
</section>
<# } #>
