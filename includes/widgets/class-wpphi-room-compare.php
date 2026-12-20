<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Room Compare: the rooms side by side (or one per row), from the Rooms mapping in Hotel Schema.
 */
class WPPHI_Room_Compare_Widget extends Widget_Base {

	public function get_name() {
		return 'wpphi-room-compare';
	}

	public function get_title() {
		return esc_html__( 'Room Compare', 'wp-pro-hotel-schema' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_categories() {
		return array( 'wp-pro' );
	}

	public function get_keywords() {
		return array( 'room', 'compare', 'table', 'hotel', 'suite', 'size', 'guests', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wpphi-room-compare' );
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function register_controls() {
		$d = WPPHI_Compare::defaults();

		$this->start_controls_section( 'section_rooms', array( 'label' => esc_html__( 'Rooms', 'wp-pro-hotel-schema' ) ) );

		$this->add_control(
			'source_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to settings */
					esc_html__( 'Room facts come from the room pages\' own fields, as set in %s — the same values as the HotelRoom schema.', 'wp-pro-hotel-schema' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-hotel-schema&tab=content' ) ) . '" target="_blank">' . esc_html__( 'Hotel Schema → Rooms & Offers', 'wp-pro-hotel-schema' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'rooms',
			array(
				'label'       => esc_html__( 'Rooms', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WPPHI_Content::room_choices(),
				'default'     => array(),
				'description' => esc_html__( 'Empty = all rooms, in the site\'s order. Picked rooms keep the order you pick them in.', 'wp-pro-hotel-schema' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rows',
				'options' => array(
					'rows'    => esc_html__( 'One room per row (cards on phones)', 'wp-pro-hotel-schema' ),
					'columns' => esc_html__( 'Rooms side by side (scrolls on phones)', 'wp-pro-hotel-schema' ),
				),
			)
		);

		$row_opts = array();
		foreach ( WPPHI_Compare::rows() as $k => $l ) {
			$row_opts[ $k ] = esc_html( $l );
		}
		$this->add_control(
			'rows',
			array(
				'label'       => esc_html__( 'Compare', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $row_opts,
				'default'     => $d['rows'],
				'description' => esc_html__( 'In this order. A row no room has a value for is left out.', 'wp-pro-hotel-schema' ),
			)
		);

		$this->add_control(
			'show_image',
			array(
				'label'        => esc_html__( 'Room photo', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'guests_as',
			array(
				'label'   => esc_html__( 'Guests shown as', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text' => esc_html__( 'As written (2 Adults + 1 Child, 3 Adults)', 'wp-pro-hotel-schema' ),
					'max'  => esc_html__( 'Most guests (Up to 3 guests)', 'wp-pro-hotel-schema' ),
				),
			)
		);

		$this->add_control(
			'size_both',
			array(
				'label'        => esc_html__( 'Size in m² and ft²', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'amenities_as',
			array(
				'label'     => esc_html__( 'Amenities', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'list',
				'options'   => array(
					'list'   => esc_html__( 'Short list', 'wp-pro-hotel-schema' ),
					'matrix' => esc_html__( 'Check marks, one row per amenity (side by side only)', 'wp-pro-hotel-schema' ),
				),
			)
		);

		$this->add_control(
			'amenities_n',
			array(
				'label'     => esc_html__( 'Amenities listed', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 40,
				'default'   => 6,
				'condition' => array( 'amenities_as' => 'list' ),
			)
		);

		$this->end_controls_section();

		/* Labels & buttons */
		$this->start_controls_section( 'section_labels', array( 'label' => esc_html__( 'Labels & buttons', 'wp-pro-hotel-schema' ) ) );
		$this->add_control(
			'room_label',
			array(
				'label'     => esc_html__( 'First column', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => $d['room_label'],
				'condition' => array( 'layout' => 'rows' ),
			)
		);
		foreach ( WPPHI_Compare::rows() as $k => $l ) {
			$this->add_control(
				'label_' . $k,
				array(
					'label'   => $l,
					'type'    => Controls_Manager::TEXT,
					'default' => $l,
				)
			);
		}
		$this->add_control(
			'guests_max',
			array(
				'label'       => esc_html__( 'Most guests text', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $d['guests_max'],
				'description' => esc_html__( '%d is the number.', 'wp-pro-hotel-schema' ),
				'condition'   => array( 'guests_as' => 'max' ),
			)
		);
		$this->add_control(
			'price_prefix',
			array(
				'label'   => esc_html__( 'Before the price', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::TEXT,
				'default' => $d['price_prefix'],
			)
		);
		$this->add_control(
			'more',
			array(
				'label'       => esc_html__( 'More amenities text', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $d['more'],
				'description' => esc_html__( '%d is how many more.', 'wp-pro-hotel-schema' ),
			)
		);
		$this->add_control(
			'view_text',
			array(
				'label'       => esc_html__( 'Room page button', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $d['view_text'],
				'description' => esc_html__( 'Empty = no button.', 'wp-pro-hotel-schema' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'book_text',
			array(
				'label'       => esc_html__( 'Book button', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $d['book_text'],
				'description' => esc_html__( 'Empty = no button.', 'wp-pro-hotel-schema' ),
			)
		);
		$this->add_control(
			'book_url',
			array(
				'label'       => esc_html__( 'Book link', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Empty = the hotel\'s booking link (Hotel Schema → Hotel).', 'wp-pro-hotel-schema' ),
			)
		);
		$this->end_controls_section();

		/* Style: table */
		$this->start_controls_section(
			'style_table',
			array(
				'label' => esc_html__( 'Table', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'line_color',
			array(
				'label'     => esc_html__( 'Lines', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-line: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'head_bg',
			array(
				'label'     => esc_html__( 'Header background', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-head-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sticky_bg',
			array(
				'label'       => esc_html__( 'First column background', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Rooms side by side: the first column stays in place while the table scrolls; give it the page\'s background colour.', 'wp-pro-hotel-schema' ),
				'selectors'   => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-sticky-bg: {{VALUE}};' ),
				'condition'   => array( 'layout' => 'columns' ),
			)
		);
		$this->add_control(
			'stripe_bg',
			array(
				'label'     => esc_html__( 'Alternate row background', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-stripe: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'cell_pad',
			array(
				'label'      => esc_html__( 'Cell padding', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'img_w',
			array(
				'label'      => esc_html__( 'Photo width', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 60, 'max' => 400 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-img: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'col_w',
			array(
				'label'      => esc_html__( 'Room column width', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 140, 'max' => 420 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-col: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout' => 'columns' ),
			)
		);
		$this->end_controls_section();

		/* Style: text */
		$this->start_controls_section(
			'style_text',
			array(
				'label' => esc_html__( 'Text', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'head_typo',
				'label'    => esc_html__( 'Headings', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cmp thead th, {{WRAPPER}} .wpphi-cmp tbody th[scope=row]:not(.wpphi-cmp__room), {{WRAPPER}} .wpphi-cmp td::before, {{WRAPPER}} .wpphi-cmp__group th',
			)
		);
		$this->add_control(
			'head_color',
			array(
				'label'     => esc_html__( 'Headings colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-head: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_typo',
				'label'    => esc_html__( 'Room name', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cmp a.wpphi-cmp__name',
			)
		);
		$this->add_control(
			'name_color',
			array(
				'label'     => esc_html__( 'Room name colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-name: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'cell_typo',
				'label'    => esc_html__( 'Values', 'wp-pro-hotel-schema' ),
				'selector' => '{{WRAPPER}} .wpphi-cmp td',
			)
		);
		$this->add_control(
			'cell_color',
			array(
				'label'     => esc_html__( 'Values colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'yes_color',
			array(
				'label'     => esc_html__( 'Check mark colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-yes: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* Style: buttons */
		$this->start_controls_section(
			'style_buttons',
			array(
				'label' => esc_html__( 'Buttons', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_typo',
				'selector' => '{{WRAPPER}} .wpphi-cmp a.wpphi-cmp__btn',
			)
		);
		foreach ( array(
			'view' => esc_html__( 'Room page button', 'wp-pro-hotel-schema' ),
			'book' => esc_html__( 'Book button', 'wp-pro-hotel-schema' ),
		) as $b => $bl ) {
			$this->add_control(
				'btn_' . $b . '_heading',
				array(
					'label'     => $bl,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);
			$this->add_control(
				'btn_' . $b . '_color',
				array(
					'label'     => esc_html__( 'Text', 'wp-pro-hotel-schema' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-' . $b . '-fg: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'btn_' . $b . '_bg',
				array(
					'label'     => esc_html__( 'Background', 'wp-pro-hotel-schema' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-' . $b . '-bg: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'btn_' . $b . '_border',
				array(
					'label'     => esc_html__( 'Border', 'wp-pro-hotel-schema' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-' . $b . '-bd: {{VALUE}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi-cmp' => '--wpphi-cmp-radius: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$labels = array();
		foreach ( array_keys( WPPHI_Compare::rows() ) as $k ) {
			$labels[ $k ] = isset( $s[ 'label_' . $k ] ) ? $s[ 'label_' . $k ] : '';
		}
		$html = WPPHI_Compare::render(
			array(
				'rooms'        => ! empty( $s['rooms'] ) ? (array) $s['rooms'] : array(),
				'rows'         => ! empty( $s['rows'] ) ? (array) $s['rows'] : array(),
				'layout'       => $s['layout'],
				'labels'       => $labels,
				'room_label'   => isset( $s['room_label'] ) ? $s['room_label'] : '',
				'show_image'   => 'yes' === $s['show_image'],
				'guests_as'    => $s['guests_as'],
				'guests_max'   => isset( $s['guests_max'] ) && '' !== $s['guests_max'] ? $s['guests_max'] : 'Up to %d guests',
				'size_both'    => 'yes' === $s['size_both'],
				'amenities_as' => 'columns' === $s['layout'] ? $s['amenities_as'] : 'list',
				'amenities_n'  => isset( $s['amenities_n'] ) ? (int) $s['amenities_n'] : 6,
				'more'         => isset( $s['more'] ) ? $s['more'] : '',
				'price_prefix' => isset( $s['price_prefix'] ) ? $s['price_prefix'] : '',
				'view_text'    => isset( $s['view_text'] ) ? $s['view_text'] : '',
				'book_text'    => isset( $s['book_text'] ) ? $s['book_text'] : '',
				'book_url'     => ! empty( $s['book_url']['url'] ) ? $s['book_url']['url'] : '',
			)
		);
		if ( '' === $html ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'No rooms yet. Choose the rooms post type in Hotel Schema → Rooms & Offers.', 'wp-pro-hotel-schema' ) . '</div>';
			}
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by WPPHI_Compare.
	}
}
