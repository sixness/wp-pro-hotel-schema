<?php
/**
 * Elementor (Pro) dynamic tags: "Hotel Info" text and "Hotel Info link".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as TagsModule;

class WPPHI_Tag_Text extends Tag {

	public function get_name() {
		return 'wpphi-text';
	}

	public function get_title() {
		return esc_html__( 'Hotel Info', 'wp-pro-hotel-schema' );
	}

	public function get_group() {
		return 'wp-pro-hotel';
	}

	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => esc_html__( 'Field', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'phone',
				'options' => WPPHI_Settings::field_choices(),
			)
		);
	}

	public function render() {
		echo nl2br( esc_html( WPPHI_Settings::field( (string) $this->get_settings( 'field' ) ) ) );
	}
}

class WPPHI_Tag_URL extends Data_Tag {

	public function get_name() {
		return 'wpphi-url';
	}

	public function get_title() {
		return esc_html__( 'Hotel Info link', 'wp-pro-hotel-schema' );
	}

	public function get_group() {
		return 'wp-pro-hotel';
	}

	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => esc_html__( 'Link to', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'phone_link',
				'options' => WPPHI_Settings::link_choices(),
			)
		);
	}

	public function get_value( array $options = array() ) {
		return WPPHI_Settings::field( (string) $this->get_settings( 'field' ) );
	}
}
