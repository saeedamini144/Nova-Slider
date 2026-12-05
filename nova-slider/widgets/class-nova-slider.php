<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager as C;
use Elementor\Group_Control_Background as Background;
use Elementor\Group_Control_Border as Border;
use Elementor\Group_Control_Box_Shadow as Shadow;
use Elementor\Group_Control_Css_Filter as Filters;
use Elementor\Group_Control_Image_Size as Image_Size;
use Elementor\Group_Control_Text_Shadow as Text_Shadow;
use Elementor\Group_Control_Typography as Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

class Nova_Slider_Widget extends \Elementor\Widget_Base {
	public function get_name() { return 'nova-slider'; }
	public function get_title() { return __( 'Nova Slider', 'nova-slider' ); }
	public function get_icon() { return 'eicon-slider-push'; }
	public function get_categories() { return array( 'nova-widgets' ); }
	public function get_keywords() { return array( 'nova', 'slider', 'travel', 'carousel', 'hero' ); }
	public function get_style_depends() { return array( 'nova-slider' ); }
	public function get_script_depends() { return array( 'nova-slider' ); }
	public function has_widget_inner_wrapper(): bool { return false; }
	protected function is_dynamic_content(): bool { return false; }

	private function text( $owner, $id, $label, $default = '', $condition = array(), $type = C::TEXT ) {
		$owner->add_control( $id, array( 'label' => $label, 'type' => $type, 'default' => $default, 'dynamic' => array( 'active' => true ), 'condition' => $condition ) );
	}

	private function toggle( $owner, $id, $label, $default = 'yes', $condition = array() ) {
		$owner->add_control( $id, array( 'label' => $label, 'type' => C::SWITCHER, 'default' => $default, 'return_value' => 'yes', 'condition' => $condition ) );
	}

