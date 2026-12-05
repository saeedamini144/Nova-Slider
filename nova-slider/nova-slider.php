<?php
/**
 * Plugin Name: Nova Slider for Elementor
 * Description: An editable cinematic destination slider with accessible navigation.
 * Version: 1.1.0
 * Author: Saeed Amini
 * Author URI: https://github.com/saeedamini144
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: elementor, woocommerce
 * Text Domain: nova-slider
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nova_Slider_Plugin {
	const VERSION = '1.1.0';
	const MIN_ELEMENTOR = '3.20.0';
	private static $notice = '';

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'translations' ) );
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			self::$notice = 'php';
		} elseif ( version_compare( get_bloginfo( 'version' ), '6.0', '<' ) ) {
			self::$notice = 'wordpress';
		} elseif ( ! self::has_woocommerce() ) {
			self::$notice = 'woocommerce';
		} elseif ( ! did_action( 'elementor/loaded' ) ) {
			self::$notice = 'missing';
		} elseif ( ! defined( 'ELEMENTOR_VERSION' ) || version_compare( ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '<' ) ) {
			self::$notice = 'elementor';
		}
		if ( self::$notice ) {
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
			return;
		}
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'assets' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			$messages = array(
				'php' => __( 'Nova Slider requires PHP 7.4 or later.', 'nova-slider' ),
				'wordpress' => __( 'Nova Slider requires WordPress 6.0 or later.', 'nova-slider' ),
				'woocommerce' => __( 'Nova Slider requires WooCommerce to be installed and active.', 'nova-slider' ),
				'missing' => __( 'Nova Slider requires Elementor to be installed and active.', 'nova-slider' ),
				'elementor' => __( 'Nova Slider requires Elementor 3.20 or later.', 'nova-slider' ),
			);
			echo '<div class="notice notice-warning"><p>' . esc_html( $messages[ self::$notice ] ?? '' ) . '</p></div>';
		}
	}

	public static function has_woocommerce() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Stops activation when WooCommerce is missing. WordPress 6.5+ already enforces the
	 * Requires Plugins header; this covers older versions and WP-CLI.
	 */
	public static function activate() {
		if ( self::has_woocommerce() ) {
			return;
		}
		self::translations();
		wp_die(
			esc_html__( 'Nova Slider cannot be activated because WooCommerce is not installed and active. Install and activate WooCommerce first, then activate Nova Slider.', 'nova-slider' ),
			esc_html__( 'Plugin activation failed', 'nova-slider' ),
			array( 'back_link' => true )
		);
	}

	/**
	 * The plugin ships in English (source strings) and Persian only: Persian sites get the
	 * fa_IR translation, every other WordPress language stays in English.
	 */
	public static function is_persian( $locale = null ) {
		$locale = is_string( $locale ) && '' !== $locale ? $locale : determine_locale();
		return 'fa' === $locale || 0 === strpos( $locale, 'fa_' );
	}

	public static function translations() {
		if ( ! self::is_persian() || is_textdomain_loaded( 'nova-slider' ) ) {
			return;
		}
		load_plugin_textdomain( 'nova-slider', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		if ( ! is_textdomain_loaded( 'nova-slider' ) ) {
			// Persian variants without their own file (for example fa_AF) use the fa_IR translation.
			load_textdomain( 'nova-slider', __DIR__ . '/languages/nova-slider-fa_IR.mo' );
		}
	}

	/**
	 * Blocks every non-Persian translation file for this text domain, including ones
	 * WordPress would load just in time from wp-content/languages/plugins.
	 */
	public static function keep_english( $override, $domain, $mofile = '', $locale = null ) {
		return 'nova-slider' === $domain && ! self::is_persian( $locale ) ? true : $override;
	}

	public static function category( $manager ) {
		$manager->add_category( 'nova-widgets', array( 'title' => __( 'Nova Widgets', 'nova-slider' ), 'icon' => 'eicon-slider-push' ) );
	}

	public static function assets() {
		wp_register_style( 'nova-slider', plugins_url( 'assets/css/nova-slider.css', __FILE__ ), array(), self::VERSION );
		wp_register_script( 'nova-slider', plugins_url( 'assets/js/nova-slider.js', __FILE__ ), array( 'elementor-frontend' ), self::VERSION, true );
		// WordPress versions before 6.3 safely ignore the strategy data.
		wp_script_add_data( 'nova-slider', 'strategy', 'defer' );
	}

	public static function widgets( $manager ) {
		self::assets();
		require_once __DIR__ . '/widgets/class-nova-slider.php';
		$manager->register( new Nova_Slider_Widget() );
	}
}

add_filter( 'override_load_textdomain', array( 'Nova_Slider_Plugin', 'keep_english' ), 10, 4 );
register_activation_hook( __FILE__, array( 'Nova_Slider_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'Nova_Slider_Plugin', 'boot' ), 20 );
