<?php
/**
 * Hotel facts from the site's own "site info": an ACF options page (e.g. Site Info.) or a post of a
 * site-info post type. Each hotel field can point to one of its fields; the rest are typed in Hotel Info.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Source {

	/** @var array per-request cache of resolved values */
	private static $cache = array();

	/** Hotel fields that can come from site info (key => label). same_as takes several fields. */
	public static function fields() {
		return array(
			'name'          => 'Hotel name',
			'description'   => 'Short description',
			'address_full'  => 'Address (one text)',
			'street'        => 'Street address',
			'locality'      => 'City / district',
			'region'        => 'Province / region',
			'postal'        => 'Postal code',
			'phone'         => 'Phone',
			'email'         => 'Email',
			'line_id'       => 'LINE ID / link',
			'website'       => 'Website',
			'booking_url'   => 'Booking link',
			'map_url'       => 'Map link',
			'lat'           => 'Latitude',
			'lng'           => 'Longitude',
			'image'         => 'Main photo',
			'logo'          => 'Logo',
			'checkin_time'  => 'Check-in time',
			'checkout_time' => 'Check-out time',
			'star_rating'   => 'Star rating',
			'rooms'         => 'Number of rooms',
			'price_range'   => 'Price range',
			'same_as'       => 'Social & review profiles',
		);
	}

	/** Places that can hold site info: value => label. */
	public static function choices() {
		$out = array();
		if ( function_exists( 'acf_get_options_pages' ) ) {
			foreach ( (array) acf_get_options_pages() as $slug => $page ) {
				$out[ 'option:' . $slug ] = 'ACF options page: ' . wp_strip_all_tags( $page['page_title'] ) . ' (' . $slug . ')';
			}
		}
		$skip = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'elementor_library', 'e-floating-buttons', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_global_styles', 'wp_font_family', 'wp_font_face' );
		$rs   = WPPHI_Settings::get();
		$skip[] = $rs['rooms']['post_type'];
		$skip[] = $rs['offers']['post_type'];
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, $skip, true ) || 0 === strpos( $pt->name, 'acf-' ) || 0 === strpos( $pt->name, 'elementor' ) || 0 === strpos( $pt->name, 'wp_' ) ) {
				continue;
			}
			$posts = get_posts(
				array(
					'post_type'        => $pt->name,
					'post_status'      => array( 'publish', 'private', 'draft' ),
					'posts_per_page'   => 5,
					'orderby'          => 'date',
					'order'            => 'ASC',
					'suppress_filters' => false,
				)
			);
			// A site-info post type usually has one post (per language).
			if ( ! $posts || count( $posts ) > 3 ) {
				continue;
			}
			foreach ( $posts as $p ) {
				$out[ 'post:' . $p->ID ] = $pt->labels->singular_name . ': ' . ( $p->post_title ? $p->post_title : '#' . $p->ID );
			}
		}
		return $out;
	}

	/** The configured source, or ''. */
	public static function source() {
		$s = WPPHI_Settings::get();
		return isset( $s['hotel_src']['source'] ) ? (string) $s['hotel_src']['source'] : '';
	}

	public static function map() {
		$s = WPPHI_Settings::get();
		return isset( $s['hotel_src']['map'] ) && is_array( $s['hotel_src']['map'] ) ? $s['hotel_src']['map'] : array();
	}

	/** ACF post_id ("options", "option", …) or a post ID (in the current language). */
	private static function acf_id( $source ) {
		if ( 0 === strpos( $source, 'option:' ) ) {
			$slug = substr( $source, 7 );
			if ( function_exists( 'acf_get_options_page' ) ) {
				$page = acf_get_options_page( $slug );
				if ( is_array( $page ) && ! empty( $page['post_id'] ) ) {
					return $page['post_id'];
				}
			}
			return 'options';
		}
		if ( 0 === strpos( $source, 'post:' ) ) {
			$id = (int) substr( $source, 5 );
			$pt = get_post_type( $id );
			return $pt ? (int) apply_filters( 'wpml_object_id', $id, $pt, true ) : 0;
		}
		return 0;
	}

	/** Field keys available in a source: key => label. */
	public static function source_fields( $source ) {
		$out = array();
		if ( 0 === strpos( $source, 'option:' ) && function_exists( 'acf_get_field_groups' ) ) {
			foreach ( acf_get_field_groups( array( 'options_page' => substr( $source, 7 ) ) ) as $g ) {
				foreach ( (array) acf_get_fields( $g ) as $f ) {
					if ( in_array( $f['type'], array( 'tab', 'message', 'accordion' ), true ) ) {
						continue;
					}
					$out[ $f['name'] ] = $f['label'] . ' (' . $f['name'] . ')';
				}
			}
			if ( ! $out ) {
				// Field groups not readable (e.g. registered in code elsewhere): use the saved values.
				global $wpdb;
				$pid  = (string) self::acf_id( $source );
				$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name LIMIT 300", $wpdb->esc_like( '_' . $pid . '_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( $rows as $ref ) {
					$name = substr( $ref, strlen( $pid ) + 2 );
					$f    = function_exists( 'acf_get_field' ) ? acf_get_field( get_option( $ref ) ) : null;
					$out[ $name ] = is_array( $f ) && ! empty( $f['label'] ) ? $f['label'] . ' (' . $name . ')' : $name;
				}
			}
			return $out;
		}
		if ( 0 === strpos( $source, 'post:' ) ) {
			$id = (int) substr( $source, 5 );
			foreach ( array_keys( (array) get_post_meta( $id ) ) as $k ) {
				if ( '_' === $k[0] || preg_match( '/^(rank_math_|yoast|elementor)/', $k ) ) {
					continue;
				}
				$label = $k;
				if ( function_exists( 'acf_get_field' ) ) {
					$f = acf_get_field( $k );
					if ( is_array( $f ) && ! empty( $f['label'] ) ) {
						$label = $f['label'] . ' (' . $k . ')';
					}
				}
				$out[ $k ] = $label;
			}
			$out = array( '_title' => 'Post title', '_content' => 'Post content', '_thumbnail' => 'Featured image' ) + $out;
		}
		return $out;
	}

	/** Value of one source field, as text (images → URL, lists joined, HTML stripped). */
	public static function field_value( $source, $key ) {
		$ck = $source . '|' . $key;
		if ( array_key_exists( $ck, self::$cache ) ) {
			return self::$cache[ $ck ];
		}
		$id = self::acf_id( $source );
		$v  = null;
		if ( $id ) {
			if ( '_title' === $key && is_int( $id ) ) {
				$v = get_the_title( $id );
			} elseif ( '_content' === $key && is_int( $id ) ) {
				$v = get_post_field( 'post_content', $id );
			} elseif ( '_thumbnail' === $key && is_int( $id ) ) {
				$v = get_the_post_thumbnail_url( $id, 'full' );
			} elseif ( function_exists( 'get_field_object' ) && ( $fo = get_field_object( $key, $id, true, true ) ) && is_array( $fo ) ) {
				$v = $fo['value'];
				if ( in_array( $fo['type'], array( 'image', 'file' ), true ) ) {
					$v = is_array( $v ) ? ( isset( $v['url'] ) ? $v['url'] : '' ) : ( is_numeric( $v ) ? wp_get_attachment_url( (int) $v ) : $v );
				} elseif ( 'link' === $fo['type'] && is_array( $v ) ) {
					$v = isset( $v['url'] ) ? $v['url'] : '';
				} elseif ( 'google_map' === $fo['type'] && is_array( $v ) ) {
					$v = $v; // handled by lat/lng below
				}
			} elseif ( is_int( $id ) ) {
				$v = get_post_meta( $id, $key, true );
			} else {
				$v = get_option( $id . '_' . $key, '' );
			}
		}
		self::$cache[ $ck ] = $v;
		return $v;
	}

	/** A field as saved, without ACF's formatting (times, dates, image IDs). */
	public static function raw_value( $source, $key ) {
		$id = self::acf_id( $source );
		if ( ! $id ) {
			return '';
		}
		if ( is_int( $id ) ) {
			return '_' === $key[0] ? self::field_value( $source, $key ) : get_post_meta( $id, $key, true );
		}
		if ( function_exists( 'acf_get_valid_post_id' ) ) {
			$v = get_option( acf_get_valid_post_id( $id ) . '_' . $key, null ); // The language in use.
			if ( null !== $v ) {
				return $v;
			}
		}
		return get_option( $id . '_' . $key, '' );
	}

	private static function to_text( $v, $hotel_key ) {
		if ( is_array( $v ) ) {
			// ACF Google Map field.
			if ( isset( $v['lat'], $v['lng'] ) ) {
				if ( 'lat' === $hotel_key ) {
					return (string) $v['lat'];
				}
				if ( 'lng' === $hotel_key ) {
					return (string) $v['lng'];
				}
				return isset( $v['address'] ) ? (string) $v['address'] : '';
			}
			if ( isset( $v['url'] ) ) {
				return (string) $v['url'];
			}
			$parts = array();
			foreach ( $v as $x ) {
				if ( is_scalar( $x ) ) {
					$parts[] = (string) $x;
				} elseif ( $x instanceof WP_Term ) {
					$parts[] = $x->name;
				}
			}
			return implode( ', ', $parts );
		}
		if ( ! is_scalar( $v ) ) {
			return '';
		}
		$v = (string) $v;
		if ( in_array( $hotel_key, array( 'description', 'address_full' ), true ) ) {
			$v = html_entity_decode( wp_strip_all_tags( $v ), ENT_QUOTES, 'UTF-8' );
			$v = trim( preg_replace( '/[ \t]+/', ' ', $v ) );
		}
		if ( in_array( $hotel_key, array( 'checkin_time', 'checkout_time' ), true ) ) {
			$v = self::time( $v );
		}
		return trim( $v );
	}

	/** "2 PM", "14.00", "2:00 pm" → "14:00". */
	public static function time( $text ) {
		if ( preg_match( '/(\d{1,2})(?:[:.](\d{2}))?\s*(a\.?m\.?|p\.?m\.?)?/i', (string) $text, $m ) ) {
			$h   = (int) $m[1];
			$min = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
			$ap  = isset( $m[3] ) ? strtolower( str_replace( '.', '', $m[3] ) ) : '';
			if ( 'pm' === $ap && $h < 12 ) {
				$h += 12;
			} elseif ( 'am' === $ap && 12 === $h ) {
				$h = 0;
			}
			if ( $h < 24 && $min < 60 ) {
				return sprintf( '%02d:%02d', $h, $min );
			}
		}
		return '';
	}

	/**
	 * Value of a hotel field from site info, or null when the field is not mapped
	 * (an empty source field gives '' — it does not fall back to the typed value, so the site
	 * shows what the source says).
	 */
	public static function hotel( $key ) {
		if ( WPPHI_Site_Info::on() ) {
			$v = WPPHI_Site_Info::hotel( $key );
			return 'same_as' === $key ? implode( "\n", $v ) : ( null === $v ? null : self::to_text( $v, $key ) );
		}
		$src = self::source();
		$map = self::map();
		if ( '' === $src || empty( $map[ $key ] ) ) {
			return null;
		}
		if ( 'same_as' === $key ) {
			$urls = array();
			foreach ( (array) $map['same_as'] as $k ) {
				$u = self::to_text( self::field_value( $src, $k ), 'same_as' );
				if ( preg_match( '#^https?://#i', $u ) ) {
					$urls[] = $u;
				}
			}
			return implode( "\n", array_unique( $urls ) );
		}
		return self::to_text( self::field_value( $src, (string) $map[ $key ] ), $key );
	}

	/** Guesses for a source's fields: hotel key => source key (same_as => list). */
	public static function guess( $source ) {
		$keys = array_keys( self::source_fields( $source ) );
		$find = function ( $res, $not = '' ) use ( $keys ) {
			foreach ( (array) $res as $re ) {
				foreach ( $keys as $k ) {
					if ( preg_match( $re, $k ) && ( ! $not || ! preg_match( $not, $k ) ) ) {
						return $k;
					}
				}
			}
			return '';
		};
		$g = array(
			'name'          => $find( array( '/hotel_name|property_name|site_name|resort_name/', '/^name$/' ) ),
			'description'   => $find( array( '/(site_|hotel_)?description|about/' ) ),
			'address_full'  => $find( array( '/^(site_|hotel_)?address$/', '/address/' ), '/email|mail|url|map/' ),
			'phone'         => $find( array( '/phone(_number)?$/', '/^(site_)?phone/', '/tel(ephone)?$/' ), '/url|link|_\d+$/' ),
			'email'         => $find( array( '/email(_1)?$/', '/e?mail/' ), '/url|link|_[2-9]$/' ),
			'line_id'       => $find( array( '/line(_chat)?(_url|_id)?$/', '/line/' ), '/online|deadline|airline|outline/' ),
			'website'       => $find( array( '/^(site_|hotel_)?website(_url)?$/' ) ),
			'booking_url'   => $find( array( '/booking_(url|link)/', '/book(ing)?_?now/', '/reservation_url/' ) ),
			'map_url'       => $find( array( '/map(_url|_link)?$/', '/google_?map/' ) ),
			'lat'           => $find( array( '/^lat(itude)?$/', '/_lat(itude)?$/' ) ),
			'lng'           => $find( array( '/^(lng|long|longitude)$/', '/_(lng|long|longitude)$/' ) ),
			'image'         => $find( array( '/default_image|cover_image|hero_image|main_image/', '/cover|hero/' ) ),
			'logo'          => $find( array( '/logo/' ) ),
			'checkin_time'  => $find( array( '/check_?in/' ) ),
			'checkout_time' => $find( array( '/check_?out/' ) ),
			'star_rating'   => $find( array( '/star/' ) ),
			'rooms'         => $find( array( '/number_of_rooms|rooms_count|room_count|total_rooms/' ) ),
			'price_range'   => $find( array( '/price_range/' ) ),
		);
		// A Google Map field can give the coordinates too.
		$same = array();
		foreach ( $keys as $k ) {
			if ( preg_match( '/facebook|instagram|tiktok|youtube|tripadvisor|twitter|x_url|linkedin|pinterest|weibo|wechat|we_chat|xiaohongshu|google_business|booking_com|agoda/', $k ) ) {
				$same[] = $k;
			}
		}
		$g['same_as'] = $same;
		return $g;
	}

	public static function sanitize( $in ) {
		$out    = array( 'source' => '', 'map' => array() );
		$in     = is_array( $in ) ? wp_unslash( $in ) : array();
		$source = isset( $in['source'] ) ? (string) $in['source'] : '';
		if ( preg_match( '/^(option:[A-Za-z0-9_\-]+|post:\d+)$/', $source ) ) {
			$out['source'] = $source;
		}
		$map = isset( $in['map'] ) && is_array( $in['map'] ) ? $in['map'] : array();
		foreach ( array_keys( self::fields() ) as $f ) {
			if ( 'same_as' === $f ) {
				$out['map']['same_as'] = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( isset( $map['same_as'] ) ? $map['same_as'] : array() ) ) ) );
				continue;
			}
			$out['map'][ $f ] = isset( $map[ $f ] ) ? sanitize_text_field( (string) $map[ $f ] ) : '';
		}
		return $out;
	}
}