	private function tag( $owner, $id, $label, $default, $condition = array() ) {
		$owner->add_control( $id, array( 'label' => $label, 'type' => C::SELECT, 'default' => $default, 'options' => array_combine( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' ), array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'Div', 'Span', 'P' ) ), 'condition' => $condition ) );
	}

	private function icon( $id, $label, $value, $condition = array() ) {
		$this->add_control( $id, array( 'label' => $label, 'type' => C::ICONS, 'default' => array( 'value' => $value, 'library' => 'fa-solid' ), 'condition' => $condition ) );
	}

	private function size( $id, $label, $selector, $property, $units = array( 'px', '%', 'em', 'rem' ), $extra = array() ) {
		$range = array( 'px' => array( 'min' => 0, 'max' => 2400 ), '%' => array( 'min' => 0, 'max' => 100 ), 'em' => array( 'min' => 0, 'max' => 100 ), 'rem' => array( 'min' => 0, 'max' => 100 ), 'vh' => array( 'min' => 0, 'max' => 100 ), 'svh' => array( 'min' => 0, 'max' => 100 ), 's' => array( 'min' => 0, 'max' => 5, 'step' => 0.05 ), 'deg' => array( 'min' => -180, 'max' => 180 ) );
		$unit = '{{UNIT}}';
		if ( 1 === count( $units ) ) {
			// Elementor stores "px" when there is no unit switcher, so the real unit is fixed here.
			$unit = $units[0];
			$range = array( 'px' => $range[ $unit ] ?? array( 'min' => 0, 'max' => 1, 'step' => 0.01 ) );
			$units = array( 'px' );
		}
		$this->add_responsive_control( $id, array_merge( array( 'label' => $label, 'type' => C::SLIDER, 'size_units' => $units, 'range' => $range, 'selectors' => array( '{{WRAPPER}} ' . $selector => $property . ': {{SIZE}}' . $unit . ';' ) ), $extra ) );
	}

	private function dimensions( $id, $label, $selector, $property ) {
		$this->add_responsive_control( $id, array( 'label' => $label, 'type' => C::DIMENSIONS, 'size_units' => array( 'px', '%', 'em', 'rem' ), 'selectors' => array( '{{WRAPPER}} ' . $selector => $property . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
	}

	private function color( $id, $label, $selector, $property = 'color' ) {
		$this->add_control( $id, array( 'label' => $label, 'type' => C::COLOR, 'global' => array( 'default' => '' ), 'selectors' => array( '{{WRAPPER}} ' . $selector => $property . ': {{VALUE}};' ) ) );
	}

	private function text_style( $id, $label, $selector ) {
		$this->start_controls_section( $id . '_style', array( 'label' => $label, 'tab' => C::TAB_STYLE ) );
		$this->add_group_control( Typography::get_type(), array( 'name' => $id . '_typography', 'selector' => '{{WRAPPER}} ' . $selector, 'global' => array( 'default' => '' ) ) );
		$this->color( $id . '_color', __( 'Color', 'nova-slider' ), $selector );
		$this->add_group_control( Text_Shadow::get_type(), array( 'name' => $id . '_text_shadow', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->add_responsive_control( $id . '_align', array( 'label' => __( 'Alignment', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'start' => __( 'Start', 'nova-slider' ), 'center' => __( 'Center', 'nova-slider' ), 'end' => __( 'End', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} ' . $selector => 'text-align: {{VALUE}}; justify-content: {{VALUE}};' ) ) );
		$this->dimensions( $id . '_margin', __( 'Margin', 'nova-slider' ), $selector, 'margin' );
		$this->end_controls_section();
	}

	private function box_style( $id, $label, $selector ) {
		$this->start_controls_section( $id . '_style', array( 'label' => $label, 'tab' => C::TAB_STYLE ) );
		$this->dimensions( $id . '_padding', __( 'Padding', 'nova-slider' ), $selector, 'padding' );
		$this->size( $id . '_gap', __( 'Gap', 'nova-slider' ), $selector, 'gap' );
		$this->size( $id . '_radius', __( 'Border Radius', 'nova-slider' ), $selector, 'border-radius' );
		$this->add_group_control( Border::get_type(), array( 'name' => $id . '_border', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->add_group_control( Shadow::get_type(), array( 'name' => $id . '_shadow', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->start_controls_tabs( $id . '_tabs' );
		foreach ( array( 'normal' => __( 'Normal', 'nova-slider' ), 'hover' => __( 'Hover', 'nova-slider' ) ) as $state => $title ) {
			$target = $selector . ( 'hover' === $state ? ':hover' : '' );
			$this->start_controls_tab( $id . '_' . $state, array( 'label' => $title ) );
			$this->add_group_control( Background::get_type(), array( 'name' => $id . '_' . $state . '_background', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} ' . $target ) );
			$this->color( $id . '_' . $state . '_border_color', __( 'Border Color', 'nova-slider' ), $target, 'border-color' );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function button_style( $id, $label, $selector ) {
		$this->start_controls_section( $id . '_style', array( 'label' => $label, 'tab' => C::TAB_STYLE ) );
		$this->add_group_control( Typography::get_type(), array( 'name' => $id . '_typography', 'selector' => '{{WRAPPER}} ' . $selector, 'global' => array( 'default' => '' ) ) );
		$this->dimensions( $id . '_padding', __( 'Padding', 'nova-slider' ), $selector, 'padding' );
		$this->dimensions( $id . '_margin', __( 'Margin', 'nova-slider' ), $selector, 'margin' );
		$this->size( $id . '_radius', __( 'Border Radius', 'nova-slider' ), $selector, 'border-radius' );
		$this->size( $id . '_transition', __( 'Transition Duration', 'nova-slider' ), $selector, 'transition-duration', array( 's' ) );
		$this->size( $id . '_icon_size', __( 'Icon Size', 'nova-slider' ), $selector . ' .nova-slider__icon', 'font-size' );
		$this->size( $id . '_icon_gap', __( 'Icon Spacing', 'nova-slider' ), $selector, 'gap' );
		$this->add_group_control( Border::get_type(), array( 'name' => $id . '_border', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->add_group_control( Shadow::get_type(), array( 'name' => $id . '_shadow', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->start_controls_tabs( $id . '_tabs' );
		foreach ( array( 'normal' => __( 'Normal', 'nova-slider' ), 'hover' => __( 'Hover', 'nova-slider' ) ) as $state => $title ) {
			$target = $selector . ( 'hover' === $state ? ':hover' : '' );
			$this->start_controls_tab( $id . '_' . $state, array( 'label' => $title ) );
			$this->color( $id . '_' . $state . '_color', __( 'Text / Icon Color', 'nova-slider' ), $target );
			$this->color( $id . '_' . $state . '_border_color', __( 'Border Color', 'nova-slider' ), $target, 'border-color' );
			$this->add_group_control( Background::get_type(), array( 'name' => $id . '_' . $state . '_background', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} ' . $target ) );
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	private function image_style( $id, $label, $selector ) {
		$this->start_controls_section( $id . '_style', array( 'label' => $label, 'tab' => C::TAB_STYLE ) );
		foreach ( array( 'width' => __( 'Width', 'nova-slider' ), 'max-width' => __( 'Max Width', 'nova-slider' ), 'height' => __( 'Height', 'nova-slider' ), 'border-radius' => __( 'Border Radius', 'nova-slider' ) ) as $property => $title ) {
			$this->size( $id . '_' . str_replace( '-', '_', $property ), $title, $selector, $property );
		}
		$this->add_responsive_control( $id . '_fit', array( 'label' => __( 'Object Fit', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'cover' => __( 'Cover', 'nova-slider' ), 'contain' => __( 'Contain', 'nova-slider' ), 'fill' => __( 'Fill', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} ' . $selector => 'object-fit: {{VALUE}};' ) ) );
		$this->add_responsive_control( $id . '_position', array( 'label' => __( 'Object Position', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'center' => __( 'Center', 'nova-slider' ), 'top' => __( 'Top', 'nova-slider' ), 'bottom' => __( 'Bottom', 'nova-slider' ), 'left' => __( 'Left', 'nova-slider' ), 'right' => __( 'Right', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} ' . $selector => 'object-position: {{VALUE}};' ) ) );
		$this->add_group_control( Border::get_type(), array( 'name' => $id . '_border', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->add_group_control( Shadow::get_type(), array( 'name' => $id . '_shadow', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->add_group_control( Filters::get_type(), array( 'name' => $id . '_filters', 'selector' => '{{WRAPPER}} ' . $selector ) );
		$this->end_controls_section();
	}

	protected function register_controls() {
		$this->start_controls_section( 'nova_brand', array( 'label' => __( 'Branding', 'nova-slider' ) ) );
		foreach ( array( 'logo' => array( __( 'Brand Name', 'nova-slider' ), __( 'NOVA', 'nova-slider' ) ), 'header_label' => array( __( 'Header Label', 'nova-slider' ), __( 'EXPLORE THE WORLD', 'nova-slider' ) ) ) as $id => $data ) {
			$this->toggle( $this, 'show_' . $id, sprintf( __( 'Show %s', 'nova-slider' ), $data[0] ) );
			$this->text( $this, $id, $data[0], $data[1], array( 'show_' . $id => 'yes' ) );
			$this->tag( $this, $id . '_tag', __( 'HTML Tag', 'nova-slider' ), 'span', array( 'show_' . $id => 'yes' ) );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'nova_slides', array( 'label' => __( 'Destinations', 'nova-slider' ) ) );
		$repeater = new Repeater();
		$this->text( $repeater, 'name', __( 'Card Name', 'nova-slider' ) );
		foreach ( array( 'region' => __( 'Location', 'nova-slider' ), 'title' => __( 'Title', 'nova-slider' ), 'description' => __( 'Description', 'nova-slider' ), 'coordinates' => __( 'Coordinates', 'nova-slider' ) ) as $id => $label ) {
			$this->toggle( $repeater, 'show_' . $id, sprintf( __( 'Show %s', 'nova-slider' ), $label ) );
			$this->text( $repeater, $id, $label, '', array( 'show_' . $id => 'yes' ), in_array( $id, array( 'title', 'description' ), true ) ? C::TEXTAREA : C::TEXT );
		}
		$this->toggle( $repeater, 'show_image', __( 'Show Background Image', 'nova-slider' ) );
		$repeater->add_control( 'image', array( 'label' => __( 'Background Image', 'nova-slider' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ), 'condition' => array( 'show_image' => 'yes' ) ) );
		$repeater->add_group_control( Image_Size::get_type(), array( 'name' => 'image', 'default' => 'full', 'condition' => array( 'show_image' => 'yes' ) ) );
		$this->text( $repeater, 'image_alt', __( 'Image Alt Text (falls back to media alt or card name)', 'nova-slider' ) );
		$this->toggle( $repeater, 'use_card_image', __( 'Use a Separate Card Image', 'nova-slider' ), '' );
		$repeater->add_control( 'card_image', array( 'label' => __( 'Card Image', 'nova-slider' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ), 'condition' => array( 'use_card_image' => 'yes' ) ) );
		$repeater->add_group_control( Image_Size::get_type(), array( 'name' => 'card_image', 'default' => 'large', 'condition' => array( 'use_card_image' => 'yes' ) ) );
		$this->toggle( $repeater, 'show_button', __( 'Show Discover Button', 'nova-slider' ) );
		$this->text( $repeater, 'button_text', __( 'Button Text', 'nova-slider' ), __( 'DISCOVER LOCATION', 'nova-slider' ), array( 'show_button' => 'yes' ) );
		$repeater->add_control( 'link', array( 'label' => __( 'Button Link', 'nova-slider' ), 'type' => C::URL, 'options' => array( 'url', 'is_external', 'nofollow', 'custom_attributes' ), 'dynamic' => array( 'active' => true ), 'condition' => array( 'show_button' => 'yes' ), 'description' => __( 'An empty URL uses Google Maps for this destination.', 'nova-slider' ) ) );
		$repeater->add_control( 'card_accent', array( 'label' => __( 'Destination Accent Color', 'nova-slider' ), 'type' => C::COLOR, 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--nova-accent: {{VALUE}};' ) ) );
		$repeater->add_group_control( Background::get_type(), array( 'name' => 'card_background', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .nova-slider__card{{CURRENT_ITEM}}' ) );
		$repeater->add_group_control( Border::get_type(), array( 'name' => 'card_border', 'selector' => '{{WRAPPER}} .nova-slider__card{{CURRENT_ITEM}}' ) );
		$repeater->add_group_control( Shadow::get_type(), array( 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .nova-slider__card{{CURRENT_ITEM}}' ) );
		$repeater->add_responsive_control( 'card_radius', array( 'label' => __( 'Card Radius', 'nova-slider' ), 'type' => C::SLIDER, 'selectors' => array( '{{WRAPPER}} .nova-slider__card{{CURRENT_ITEM}}' => 'border-radius: {{SIZE}}{{UNIT}};' ) ) );
		$this->add_control( 'slides', array( 'label' => __( 'Destinations', 'nova-slider' ), 'type' => C::REPEATER, 'fields' => $repeater->get_controls(), 'default' => require __DIR__ . '/../data/defaults.php', 'title_field' => '{{{ name }}}' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'nova_visibility', array( 'label' => __( 'Content and Card Elements', 'nova-slider' ) ) );
		foreach ( array( 'region' => __( 'Location', 'nova-slider' ), 'title' => __( 'Title', 'nova-slider' ), 'description' => __( 'Description', 'nova-slider' ), 'coordinates' => __( 'Coordinates', 'nova-slider' ), 'carousel' => __( 'Carousel', 'nova-slider' ), 'card_image' => __( 'Card Images', 'nova-slider' ), 'card_region' => __( 'Card Locations', 'nova-slider' ), 'card_name' => __( 'Card Names', 'nova-slider' ) ) as $id => $label ) {
			$this->toggle( $this, 'show_' . $id, sprintf( __( 'Show %s', 'nova-slider' ), $label ) );
		}
		$this->tag( $this, 'title_tag', __( 'Title HTML Tag', 'nova-slider' ), 'h2', array( 'show_title' => 'yes' ) );
		$this->tag( $this, 'region_tag', __( 'Location HTML Tag', 'nova-slider' ), 'div', array( 'show_region' => 'yes' ) );
		$this->tag( $this, 'card_name_tag', __( 'Card Name HTML Tag', 'nova-slider' ), 'span', array( 'show_card_name' => 'yes' ) );
		$this->toggle( $this, 'show_card_dot', __( 'Show Card Location Dot', 'nova-slider' ), 'yes', array( 'show_card_region' => 'yes' ) );
		$this->toggle( $this, 'show_location_divider', __( 'Show Location Divider', 'nova-slider' ), 'yes', array( 'show_region' => 'yes' ) );
		$this->text( $this, 'coordinate_prefix', __( 'Coordinate Prefix', 'nova-slider' ), '⌖  ', array( 'show_coordinates' => 'yes' ) );
		$this->toggle( $this, 'show_discover_icon', __( 'Show Discover Icon', 'nova-slider' ) );
		$this->icon( 'discover_icon', __( 'Discover Icon', 'nova-slider' ), 'fas fa-arrow-right', array( 'show_discover_icon' => 'yes' ) );
		$this->add_control( 'icon_position', array( 'label' => __( 'Icon Position', 'nova-slider' ), 'type' => C::SELECT, 'default' => 'before', 'options' => array( 'before' => __( 'Before', 'nova-slider' ), 'after' => __( 'After', 'nova-slider' ) ), 'condition' => array( 'show_discover_icon' => 'yes' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'nova_navigation', array( 'label' => __( 'Navigation and Accessibility', 'nova-slider' ) ) );
		foreach ( array( 'prev' => __( 'Previous Button', 'nova-slider' ), 'next' => __( 'Next Button', 'nova-slider' ), 'play' => __( 'Play / Pause Button', 'nova-slider' ), 'progress' => __( 'Progress Bar', 'nova-slider' ), 'counter' => __( 'Counter', 'nova-slider' ) ) as $id => $label ) {
			$this->toggle( $this, 'show_' . $id, sprintf( __( 'Show %s', 'nova-slider' ), $label ) );
		}
		$this->icon( 'prev_icon', __( 'Previous Icon', 'nova-slider' ), 'fas fa-arrow-left', array( 'show_prev' => 'yes' ) );
		$this->icon( 'next_icon', __( 'Next Icon', 'nova-slider' ), 'fas fa-arrow-right', array( 'show_next' => 'yes' ) );
		$this->icon( 'play_icon', __( 'Play Icon', 'nova-slider' ), 'fas fa-play', array( 'show_play' => 'yes' ) );
		$this->icon( 'pause_icon', __( 'Pause Icon', 'nova-slider' ), 'fas fa-pause', array( 'show_play' => 'yes' ) );
		foreach ( array( 'slider_label' => array( __( 'Slider Label', 'nova-slider' ), __( 'Explore destinations', 'nova-slider' ) ), 'prev_label' => array( __( 'Previous Label', 'nova-slider' ), __( 'Previous slide', 'nova-slider' ) ), 'next_label' => array( __( 'Next Label', 'nova-slider' ), __( 'Next slide', 'nova-slider' ) ), 'play_label' => array( __( 'Play Label', 'nova-slider' ), __( 'Play slideshow', 'nova-slider' ) ), 'pause_label' => array( __( 'Pause Label', 'nova-slider' ), __( 'Pause autoplay', 'nova-slider' ) ), 'progress_label' => array( __( 'Progress Label', 'nova-slider' ), __( 'Slide progress', 'nova-slider' ) ), 'show_label' => array( __( 'Card Label Prefix', 'nova-slider' ), __( 'Show', 'nova-slider' ) ), 'counter_separator' => array( __( 'Counter Separator', 'nova-slider' ), '/' ) ) as $id => $data ) {
			$this->text( $this, $id, $data[0], $data[1] );
		}
		$this->end_controls_section();

		$this->start_controls_section( 'nova_behavior', array( 'label' => __( 'Slider Behavior', 'nova-slider' ) ) );
		$this->add_control( 'direction', array( 'label' => __( 'Direction', 'nova-slider' ), 'type' => C::SELECT, 'default' => 'ltr', 'options' => array( 'ltr' => 'LTR', 'rtl' => 'RTL', 'auto' => __( 'Site Direction', 'nova-slider' ) ) ) );
		$this->add_control( 'initial_slide', array( 'label' => __( 'Initial Slide (starts at 1)', 'nova-slider' ), 'type' => C::NUMBER, 'min' => 1, 'default' => 2 ) );
		$this->toggle( $this, 'autoplay', __( 'Autoplay', 'nova-slider' ) );
		$this->add_control( 'autoplay_delay', array( 'label' => __( 'Autoplay Delay (ms)', 'nova-slider' ), 'type' => C::NUMBER, 'min' => 2000, 'step' => 100, 'default' => 7000, 'condition' => array( 'autoplay' => 'yes' ) ) );
		$this->add_control( 'animation_duration', array( 'label' => __( 'Animation Duration (ms)', 'nova-slider' ), 'type' => C::NUMBER, 'min' => 0, 'max' => 3000, 'default' => 850 ) );
		$this->toggle( $this, 'zoom', __( 'Background Zoom', 'nova-slider' ) );
		$this->toggle( $this, 'card_expand', __( 'Expand Selected Card', 'nova-slider' ) );
		$this->toggle( $this, 'card_hover', __( 'Card Hover Effect', 'nova-slider' ) );
		$this->toggle( $this, 'eager_image', __( 'Prioritize First Hero Image (LCP)', 'nova-slider' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'nova_layout_style', array( 'label' => __( 'Layout / Box', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->size( 'nova_width', __( 'Content Width', 'nova-slider' ), '.nova-slider', '--nova-width' );
		$this->size( 'nova_height', __( 'Height', 'nova-slider' ), '.nova-slider', 'height', array( 'px', 'vh', 'svh' ) );
		$this->size( 'nova_min_height', __( 'Min Height', 'nova-slider' ), '.nova-slider', 'min-height', array( 'px', 'vh', 'svh' ) );
		$this->size( 'nova_content_width', __( 'Text Column Width', 'nova-slider' ), '.nova-slider', '--nova-text-column', array( '%' ) );
		$this->size( 'nova_column_gap', __( 'Column Gap', 'nova-slider' ), '.nova-slider__main', 'gap' );
		$this->size( 'nova_inset', __( 'Horizontal Inset', 'nova-slider' ), '.nova-slider', '--nova-inset' );
		$this->add_responsive_control( 'nova_layout', array( 'label' => __( 'Columns', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'row' => __( 'Two Columns', 'nova-slider' ), 'column' => __( 'Stacked', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} .nova-slider__main' => 'flex-direction: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'nova_vertical', array( 'label' => __( 'Vertical Alignment', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'flex-start' => __( 'Start', 'nova-slider' ), 'center' => __( 'Center', 'nova-slider' ), 'flex-end' => __( 'End', 'nova-slider' ), 'stretch' => __( 'Stretch', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} .nova-slider__main' => 'align-items: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'nova_horizontal', array( 'label' => __( 'Horizontal Alignment', 'nova-slider' ), 'type' => C::SELECT, 'options' => array( 'flex-start' => __( 'Start', 'nova-slider' ), 'center' => __( 'Center', 'nova-slider' ), 'flex-end' => __( 'End', 'nova-slider' ), 'space-between' => __( 'Space Between', 'nova-slider' ) ), 'selectors' => array( '{{WRAPPER}} .nova-slider__main' => 'justify-content: {{VALUE}};' ) ) );
		$this->dimensions( 'nova_padding', __( 'Padding', 'nova-slider' ), '.nova-slider', 'padding' );
		$this->size( 'nova_outer_radius', __( 'Border Radius', 'nova-slider' ), '.nova-slider', 'border-radius' );
		$this->add_group_control( Border::get_type(), array( 'name' => 'nova_outer_border', 'selector' => '{{WRAPPER}} .nova-slider' ) );
		$this->add_group_control( Shadow::get_type(), array( 'name' => 'nova_outer_shadow', 'selector' => '{{WRAPPER}} .nova-slider' ) );
		$this->color( 'nova_accent', __( 'Accent', 'nova-slider' ), '.nova-slider', '--nova-accent' );
		$this->color( 'nova_canvas_color', __( 'Canvas Color', 'nova-slider' ), '.nova-slider', 'background-color' );
		$this->end_controls_section();

		$this->box_style( 'nova_header', __( 'Header Box', 'nova-slider' ), '.nova-slider__header' );
		$this->box_style( 'nova_content', __( 'Content Box', 'nova-slider' ), '.nova-slider__panel' );
		$this->box_style( 'nova_footer', __( 'Footer Box', 'nova-slider' ), '.nova-slider__footer' );
		foreach ( array( 'logo' => __( 'Brand Name', 'nova-slider' ), 'header-label' => __( 'Header Label', 'nova-slider' ), 'location' => __( 'Location', 'nova-slider' ), 'title' => __( 'Title', 'nova-slider' ), 'description' => __( 'Description', 'nova-slider' ), 'coordinates' => __( 'Coordinates', 'nova-slider' ), 'card-region' => __( 'Card Location', 'nova-slider' ), 'card-name' => __( 'Card Name', 'nova-slider' ), 'current' => __( 'Current Counter', 'nova-slider' ), 'total' => __( 'Total Counter', 'nova-slider' ) ) as $id => $label ) {
			$this->text_style( 'nova_' . str_replace( '-', '_', $id ), $label, '.nova-slider__' . $id );
		}
		$this->button_style( 'nova_discover', __( 'Discover Button', 'nova-slider' ), '.nova-slider__discover' );
		$this->button_style( 'nova_prev', __( 'Previous Button', 'nova-slider' ), '.nova-slider__prev' );
		$this->button_style( 'nova_next', __( 'Next Button', 'nova-slider' ), '.nova-slider__next' );
		$this->button_style( 'nova_play', __( 'Play / Pause Button', 'nova-slider' ), '.nova-slider__play' );
		$this->box_style( 'nova_discover_icon_box', __( 'Discover Icon', 'nova-slider' ), '.nova-slider__discover-icon' );
		$this->start_controls_section( 'nova_icon_details', array( 'label' => __( 'Icon Details', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->size( 'nova_discover_circle', __( 'Discover Circle Size', 'nova-slider' ), '.nova-slider__discover-icon', '--nova-icon-box' );
		$this->size( 'nova_icon_rotation', __( 'Icon Rotation', 'nova-slider' ), '.nova-slider__discover-icon', '--nova-icon-rotation', array( 'deg' ) );
		$this->color( 'nova_icon_color', __( 'Icon Color', 'nova-slider' ), '.nova-slider__discover-icon' );
		$this->color( 'nova_icon_hover_color', __( 'Hover Icon Color', 'nova-slider' ), '.nova-slider__discover:hover .nova-slider__discover-icon' );
		$this->color( 'nova_icon_hover_bg', __( 'Hover Icon Background', 'nova-slider' ), '.nova-slider__discover:hover .nova-slider__discover-icon', 'background-color' );
		$this->size( 'nova_nav_size', __( 'Navigation Button Size', 'nova-slider' ), '.nova-slider__controls', '--nova-nav-size' );
		$this->size( 'nova_play_size', __( 'Play Button Size', 'nova-slider' ), '.nova-slider__play', '--nova-play-size' );
		$this->size( 'nova_nav_gap', __( 'Navigation Gap', 'nova-slider' ), '.nova-slider__controls', 'gap' );
		$this->end_controls_section();

		$this->box_style( 'nova_cards', __( 'Cards', 'nova-slider' ), '.nova-slider__card' );
		$this->start_controls_section( 'nova_carousel_style', array( 'label' => __( 'Carousel Layout', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->add_responsive_control( 'nova_card_count', array( 'label' => __( 'Visible Cards', 'nova-slider' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 12, 'selectors' => array( '{{WRAPPER}} .nova-slider' => '--nova-card-count: {{VALUE}};' ) ) );
		$this->size( 'nova_card_gap', __( 'Card Gap', 'nova-slider' ), '.nova-slider', '--nova-card-gap' );
		$this->size( 'nova_card_height', __( 'Card Height', 'nova-slider' ), '.nova-slider__card', 'height', array( 'px', 'vh' ) );
		$this->size( 'nova_card_hover_scale', __( 'Hover Image Scale', 'nova-slider' ), '.nova-slider', '--nova-card-hover-scale', array( '' ), array( 'range' => array( 'px' => array( 'min' => 1, 'max' => 1.5, 'step' => 0.01 ) ) ) );
		$this->dimensions( 'nova_carousel_padding', __( 'Carousel Padding', 'nova-slider' ), '.nova-slider__carousel', 'padding' );
		$this->color( 'nova_card_dot', __( 'Location Dot Color', 'nova-slider' ), '.nova-slider__card-region::before', 'background-color' );
		$this->end_controls_section();
		$this->image_style( 'nova_background_image', __( 'Background Images', 'nova-slider' ), '.nova-slider__background-image' );
		$this->image_style( 'nova_card_image', __( 'Card Images', 'nova-slider' ), '.nova-slider__card-image' );
		$this->start_controls_section( 'nova_overlay_style', array( 'label' => __( 'Background / Card Overlays', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->toggle( $this, 'show_overlay', __( 'Show Background Overlay', 'nova-slider' ) );
		$this->toggle( $this, 'show_card_overlay', __( 'Show Card Overlay', 'nova-slider' ) );
		$this->add_group_control( Background::get_type(), array( 'name' => 'nova_overlay_background', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .nova-slider__overlay', 'condition' => array( 'show_overlay' => 'yes' ) ) );
		$this->size( 'nova_overlay_opacity', __( 'Overlay Opacity', 'nova-slider' ), '.nova-slider__overlay', 'opacity', array( '' ), array( 'range' => array( 'px' => array( 'min' => 0, 'max' => 1, 'step' => 0.01 ) ), 'condition' => array( 'show_overlay' => 'yes' ) ) );
		$this->add_group_control( Background::get_type(), array( 'name' => 'nova_card_overlay_background', 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} .nova-slider__card::after', 'condition' => array( 'show_card_overlay' => 'yes' ) ) );
		$this->color( 'nova_location_rule', __( 'Location Divider', 'nova-slider' ), '.nova-slider__location', 'border-color' );
		$this->end_controls_section();
		$this->start_controls_section( 'nova_progress_style', array( 'label' => __( 'Progress Bar', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->color( 'nova_progress_track', __( 'Track Color', 'nova-slider' ), '.nova-slider', '--nova-progress-track' );
		$this->color( 'nova_progress_fill', __( 'Fill Color', 'nova-slider' ), '.nova-slider', '--nova-progress-fill' );
		$this->size( 'nova_progress_height', __( 'Height', 'nova-slider' ), '.nova-slider__progress', 'height' );
		$this->size( 'nova_progress_radius', __( 'Border Radius', 'nova-slider' ), '.nova-slider__progress', 'border-radius' );
		$this->dimensions( 'nova_progress_margin', __( 'Margin', 'nova-slider' ), '.nova-slider__progress', 'margin' );
		$this->end_controls_section();
		$this->start_controls_section( 'nova_decoration_style', array( 'label' => __( 'Location Divider and Dot', 'nova-slider' ), 'tab' => C::TAB_STYLE ) );
		$this->size( 'nova_divider_width', __( 'Divider Width', 'nova-slider' ), '.nova-slider__location', 'border-inline-start-width' );
		$this->size( 'nova_divider_gap', __( 'Divider Spacing', 'nova-slider' ), '.nova-slider__location', 'padding-inline-start' );
		$this->size( 'nova_dot_size', __( 'Dot Size', 'nova-slider' ), '.nova-slider__card-region::before', '--nova-dot-size' );
		$this->size( 'nova_dot_gap', __( 'Dot Spacing', 'nova-slider' ), '.nova-slider__card-region::before', 'margin-inline-end' );
		$this->size( 'nova_dot_radius', __( 'Dot Radius', 'nova-slider' ), '.nova-slider__card-region::before', 'border-radius' );
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$settings = is_array( $settings ) ? $settings : array();
		require __DIR__ . '/../templates/render.php';
	}

	protected function content_template() {
		require __DIR__ . '/../templates/editor.php';
	}
}
