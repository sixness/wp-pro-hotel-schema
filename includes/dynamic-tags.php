<?php
/**
 * Elementor (Pro) dynamic tags, group "Site Info": a text, a link (tel:, mailto:, map … are added by themselves) and an image.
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
		return esc_html__( 'Site Info: text', 'wp-pro-hotel-schema' );
	}

	public function get_group() {
		return 'wp-pro-hotel';
	}

	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/** Opens the choices right after the tag is picked. */
	public function is_settings_required() {
		return true;
	}

	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => esc_html__( 'Field', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'phone',
				'options' => WPPHI_Settings::with_values( WPPHI_Settings::field_choices() ),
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
		return esc_html__( 'Site Info: link', 'wp-pro-hotel-schema' );
	}

	public function get_group() {
		return 'wp-pro-hotel';
	}

	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/** Opens the choices right after the tag is picked. */
	public function is_settings_required() {
		return true;
	}

	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => esc_html__( 'Link to', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'phone_link',
				'options' => WPPHI_Settings::with_values( WPPHI_Settings::link_choices() ),
			)
		);
	}

	public function get_value( array $options = array() ) {
		return WPPHI_Settings::field( (string) $this->get_settings( 'field' ) );
	}
}

class WPPHI_Tag_Image extends Data_Tag {

	public function get_name() {
		return 'wpphi-image';
	}

	public function get_title() {
		return esc_html__( 'Site Info: image', 'wp-pro-hotel-schema' );
	}

	public function get_group() {
		return 'wp-pro-hotel';
	}

	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	public function is_settings_required() {
		return true;
	}

	protected function register_controls() {
		$this->add_control(
			'field',
			array(
				'label'   => esc_html__( 'Image', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'logo',
				'options' => array(
					'logo'  => 'Site Logo',
					'image' => 'Cover Image',
				),
			)
		);
	}

	public function get_value( array $options = array() ) {
		$url = WPPHI_Settings::field( (string) $this->get_settings( 'field' ) );
		return '' !== $url ? array( 'id' => attachment_url_to_postid( $url ), 'url' => $url ) : array();
	}
}
