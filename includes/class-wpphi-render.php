<?php
/**
 * Policy Facts markup, shared by the Elementor widget and the shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Render {

	private static $count = 0;

	/** Built-in line icons (24×24, stroke = currentColor). */
	public static function icons() {
		$p = array(
			'checkin'   => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
			'checkout'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
			'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'child'     => '<circle cx="12" cy="5" r="2.5"/><path d="M8 21l1-7-3-3 3-2h6l3 2-3 3 1 7"/><path d="M10 14h4"/>',
			'paw'       => '<circle cx="6" cy="10" r="2"/><circle cx="10" cy="5.5" r="2"/><circle cx="14" cy="5.5" r="2"/><circle cx="18" cy="10" r="2"/><path d="M12 12c-3 0-5.5 3.5-5.5 6 0 1.7 1.3 2.5 2.8 2.2L12 19.5l2.7.7c1.5.3 2.8-.5 2.8-2.2 0-2.5-2.5-6-5.5-6z"/>',
			'coins'     => '<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v4c0 1.7 2.7 3 6 3s6-1.3 6-3V7"/><path d="M9 14v3c0 1.7 2.7 3 6 3s6-1.3 6-3v-4c0-1.6-2.4-2.9-5.5-3"/>',
			'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M10 14l4 4M14 14l-4 4"/>',
			'car'       => '<path d="M5 17h14v-5l-2-5H7l-2 5z"/><path d="M5 12h14"/><circle cx="8" cy="17" r="1.8"/><circle cx="16" cy="17" r="1.8"/>',
			'wifi'      => '<path d="M2 9a15 15 0 0 1 20 0"/><path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19.5" r="1"/>',
			'breakfast' => '<path d="M4 9h12v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M16 10h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M8 3c0 1.5 1 1.5 1 3M12 3c0 1.5 1 1.5 1 3"/>',
			'nosmoking' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/><path d="M7 13h7M16.5 13h.5"/>',
			'bed'       => '<path d="M3 18v-8M21 18v-5a3 3 0 0 0-3-3h-8v8"/><path d="M3 15h18"/><circle cx="6.5" cy="11.5" r="1.5"/>',
			'pool'      => '<path d="M2 18c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5"/><path d="M8 15V5a2 2 0 0 1 4 0M14 15V5a2 2 0 0 1 4 0M8 9h6"/>',
			'shuttle'   => '<path d="M12 3l2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5z"/>',
			'card'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
			'id'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.6-2 3-2s2.5.5 3 2M14 10h4M14 13h3"/>',
			'accessible'=> '<circle cx="12" cy="4.5" r="1.5"/><path d="M12 7v6h5l2 5"/><path d="M8 10a6 6 0 1 0 7.5 8"/>',
			'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><circle cx="12" cy="7.6" r=".6" fill="currentColor"/>',
		);
		return $p;
	}

	public static function icon_labels() {
		return array(
			'checkin'    => 'Check-in',
			'checkout'   => 'Check-out',
			'clock'      => 'Clock',
			'child'      => 'Children',
			'paw'        => 'Pets',
			'coins'      => 'Fees',
			'calendar'   => 'Cancellation',
			'car'        => 'Parking',
			'wifi'       => 'Wi-Fi',
			'breakfast'  => 'Breakfast',
			'nosmoking'  => 'No smoking',
			'bed'        => 'Extra bed',
			'pool'       => 'Pool',
			'shuttle'    => 'Shuttle / transfer',
			'card'       => 'Payment',
			'id'         => 'ID / deposit',
			'accessible' => 'Accessibility',
			'info'       => 'Info',
		);
	}

	public static function icon_svg( $key ) {
		$icons = self::icons();
		$path  = isset( $icons[ $key ] ) ? $icons[ $key ] : $icons['info'];
		return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * Policy Facts HTML.
	 *
	 * @param array $args {
	 *   items:     policy ids to show (empty = all with an answer)
	 *   layout:    accordion | list | grid | table
	 *   title:     question | label
	 *   icons:     bool
	 *   open:      first | none | all (accordion)
	 *   exclusive: bool — one open at a time (accordion)
	 *   tag:       heading tag for the titles
	 *   schema:    bool — add these to the page's FAQPage JSON-LD
	 *   icon_html: optional array id => custom icon HTML (from the Elementor widget)
	 * }
	 */
	public static function policy_facts( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'items'     => array(),
				'layout'    => 'accordion',
				'title'     => 'question',
				'icons'     => true,
				'open'      => 'first',
				'exclusive' => false,
				'tag'       => 'h3',
				'schema'    => true,
				'class'     => '',
				'icon_html' => array(),
				'toggle'    => true,
			)
		);

		$items = WPPHI_Settings::policies( $args['items'] );
		if ( ! $items ) {
			return '';
		}

		if ( $args['schema'] ) {
			WPPHI_Schema::add_faq( $items );
		}

		$layout = in_array( $args['layout'], array( 'accordion', 'list', 'grid', 'table' ), true ) ? $args['layout'] : 'accordion';
		$tag    = in_array( $args['tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $args['tag'] : 'h3';
		$uid    = 'wpphi-' . ( ++self::$count );
		$cls    = 'wpphi wpphi--' . $layout . ( $args['icons'] ? ' wpphi--icons' : '' ) . ( $args['class'] ? ' ' . $args['class'] : '' );

		$icon = function ( $id, $p ) use ( $args ) {
			if ( ! $args['icons'] ) {
				return '';
			}
			$html = isset( $args['icon_html'][ $id ] ) && '' !== $args['icon_html'][ $id ] ? $args['icon_html'][ $id ] : self::icon_svg( $p['icon'] );
			return '<span class="wpphi__icon">' . $html . '</span>';
		};
		$title = function ( $p ) use ( $args ) {
			return esc_html( 'label' === $args['title'] ? $p['label'] : $p['question'] );
		};
		$answer = function ( $p ) {
			return make_clickable( nl2br( esc_html( $p['answer'] ) ) );
		};

		ob_start();
		if ( 'table' === $layout ) {
			echo '<dl class="' . esc_attr( $cls ) . '" id="' . esc_attr( $uid ) . '">';
			foreach ( $items as $id => $p ) {
				echo '<div class="wpphi__item wpphi__item--' . esc_attr( $id ) . '">';
				echo '<dt class="wpphi__head">' . $icon( $id, $p ) . '<span class="wpphi__title">' . $title( $p ) . '</span></dt>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<dd class="wpphi__answer">' . $answer( $p ) . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div>';
			}
			echo '</dl>';
		} elseif ( 'accordion' === $layout ) {
			echo '<div class="' . esc_attr( $cls ) . '" id="' . esc_attr( $uid ) . '">';
			$i = 0;
			foreach ( $items as $id => $p ) {
				$open = 'all' === $args['open'] || ( 'first' === $args['open'] && 0 === $i );
				echo '<details class="wpphi__item wpphi__item--' . esc_attr( $id ) . '"' . ( $args['exclusive'] ? ' name="' . esc_attr( $uid ) . '"' : '' ) . ( $open ? ' open' : '' ) . '>';
				echo '<summary class="wpphi__head">' . $icon( $id, $p ) . '<' . $tag . ' class="wpphi__title">' . $title( $p ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( $args['toggle'] ) {
					echo '<span class="wpphi__toggle" aria-hidden="true"></span>';
				}
				echo '</summary>';
				echo '<div class="wpphi__answer">' . $answer( $p ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</details>';
				$i++;
			}
			echo '</div>';
		} else {
			echo '<div class="' . esc_attr( $cls ) . '" id="' . esc_attr( $uid ) . '">';
			foreach ( $items as $id => $p ) {
				echo '<div class="wpphi__item wpphi__item--' . esc_attr( $id ) . '">';
				echo $icon( $id, $p ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="wpphi__body"><' . $tag . ' class="wpphi__title">' . $title( $p ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="wpphi__answer">' . $answer( $p ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div>';
			}
			echo '</div>';
		}
		return ob_get_clean();
	}
}
