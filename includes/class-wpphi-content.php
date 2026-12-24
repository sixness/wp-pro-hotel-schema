<?php
/**
 * Rooms & Offers: maps a site's own post types and fields (ACF, taxonomies, post meta) to
 * HotelRoom / Offer / ItemList JSON-LD — nothing is typed twice.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Content {

	/** Mapping fields offered for each kind: key => label. */
	public static function room_fields() {
		return array(
			'name'        => 'Room name',
			'description' => 'Description',
			'images'      => 'Photos',
			'occupancy'   => 'Max guests',
			'size'        => 'Room size',
			'bed'         => 'Bed type',
			'view'        => 'View',
			'amenities'   => 'Amenities',
			'price'       => 'Price from (optional)',
			'price_unit'  => 'Price unit (per room per night …)',
			'tax'         => 'Tax in the price (yes/no, included/excluded)',
			'bedrooms'    => 'Number of bedrooms',
			'bathrooms'   => 'Number of bathrooms',
			'beds'        => 'Number of beds',
			'category'    => 'Room category',
		);
	}

	public static function offer_fields() {
		return array(
			'name'           => 'Offer name',
			'description'    => 'Description',
			'image'          => 'Image',
			'price'          => 'Price',
			'currency'       => 'Currency',
			'price_unit'     => 'Price unit (per room per night …)',
			'tax_included'   => 'Tax included (yes/no field)',
			'inclusions'     => 'Inclusions',
			'category'       => 'Category',
			'booking_period' => 'Booking period (book by …)',
			'stay_period'    => 'Stay period (valid for stays …)',
			'rooms'          => 'Rooms in this offer (relationship)',
			'book_from'      => 'Book from (date)',
			'book_until'     => 'Book until (date)',
			'stay_from'      => 'Stay from (date)',
			'stay_until'     => 'Stay until (date)',
			'min_nights'     => 'Minimum nights',
			'advance_days'   => 'Book at least … days ahead',
			'promo_code'     => 'Promo code',
			'booking_url'    => 'Booking link',
		);
	}

	public static function defaults() {
		return array(
			'rooms'  => array(
				'post_type' => '',
				'type'      => 'HotelRoom',
				'size_unit' => 'sqm',
				'list_page' => 0,
				'map'       => array( 'name' => 'title' ),
			),
			'offers' => array(
				'post_type'    => '',
				'currency'     => 'THB',
				'hide_expired' => 1,
				'list_page'    => 0,
				'map'          => array( 'name' => 'title', 'image' => 'thumbnail' ),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Sources (what a mapping can point to)
	 * ------------------------------------------------------------------ */

	/** Public post types that could hold rooms or offers. */
	public static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, array( 'attachment', 'elementor_library', 'e-floating-buttons' ), true ) ) {
				continue;
			}
			$out[ $pt->name ] = $pt->labels->name . ' (' . $pt->name . ')';
		}
		return $out;
	}

	/** Custom-field keys used by a post type (non-hidden), most used first. */
	public static function meta_keys( $post_type ) {
		$keys = self::all_meta_keys( $post_type );
		$keys = array_filter( $keys, function ( $k ) use ( $keys ) { // Cells of a repeater are not fields of their own.
			return ! ( preg_match( '/^(.+?)_\d+_/', $k, $m ) && in_array( $m[1], $keys, true ) );
		} );
		foreach ( self::acf_fields( $post_type ) as $f ) { // Fields nobody has filled in yet.
			if ( ! in_array( $f['name'], $keys, true ) ) {
				$keys[] = $f['name'];
			}
		}
		sort( $keys );
		return $keys;
	}

	/** ACF fields shown on a post type (needs ACF). */
	public static function acf_fields( $post_type ) {
		static $cache = array();
		if ( isset( $cache[ $post_type ] ) ) {
			return $cache[ $post_type ];
		}
		$out = array();
		if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
			foreach ( acf_get_field_groups( array( 'post_type' => $post_type ) ) as $g ) {
				foreach ( (array) acf_get_fields( $g ) as $f ) {
					if ( is_array( $f ) && ! empty( $f['name'] ) && ! in_array( $f['type'], array( 'tab', 'message', 'accordion', 'group', 'clone', 'flexible_content' ), true ) ) {
						$out[] = $f;
					}
				}
			}
		}
		$cache[ $post_type ] = $out;
		return $out;
	}

	/** Custom fields with a value on at least one post of the type. */
	public static function filled_keys( $post_type ) {
		global $wpdb;
		return (array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_key FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE p.post_type = %s AND p.post_status IN ('publish','future','draft','private') AND pm.meta_value <> '' AND pm.meta_value <> 'a:0:{}' AND pm.meta_key NOT LIKE %s",
				$post_type,
				$wpdb->esc_like( '_' ) . '%'
			)
		);
	}

	/** Every custom-field key saved on a post type, cells of repeaters included. */
	public static function all_meta_keys( $post_type ) {
		static $cache = array();
		if ( isset( $cache[ $post_type ] ) ) {
			return $cache[ $post_type ];
		}
		global $wpdb;
		$keys = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT pm.meta_key FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE p.post_type = %s AND p.post_status IN ('publish','future','draft','private') AND pm.meta_key NOT LIKE %s
				 GROUP BY pm.meta_key ORDER BY COUNT(*) DESC, pm.meta_key LIMIT 2000",
				$post_type,
				$wpdb->esc_like( '_' ) . '%'
			)
		);
		$skip = '/^(rank_math_|yoast|_?elementor|copied_media_ids|referenced_media_ids|wpml|_wp_)/';
		$keys = array_values( array_filter( (array) $keys, function ( $k ) use ( $skip ) {
			return ! preg_match( $skip, $k );
		} ) );
		$cache[ $post_type ] = $keys;
		return $keys;
	}

	/** Grouped choices for a post type: value => label. */
	public static function sources( $post_type ) {
		$groups = array(
			'Post' => array(
				'title'     => 'Title',
				'excerpt'   => 'Excerpt',
				'content'   => 'Content',
				'thumbnail' => 'Featured image',
			),
		);
		if ( ! $post_type || ! post_type_exists( $post_type ) ) {
			return $groups;
		}
		$tax = array();
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $t ) {
			if ( in_array( $t->name, array( 'post_format', 'translation_priority' ), true ) ) {
				continue;
			}
			$tax[ 'tax:' . $t->name ] = $t->labels->name . ' (' . $t->name . ')';
		}
		if ( $tax ) {
			$groups['Taxonomies'] = $tax;
		}
		$fields = array();
		foreach ( self::meta_keys( $post_type ) as $k ) {
			$label = $k;
			if ( function_exists( 'acf_get_field' ) ) {
				$f = acf_get_field( $k );
				if ( is_array( $f ) && ! empty( $f['label'] ) ) {
					$label = $f['label'] . ' (' . $k . ', ' . $f['type'] . ')';
				}
			}
			$fields[ 'meta:' . $k ] = $label;
		}
		if ( $fields ) {
			$groups['Custom fields'] = $fields;
		}
		return $groups;
	}

	/** Best guesses for each mapping field, from the field and taxonomy names. */
	public static function guess( $post_type, $kind ) {
		$keys  = self::meta_keys( $post_type );
		$taxes = array_keys( get_object_taxonomies( $post_type, 'objects' ) );
		$find  = function ( $patterns, $list, $prefix, $not = '' ) {
			foreach ( (array) $patterns as $re ) {
				foreach ( $list as $k ) {
					if ( preg_match( $re, $k ) && ( ! $not || ! preg_match( $not, $k ) ) ) {
						return $prefix . $k;
					}
				}
			}
			return '';
		};
		// What the site has filled in wins over a field that exists but is empty everywhere.
		$filled = array_values( array_intersect( $keys, self::filled_keys( $post_type ) ) );
		$used   = array_values( array_filter( $taxes, function ( $x ) {
			$terms = get_terms( array( 'taxonomy' => $x, 'hide_empty' => true, 'number' => 1, 'fields' => 'ids' ) );
			return $terms && ! is_wp_error( $terms );
		} ) );
		$m = function ( $p, $not = '' ) use ( $find, $keys, $filled ) {
			$hit = $find( $p, $filled, 'meta:', $not );
			return $hit ? $hit : $find( $p, $keys, 'meta:', $not );
		};
		$t = function ( $p ) use ( $find, $taxes, $used ) {
			$hit = $find( $p, $used, 'tax:' );
			return $hit ? $hit : $find( $p, $taxes, 'tax:' );
		};

		if ( 'rooms' === $kind ) {
			$g = array(
				'name'        => 'title',
				'description' => $m( array( '/^room_description$/', '/description$/', '/details$/' ), '/short|meta|seo/' ),
				'images'      => $m( array( '/gallery/', '/(room_)?images$/', '/photos?$/', '/add_photo/' ) ),
				'occupancy'   => $m( array( '/occupan/', '/max_?(guest|person|people|pax)/', '/^guests?$/', '/guest/', '/capacity|pax/' ) ),
				'size'        => $m( array( '/^room_(size|space)$/', '/(size|space|area|sqm)/' ), '/_ft|sqft|feet/' ),
				'bed'         => $t( array( '/bed/' ) ) ? $t( array( '/bed/' ) ) : $m( array( '/bed/' ) ),
				'view'        => $t( array( '/view/' ) ) ? $t( array( '/view/' ) ) : $m( array( '/^(room_)?view$/' ) ),
				'amenities'   => $t( array( '/amenit/', '/facilit|feature/' ) ) ? $t( array( '/amenit/', '/facilit|feature/' ) ) : $m( array( '/^(room_)?amenit/' ), '/icon|image|additional/' ),
				'price'       => $m( array( '/^(room_)?price$/', '/price_from|starting_price|from_price/' ) ),
				'price_unit'  => $m( array( '/price_(unit|suffix)|per_night/' ) ),
				'tax'         => $m( array( '/(^|_)tax/' ) ),
				'bedrooms'    => $m( array( '/bedrooms?$/' ) ),
				'bathrooms'   => $m( array( '/bathrooms?$/' ) ),
				'beds'        => $m( array( '/(^|_)(beds|number_of_beds|bed_count)$/' ) ),
				'category'    => $t( array( '/room.?(cat|type)|categor/' ) ),
			);
			if ( ! $g['description'] ) {
				$g['description'] = 'excerpt';
			}
			if ( ! $g['images'] ) {
				$g['images'] = 'thumbnail';
			}
			return $g;
		}

		$g = array(
			'name'           => 'title',
			'description'    => $m( array( '/^offer_details$/', '/^(offer_)?description$/', '/short_description/', '/details$/' ) ),
			'image'          => 'thumbnail',
			'price'          => $m( array( '/^offer_price$/', '/^price$/', '/price$/' ), '/prefix|suffix|currency|discount|rate/' ),
			'currency'       => $m( array( '/currency/' ) ),
			'price_unit'     => $m( array( '/^offer_price_suffix$/', '/price_suffix/', '/per_night|price_unit/' ) ),
			'tax_included'   => $m( array( '/tax/' ) ),
			'inclusions'     => $t( array( '/inclusion|include/' ) ) ? $t( array( '/inclusion|include/' ) ) : $m( array( '/inclusion|includes/' ) ),
			'category'       => $t( array( '/offer.?cat/', '/categor/' ) ),
			'booking_period' => $m( array( '/booking_period/', '/book(ing)?_(by|window|dates?)/' ) ),
			'stay_period'    => $m( array( '/stay_period/', '/valid_(through|until|to)/', '/stay_dates?/' ) ),
			'rooms'          => $m( array( '/^(offer_)?rooms?$/', '/related_rooms?|room_types?/' ) ),
			'book_from'      => $m( array( '/book(ing)?_(from|start)/' ) ),
			'book_until'     => $m( array( '/book(ing)?_(until|end|to)$/' ) ),
			'stay_from'      => $m( array( '/stay_(from|start)/' ) ),
			'stay_until'     => $m( array( '/stay_(until|end|to)$/' ) ),
			'min_nights'     => $m( array( '/min(imum)?_(nights?|stay)/' ) ),
			'advance_days'   => $m( array( '/advance/' ) ),
			'promo_code'     => $m( array( '/promo(tion)?_?code|coupon/' ) ),
			'booking_url'    => $m( array( '/book.*(url|link)/', '/primary_button_url/' ) ),
		);
		if ( in_array( 'price_discount_rate', $keys, true ) && ( ! $g['price'] || ! in_array( substr( $g['price'], 5 ), $filled, true ) ) ) {
			$g['price'] = 'meta:price_discount_rate';
		}
		if ( ! $g['description'] ) {
			$g['description'] = 'excerpt';
		}
		return $g;
	}

	/* ---------------------------------------------------------------------
	 * Reading values
	 * ------------------------------------------------------------------ */

	/** First field that fits each pattern list; array( 'tax' => pattern ) looks in the taxonomies. $only limits the choice. */
	public static function pick( $post_type, $want, $only = array() ) {
		$keys  = self::meta_keys( $post_type );
		$taxes = array_keys( get_object_taxonomies( $post_type, 'objects' ) );
		$out   = array();
		foreach ( $want as $k => $res ) {
			$out[ $k ] = '';
			foreach ( $res as $where => $re ) {
				$from = 'tax' === $where ? $taxes : ( isset( $only[ $k ] ) ? $only[ $k ] : $keys );
				$hit  = preg_grep( $re, $from );
				if ( $hit ) {
					$out[ $k ] = ( 'tax' === $where ? 'tax:' : 'meta:' ) . reset( $hit );
					break;
				}
			}
		}
		return $out;
	}

	/** One value as saved (dates, yes/no). */
	public static function value( $post_id, $source ) {
		return self::raw( $post_id, $source );
	}

	/** A single date in a field (date picker or text) as Y-m-d, or ''. */
	public static function date( $post_id, $source ) {
		if ( ! $source ) {
			return '';
		}
		list( $a, $b ) = self::dates( self::raw_text( $post_id, $source ) );
		return (string) ( $b ? $b : $a );
	}

	/** Text of a multi-line field as a list; terms and list fields too. */
	public static function text_lines( $post_id, $source ) {
		$v = self::raw( $post_id, $source );
		return is_string( $v ) ? WPPHI_Extra::lines( $v ) : self::lists( $post_id, $source );
	}

	/** Raw value for a source; arrays for lists. */
	private static function raw( $post_id, $source ) {
		$source = (string) $source;
		if ( '' === $source ) {
			return null;
		}
		switch ( $source ) {
			case 'title':
				return html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
			case 'excerpt':
				return has_excerpt( $post_id ) ? get_post_field( 'post_excerpt', $post_id ) : '';
			case 'content':
				return get_post_field( 'post_content', $post_id );
			case 'thumbnail':
				return get_post_thumbnail_id( $post_id );
		}
		if ( 0 === strpos( $source, 'tax:' ) ) {
			$terms = get_the_terms( $post_id, substr( $source, 4 ) );
			return is_array( $terms ) ? $terms : array();
		}
		if ( 0 === strpos( $source, 'meta:' ) ) {
			$key = substr( $source, 5 );
			if ( function_exists( 'get_field_object' ) ) {
				$fo = get_field_object( $key, $post_id, true, true );
				if ( is_array( $fo ) && array_key_exists( 'value', $fo ) ) {
					return self::from_acf( $fo, $post_id );
				}
			}
			return maybe_unserialize( get_post_meta( $post_id, $key, true ) );
		}
		return null;
	}

	/** ACF value by field type, as plain values / WP objects. */
	private static function from_acf( $fo, $post_id ) {
		$v = $fo['value'];
		switch ( $fo['type'] ) {
			case 'taxonomy':
				$out = array();
				foreach ( (array) $v as $t ) {
					$t = is_object( $t ) ? $t : get_term( (int) $t, isset( $fo['taxonomy'] ) ? $fo['taxonomy'] : '' );
					if ( $t && ! is_wp_error( $t ) ) {
						$out[] = $t;
					}
				}
				return $out;
			case 'date_picker':
			case 'date_time_picker':
				// The stored value (Ymd / Y-m-d H:i:s) is easier to read than the display format.
				return get_post_meta( $post_id, $fo['name'], true );
			case 'true_false':
				return (bool) $v;
			case 'select':
			case 'checkbox':
			case 'radio':
			case 'button_group':
				$out = array();
				foreach ( (array) $v as $x ) {
					$out[] = is_array( $x ) ? ( isset( $x['label'] ) ? $x['label'] : reset( $x ) ) : $x;
				}
				return 'checkbox' === $fo['type'] || ! empty( $fo['multiple'] ) ? $out : ( $out ? $out[0] : '' );
			case 'repeater':
				$out = array();
				foreach ( (array) $v as $row ) {
					foreach ( (array) $row as $cell ) {
						if ( is_scalar( $cell ) && '' !== trim( (string) $cell ) && ! is_numeric( $cell ) ) {
							$out[] = (string) $cell;
							break;
						}
					}
				}
				return $out;
			default:
				return $v;
		}
	}

	private static function clean( $s ) {
		$s = html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $s ) );
	}

	/** Text value (lists joined). */
	public static function text( $post_id, $source ) {
		$list = self::lists( $post_id, $source );
		return $list ? implode( ', ', $list ) : '';
	}

	/** List of text values (terms, select options, repeater rows, lines). */
	public static function lists( $post_id, $source ) {
		$v = self::raw( $post_id, $source );
		if ( null === $v || '' === $v || false === $v ) {
			return array();
		}
		$out = array();
		foreach ( is_array( $v ) ? $v : array( $v ) as $x ) {
			if ( $x instanceof WP_Term ) {
				$out[] = self::clean( $x->name );
			} elseif ( $x instanceof WP_Post ) {
				$out[] = self::clean( $x->post_title );
			} elseif ( is_array( $x ) ) {
				$out[] = self::clean( isset( $x['label'] ) ? $x['label'] : ( isset( $x['name'] ) ? $x['name'] : ( isset( $x['title'] ) ? $x['title'] : '' ) ) );
			} elseif ( is_scalar( $x ) ) {
				$out[] = self::clean( $x );
			}
		}
		return array_values( array_filter( $out, 'strlen' ) );
	}

	/** lists() for names: a bare number is the ID of a term whose field ACF can't read here (seen on WPML translations), not a name. */
	private static function names( $post_id, $source ) {
		return array_values( array_filter( self::lists( $post_id, $source ), function ( $x ) { return ! is_numeric( $x ); } ) );
	}

	/** Image URLs (featured image, ACF image / gallery, attachment ids or URLs). */
	public static function images( $post_id, $source, $max = 10 ) {
		$v    = self::raw( $post_id, $source );
		$urls = array();
		foreach ( is_array( $v ) && ! isset( $v['url'] ) ? $v : array( $v ) as $x ) {
			$u = '';
			if ( is_array( $x ) && ! empty( $x['url'] ) ) {
				$u = $x['url'];
			} elseif ( is_numeric( $x ) && (int) $x > 0 ) {
				$u = wp_get_attachment_image_url( (int) $x, 'full' );
			} elseif ( is_string( $x ) && preg_match( '#^https?://#', $x ) ) {
				$u = $x;
			}
			if ( $u ) {
				$urls[] = $u;
			}
			if ( count( $urls ) >= $max ) {
				break;
			}
		}
		return array_values( array_unique( $urls ) );
	}

	/** Post IDs from a relationship / post-object field. */
	public static function post_ids( $post_id, $source ) {
		$v   = self::raw( $post_id, $source );
		$ids = array();
		foreach ( is_array( $v ) ? $v : array( $v ) as $x ) {
			if ( $x instanceof WP_Post ) {
				$ids[] = $x->ID;
			} elseif ( is_numeric( $x ) && (int) $x > 0 ) {
				$ids[] = (int) $x;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/* ---------------------------------------------------------------------
	 * Parsers
	 * ------------------------------------------------------------------ */

	/** First number in a text: "64 sq.m." → 64, "THB 3,800" → 3800. */
	public static function number( $text, $measure = false ) {
		if ( is_int( $text ) || is_float( $text ) ) {
			return $text;
		}
		return preg_match( '/' . self::NUMBER . '/u', (string) $text, $m ) ? self::amount( $m[0], $measure ) : null;
	}

	/** A number as people write it: 1430, 1,430, 1.430 (German), 1’430 (Swiss), 1 430 with a fixed space (French). */
	const NUMBER = '\d+(?:[.,\'’\x{A0}\x{202F}]\d+)*';

	/**
	 * One written number as a number. "1.430" → 1430, "1.430,50" → 1430.5, "25,5" → 25.5.
	 * With $measure a point is always a decimal point: a ceiling of "3.250 m" → 3.25.
	 */
	public static function amount( $n, $measure = false ) {
		$sep = $measure ? ',' : '[.,\'’\x{A0}\x{202F}]';
		if ( preg_match( '/^([1-9]\d{0,2}(?:(' . $sep . ')\d{3})(?:\2\d{3})*)(?:[.,](\d{1,2}))?$/u', $n, $m ) ) {
			return 0 + ( preg_replace( '/\D/u', '', $m[1] ) . ( isset( $m[3] ) ? '.' . $m[3] : '' ) );
		}
		if ( preg_match( '/^(\d+),(\d{1,2})$/', $n, $m ) ) {
			return 0 + "$m[1].$m[2]";
		}
		return preg_match( '/^\d[\d,]*(?:\.\d+)?/', $n, $m ) ? 0 + str_replace( ',', '', $m[0] ) : null;
	}

	/** Price in a text. A percentage is not a price: "15% off" → null, "THB 1,300++" → 1300. */
	public static function price( $text ) {
		if ( is_int( $text ) || is_float( $text ) ) {
			return $text;
		}
		$text = preg_replace( '/\d[\d,.]*\s*%/', '', (string) $text );
		$text = preg_replace( '/(?<![\d.,])(\d{1,3}) (?=\d{3}(?!\d))/', '$1,', $text ); // "1 430 THB" (French).
		return self::number( $text );
	}

	/**
	 * Most guests a room takes: "2 Adults + 1 Child, 3 Adults" → 3; "2+" → 2; "Up to 4 guests" → 4.
	 */
	public static function occupancy( $text ) {
		if ( is_numeric( $text ) ) {
			return (int) $text;
		}
		// Ages are not guests: "3 adults and 1 child aged 5–11 years" → 4.
		$no_ages = preg_replace( array( '/\d+\s*(?:-|–|—|to)\s*\d+(?=\s*(?:years?|yrs?|y\.?o|ans|jahre?n?|ปี|ขวบ|שנים|岁|歲))/iu', '/(?:aged?|under|below|over|อายุ|âgée?s?(?: de)?|alter(?: von)?|im alter von|בגיל(?:אי)?|גיל(?:אי)?)\s*\d+(?:\s*(?:-|–|—|to|à|bis)\s*\d+)?/iu', '/\d+\s*(?:years?|yrs?|ans\b|jahre?n?|ปี|ขวบ|שנים|岁|歲)/iu' ), '', (string) $text );
		$text    = preg_match( '/\d/', (string) $no_ages ) ? $no_ages : $text;
		$text    = preg_replace( array( '/\bone\b|אחד/iu', '/\d+\s*(?:-|–|—)\s*(\d+)/u' ), array( '1', '$1' ), (string) $text ); // "one child", "2–3 guests".
		$max     = 0;
		foreach ( preg_split( '/,|;|\/|\bor\b|\|/i', (string) $text ) as $part ) {
			preg_match_all( '/\d+/', $part, $m );
			$max = max( $max, array_sum( array_map( 'intval', $m[0] ) ) );
		}
		return $max ? $max : null;
	}

	/** 3-letter currency code in a text, or ''. */
	public static function currency( $text ) {
		$text = strtoupper( (string) $text );
		$sym  = array( '฿' => 'THB', '$' => 'USD', '€' => 'EUR', '£' => 'GBP', '¥' => 'JPY' );
		if ( preg_match( '/\b([A-Z]{3})\b/', $text, $m ) ) {
			return $m[1];
		}
		foreach ( $sym as $s => $c ) {
			if ( false !== strpos( $text, $s ) ) {
				return $c;
			}
		}
		return '';
	}

	/**
	 * Dates in a text, as array( start, end ) in Y-m-d (either may be null).
	 * Reads "16 April – 31 October 2027", "Now to 19 Dec 2026", "1 Jan - 31 Mar 2027", "2027-01-31",
	 * "31/01/2027", ACF's "20270131". Text with no date (e.g. "At least 14 days before arrival") gives nulls.
	 */
	public static function dates( $text ) {
		$text = self::clean( is_array( $text ) ? implode( ' ', $text ) : (string) $text );
		if ( '' === $text ) {
			return array( null, null );
		}
		if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $text, $m ) ) {
			$d = self::ymd( $m[1], $m[2], $m[3] );
			return array( null, $d );
		}
		$months = array(
			'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
			'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
		);
		$mon  = '(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?';
		$found = array();
		$take  = function ( $pos, $len, $y, $mo, $d ) use ( &$found ) {
			foreach ( $found as $f ) {
				if ( $pos < $f['pos'] + $f['len'] && $f['pos'] < $pos + $len ) {
					return; // overlaps a date already found
				}
			}
			$found[] = array( 'pos' => $pos, 'len' => $len, 'y' => $y, 'm' => (int) $mo, 'd' => (int) $d );
		};
		// "1 – 20 Apr 2026": a day range sharing one month.
		if ( preg_match_all( '/\b(\d{1,2})\s*(?:-|–|—|to|until)\s*(\d{1,2})(?:st|nd|rd|th)?\s+' . $mon . '(?:,?\s+(\d{4}))?/iu', $text, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				$y  = isset( $x[4] ) && '' !== $x[4][0] ? (int) $x[4][0] : null;
				$mo = $months[ strtolower( substr( $x[3][0], 0, 3 ) ) ];
				$take( $x[1][1], strlen( $x[1][0] ), $y, $mo, $x[1][0] );
				$take( $x[2][1], $x[0][1] + strlen( $x[0][0] ) - $x[2][1], $y, $mo, $x[2][0] );
			}
		}
		if ( preg_match_all( '/(\d{4})-(\d{1,2})-(\d{1,2})/', $text, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				$take( $x[0][1], strlen( $x[0][0] ), (int) $x[1][0], $x[2][0], $x[3][0] );
			}
		}
		if ( preg_match_all( '/\b(\d{1,2})[\/.](\d{1,2})[\/.](\d{2,4})\b/', $text, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				$y = (int) $x[3][0];
				$take( $x[0][1], strlen( $x[0][0] ), $y < 100 ? 2000 + $y : $y, $x[2][0], $x[1][0] );
			}
		}
		if ( preg_match_all( '/\b(\d{1,2})(?:st|nd|rd|th)?\s+' . $mon . '(?:,?\s+(\d{4}))?/i', $text, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				$take( $x[0][1], strlen( $x[0][0] ), isset( $x[3] ) && '' !== $x[3][0] ? (int) $x[3][0] : null, $months[ strtolower( substr( $x[2][0], 0, 3 ) ) ], $x[1][0] );
			}
		}
		if ( preg_match_all( '/\b' . $mon . '\s+(\d{1,2})(?:st|nd|rd|th)?(?!\d)(?:,?\s+(\d{4}))?/i', $text, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				$take( $x[0][1], strlen( $x[0][0] ), isset( $x[3] ) && '' !== $x[3][0] ? (int) $x[3][0] : null, $months[ strtolower( substr( $x[1][0], 0, 3 ) ) ], $x[2][0] );
			}
		}
		if ( ! $found ) {
			return array( null, null );
		}
		usort(
			$found,
			function ( $a, $b ) {
				return $a['pos'] - $b['pos'];
			}
		);
		// Missing years come from the next date that has one ("16 April – 31 October 2027"), else this year.
		$next = (int) wp_date( 'Y' );
		for ( $i = count( $found ) - 1; $i >= 0; $i-- ) {
			if ( null === $found[ $i ]['y'] ) {
				$found[ $i ]['y'] = $next;
				if ( $i < count( $found ) - 1 && ( $found[ $i ]['m'] * 100 + $found[ $i ]['d'] ) > ( $found[ $i + 1 ]['m'] * 100 + $found[ $i + 1 ]['d'] ) && $found[ $i + 1 ]['y'] === $next ) {
					$found[ $i ]['y'] = $next - 1; // "1 Nov – 31 Mar 2027"
				}
			}
			$next = $found[ $i ]['y'];
		}
		$dates = array();
		foreach ( $found as $f ) {
			$d = self::ymd( $f['y'], $f['m'], $f['d'] );
			if ( $d ) {
				$dates[] = $d;
			}
		}
		if ( ! $dates ) {
			return array( null, null );
		}
		if ( count( $dates ) >= 2 ) {
			return array( $dates[0], end( $dates ) );
		}
		$before = substr( $text, 0, $found[0]['pos'] );
		if ( preg_match( '/\b(from|starting|start|after|begins?|since)\b\s*$/i', $before ) ) {
			return array( $dates[0], null );
		}
		return array( null, $dates[0] );
	}

	private static function ymd( $y, $m, $d ) {
		return checkdate( (int) $m, (int) $d, (int) $y ) ? sprintf( '%04d-%02d-%02d', $y, $m, $d ) : null;
	}

	/* ---------------------------------------------------------------------
	 * Schema nodes
	 * ------------------------------------------------------------------ */

	public static function settings( $kind ) {
		$s = WPPHI_Settings::get();
		return $s[ $kind ];
	}

	public static function room_id( $post_id ) {
		return get_permalink( $post_id ) . '#hotelroom';
	}

	public static function offer_id( $post_id ) {
		return get_permalink( $post_id ) . '#offer';
	}

	private static function src( $cfg, $key ) {
		return isset( $cfg['map'][ $key ] ) ? (string) $cfg['map'][ $key ] : '';
	}

	/** HotelRoom node for a room post. Keys listed in _own are replaced in SEO-plugin nodes with the same @id. */
	public static function room_node( $post_id ) {
		$c    = self::settings( 'rooms' );
		$node = array(
			'@type'            => $c['type'] ? $c['type'] : 'HotelRoom',
			'@id'              => self::room_id( $post_id ),
			'name'             => self::text( $post_id, self::src( $c, 'name' ) ? self::src( $c, 'name' ) : 'title' ),
			'url'              => get_permalink( $post_id ),
			'containedInPlace' => array( '@id' => WPPHI_Schema::hotel_id() ),
		);
		$desc = self::text( $post_id, self::src( $c, 'description' ) );
		if ( $desc ) {
			$node['description'] = $desc;
		}
		$img = self::images( $post_id, self::src( $c, 'images' ) );
		if ( ! $img && 'thumbnail' !== self::src( $c, 'images' ) ) {
			$img = self::images( $post_id, 'thumbnail' );
		}
		if ( $img ) {
			$node['image'] = $img;
		}
		$occ = self::occupancy( self::text( $post_id, self::src( $c, 'occupancy' ) ) );
		if ( $occ ) {
			$node['occupancy'] = array(
				'@type'    => 'QuantitativeValue',
				'maxValue' => $occ,
				'unitCode' => 'C62',
			);
		}
		$size = self::number( self::text( $post_id, self::src( $c, 'size' ) ), true );
		if ( $size ) {
			$node['floorSize'] = array(
				'@type'    => 'QuantitativeValue',
				'value'    => $size,
				'unitCode' => 'sqft' === $c['size_unit'] ? 'FTK' : 'MTK',
			);
		}
		$beds = self::names( $post_id, self::src( $c, 'bed' ) );
		if ( $beds ) {
			$node['bed'] = array();
			foreach ( $beds as $b ) {
				$node['bed'][] = array(
					'@type'     => 'BedDetails',
					'typeOfBed' => $b,
				);
			}
		}
		$features = array_merge( self::names( $post_id, self::src( $c, 'view' ) ), self::names( $post_id, self::src( $c, 'amenities' ) ) );
		if ( $features ) {
			$node['amenityFeature'] = array();
			foreach ( array_unique( $features ) as $f ) {
				$node['amenityFeature'][] = array(
					'@type' => 'LocationFeatureSpecification',
					'name'  => $f,
					'value' => true,
				);
			}
		}
		foreach ( array( 'bedrooms' => 'numberOfBedrooms', 'bathrooms' => 'numberOfBathroomsTotal' ) as $f => $prop ) {
			$x = (int) self::number( self::text( $post_id, self::src( $c, $f ) ) );
			if ( $x ) {
				$node[ $prop ] = $x;
			}
		}
		$x = (int) self::number( self::text( $post_id, self::src( $c, 'beds' ) ) );
		if ( $x && isset( $node['bed'] ) && 1 === count( $node['bed'] ) ) {
			$node['bed'][0]['numberOfBeds'] = $x;
		}
		$x = self::names( $post_id, self::src( $c, 'category' ) );
		if ( $x ) {
			$node['accommodationCategory'] = $x[0];
		}
		$rate = self::room_rate( $post_id );
		if ( $rate && ! WPPHI_Extra::full() ) {
			$node['offers'] = array( '@type' => 'Offer' ) + $rate;
		}
		if ( WPPHI_Extra::full() ) { // The price is an Offer of its own (rate_node): a room is a Place, which has no "offers".
			$pets = WPPHI_Settings::hotel( 'pets' );
			if ( in_array( $pets, array( 'yes', 'no' ), true ) ) {
				$node['petsAllowed'] = 'yes' === $pets;
			}
			if ( WPPHI_Site_Info::on() && WPPHI_Site_Info::get( 'policy_smoking_allowed' ) ) {
				$node['smokingAllowed'] = 'yes' === WPPHI_Site_Info::get( 'policy_smoking_allowed' );
			}
			if ( WPPHI_Settings::hotel( 'booking_url' ) ) {
				$node['potentialAction'] = WPPHI_Extra::reserve( WPPHI_Settings::hotel( 'booking_url' ) );
			}
		}
		$node['_own'] = array( 'description', 'image', 'occupancy', 'floorSize', 'bed', 'amenityFeature', 'containedInPlace', 'isPartOf', 'offers' );
		return apply_filters( 'wpphi_room_schema', $node, $post_id );
	}

	/** price, priceCurrency and, when a unit or tax field is chosen, priceSpecification. */
	private static function room_rate( $post_id ) {
		$c     = self::settings( 'rooms' );
		$price = self::price( self::text( $post_id, self::src( $c, 'price' ) ) );
		if ( ! $price ) {
			return array();
		}
		$cur  = WPPHI_Settings::get()['offers']['currency'] ? WPPHI_Settings::get()['offers']['currency'] : 'THB';
		$cur  = WPPHI_Extra::full() ? WPPHI_Extra::currency( $cur ) : $cur;
		$unit = self::text( $post_id, self::src( $c, 'price_unit' ) );
		$tax  = self::src( $c, 'tax' ) ? WPPHI_Extra::tax( self::raw( $post_id, self::src( $c, 'tax' ) ) ) : null;
		$out  = array( 'price' => $price, 'priceCurrency' => $cur );
		if ( $unit || null !== $tax || WPPHI_Extra::full() ) {
			$out['priceSpecification'] = WPPHI_Extra::price_spec( $price, $cur, $tax, $unit );
		}
		return $out;
	}

	/** "Price from" of a room as an Offer about the room, or null. */
	public static function rate_node( $post_id ) {
		$rate = self::room_rate( $post_id );
		if ( ! $rate ) {
			return null;
		}
		$c    = self::settings( 'rooms' );
		$name = self::text( $post_id, self::src( $c, 'name' ) ? self::src( $c, 'name' ) : 'title' );
		$book = WPPHI_Settings::hotel( 'booking_url' );
		return array(
			'@type'        => 'Offer',
			'@id'          => get_permalink( $post_id ) . '#rate',
			'name'         => $name . ' – price from',
			'url'          => $book ? $book : get_permalink( $post_id ),
			'availability' => 'https://schema.org/InStock',
			'itemOffered'  => self::room_ref( $post_id, $name ),
			'seller'       => WPPHI_Extra::hotel_ref(),
		) + $rate;
	}

	/** A room as the thing an offer is about (offers are about products or services, hence both types). */
	private static function room_ref( $post_id, $name ) {
		$c = self::settings( 'rooms' );
		return array( '@type' => array( $c['type'] ? $c['type'] : 'HotelRoom', 'Product' ), '@id' => self::room_id( $post_id ), 'name' => $name, 'url' => get_permalink( $post_id ) );
	}

	/**
	 * A room's facts for display (Room Compare), read through the same mapping as its schema.
	 *
	 * @return array name, url, image, guests (text as written), guests_max, size, bed[], view[], amenities[], price
	 */
	public static function room_facts( $post_id ) {
		$c   = self::settings( 'rooms' );
		$img = self::images( $post_id, self::src( $c, 'images' ), 1 );
		if ( ! $img ) {
			$img = self::images( $post_id, 'thumbnail', 1 );
		}
		$guests = self::text( $post_id, self::src( $c, 'occupancy' ) );
		return array(
			'id'         => (int) $post_id,
			'name'       => self::text( $post_id, self::src( $c, 'name' ) ? self::src( $c, 'name' ) : 'title' ),
			'url'        => get_permalink( $post_id ),
			'image_id'   => (int) get_post_thumbnail_id( $post_id ),
			'image'      => $img ? $img[0] : '',
			'guests'     => $guests,
			'guests_max' => self::occupancy( $guests ),
			'size'       => self::number( self::text( $post_id, self::src( $c, 'size' ) ), true ),
			'size_unit'  => $c['size_unit'],
			'bed'        => self::names( $post_id, self::src( $c, 'bed' ) ),
			'view'       => self::names( $post_id, self::src( $c, 'view' ) ),
			'amenities'  => self::names( $post_id, self::src( $c, 'amenities' ) ),
			'price'      => self::price( self::text( $post_id, self::src( $c, 'price' ) ) ),
		);
	}

	/** Room posts for pickers: id => title. */
	public static function room_choices() {
		$out = array();
		foreach ( self::list_posts( 'rooms' ) as $id ) {
			$out[ $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		}
		return $out;
	}

	/** Offer dates: array( validFrom, validThrough, availabilityStarts, availabilityEnds ). */
	public static function offer_dates( $post_id ) {
		$c                = self::settings( 'offers' );
		list( $bf, $bt )  = self::dates( self::src( $c, 'booking_period' ) ? self::raw_text( $post_id, self::src( $c, 'booking_period' ) ) : '' );
		list( $sf, $st )  = self::dates( self::src( $c, 'stay_period' ) ? self::raw_text( $post_id, self::src( $c, 'stay_period' ) ) : '' );
		if ( function_exists( 'wppe_get_expiry' ) ) {
			$exp = (string) wppe_get_expiry( $post_id );
			if ( '' !== $exp && strtotime( $exp ) ) {
				$bt = gmdate( 'Y-m-d', strtotime( $exp ) );
			}
		}
		$own = array();
		foreach ( array( 'book_from', 'book_until', 'stay_from', 'stay_until' ) as $k ) {
			$own[] = self::date( $post_id, self::src( $c, $k ) );
		}
		return array( $own[0] ? $own[0] : $bf, $own[1] ? $own[1] : $bt, $own[2] ? $own[2] : $sf, $own[3] ? $own[3] : $st );
	}

	private static function raw_text( $post_id, $source ) {
		$v = self::raw( $post_id, $source );
		return is_array( $v ) ? self::text( $post_id, $source ) : (string) $v;
	}

	/** True when the offer can no longer be booked or used. */
	public static function offer_expired( $post_id ) {
		list( , $bt, , $st ) = self::offer_dates( $post_id );
		$today = wp_date( 'Y-m-d' );
		if ( $bt ) {
			return $bt < $today;
		}
		return $st ? $st < $today : false;
	}

	public static function offer_node( $post_id ) {
		$c    = self::settings( 'offers' );
		$node = array(
			'@type'  => 'Offer',
			'@id'    => self::offer_id( $post_id ),
			'name'   => self::text( $post_id, self::src( $c, 'name' ) ? self::src( $c, 'name' ) : 'title' ),
			'url'    => get_permalink( $post_id ),
			'seller' => array( '@id' => WPPHI_Schema::hotel_id() ),
		);
		$desc = self::text( $post_id, self::src( $c, 'description' ) );
		if ( $desc ) {
			$node['description'] = $desc;
		}
		$img = self::images( $post_id, self::src( $c, 'image' ) ? self::src( $c, 'image' ) : 'thumbnail', 3 );
		if ( $img ) {
			$node['image'] = $img;
		}
		$cat = self::text( $post_id, self::src( $c, 'category' ) );
		if ( $cat ) {
			$node['category'] = $cat;
		}

		$text  = self::text( $post_id, self::src( $c, 'price' ) );
		$price = self::price( $text );
		if ( $price ) {
			$cur = self::currency( self::text( $post_id, self::src( $c, 'currency' ) ) );
			if ( ! $cur ) {
				$cur = self::currency( self::text( $post_id, self::src( $c, 'price' ) ) );
			}
			if ( ! $cur ) {
				$cur = $c['currency'] ? $c['currency'] : 'THB';
			}
			$node['price']         = $price;
			$node['priceCurrency'] = $cur;
			$spec                  = array(
				'@type'         => 'UnitPriceSpecification',
				'price'         => $price,
				'priceCurrency' => $cur,
			);
			$unit = self::text( $post_id, self::src( $c, 'price_unit' ) );
			if ( $unit ) {
				$spec['unitText'] = $unit;
			}
			if ( self::src( $c, 'tax_included' ) ) {
				$tax = self::raw( $post_id, self::src( $c, 'tax_included' ) );
				if ( true === $tax || '1' === (string) $tax || 'yes' === strtolower( (string) $tax ) ) {
					$spec['valueAddedTaxIncluded'] = true;
				} elseif ( false === $tax || '0' === (string) $tax || 'no' === strtolower( (string) $tax ) ) {
					$spec['valueAddedTaxIncluded'] = false;
				}
			}
			if ( ! isset( $spec['valueAddedTaxIncluded'] ) && false !== strpos( $text, '++' ) ) { // "THB 1,300++": tax and service are added.
				$spec['valueAddedTaxIncluded'] = false;
			}
			$node['priceSpecification'] = $spec;
		}

		list( $bf, $bt, $sf, $st ) = self::offer_dates( $post_id );
		if ( $bf ) {
			$node['validFrom'] = $bf;
		}
		if ( $bt ) {
			$node['validThrough'] = $bt;
		}
		if ( $sf ) {
			$node['availabilityStarts'] = $sf;
		}
		if ( $st ) {
			$node['availabilityEnds'] = $st;
		}

		$items = array();
		foreach ( self::post_ids( $post_id, self::src( $c, 'rooms' ) ) as $rid ) {
			if ( 'publish' === get_post_status( $rid ) ) {
				$items[] = WPPHI_Extra::full() ? self::room_ref( $rid, self::text( $rid, 'title' ) ) : array( '@id' => self::room_id( $rid ) );
			}
		}
		foreach ( self::lists( $post_id, self::src( $c, 'inclusions' ) ) as $inc ) {
			$items[] = array(
				'@type' => 'Service',
				'name'  => $inc,
			);
		}
		if ( ! $items && WPPHI_Extra::full() ) {
			$items[] = array( '@type' => 'Service', 'name' => $node['name'], 'provider' => WPPHI_Extra::hotel_ref() );
		}
		if ( $items ) {
			$node['itemOffered'] = $items;
		}
		foreach ( array( 'min_nights' => 'eligibleDuration', 'advance_days' => 'advanceBookingRequirement' ) as $f => $prop ) {
			$x = (int) self::number( self::text( $post_id, self::src( $c, $f ) ) );
			if ( $x ) {
				$node[ $prop ] = array( '@type' => 'QuantitativeValue', 'minValue' => $x, 'unitCode' => 'DAY' );
			}
		}
		$x = self::text( $post_id, self::src( $c, 'promo_code' ) );
		if ( $x ) {
			$node['identifier'] = array( '@type' => 'PropertyValue', 'propertyID' => 'promoCode', 'value' => $x );
		}
		$x = self::raw( $post_id, self::src( $c, 'booking_url' ) );
		$x = is_array( $x ) && isset( $x['url'] ) ? $x['url'] : $x;
		if ( is_string( $x ) && WPPHI_Extra::outside( trim( $x ) ) ) {
			$node['potentialAction'] = WPPHI_Extra::reserve( trim( $x ) );
		}
		if ( WPPHI_Extra::full() ) {
			$node['availability'] = 'https://schema.org/InStock';
		}
		$node['_own'] = array( 'description', 'image', 'price', 'priceCurrency', 'priceSpecification', 'validFrom', 'validThrough', 'availabilityStarts', 'availabilityEnds', 'itemOffered', 'seller', 'offeredBy', 'category' );
		return apply_filters( 'wpphi_offer_schema', $node, $post_id );
	}

	/** Published posts of a kind, in the site's order (menu order, then newest). Expired offers left out. */
	public static function list_posts( $kind ) {
		$c = self::settings( $kind );
		if ( ! $c['post_type'] || ! post_type_exists( $c['post_type'] ) ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'        => $c['post_type'],
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'fields'           => 'ids',
				'suppress_filters' => false, // WPML: current language
			)
		);
		if ( 'offers' === $kind && ! empty( $c['hide_expired'] ) ) {
			$ids = array_values( array_filter( $ids, function ( $id ) {
				return ! WPPHI_Content::offer_expired( $id );
			} ) );
		}
		return $ids;
	}

	public static function item_list( $kind, $page_url, $name ) {
		$els = array();
		$i   = 0;
		foreach ( self::list_posts( $kind ) as $id ) {
			$els[] = array(
				'@type'    => 'ListItem',
				'position' => ++$i,
				'url'      => get_permalink( $id ),
				'name'     => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			);
		}
		if ( ! $els ) {
			return null;
		}
		return array(
			'@type'           => 'ItemList',
			'@id'             => strtok( $page_url, '#' ) . '#itemlist',
			'name'            => $name,
			'numberOfItems'   => count( $els ),
			'itemListElement' => $els,
		);
	}

	/**
	 * Nodes for the current request: array( 'add' => nodes, 'remove' => @ids of nodes to drop
	 * from an SEO plugin's graph (expired offers) ).
	 */
	public static function for_request() {
		$out   = array( 'add' => array(), 'remove' => array() );
		$rooms = self::settings( 'rooms' );
		$offer = self::settings( 'offers' );

		if ( $rooms['post_type'] && is_singular( $rooms['post_type'] ) ) {
			$out['add'][] = self::room_node( get_queried_object_id() );
			$rate         = WPPHI_Extra::full() ? self::rate_node( get_queried_object_id() ) : null;
			if ( $rate ) {
				$out['add'][] = $rate;
			}
		} elseif ( $offer['post_type'] && is_singular( $offer['post_type'] ) ) {
			$id = get_queried_object_id();
			if ( ! empty( $offer['hide_expired'] ) && self::offer_expired( $id ) ) {
				$out['remove'][] = self::offer_id( $id );
			} else {
				$out['add'][] = self::offer_node( $id );
			}
		}

		foreach ( array( 'rooms' => $rooms, 'offers' => $offer ) as $kind => $c ) {
			if ( ! $c['post_type'] ) {
				continue;
			}
			$page = (int) $c['list_page'];
			$here = ( $page && is_page() && (int) get_queried_object_id() === (int) apply_filters( 'wpml_object_id', $page, 'page', true ) )
				|| is_post_type_archive( $c['post_type'] );
			if ( $here ) {
				$url  = is_post_type_archive( $c['post_type'] ) ? get_post_type_archive_link( $c['post_type'] ) : get_permalink( get_queried_object_id() );
				$list = self::item_list( $kind, (string) $url, html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' ) );
				if ( $list ) {
					$out['add'][] = $list;
				}
			}
		}
		return $out;
	}

	/** Admin preview: the newest post of each kind. */
	public static function preview( $kind ) {
		$c = self::settings( $kind );
		if ( ! $c['post_type'] || ! post_type_exists( $c['post_type'] ) ) {
			return null;
		}
		$ids = get_posts(
			array(
				'post_type'      => $c['post_type'],
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'fields'         => 'ids',
			)
		);
		if ( ! $ids ) {
			return null;
		}
		$node = 'rooms' === $kind ? self::room_node( $ids[0] ) : self::offer_node( $ids[0] );
		unset( $node['_own'] );
		return $node;
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	public static function sanitize( $in ) {
		$d   = self::defaults();
		$out = $d;
		foreach ( array( 'rooms' => self::room_fields(), 'offers' => self::offer_fields() ) as $kind => $fields ) {
			$x = isset( $in[ $kind ] ) && is_array( $in[ $kind ] ) ? wp_unslash( $in[ $kind ] ) : array();
			$pt = isset( $x['post_type'] ) ? sanitize_key( $x['post_type'] ) : '';
			$out[ $kind ]['post_type'] = $pt;
			$out[ $kind ]['list_page'] = isset( $x['list_page'] ) ? absint( $x['list_page'] ) : 0;
			$map                       = array();
			foreach ( array_keys( $fields ) as $f ) {
				$v = isset( $x['map'][ $f ] ) ? (string) $x['map'][ $f ] : '';
				$map[ $f ] = WPPHI_Extra::clean_source( $v );
			}
			$out[ $kind ]['map'] = $map;
		}
		$r                         = isset( $in['rooms'] ) && is_array( $in['rooms'] ) ? $in['rooms'] : array();
		$out['rooms']['type']      = isset( $r['type'] ) && in_array( $r['type'], array( 'HotelRoom', 'Suite', 'Accommodation' ), true ) ? $r['type'] : 'HotelRoom';
		$out['rooms']['size_unit'] = isset( $r['size_unit'] ) && 'sqft' === $r['size_unit'] ? 'sqft' : 'sqm';
		$o                         = isset( $in['offers'] ) && is_array( $in['offers'] ) ? $in['offers'] : array();
		$out['offers']['currency'] = isset( $o['currency'] ) && preg_match( '/^[A-Za-z]{3}$/', trim( $o['currency'] ) ) ? strtoupper( trim( $o['currency'] ) ) : 'THB';
		if ( isset( $o['hide_expired'] ) ) {
			$out['offers']['hide_expired'] = empty( $o['hide_expired'] ) || 'off' === $o['hide_expired'] ? 0 : 1;
		}
		if ( ! empty( $o['hide_expired_present'] ) && ! isset( $o['hide_expired'] ) ) {
			$out['offers']['hide_expired'] = 0;
		}
		return $out;
	}
}
