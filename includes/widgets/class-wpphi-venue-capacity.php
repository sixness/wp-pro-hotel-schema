<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Venue Capacity: meeting rooms and venues with size and capacity by layout, from Hotel Schema → Venues & Packages.
 */
class WPPHI_Venue_Capacity_Widget extends Widget_Base {

	public function get_name() {
		return 'wpphi-venue-capacity';
	}

	public function get_title() {
		return esc_html__( 'Venue Capacity', 'wp-pro-hotel-schema' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_categories() {
		return array( 'wp-pro' );
	}

	public function get_keywords() {
		return array( 'meeting', 'venue', 'capacity', 'wedding', 'banquet', 'conference', 'mice', 'hotel', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wpphi-venue-capacity' );
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_venues', array( 'label' => esc_html__( 'Venues', 'wp-pro-hotel-schema' ) ) );

		$this->add_control(
			'source_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to settings */
					esc_html__( 'Sizes and capacities come from %s — the same numbers as the MeetingRoom / EventVenue schema.', 'wp-pro-hotel-schema' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-hotel-schema&tab=venues' ) ) . '" target="_blank">' . esc_html__( 'Hotel Schema → Venues & Packages', 'wp-pro-hotel-schema' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'venues',
			array(
				'label'       => esc_html__( 'Venues', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WPPHI_Capacity::choices(),
				'default'     => array(),
				'description' => esc_html__( 'Empty = all venues. Picked venues keep the order you pick them in.', 'wp-pro-hotel-schema' ),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'       => esc_html__( 'Columns', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WPPHI_Capacity::columns(),
				'default'     => array(),
				'description' => esc_html__( 'Empty = every column that has a value. Columns no venue has are left out.', 'wp-pro-hotel-schema' ),
			)
		);

		$this->add_control(
			'size_both',
			array(
				'label'   => esc_html__( 'Size in m² and ft²', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->add_control(
			'show_desc',
			array(
				'label'   => esc_html__( 'Description under the name', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->add_control(
			'show_image',
			array(
				'label'   => esc_html__( 'Photo', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section( 'section_labels', array( 'label' => esc_html__( 'Labels', 'wp-pro-hotel-schema' ) ) );
		$this->add_control(
			'venue_label',
			array(
				'label'   => esc_html__( 'First column', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'Venue',
			)
		);
		foreach ( WPPHI_Capacity::columns() as $k => $l ) {
			$this->add_control(
				'label_' . $k,
				array(
					'label'       => $l,
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $l,
				)
			);
		}
		$this->add_control(
			'guests_text',
			array(
				'label'       => esc_html__( '"Up to" value', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'Up to %d',
				'description' => esc_html__( '%d is the number of guests.', 'wp-pro-hotel-schema' ),
			)
		);
		$this->add_control(
			'empty',
			array(
				'label'   => esc_html__( 'Empty cell', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '–',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_table',
			array(
				'label' => esc_html__( 'Table', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$colors = array(
			'line'      => array( esc_html__( 'Lines', 'wp-pro-hotel-schema' ), '--wpphi-cap-line' ),
			'head_bg'   => array( esc_html__( 'Header background', 'wp-pro-hotel-schema' ), '--wpphi-cap-head-bg' ),
			'head'      => array( esc_html__( 'Header text', 'wp-pro-hotel-schema' ), '--wpphi-cap-head' ),
			'stripe'    => array( esc_html__( 'Every other row', 'wp-pro-hotel-schema' ), '--wpphi-cap-stripe' ),
			'sticky_bg' => array( esc_html__( 'First column background', 'wp-pro-hotel-schema' ), '--wpphi-cap-sticky-bg' ),
			'name'      => array( esc_html__( 'Venue name', 'wp-pro-hotel-schema' ), '--wpphi-cap-name' ),
			'text'      => array( esc_html__( 'Numbers', 'wp-pro-hotel-schema' ), '--wpphi-cap-text' ),
		);
		foreach ( $colors as $k => $c ) {
			$this->add_control(
				'color_' . $k,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wpphi-cap' => $c[1] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'cell_pad',
			array(
				'label'      => esc_html__( 'Cell padding', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cap' => '--wpphi-cap-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'img_w',
			array(
				'label'      => esc_html__( 'Photo width', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 60, 'max' => 400 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cap' => '--wpphi-cap-img: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type_head',
				'label'    => esc_html__( 'Header', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cap .wpphi-cap__table thead th',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type_name',
				'label'    => esc_html__( 'Venue name', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cap .wpphi-cap__name',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type_cell',
				'label'    => esc_html__( 'Numbers', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cap .wpphi-cap__table td',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$labels = array();
		foreach ( array_keys( WPPHI_Capacity::columns() ) as $k ) {
			$labels[ $k ] = isset( $s[ 'label_' . $k ] ) ? $s[ 'label_' . $k ] : '';
		}
		$html = WPPHI_Capacity::render(
			array(
				'venues'      => ! empty( $s['venues'] ) ? (array) $s['venues'] : array(),
				'columns'     => ! empty( $s['columns'] ) ? (array) $s['columns'] : array(),
				'labels'      => $labels,
				'venue_label' => isset( $s['venue_label'] ) ? $s['venue_label'] : 'Venue',
				'size_both'   => 'yes' === $s['size_both'],
				'show_desc'   => 'yes' === $s['show_desc'],
				'show_image'  => 'yes' === $s['show_image'],
				'guests_text' => isset( $s['guests_text'] ) && false !== strpos( $s['guests_text'], '%d' ) ? $s['guests_text'] : 'Up to %d',
				'empty'       => isset( $s['empty'] ) ? $s['empty'] : '–',
			)
		);
		if ( '' === $html ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'No venues yet. Add them in Hotel Schema → Venues & Packages.', 'wp-pro-hotel-schema' ) . '</div>';
			}
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by WPPHI_Capacity.
	}
}
