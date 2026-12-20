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
