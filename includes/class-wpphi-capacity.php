<?php
/**
 * Venue Capacity: a table of the venues (size and capacity by layout), from Hotel Schema → Venues &
 * Packages, so the numbers always match the MeetingRoom / EventVenue schema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Capacity {

	/** Columns that can be shown: key => default label. */
	public static function columns() {
		return array( 'size' => 'Size', 'guests' => 'Up to' ) + WPPHI_Venues::layouts();
	}

	public static function defaults() {
		return array(
			'venues'      => array(),
			'columns'     => array(),     // empty = size + every layout some venue has
			'labels'      => array(),
			'venue_label' => 'Venue',
			'size_both'   => false,
			'show_desc'   => false,
			'show_image'  => false,
			'guests_text' => 'Up to %d',
			'empty'       => '–',
			'class'       => '',
		);
	}

	private static function size_text( $n, $both ) {
		if ( (float) $n <= 0 ) {
			return '';
		}
		$n    = 0 + $n;
		$sqft = 'sqft' === WPPHI_Settings::get()['venues']['size_unit'];
		$out  = $sqft ? number_format_i18n( $n ) . ' ft²' : number_format_i18n( $n, floor( $n ) == $n ? 0 : 1 ) . ' m²';
		if ( $both ) {
			$out .= $sqft ? ' / ' . number_format_i18n( $n * 0.092903, 1 ) . ' m²' : ' / ' . number_format_i18n( round( $n * 10.7639 ) ) . ' ft²';
		}
		return $out;
	}

	public static function render( $args ) {
		$a      = wp_parse_args( $args, self::defaults() );
		$all    = WPPHI_Venues::venues();
		$venues = array();
		if ( $a['venues'] ) {
			foreach ( (array) $a['venues'] as $id ) {
				$id = sanitize_key( $id );
				if ( isset( $all[ $id ] ) ) {
					$venues[ $id ] = $all[ $id ];
				}
			}
		} else {
			$venues = $all;
		}
		if ( ! $venues ) {
			return '';
		}

		$cols = $a['columns'] ? array_values( array_intersect( (array) $a['columns'], array_keys( self::columns() ) ) ) : array_keys( self::columns() );
		// Drop columns no chosen venue has a value for.
		$cols = array_values(
			array_filter(
				$cols,
				function ( $c ) use ( $venues ) {
					foreach ( $venues as $v ) {
						$val = 'size' === $c || 'guests' === $c ? $v[ $c ] : ( isset( $v['capacity'][ $c ] ) ? $v['capacity'][ $c ] : '' );
						if ( (float) $val > 0 ) {
							return true;
						}
					}
					return false;
				}
			)
		);
		$labels = self::columns();
		foreach ( $labels as $k => $l ) {
			if ( ! empty( $a['labels'][ $k ] ) ) {
				$labels[ $k ] = $a['labels'][ $k ];
			}
		}

		$html  = '<div class="wpphi-cap' . ( $a['class'] ? ' ' . esc_attr( $a['class'] ) : '' ) . '"><div class="wpphi-cap__scroll"><table class="wpphi-cap__table">';
		$html .= '<thead><tr><th scope="col">' . esc_html( $a['venue_label'] ) . '</th>';
		foreach ( $cols as $c ) {
			$html .= '<th scope="col" class="wpphi-cap__c-' . esc_attr( $c ) . '">' . esc_html( $labels[ $c ] ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';
		foreach ( $venues as $v ) {
			$html .= '<tr><th scope="row" class="wpphi-cap__venue">';
			if ( $a['show_image'] && $v['image'] ) {
				$html .= '<img class="wpphi-cap__img" src="' . esc_url( $v['image'] ) . '" alt="' . esc_attr( $v['name'] ) . '" loading="lazy">';
			}
			$html .= '<span class="wpphi-cap__name">' . esc_html( $v['name'] ) . '</span>';
			if ( $a['show_desc'] && '' !== trim( $v['description'] ) ) {
				$html .= '<span class="wpphi-cap__desc">' . esc_html( $v['description'] ) . '</span>';
			}
			$html .= '</th>';
			foreach ( $cols as $c ) {
				if ( 'size' === $c ) {
					$val = self::size_text( $v['size'], $a['size_both'] );
				} elseif ( 'guests' === $c ) {
					$val = (int) $v['guests'] > 0 ? sprintf( $a['guests_text'], (int) $v['guests'] ) : '';
				} else {
					$val = isset( $v['capacity'][ $c ] ) && (int) $v['capacity'][ $c ] > 0 ? number_format_i18n( (int) $v['capacity'][ $c ] ) : '';
				}
				$html .= '<td data-label="' . esc_attr( $labels[ $c ] ) . '"' . ( '' === $val ? ' class="is-empty"' : '' ) . '>' . esc_html( '' === $val ? $a['empty'] : $val ) . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div></div>';
		return $html;
	}

	/** Venues for pickers: id => name. */
	public static function choices() {
		$out = array();
		foreach ( WPPHI_Venues::venues() as $id => $v ) {
			$out[ $id ] = $v['name'];
		}
		return $out;
	}
}
