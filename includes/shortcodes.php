<?php
/**
 * Shortcodes
 *
 * [wpp_policy_facts items="checkin,pets" layout="accordion|list|grid|table" title="question|label"
 *                   icons="yes|no" open="first|none|all" exclusive="no|yes" tag="h3" schema="yes|no" columns="2"]
 * [wpp_policy id="pets"]                      → the answer sentence ( part="question" for the question )
 * [wpp_hotel field="phone" link="yes"]        → one hotel fact; link="yes" wraps phone / email / LINE / map / website in a link
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode(
	'wpp_policy_facts',
	function ( $atts ) {
		$a = shortcode_atts(
			array(
				'items'     => '',
				'layout'    => 'accordion',
				'title'     => 'question',
				'icons'     => 'yes',
				'open'      => 'first',
				'exclusive' => 'no',
				'tag'       => 'h3',
				'schema'    => 'yes',
				'columns'   => '',
				'class'     => '',
			),
			$atts,
			'wpp_policy_facts'
		);
		wpphi_register_assets();
		wp_enqueue_style( 'wpphi-policy-facts' );
		$html = WPPHI_Render::policy_facts(
			array(
				'items'     => array_filter( array_map( 'trim', explode( ',', $a['items'] ) ) ),
				'layout'    => $a['layout'],
				'title'     => $a['title'],
				'icons'     => 'no' !== $a['icons'],
				'open'      => $a['open'],
				'exclusive' => 'yes' === $a['exclusive'],
				'tag'       => $a['tag'],
				'schema'    => 'no' !== $a['schema'],
				'class'     => sanitize_html_class( $a['class'] ),
			)
		);
		$cols = absint( $a['columns'] );
		if ( $html && $cols ) {
			$html = preg_replace( '/^<(div|dl) class="/', '<$1 style="--wpphi-cols:' . $cols . '" class="', $html, 1 );
		}
		return $html;
	}
);

add_shortcode(
	'wpp_policy',
	function ( $atts ) {
		$a = shortcode_atts(
			array(
				'id'   => '',
				'part' => 'answer',
			),
			$atts,
			'wpp_policy'
		);
		$field = ( 'question' === $a['part'] ? 'policy_question:' : 'policy:' ) . sanitize_key( $a['id'] );
		return esc_html( WPPHI_Settings::field( $field ) );
	}
);

add_shortcode(
	'wpp_hotel',
	function ( $atts ) {
		$a     = shortcode_atts(
			array(
				'field' => 'name',
				'link'  => 'no',
				'text'  => '',
			),
			$atts,
			'wpp_hotel'
		);
		$field = sanitize_text_field( $a['field'] );
		$value = WPPHI_Settings::field( $field );
		if ( '' === $value ) {
			return '';
		}
		if ( 'yes' !== $a['link'] ) {
			return nl2br( esc_html( $value ) );
		}
		$links = array(
			'phone'   => WPPHI_Settings::phone_link(),
			'email'   => '' !== WPPHI_Settings::hotel( 'email' ) ? 'mailto:' . WPPHI_Settings::hotel( 'email' ) : '',
			'line_id' => WPPHI_Settings::line_url(),
			'address' => WPPHI_Settings::map_link(),
			'name'    => WPPHI_Settings::website(),
			'website' => WPPHI_Settings::website(),
		);
		$href  = isset( $links[ $field ] ) ? $links[ $field ] : '';
		$text  = '' !== $a['text'] ? $a['text'] : $value;
		if ( ! $href ) {
			return esc_html( $text );
		}
		$ext = in_array( $field, array( 'line_id', 'address' ), true ) ? ' target="_blank" rel="noopener"' : '';
		return '<a class="wpphi-link wpphi-link--' . esc_attr( $field ) . '" href="' . esc_url( $href, array( 'http', 'https', 'tel', 'mailto' ) ) . '"' . $ext . '>' . esc_html( $text ) . '</a>';
	}
);

/*
 * [wpp_room_compare rooms="12,15" rows="guests,size,bed,view,price,amenities" layout="rows|columns"
 *                   amenities="list|matrix" guests="text|max" images="yes|no" both_units="no|yes"
 *                   view_text="View room" book_text="Book now"]
 */
add_shortcode(
	'wpp_room_compare',
	function ( $atts ) {
		$d = WPPHI_Compare::defaults();
		$a = shortcode_atts(
			array(
				'rooms'      => '',
				'rows'       => implode( ',', $d['rows'] ),
				'layout'     => 'rows',
				'amenities'  => 'list',
				'guests'     => 'text',
				'images'     => 'yes',
				'both_units' => 'no',
				'view_text'  => $d['view_text'],
				'book_text'  => $d['book_text'],
				'class'      => '',
			),
			$atts,
			'wpp_room_compare'
		);
		wpphi_register_assets();
		wp_enqueue_style( 'wpphi-room-compare' );
		return WPPHI_Compare::render(
			array(
				'rooms'        => array_filter( array_map( 'absint', explode( ',', $a['rooms'] ) ) ),
				'rows'         => array_filter( array_map( 'trim', explode( ',', $a['rows'] ) ) ),
				'layout'       => $a['layout'],
				'amenities_as' => $a['amenities'],
				'guests_as'    => $a['guests'],
				'show_image'   => 'no' !== $a['images'],
				'size_both'    => 'yes' === $a['both_units'],
				'view_text'    => $a['view_text'],
				'book_text'    => $a['book_text'],
				'class'        => sanitize_html_class( $a['class'] ),
			)
		);
	}
);

/*
 * [wpp_venue_capacity venues="tamarind-bay,sea-horse" columns="size,theatre,banquet,classroom"
 *                     both_units="no|yes" description="no|yes" images="no|yes" venue_label="Venue"]
 */
add_shortcode(
	'wpp_venue_capacity',
	function ( $atts ) {
		$a = shortcode_atts(
			array(
				'venues'      => '',
				'columns'     => '',
				'both_units'  => 'no',
				'description' => 'no',
				'images'      => 'no',
				'venue_label' => 'Venue',
				'class'       => '',
			),
			$atts,
			'wpp_venue_capacity'
		);
		wpphi_register_assets();
		wp_enqueue_style( 'wpphi-venue-capacity' );
		return WPPHI_Capacity::render(
			array(
				'venues'      => array_filter( array_map( 'trim', explode( ',', $a['venues'] ) ) ),
				'columns'     => array_filter( array_map( 'trim', explode( ',', $a['columns'] ) ) ),
				'size_both'   => 'yes' === $a['both_units'],
				'show_desc'   => 'yes' === $a['description'],
				'show_image'  => 'yes' === $a['images'],
				'venue_label' => $a['venue_label'],
				'class'       => sanitize_html_class( $a['class'] ),
			)
		);
	}
);
