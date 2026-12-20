<?php
/**
 * Room Compare: a comparison table of the rooms, read through the Rooms mapping (Hotel Schema →
 * Rooms & Offers), so the numbers always match the HotelRoom schema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Compare {

	private static $count = 0;

	/** Rows that can be shown: key => default label. */
	public static function rows() {
		return array(
			'guests'    => 'Max guests',
			'size'      => 'Room size',
			'bed'       => 'Bed',
			'view'      => 'View',
			'price'     => 'Price from',
			'amenities' => 'Amenities',
		);
	}

	public static function defaults() {
		return array(
			'rooms'        => array(),
			'rows'         => array( 'guests', 'size', 'bed', 'view' ),
			'layout'       => 'rows',      // rows: one room per row (cards on phones) | columns: rooms side by side
			'labels'       => array(),
			'room_label'   => 'Room',
			'show_image'   => true,
			'guests_as'    => 'text',      // text: as written ("2 Adults + 1 Child") | max: "Up to 3 guests"
			'guests_max'   => 'Up to %d guests',
			'size_both'    => false,       // also show the other unit (m² ↔ ft²)
			'amenities_as' => 'list',      // list (first N) | matrix (columns layout: one row per amenity)
			'amenities_n'  => 6,
			'more'         => '+%d more',
			'price_prefix' => 'From',
			'currency'     => '',
			'view_text'    => 'View room',
			'book_text'    => 'Book now',
			'book_url'     => '',          // empty = the hotel's booking link
			'yes'          => '✓',
			'no'           => '–',
			'class'        => '',
			'image_size'   => 'medium_large',
		);
	}

	private static function size_text( $f, $both ) {
		if ( ! $f['size'] ) {
			return '';
		}
		$n   = $f['size'];
		$out = 'sqft' === $f['size_unit'] ? number_format_i18n( $n ) . ' ft²' : number_format_i18n( $n, floor( $n ) == $n ? 0 : 1 ) . ' m²';
		if ( $both ) {
			$out .= 'sqft' === $f['size_unit'] ? ' / ' . number_format_i18n( $n * 0.092903, 1 ) . ' m²' : ' / ' . number_format_i18n( round( $n * 10.7639 ) ) . ' ft²';
		}
		return $out;
	}

	private static function cell( $key, $f, $a ) {
		switch ( $key ) {
			case 'guests':
				if ( 'max' === $a['guests_as'] && $f['guests_max'] ) {
					return esc_html( sprintf( $a['guests_max'], $f['guests_max'] ) );
				}
				return esc_html( $f['guests'] );
			case 'size':
				return esc_html( self::size_text( $f, $a['size_both'] ) );
			case 'bed':
				return esc_html( implode( ', ', $f['bed'] ) );
			case 'view':
				return esc_html( implode( ', ', $f['view'] ) );
			case 'price':
				if ( ! $f['price'] ) {
					return '';
				}
				$cur = '' !== $a['currency'] ? $a['currency'] : WPPHI_Settings::get()['offers']['currency'];
				return esc_html( trim( $a['price_prefix'] . ' ' . $cur . ' ' . number_format_i18n( $f['price'] ) ) );
			case 'amenities':
				if ( ! $f['amenities'] ) {
					return '';
				}
				$n    = max( 1, (int) $a['amenities_n'] );
				$show = array_slice( $f['amenities'], 0, $n );
				$html = '<ul class="wpphi-cmp__list"><li>' . implode( '</li><li>', array_map( 'esc_html', $show ) ) . '</li></ul>';
				if ( count( $f['amenities'] ) > $n ) {
					$html .= '<span class="wpphi-cmp__more">' . esc_html( sprintf( $a['more'], count( $f['amenities'] ) - $n ) ) . '</span>';
				}
				return '<div class="wpphi-cmp__val">' . $html . '</div>';
		}
		return '';
	}

	private static function image( $f, $a ) {
		if ( ! $a['show_image'] || ! $f['image'] ) {
			return '';
		}
		if ( $f['image_id'] && wp_get_attachment_url( $f['image_id'] ) === $f['image'] ) {
			return wp_get_attachment_image( $f['image_id'], $a['image_size'], false, array( 'class' => 'wpphi-cmp__img', 'loading' => 'lazy', 'alt' => $f['name'] ) );
		}
		return '<img class="wpphi-cmp__img" src="' . esc_url( $f['image'] ) . '" alt="' . esc_attr( $f['name'] ) . '" loading="lazy">';
	}

	private static function buttons( $f, $a, $book ) {
		$out = '';
		if ( '' !== $a['view_text'] ) {
			$out .= '<a class="wpphi-cmp__btn wpphi-cmp__btn--view" href="' . esc_url( $f['url'] ) . '">' . esc_html( $a['view_text'] ) . '</a>';
		}
		if ( '' !== $a['book_text'] && $book ) {
			$out .= '<a class="wpphi-cmp__btn wpphi-cmp__btn--book" href="' . esc_url( $book ) . '" target="_blank" rel="noopener">' . esc_html( $a['book_text'] ) . '</a>';
		}
		return $out ? '<div class="wpphi-cmp__btns">' . $out . '</div>' : '';
	}

	public static function render( $args = array() ) {
		$a = wp_parse_args( $args, self::defaults() );
		$c = WPPHI_Settings::get()['rooms'];
		if ( ! $c['post_type'] ) {
			return '';
		}
		$ids = array_values( array_filter( array_map( 'intval', (array) $a['rooms'] ) ) );
		if ( $ids ) {
			// Translations (WPML) of the chosen rooms, published only, in the chosen order.
			$ids = array_values(
				array_filter(
					array_map(
						function ( $id ) use ( $c ) {
							$t = (int) apply_filters( 'wpml_object_id', $id, $c['post_type'], true );
							return 'publish' === get_post_status( $t ) ? $t : 0;
						},
						$ids
					)
				)
			);
		} else {
			$ids = WPPHI_Content::list_posts( 'rooms' );
		}
		if ( ! $ids ) {
			return '';
		}
		$rooms = array_map( array( 'WPPHI_Content', 'room_facts' ), $ids );
		$rows  = array_values( array_intersect( (array) $a['rows'], array_keys( self::rows() ) ) );
		// Leave out a row no room has a value for.
		$rows = array_values(
			array_filter(
				$rows,
				function ( $r ) use ( $rooms ) {
					foreach ( $rooms as $f ) {
						$v = 'size' === $r ? $f['size'] : ( 'guests' === $r ? $f['guests'] : $f[ $r ] );
						if ( ! empty( $v ) ) {
							return true;
						}
					}
					return false;
				}
			)
		);
		$label = function ( $r ) use ( $a ) {
			return isset( $a['labels'][ $r ] ) && '' !== $a['labels'][ $r ] ? $a['labels'][ $r ] : self::rows()[ $r ];
		};
		$book  = '' !== $a['book_url'] ? $a['book_url'] : WPPHI_Settings::field( 'booking_url' );
		$uid   = 'wpphi-cmp-' . ( ++self::$count );
		$cls   = 'wpphi-cmp wpphi-cmp--' . ( 'columns' === $a['layout'] ? 'columns' : 'rows' ) . ( $a['class'] ? ' ' . $a['class'] : '' );

		ob_start();
		echo '<div class="' . esc_attr( $cls ) . '" id="' . esc_attr( $uid ) . '"><div class="wpphi-cmp__scroll"><table class="wpphi-cmp__table">';

		if ( 'columns' === $a['layout'] ) {
			echo '<thead><tr><td class="wpphi-cmp__corner"></td>';
			foreach ( $rooms as $f ) {
				echo '<th scope="col" class="wpphi-cmp__room">' . self::image( $f, $a ) . '<a class="wpphi-cmp__name" href="' . esc_url( $f['url'] ) . '">' . esc_html( $f['name'] ) . '</a></th>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $r ) {
				if ( 'amenities' === $r && 'matrix' === $a['amenities_as'] ) {
					$all = array();
					foreach ( $rooms as $f ) {
						foreach ( $f['amenities'] as $am ) {
							$all[ $am ] = isset( $all[ $am ] ) ? $all[ $am ] + 1 : 1;
						}
					}
					arsort( $all ); // most shared first
					echo '<tr class="wpphi-cmp__group"><th scope="rowgroup" colspan="' . ( count( $rooms ) + 1 ) . '"><span class="wpphi-cmp__group-label">' . esc_html( $label( $r ) ) . '</span></th></tr>';
					foreach ( array_keys( $all ) as $am ) {
						echo '<tr class="wpphi-cmp__row wpphi-cmp__row--amenity"><th scope="row">' . esc_html( $am ) . '</th>';
						foreach ( $rooms as $f ) {
							$has = in_array( $am, $f['amenities'], true );
							echo '<td class="' . ( $has ? 'is-yes' : 'is-no' ) . '"><span aria-hidden="true">' . esc_html( $has ? $a['yes'] : $a['no'] ) . '</span><span class="screen-reader-text">' . esc_html( $has ? 'Yes' : 'No' ) . '</span></td>';
						}
						echo '</tr>';
					}
					continue;
				}
				echo '<tr class="wpphi-cmp__row wpphi-cmp__row--' . esc_attr( $r ) . '"><th scope="row">' . esc_html( $label( $r ) ) . '</th>';
				foreach ( $rooms as $f ) {
					echo '<td>' . self::cell( $r, $f, $a ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</tr>';
			}
			$btn = false;
			foreach ( $rooms as $f ) {
				$btn = $btn || '' !== self::buttons( $f, $a, $book );
			}
			if ( $btn ) {
				echo '<tr class="wpphi-cmp__row wpphi-cmp__row--actions"><td></td>';
				foreach ( $rooms as $f ) {
					echo '<td>' . self::buttons( $f, $a, $book ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</tr>';
			}
			echo '</tbody>';
		} else {
			echo '<thead><tr><th scope="col">' . esc_html( $a['room_label'] ) . '</th>';
			foreach ( $rows as $r ) {
				echo '<th scope="col" class="wpphi-cmp__col--' . esc_attr( $r ) . '">' . esc_html( $label( $r ) ) . '</th>';
			}
			echo '<th class="wpphi-cmp__col--actions"><span class="screen-reader-text">' . esc_html( $a['view_text'] ) . '</span></th></tr></thead><tbody>';
			foreach ( $rooms as $f ) {
				echo '<tr class="wpphi-cmp__row"><th scope="row" class="wpphi-cmp__room">' . self::image( $f, $a ) . '<a class="wpphi-cmp__name" href="' . esc_url( $f['url'] ) . '">' . esc_html( $f['name'] ) . '</a></th>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $rows as $r ) {
					$v = self::cell( $r, $f, $a );
					echo '<td class="wpphi-cmp__col--' . esc_attr( $r ) . ( '' === $v ? ' is-empty' : '' ) . '" data-label="' . esc_attr( $label( $r ) ) . '">' . $v . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '<td class="wpphi-cmp__col--actions">' . self::buttons( $f, $a, $book ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody>';
		}
		echo '</table></div></div>';
		return ob_get_clean();
	}
}
