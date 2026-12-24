<?php
/**
 * Plugin Name:       WP Pro Hotel Schema
 * Description:       One place for a hotel's facts — name, address, phone, LINE and one-sentence policies — shown with the Policy Facts widget for Elementor and shortcodes, with matching Hotel + FAQPage JSON-LD, plus HotelRoom / Offer / ItemList schema built from the site's own room and offer fields, MeetingRoom / EventVenue for meeting and wedding venues and Service / Offer for packages, so the website and AI search read the same answers.
 * Version:           1.10.1
 * Last Updated:      2026-12-24
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WP Pro Design
 * Plugin URI:        https://github.com/sixness/wp-pro-hotel-schema
 * Update URI:        https://github.com/sixness/wp-pro-hotel-schema
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-pro-hotel-schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPPHI_VERSION', '1.10.1' );
define( 'WPPHI_GITHUB_REPO', 'sixness/wp-pro-hotel-schema' );
define( 'WPPHI_FILE', __FILE__ );
define( 'WPPHI_URL', plugin_dir_url( __FILE__ ) );
define( 'WPPHI_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPPHI_OPTION', 'wpphi_settings' );

require_once WPPHI_PATH . 'includes/class-wpphi-settings.php';
require_once WPPHI_PATH . 'includes/class-wpphi-content.php';
require_once WPPHI_PATH . 'includes/class-wpphi-venues.php';
require_once WPPHI_PATH . 'includes/class-wpphi-extra.php';
require_once WPPHI_PATH . 'includes/class-wpphi-spa.php';
require_once WPPHI_PATH . 'includes/class-wpphi-page.php';
require_once WPPHI_PATH . 'includes/class-wpphi-source.php';
require_once WPPHI_PATH . 'includes/class-wpphi-site-info.php';
require_once WPPHI_PATH . 'includes/class-wpphi-render.php';
require_once WPPHI_PATH . 'includes/class-wpphi-compare.php';
require_once WPPHI_PATH . 'includes/class-wpphi-capacity.php';
require_once WPPHI_PATH . 'includes/class-wpphi-schema.php';
require_once WPPHI_PATH . 'includes/shortcodes.php';
require_once WPPHI_PATH . 'includes/updater.php';

if ( is_admin() ) {
	require_once WPPHI_PATH . 'includes/class-wpphi-admin.php';
	require_once WPPHI_PATH . 'includes/class-wpphi-site-form.php';
	require_once WPPHI_PATH . 'includes/class-wpphi-site-sheet.php';
	WPPHI_Admin::init();
	WPPHI_Site_Form::init();
	WPPHI_Site_Sheet::init();
}

WPPHI_Schema::init();
WPPHI_Page::init();
WPPHI_Site_Info::init();

add_action( 'wp_enqueue_scripts', 'wpphi_register_assets' );
add_action( 'elementor/frontend/after_register_styles', 'wpphi_register_assets' );

/**
 * Front-end CSS, loaded only where Policy Facts is shown (widget dependency or shortcode).
 */
function wpphi_register_assets() {
	if ( ! wp_style_is( 'wpphi-policy-facts', 'registered' ) ) {
		wp_register_style( 'wpphi-policy-facts', WPPHI_URL . 'assets/css/policy-facts.css', array(), WPPHI_VERSION );
	}
	if ( ! wp_style_is( 'wpphi-room-compare', 'registered' ) ) {
		wp_register_style( 'wpphi-room-compare', WPPHI_URL . 'assets/css/room-compare.css', array(), WPPHI_VERSION );
	}
	if ( ! wp_style_is( 'wpphi-venue-capacity', 'registered' ) ) {
		wp_register_style( 'wpphi-venue-capacity', WPPHI_URL . 'assets/css/venue-capacity.css', array(), WPPHI_VERSION );
	}
}

/* Elementor: widget, category and dynamic tags. */
add_action(
	'elementor/elements/categories_registered',
	function ( $manager ) {
		$cats = method_exists( $manager, 'get_categories' ) ? $manager->get_categories() : array();
		if ( ! isset( $cats['wp-pro'] ) ) {
			$manager->add_category(
				'wp-pro',
				array(
					'title' => esc_html__( 'WP Pro', 'wp-pro-hotel-schema' ),
					'icon'  => 'eicon-favorite',
				)
			);
		}
	}
);

add_action(
	'elementor/widgets/register',
	function ( $widgets_manager ) {
		wpphi_register_assets();
		require_once WPPHI_PATH . 'includes/widgets/class-wpphi-policy-facts.php';
		require_once WPPHI_PATH . 'includes/widgets/class-wpphi-room-compare.php';
		require_once WPPHI_PATH . 'includes/widgets/class-wpphi-venue-capacity.php';
		$widgets_manager->register( new WPPHI_Policy_Facts_Widget() );
		$widgets_manager->register( new WPPHI_Room_Compare_Widget() );
		$widgets_manager->register( new WPPHI_Venue_Capacity_Widget() );
	}
);

add_action(
	'elementor/dynamic_tags/register',
	function ( $dynamic_tags ) {
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
			return;
		}
		require_once WPPHI_PATH . 'includes/dynamic-tags.php';
		$dynamic_tags->register_group(
			'wp-pro-hotel',
			array( 'title' => esc_html__( 'Site Info', 'wp-pro-hotel-schema' ) )
		);
		$dynamic_tags->register( new WPPHI_Tag_Text() );
		$dynamic_tags->register( new WPPHI_Tag_URL() );
		$dynamic_tags->register( new WPPHI_Tag_Image() );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-hotel-schema' ) ) . '">' . esc_html__( 'Settings', 'wp-pro-hotel-schema' ) . '</a>' );
		return $links;
	}
);
