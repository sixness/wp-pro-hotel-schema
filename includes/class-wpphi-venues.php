<?php
/**
 * Venues & Packages: meeting rooms / event venues typed once in the settings, and packages (weddings,
 * meetings …) read from the site's own post type, as MeetingRoom / EventVenue, Service and Offer JSON-LD.
 *
 * - Venues: MeetingRoom or EventVenue with size, capacity by layout and the hotel as containedInPlace,
 *   printed on the pages chosen for each venue. The Venue Capacity widget shows the same numbers.
 * - Packages: each package page gets an Offer (when it shows a price) or a Service; the hub page (e.g.
 *   "Wedding") gets a Service with an OfferCatalog of the packages. Prices, validity dates and inclusion
 *   lists can be found in the page text when the site keeps them in Elementor rather than in fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Venues {

	/** Capacity layouts: key => default label. */
	public static function layouts() {
		return array(
			'theatre'   => 'Theatre',
			'classroom' => 'Classroom',
			'banquet'   => 'Banquet',
			'ushape'    => 'U-shape',
			'boardroom' => 'Boardroom',
			'cocktail'  => 'Cocktail',
		);
	}

	public static function types() {
		return array(
			'MeetingRoom' => 'Meeting room (MeetingRoom)',
			'EventVenue'  => 'Event / wedding venue (EventVenue)',
		);
	}

	public static function package_fields() {
		return array(
			'name'        => 'Package name',
			'description' => 'Description',
			'image'       => 'Image',
			'price'       => 'Price',
			'inclusions'  => 'Inclusions',
			'valid'       => 'Valid period',
		);
	}

	public static function defaults() {
		return array(
			'venues'   => array(
				'size_unit' => 'sqm',
				'items'     => array(),
			),
			'packages' => array(
				'post_type'    => '',
				'service_type' => 'Wedding',
				'service_name' => '',
				'hub_page'     => 0,
				'currency'     => 'THB',
				'hide_expired' => 1,
				'map'          => array( 'name' => 'title', 'image' => 'thumbnail' ),
			),
		);
	}

	public static function blank_venue() {
		return array(
			'name'        => '',
			'type'        => 'MeetingRoom',
			'size'        => '',
			'guests'      => '',
			'capacity'    => array_fill_keys( array_keys( self::layouts() ), '' ),
			'description' => '',
			'image'       => '',
			'features'    => '',
			'pages'       => array(),
		);
	}

	private static function s( $group ) {
		$s = WPPHI_Settings::get();
		return $s[ $group ];
	}

	/* ---------------------------------------------------------------------
	 * Venues
	 * ------------------------------------------------------------------ */

	/** Venues with a name, keyed by id, defaults filled. */
	public static function venues() {
		$out = array();
		foreach ( (array) self::s( 'venues' )['items'] as $id => $v ) {
			$v = array_merge( self::blank_venue(), is_array( $v ) ? $v : array() );
			$v['capacity'] = array_merge( self::blank_venue()['capacity'], (array) $v['capacity'] );
			if ( '' !== trim( $v['name'] ) ) {
				$out[ $id ] = $v;
			}
		}
		return $out;
	}

	public static function venue_id( $id ) {
		return trailingslashit( home_url() ) . '#venue-' . $id;
	}

	/** Largest number of guests a venue takes (any layout, or "Up to" guests). */
	public static function max_guests( $v ) {
		$n = array( (int) $v['guests'] );
		foreach ( (array) $v['capacity'] as $c ) {
			$n[] = (int) $c;
		}
		return max( $n );
	}

	/**
	 * Venues whose capacity looks too big for their size (more than 2.5 guests per m², the densest
	 * standing reception), usually a row copied from another room. Returns id => message.
	 */
	public static function warnings() {
		$out  = array();
		$sqft = 'sqft' === self::s( 'venues' )['size_unit'];
		foreach ( self::venues() as $id => $v ) {
			$size = (float) $v['size'];
			$max  = self::max_guests( $v );
			if ( $size <= 0 || $max <= 0 ) {
				continue;
			}
			$sqm = $sqft ? $size * 0.092903 : $size;
			if ( $max / $sqm > 2.5 ) {
				$out[ $id ] = sprintf(
					/* translators: 1: venue, 2: guests, 3: size */
					__( '%1$s: %2$d guests in %3$s looks too many. Check the capacity numbers.', 'wp-pro-hotel-schema' ),
					$v['name'],
					$max,
					$size . ( $sqft ? ' ft²' : ' m²' )
				);
			}
		}
		return $out;
	}

	public static function venue_node( $id, $v ) {
		$node = array(
			'@type'            => in_array( $v['type'], array_keys( self::types() ), true ) ? $v['type'] : 'MeetingRoom',
			'@id'              => self::venue_id( $id ),
			'name'             => $v['name'],
			'containedInPlace' => array( '@id' => WPPHI_Schema::hotel_id() ),
		);
		if ( '' !== trim( $v['description'] ) ) {
			$node['description'] = trim( $v['description'] );
		}
		if ( $v['image'] ) {
			$node['image'] = $v['image'];
		}
		$pages = self::pages_of( $v );
		if ( $pages ) {
			$node['url'] = get_permalink( $pages[0] );
		}
		if ( (float) $v['size'] > 0 ) {
			$node['floorSize'] = array(
				'@type'    => 'QuantitativeValue',
				'value'    => 0 + $v['size'],
				'unitCode' => 'sqft' === self::s( 'venues' )['size_unit'] ? 'FTK' : 'MTK',
			);
		}
		$max = self::max_guests( $v );
		if ( $max ) {
			$node['maximumAttendeeCapacity'] = $max;
		}
		$features = array();
		$labels   = self::layouts();
		foreach ( (array) $v['capacity'] as $k => $c ) {
			if ( (int) $c > 0 && isset( $labels[ $k ] ) ) {
				$features[] = array(
					'@type'    => 'LocationFeatureSpecification',
					'name'     => $labels[ $k ] . ' capacity',
					'value'    => (int) $c,
					'unitCode' => 'C62',
				);
			}
		}
		foreach ( array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) $v['features'] ) ) ) as $f ) {
			$features[] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => $f,
				'value' => true,
			);
		}
		if ( $features ) {
			$node['amenityFeature'] = $features;
		}
		return apply_filters( 'wpphi_venue_schema', $node, $id, $v );
	}

	/** Page ids a venue is shown on (published only). */
	private static function pages_of( $v ) {
		return array_values(
			array_filter(
				array_map( 'absint', (array) $v['pages'] ),
				function ( $p ) {
					return $p && 'publish' === get_post_status( $p );
				}
			)
		);
	}

	/** Pages and package posts a venue can be shown on: id => title. */
	public static function page_choices() {
		$out = array();
		$pts = array( 'page' );
		$pk  = self::s( 'packages' );
		if ( $pk['post_type'] && post_type_exists( $pk['post_type'] ) ) {
			$pts[] = $pk['post_type'];
		}
		foreach ( $pts as $pt ) {
			$obj = get_post_type_object( $pt );
			foreach ( get_posts( array( 'post_type' => $pt, 'post_status' => 'publish', 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => false ) ) as $id ) {
				$out[ $id ] = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) . ( 'page' === $pt ? '' : ' (' . $obj->labels->singular_name . ')' );
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Finding facts in the page text
	 * ------------------------------------------------------------------ */

	/** Page HTML as lines of plain text (block tags become line breaks). */
	public static function text_lines( $html ) {
		$html = preg_replace( '#<(style|script)[^>]*>.*?</\1>#is', ' ', (string) $html );
		$html = preg_replace( '#</?(p|div|li|ul|ol|h[1-6]|tr|table|br|section|article)[^>]*>#i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$out  = array();
		foreach ( preg_split( '/\n+/', $text ) as $l ) {
			$l = trim( preg_replace( '/\s+/u', ' ', $l ) );
			if ( '' !== $l ) {
				$out[] = $l;
			}
		}
		return $out;
	}

	/** Currency code for a word or sign: Baht / บาท / ฿ → THB … */
	public static function currency_of( $text ) {
		$t = strtolower( (string) $text );
		$map = array(
			'/฿|\bbaht\b|บาท|\bthb\b/u' => 'THB',
			'/\busd\b|us\$|\$/'         => 'USD',
			'/€|\beur\b/u'              => 'EUR',
			'/£|\bgbp\b/u'              => 'GBP',
			'/\bsgd\b/'                 => 'SGD',
			'/¥|\bjpy\b/u'              => 'JPY',
			'/\baud\b/'                 => 'AUD',
		);
		foreach ( $map as $re => $code ) {
			if ( preg_match( $re, $t ) ) {
				return $code;
			}
		}
		return '';
	}

	/**
	 * A price with its label ("Package Price: Baht 210,000 net", "Price THB 45,000++").
	 *
	 * @return array|null price, currency, tax (true: net / incl., false: ++ / excl., null: unknown)
	 */
	public static function find_price( $html ) {
		$lines = self::text_lines( $html );
		$cur   = '(?:THB|Baht|฿|บาท|USD|US\$|\$|EUR|€|GBP|£|SGD)';
		foreach ( $lines as $i => $l ) {
			if ( ! preg_match( '/\b(price|rate|cost)\b|ราคา/iu', $l ) ) {
				continue;
			}
			// The amount is on the same line, or on the next one ("Package Price:" / "Baht 210,000 net").
			$hay = $l . ' ' . ( isset( $lines[ $i + 1 ] ) ? $lines[ $i + 1 ] : '' );
			$hay = preg_replace( '/^.*?(price|rate|cost|ราคา)\b\s*:?/iu', '', $hay );
			preg_match_all( '/(' . $cur . ')?\s*(\d[\d,]*(?:\.\d+)?)\s*(\+\+|' . $cur . ')?\s*(\+\+|net\b|nett\b|incl[a-z.]*|excl[a-z.]*)?/iu', $hay, $all, PREG_SET_ORDER );
			foreach ( $all as $m ) {
				if ( empty( $m[1] ) && empty( $m[3] ) ) {
					continue; // a number with no currency ("2 nights")
				}
				$price = 0 + str_replace( ',', '', $m[2] );
				if ( $price <= 0 ) {
					continue;
				}
				$tail = strtolower( trim( ( isset( $m[3] ) ? $m[3] : '' ) . ' ' . ( isset( $m[4] ) ? $m[4] : '' ) ) );
				$tax  = null;
				if ( preg_match( '/\+\+|excl/', $tail ) ) {
					$tax = false;
				} elseif ( preg_match( '/net|incl/', $tail ) ) {
					$tax = true;
				}
				return array(
					'price'    => $price,
					'currency' => self::currency_of( $m[1] . ' ' . ( isset( $m[3] ) ? $m[3] : '' ) ),
					'tax'      => $tax,
				);
			}
		}
		return null;
	}

	/** The sentence that gives the valid period ("Package valid from 1st April 2027 until 31st March 2028"). */
	public static function find_valid( $html ) {
		foreach ( self::text_lines( $html ) as $l ) {
			if ( preg_match( '/\b(valid|validity|available|period|bookable)\b|ระยะเวลา|ใช้ได้/iu', $l ) ) {
				list( $a, $b ) = WPPHI_Content::dates( $l );
				if ( $a || $b ) {
					return $l;
				}
			}
		}
		return '';
	}

	/** The list that follows an "includes" heading. */
	public static function find_inclusions( $html ) {
		$html = preg_replace( '#<(style|script)[^>]*>.*?</\1>#is', ' ', (string) $html );
		if ( preg_match( '#(?:includ|inclusion|รวม)[^<]{0,80}(?:</[^>]+>\s*)*(?:<[^u/][^>]*>\s*)*<ul[^>]*>(.*?)</ul>#isu', $html, $m ) ) {
			preg_match_all( '#<li[^>]*>(.*?)</li>#is', $m[1], $li );
			$out = array();
			foreach ( $li[1] as $x ) {
				$x = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $x ), ENT_QUOTES, 'UTF-8' ) ) );
				if ( '' !== $x ) {
					$out[] = $x;
				}
			}
			return $out;
		}
		return array();
	}

	/** First real paragraph of the page (at least 80 characters). */
	public static function find_description( $html ) {
		$html = preg_replace( '#<(style|script)[^>]*>.*?</\1>#is', ' ', (string) $html );
		if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', $html, $m ) ) {
			foreach ( $m[1] as $p ) {
				$t = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $p ), ENT_QUOTES, 'UTF-8' ) ) );
				if ( mb_strlen( $t ) >= 80 ) {
					return $t;
				}
			}
		}
		return '';
	}

	/**
	 * Priced rows of tables in the page ("Wedding video | From Baht 35,000"), as add-on offers.
	 *
	 * @return array of name, price, currency, text
	 */
	public static function find_price_rows( $html ) {
		$out = array();
		if ( ! preg_match_all( '#<tr[^>]*>(.*?)</tr>#is', (string) $html, $rows ) ) {
			return $out;
		}
		foreach ( $rows[1] as $r ) {
			preg_match_all( '#<t[dh][^>]*>(.*?)</t[dh]>#is', $r, $cells );
			$cells = array_map(
				function ( $c ) {
					return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $c ), ENT_QUOTES, 'UTF-8' ) ) );
				},
				$cells[1]
			);
			if ( count( $cells ) < 2 || '' === $cells[0] ) {
				continue;
			}
			$last = end( $cells );
			$cur  = self::currency_of( $last );
			if ( $cur && preg_match( '/\d[\d,]*(?:\.\d+)?/', $last, $m ) ) {
				$out[] = array(
					'name'     => $cells[0],
					'price'    => 0 + str_replace( ',', '', $m[0] ),
					'currency' => $cur,
					'text'     => $last,
				);
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Packages
	 * ------------------------------------------------------------------ */

	private static function src( $key ) {
		$m = self::s( 'packages' )['map'];
		return isset( $m[ $key ] ) ? (string) $m[ $key ] : '';
	}

	private static function html( $post_id ) {
		return (string) get_post_field( 'post_content', $post_id );
	}

	/** One package's facts, through the mapping (or the page text for "find"). */
	public static function package( $post_id ) {
		$c    = self::s( 'packages' );
		$html = null;
		$page = function () use ( &$html, $post_id ) {
			if ( null === $html ) {
				$html = self::html( $post_id );
			}
			return $html;
		};

		$name = WPPHI_Content::text( $post_id, self::src( 'name' ) ? self::src( 'name' ) : 'title' );

		$desc = 'find' === self::src( 'description' ) ? self::find_description( $page() ) : WPPHI_Content::text( $post_id, self::src( 'description' ) );
		if ( '' === $desc && has_excerpt( $post_id ) ) {
			$desc = WPPHI_Content::text( $post_id, 'excerpt' );
		}

		$img = WPPHI_Content::images( $post_id, self::src( 'image' ) ? self::src( 'image' ) : 'thumbnail', 3 );

		$price = null;
		if ( 'find' === self::src( 'price' ) ) {
			$price = self::find_price( $page() );
		} elseif ( self::src( 'price' ) ) {
			$t = WPPHI_Content::text( $post_id, self::src( 'price' ) );
			$n = WPPHI_Content::number( $t );
			if ( $n ) {
				$price = array(
					'price'    => $n,
					'currency' => self::currency_of( $t ),
					'tax'      => preg_match( '/\+\+|excl/i', $t ) ? false : ( preg_match( '/\bnet\b|incl/i', $t ) ? true : null ),
				);
			}
		}
		if ( $price && ! $price['currency'] ) {
			$price['currency'] = $c['currency'] ? $c['currency'] : 'THB';
		}

		$inc = 'find' === self::src( 'inclusions' ) ? self::find_inclusions( $page() ) : WPPHI_Content::lists( $post_id, self::src( 'inclusions' ) );

		$valid = 'find' === self::src( 'valid' ) ? self::find_valid( $page() ) : WPPHI_Content::text( $post_id, self::src( 'valid' ) );
		list( $from, $to ) = WPPHI_Content::dates( $valid );
		if ( function_exists( 'wppe_get_expiry' ) ) {
			$exp = (string) wppe_get_expiry( $post_id );
			if ( '' !== $exp && strtotime( $exp ) ) {
				$to = gmdate( 'Y-m-d', strtotime( $exp ) );
			}
		}

		return array(
			'id'          => (int) $post_id,
			'name'        => $name,
			'url'         => get_permalink( $post_id ),
			'description' => $desc,
			'image'       => $img,
			'price'       => $price,
			'inclusions'  => $inc,
			'from'        => $from,
			'to'          => $to,
			'extras'      => $price ? array() : self::find_price_rows( $page() ),
		);
	}

	public static function expired( $p ) {
		return $p['to'] && $p['to'] < wp_date( 'Y-m-d' );
	}

	public static function service_id() {
		$c = self::s( 'packages' );
		$hub = (int) $c['hub_page'];
		$url = $hub ? get_permalink( $hub ) : trailingslashit( home_url() );
		return strtok( (string) $url, '#' ) . '#service-' . sanitize_title( $c['service_type'] ? $c['service_type'] : 'package' );
	}

	/** Offer (priced package) or Service (no price) for a package post. */
	public static function package_node( $post_id, $p = null ) {
		$c    = self::s( 'packages' );
		$p    = $p ? $p : self::package( $post_id );
		$hid  = array( '@id' => WPPHI_Schema::hotel_id() );
		$type = trim( (string) $c['service_type'] );

		$service = array(
			'@type'    => 'Service',
			'name'     => $p['name'],
			'provider' => $hid,
		);
		if ( $type ) {
			$service['serviceType'] = $type;
		}

		if ( ! $p['price'] ) {
			$node = array( '@id' => $p['url'] . '#service' ) + $service + array( 'url' => $p['url'] );
			if ( $p['description'] ) {
				$node['description'] = $p['description'];
			}
			if ( $p['image'] ) {
				$node['image'] = $p['image'];
			}
			if ( (int) $c['hub_page'] ) {
				$node['isRelatedTo'] = array( '@id' => self::service_id() );
			}
			if ( $p['extras'] ) {
				$items = array();
				foreach ( $p['extras'] as $x ) {
					$items[] = array(
						'@type'         => 'Offer',
						'name'          => $x['name'],
						'price'         => $x['price'],
						'priceCurrency' => $x['currency'],
						'description'   => $x['text'],
					);
				}
				$node['hasOfferCatalog'] = array(
					'@type'           => 'OfferCatalog',
					'name'            => $p['name'],
					'itemListElement' => $items,
				);
			}
			$node['_own'] = array( 'description', 'image', 'provider', 'serviceType', 'hasOfferCatalog', 'isRelatedTo' );
			return apply_filters( 'wpphi_package_schema', $node, $post_id, $p );
		}

		$node = array(
			'@type'         => 'Offer',
			'@id'           => $p['url'] . '#offer',
			'name'          => $p['name'],
			'url'           => $p['url'],
			'price'         => $p['price']['price'],
			'priceCurrency' => $p['price']['currency'],
			'seller'        => $hid,
		);
		if ( null !== $p['price']['tax'] ) {
			$node['priceSpecification'] = array(
				'@type'                 => 'PriceSpecification',
				'price'                 => $p['price']['price'],
				'priceCurrency'         => $p['price']['currency'],
				'valueAddedTaxIncluded' => (bool) $p['price']['tax'],
			);
		}
		if ( $p['description'] ) {
			$node['description'] = $p['description'];
		}
		if ( $p['image'] ) {
			$node['image'] = $p['image'];
		}
		if ( $p['from'] ) {
			$node['validFrom'] = $p['from'];
		}
		if ( $p['to'] ) {
			$node['validThrough'] = $p['to'];
		}
		if ( $p['description'] ) {
			$service['description'] = $p['description'];
		}
		$items = array( $service );
		foreach ( $p['inclusions'] as $inc ) {
			$items[] = array(
				'@type' => 'Service',
				'name'  => $inc,
			);
		}
		$node['itemOffered'] = 1 === count( $items ) ? $items[0] : $items;
		$node['_own']        = array( 'description', 'image', 'price', 'priceCurrency', 'priceSpecification', 'validFrom', 'validThrough', 'itemOffered', 'seller', 'offeredBy' );
		return apply_filters( 'wpphi_package_schema', $node, $post_id, $p );
	}

	/** Published packages, menu order then newest; expired ones left out when set. */
	public static function package_posts() {
		$c = self::s( 'packages' );
		if ( ! $c['post_type'] || ! post_type_exists( $c['post_type'] ) ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'        => $c['post_type'],
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'orderby'          => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);
	}

	/** The hub page's Service: the hotel's weddings (or meetings …) with the packages as a catalog. */
	public static function service_node() {
		$c     = self::s( 'packages' );
		$type  = trim( (string) $c['service_type'] );
		$name  = trim( (string) $c['service_name'] );
		$items = array();
		foreach ( self::package_posts() as $id ) {
			$p = self::package( $id );
			if ( ! $p['price'] || ( ! empty( $c['hide_expired'] ) && self::expired( $p ) ) ) {
				continue;
			}
			$items[] = array( '@id' => $p['url'] . '#offer' );
		}
		$node = array(
			'@type'    => 'Service',
			'@id'      => self::service_id(),
			'name'     => '' !== $name ? $name : trim( ( $type ? $type . ' at ' : '' ) . WPPHI_Settings::name() ),
			'url'      => get_permalink( (int) $c['hub_page'] ),
			'provider' => array( '@id' => WPPHI_Schema::hotel_id() ),
		);
		if ( $type ) {
			$node['serviceType'] = $type;
		}
		$hub = (int) $c['hub_page'];
		if ( has_excerpt( $hub ) ) {
			$node['description'] = WPPHI_Content::text( $hub, 'excerpt' );
		}
		$venues = array();
		foreach ( self::venues() as $vid => $v ) {
			if ( in_array( $hub, array_map( 'absint', (array) $v['pages'] ), true ) ) {
				$venues[] = array( '@id' => self::venue_id( $vid ) );
			}
		}
		if ( $venues ) {
			$node['availableChannel'] = array(
				'@type'           => 'ServiceChannel',
				'serviceLocation' => $venues,
			);
		}
		if ( $items ) {
			$node['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => $node['name'],
				'itemListElement' => $items,
			);
		}
		$node['_own'] = array( 'description', 'provider', 'serviceType', 'hasOfferCatalog', 'availableChannel' );
		return apply_filters( 'wpphi_service_schema', $node );
	}

	/* ---------------------------------------------------------------------
	 * Request
	 * ------------------------------------------------------------------ */

	private static function is_page( $id ) {
		if ( ! $id || ! is_singular() ) {
			return false;
		}
		$here = (int) get_queried_object_id();
		$type = get_post_type( $id );
		return $here === (int) $id || $here === (int) apply_filters( 'wpml_object_id', $id, $type ? $type : 'page', true );
	}

	/** @return array add => nodes, remove => @ids */
	public static function for_request() {
		$out = array( 'add' => array(), 'remove' => array() );
		if ( ! is_singular() ) {
			return $out;
		}
		foreach ( self::venues() as $id => $v ) {
			foreach ( (array) $v['pages'] as $pid ) {
				if ( self::is_page( (int) $pid ) ) {
					$out['add'][] = self::venue_node( $id, $v );
					break;
				}
			}
		}
		$c = self::s( 'packages' );
		if ( $c['post_type'] && is_singular( $c['post_type'] ) ) {
			$id = get_queried_object_id();
			$p  = self::package( $id );
			if ( ! empty( $c['hide_expired'] ) && self::expired( $p ) ) {
				$out['remove'][] = $p['url'] . '#offer';
			} else {
				$out['add'][] = self::package_node( $id, $p );
			}
		}
		if ( $c['post_type'] && (int) $c['hub_page'] && self::is_page( (int) $c['hub_page'] ) ) {
			$out['add'][] = self::service_node();
		}
		return $out;
	}

	/** Admin preview of what the settings give. */
	public static function preview() {
		$out = array();
		foreach ( self::venues() as $id => $v ) {
			$n = self::venue_node( $id, $v );
			$out[] = $n;
		}
		$c = self::s( 'packages' );
		if ( $c['post_type'] ) {
			if ( (int) $c['hub_page'] ) {
				$n = self::service_node();
				unset( $n['_own'] );
				$out[] = $n;
			}
			foreach ( array_slice( self::package_posts(), 0, 3 ) as $id ) {
				$n = self::package_node( $id );
				unset( $n['_own'] );
				$out[] = $n;
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	public static function sanitize( $in ) {
		$d   = self::defaults();
		$out = $d;

		$v = isset( $in['venues'] ) && is_array( $in['venues'] ) ? wp_unslash( $in['venues'] ) : array();
		$out['venues']['size_unit'] = isset( $v['size_unit'] ) && 'sqft' === $v['size_unit'] ? 'sqft' : 'sqm';
		$items = isset( $v['items'] ) && is_array( $v['items'] ) ? $v['items'] : array();
		foreach ( $items as $key => $row ) {
			if ( ! is_array( $row ) || '' === trim( isset( $row['name'] ) ? (string) $row['name'] : '' ) ) {
				continue;
			}
			$id  = isset( $row['id'] ) && '' !== $row['id'] ? sanitize_key( $row['id'] ) : '';
			$key = sanitize_key( (string) $key );
			if ( '' === $id && '' !== $key && ! is_numeric( $key ) && 0 !== strpos( $key, 'new-' ) ) {
				$id = $key;
			}
			if ( '' === $id ) {
				$id = sanitize_title( remove_accents( $row['name'] ) );
			}
			if ( '' === $id ) {
				$id = 'venue-' . substr( md5( wp_json_encode( $row ) ), 0, 6 );
			}
			while ( isset( $out['venues']['items'][ $id ] ) ) {
				$id .= '-2';
			}
			$cap = array();
			foreach ( array_keys( self::layouts() ) as $l ) {
				$x         = isset( $row['capacity'][ $l ] ) ? trim( (string) $row['capacity'][ $l ] ) : '';
				$cap[ $l ] = '' === $x ? '' : (string) absint( $x );
			}
			$size = isset( $row['size'] ) ? preg_replace( '/[^0-9.]/', '', (string) $row['size'] ) : '';
			$out['venues']['items'][ $id ] = array(
				'name'        => sanitize_text_field( $row['name'] ),
				'type'        => isset( $row['type'] ) && array_key_exists( $row['type'], self::types() ) ? $row['type'] : 'MeetingRoom',
				'size'        => '' === $size ? '' : (string) ( 0 + $size ),
				'guests'      => isset( $row['guests'] ) && '' !== trim( (string) $row['guests'] ) ? (string) absint( $row['guests'] ) : '',
				'capacity'    => $cap,
				'description' => sanitize_textarea_field( isset( $row['description'] ) ? $row['description'] : '' ),
				'image'       => esc_url_raw( isset( $row['image'] ) ? trim( $row['image'] ) : '' ),
				'features'    => sanitize_textarea_field( isset( $row['features'] ) ? $row['features'] : '' ),
				'pages'       => array_values( array_filter( array_map( 'absint', isset( $row['pages'] ) ? (array) $row['pages'] : array() ) ) ),
			);
		}

		$p = isset( $in['packages'] ) && is_array( $in['packages'] ) ? wp_unslash( $in['packages'] ) : array();
		$out['packages']['post_type']    = isset( $p['post_type'] ) ? sanitize_key( $p['post_type'] ) : '';
		$out['packages']['service_type'] = isset( $p['service_type'] ) ? sanitize_text_field( $p['service_type'] ) : $d['packages']['service_type'];
		$out['packages']['service_name'] = isset( $p['service_name'] ) ? sanitize_text_field( $p['service_name'] ) : '';
		$out['packages']['hub_page']     = isset( $p['hub_page'] ) ? absint( $p['hub_page'] ) : 0;
		$out['packages']['currency']     = isset( $p['currency'] ) && preg_match( '/^[A-Za-z]{3}$/', trim( $p['currency'] ) ) ? strtoupper( trim( $p['currency'] ) ) : 'THB';
		if ( isset( $p['hide_expired'] ) ) {
			$out['packages']['hide_expired'] = empty( $p['hide_expired'] ) || 'off' === $p['hide_expired'] ? 0 : 1;
		} elseif ( ! empty( $p['hide_expired_present'] ) ) {
			$out['packages']['hide_expired'] = 0;
		}
		$map = array();
		foreach ( array_keys( self::package_fields() ) as $f ) {
			$x         = isset( $p['map'][ $f ] ) ? (string) $p['map'][ $f ] : ( isset( $d['packages']['map'][ $f ] ) ? $d['packages']['map'][ $f ] : '' );
			$map[ $f ] = preg_match( '/^(find|title|excerpt|content|thumbnail|tax:[a-z0-9_\-]+|meta:[A-Za-z0-9_\-]+)$/', $x ) ? $x : '';
			if ( 'find' === $map[ $f ] && in_array( $f, array( 'name', 'image' ), true ) ) {
				$map[ $f ] = '';
			}
		}
		$out['packages']['map'] = $map;
		return $out;
	}

	/** Guesses for a package post type: fields named like price / includes / valid, else the page text. */
	public static function guess( $post_type ) {
		$g = WPPHI_Content::guess( $post_type, 'offers' );
		return array(
			'name'        => 'title',
			'description' => 'excerpt' === $g['description'] || ! $g['description'] ? 'excerpt' : $g['description'],
			'image'       => 'thumbnail',
			'price'       => $g['price'] ? $g['price'] : 'find',
			'inclusions'  => $g['inclusions'] ? $g['inclusions'] : 'find',
			'valid'       => $g['stay_period'] ? $g['stay_period'] : ( $g['booking_period'] ? $g['booking_period'] : 'find' ),
		);
	}
}
