<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Policy Facts: the hotel's policies (from the Hotel Schema settings) as an accordion, list, grid or table,
 * adding them to the page's FAQPage JSON-LD.
 */
class WPPHI_Policy_Facts_Widget extends Widget_Base {

	public function get_name() {
		return 'wpphi-policy-facts';
	}

	public function get_title() {
		return esc_html__( 'Policy Facts', 'wp-pro-hotel-schema' );
	}

	public function get_icon() {
		return 'eicon-toggle';
	}

	public function get_categories() {
		return array( 'wp-pro' );
	}

	public function get_keywords() {
		return array( 'policy', 'faq', 'hotel', 'check-in', 'checkout', 'pets', 'children', 'cancellation', 'parking', 'schema', 'wp pro' );
	}

	public function get_style_depends() {
		return array( 'wpphi-policy-facts' );
	}

	/** Content comes from the settings page, so Elementor must not cache the output. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function register_controls() {
		/* ------------------------------ Content ------------------------------ */
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Policies', 'wp-pro-hotel-schema' ) ) );

		$this->add_control(
			'source_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to settings */
					esc_html__( 'The text comes from %s, so it is the same everywhere on the site and in the schema.', 'wp-pro-hotel-schema' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-hotel-schema&tab=policies' ) ) . '" target="_blank">' . esc_html__( 'Hotel Schema → Policy Facts', 'wp-pro-hotel-schema' ) . '</a>'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Show', 'wp-pro-hotel-schema' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WPPHI_Settings::policy_choices(),
				'default'     => array(),
				'description' => esc_html__( 'Empty = every policy that has an answer. The order follows the settings page.', 'wp-pro-hotel-schema' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'accordion',
				'options' => array(
					'accordion' => esc_html__( 'Accordion (FAQ)', 'wp-pro-hotel-schema' ),
					'list'      => esc_html__( 'List', 'wp-pro-hotel-schema' ),
					'grid'      => esc_html__( 'Grid / cards', 'wp-pro-hotel-schema' ),
					'table'     => esc_html__( 'Table (label · answer)', 'wp-pro-hotel-schema' ),
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Columns', 'wp-pro-hotel-schema' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}} .wpphi--grid' => '--wpphi-cols: {{VALUE}};' ),
				'condition'      => array( 'layout' => 'grid' ),
			)
		);

		$this->add_control(
			'title_source',
			array(
				'label'   => esc_html__( 'Title shows', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'question',
				'options' => array(
					'question' => esc_html__( 'Question (Are pets allowed?)', 'wp-pro-hotel-schema' ),
					'label'    => esc_html__( 'Short label (Pets)', 'wp-pro-hotel-schema' ),
				),
			)
		);

		$this->add_control(
			'title_tag',
			array(
				'label'   => esc_html__( 'Title HTML tag', 'wp-pro-hotel-schema' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'p'    => 'p',
					'div'  => 'div',
					'span' => 'span',
				),
				'condition' => array( 'layout!' => 'table' ),
			)
		);

		$this->add_control(
			'show_icons',
			array(
				'label'        => esc_html__( 'Icons', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'open',
			array(
				'label'     => esc_html__( 'Open at start', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'first',
				'options'   => array(
					'first' => esc_html__( 'First item', 'wp-pro-hotel-schema' ),
					'none'  => esc_html__( 'None', 'wp-pro-hotel-schema' ),
					'all'   => esc_html__( 'All', 'wp-pro-hotel-schema' ),
				),
				'condition' => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_control(
			'exclusive',
			array(
				'label'        => esc_html__( 'One open at a time', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_control(
			'toggle_style',
			array(
				'label'        => esc_html__( 'Toggle icon', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'chevron',
				'options'      => array(
					'chevron' => esc_html__( 'Chevron', 'wp-pro-hotel-schema' ),
					'plus'    => esc_html__( 'Plus / minus', 'wp-pro-hotel-schema' ),
					'none'    => esc_html__( 'None', 'wp-pro-hotel-schema' ),
				),
				'prefix_class' => 'wpphi-toggle-',
				'condition'    => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_control(
			'schema',
			array(
				'label'        => esc_html__( 'Add to FAQPage schema', 'wp-pro-hotel-schema' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
				'description'  => esc_html__( 'Adds the policies shown here to this page\'s FAQPage JSON-LD (one FAQPage per page).', 'wp-pro-hotel-schema' ),
			)
		);

		$this->end_controls_section();

		/* ------------------------------ Style: items ------------------------------ */
		$this->start_controls_section(
			'style_items',
			array(
				'label' => esc_html__( 'Items', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Space between', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'item_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_bg_open',
			array(
				'label'     => esc_html__( 'Background when open', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-bg-open: {{VALUE}};' ),
				'condition' => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_control(
			'divider_color',
			array(
				'label'     => esc_html__( 'Divider / border colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-line: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'item_border',
				'selector' => '{{WRAPPER}} .wpphi__item',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => esc_html__( 'Corner radius', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wpphi__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => esc_html__( 'Padding', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'selector' => '{{WRAPPER}} .wpphi__item',
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-hotel-schema' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-hotel-schema' ), 'icon' => 'eicon-text-align-center' ),
				),
				'selectors_dictionary' => array(
					'left'   => '--wpphi-dir: row; --wpphi-align: left; --wpphi-items: flex-start;',
					'center' => '--wpphi-dir: column; --wpphi-align: center; --wpphi-items: center;',
				),
				'selectors' => array( '{{WRAPPER}} .wpphi--grid, {{WRAPPER}} .wpphi--list' => '{{VALUE}}' ),
				'condition' => array( 'layout' => array( 'grid', 'list' ) ),
			)
		);

		$this->end_controls_section();

		/* ------------------------------ Style: icon ------------------------------ */
		$this->start_controls_section(
			'style_icon',
			array(
				'label'     => esc_html__( 'Icon', 'wp-pro-hotel-schema' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_icons' => 'yes' ),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-icon: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'icon_bg',
			array(
				'label'     => esc_html__( 'Background', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-icon-bg: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 64 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-icon-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'icon_box',
			array(
				'label'      => esc_html__( 'Circle size', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 120 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-icon-box: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'icon_stroke',
			array(
				'label'     => esc_html__( 'Line weight', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.5, 'max' => 3, 'step' => 0.1 ) ),
				'selectors' => array( '{{WRAPPER}} .wpphi__icon svg' => 'stroke-width: {{SIZE}};' ),
			)
		);

		$this->end_controls_section();

		/* ------------------------------ Style: title ------------------------------ */
		$this->start_controls_section(
			'style_title',
			array(
				'label' => esc_html__( 'Title', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .wpphi__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-title: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_color_open',
			array(
				'label'     => esc_html__( 'Colour when open / hover', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-title-active: {{VALUE}};' ),
				'condition' => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_responsive_control(
			'label_width',
			array(
				'label'      => esc_html__( 'Label column width', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 80, 'max' => 400 ),
					'%'  => array( 'min' => 10, 'max' => 60 ),
				),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-label-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout' => 'table' ),
			)
		);

		$this->add_control(
			'toggle_color',
			array(
				'label'     => esc_html__( 'Toggle icon colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-toggle: {{VALUE}};' ),
				'condition' => array( 'layout' => 'accordion', 'toggle_style!' => 'none' ),
			)
		);

		$this->end_controls_section();

		/* ------------------------------ Style: answer ------------------------------ */
		$this->start_controls_section(
			'style_answer',
			array(
				'label' => esc_html__( 'Answer', 'wp-pro-hotel-schema' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'answer_typo',
				'selector' => '{{WRAPPER}} .wpphi__answer',
			)
		);

		$this->add_control(
			'answer_color',
			array(
				'label'     => esc_html__( 'Colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi' => '--wpphi-answer: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => esc_html__( 'Link colour', 'wp-pro-hotel-schema' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wpphi__answer a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'answer_space',
			array(
				'label'      => esc_html__( 'Space above', 'wp-pro-hotel-schema' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wpphi' => '--wpphi-answer-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = WPPHI_Render::policy_facts(
			array(
				'items'     => ! empty( $s['items'] ) ? (array) $s['items'] : array(),
				'layout'    => $s['layout'],
				'title'     => $s['title_source'],
				'icons'     => 'yes' === $s['show_icons'],
				'open'      => isset( $s['open'] ) ? $s['open'] : 'first',
				'exclusive' => isset( $s['exclusive'] ) && 'yes' === $s['exclusive'],
				'tag'       => isset( $s['title_tag'] ) ? $s['title_tag'] : 'h3',
				'schema'    => 'yes' === $s['schema'],
				'toggle'    => ! isset( $s['toggle_style'] ) || 'none' !== $s['toggle_style'],
			)
		);

		if ( '' === $html ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'No policy to show yet. Write the answers in Hotel Schema → Policy Facts.', 'wp-pro-hotel-schema' ) . '</div>';
			}
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by WPPHI_Render.
	}
}
