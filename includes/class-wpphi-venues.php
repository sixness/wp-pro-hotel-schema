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

	/** Layouts of venues kept as posts: the ones above and those of wedding venues. */
	public static function all_layouts() {
		return array(
			'theatre'    => 'Theatre',
			'banquet'    => 'Banquet',
			'classroom'  => 'Classroom',
			'ushape'     => 'U-shape',
			'hsquare'    => 'H-square',
			'boardroom'  => 'Boardroom',
			'cocktail'   => 'Cocktail',
			'ceremony'   => 'Ceremony',
			'dinner'     => 'Dinner',
			'buffet'     => 'Buffet',
			'afterparty' => 'After party',
		);
	}

	/** Fields of a venue post: key => label. */
	public static function post_fields() {
		$out = array(
			'use'         => 'Used for (meeting / wedding)',
			'description' => 'Description',
			'images'      => 'Photos',
			'size'        => 'Floor size',
			'ceiling'     => 'Ceiling height in metres',
			'setting'     => 'Setting (indoor, garden …)',
			'features'    => 'Features, one per line',
			'guests'      => 'Up to … guests (when there are no layouts)',
		);
		foreach ( self::all_layouts() as $k => $l ) {
			$out[ 'cap_' . $k ] = $l . ' capacity';
		}
		return $out + array(
			'tax'   => 'Tax in the prices (included / excluded)',
			'faq'   => 'Questions and answers (repeater)',
			'items' => 'Packages and prices (repeater)',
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
			'valid_from'  => 'Valid from (date)',
			'tax'         => 'Tax in the price (included / excluded)',
			'gallery'     => 'More photos',
			'guests'      => 'Up to … guests',
			'venues'      => 'Venues (relationship)',
			'extras'      => 'Extras with a price (repeater)',
		);
	}

	public static function defaults() {
		return array(
			'venues'   => array(
				'size_unit'    => 'sqm',
				'items'        => array(),
				'post_type'    => '',
				'type'         => 'MeetingRoom',
				'meeting_page' => 0,
				'meeting_name' => '',
				'wedding_list' => 0,
				'map'          => array(),
				'cols'         => array(),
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
		$out   = self::from_posts();
		$names = array_map( 'strtolower', wp_list_pluck( $out, 'name' ) );
		foreach ( (array) self::s( 'venues' )['items'] as $id => $v ) {
			$v = array_merge( self::blank_venue(), is_array( $v ) ? $v : array() );
			$v['capacity'] = array_merge( self::blank_venue()['capacity'], (array) $v['capacity'] );
			// A venue that is a post now is not taken from the typed list as well.
			if ( '' !== trim( $v['name'] ) && ! isset( $out[ $id ] ) && ! in_array( strtolower( $v['name'] ), $names, true ) ) {
				$out[ $id ] = $v;
			}
		}
		return $out;
	}

	private static function vsrc( $key ) {
		$m = self::s( 'venues' )['map'];
		return isset( $m[ $key ] ) ? (string) $m[ $key ] : '';
	}

	/** Is the venue for meetings, weddings or both? From the chosen field, else from the venue type set for all. */
	private static function uses( $id ) {
		if ( ! self::vsrc( 'use' ) ) {
			$meeting = 'EventVenue' !== self::s( 'venues' )['type'];
			return array( $meeting, ! $meeting );
		}
		$v = WPPHI_Content::text( $id, self::vsrc( 'use' ) );
		return array( (bool) preg_match( '/meeting|conference|seminar|event|mice|ประชุม|สัมมนา/iu', $v ), (bool) preg_match( '/wedding|ceremony|แต่งงาน|วิวาห์/iu', $v ) );
	}

	/** @var array|null */
	private static $posts = null;

	public static function flush() {
		self::$posts = null;
	}

	/** Venues that are posts, in the same shape as the typed ones, with "post" and "for". */
	private static function from_posts() {
		if ( null !== self::$posts ) {
			return self::$posts;
		}
		self::$posts = array();
		$c           = self::s( 'venues' );
		if ( ! $c['post_type'] || ! post_type_exists( $c['post_type'] ) ) {
			return self::$posts;
		}
		$list = get_posts( array( 'post_type' => $c['post_type'], 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'suppress_filters' => false ) );
		foreach ( $list as $p ) {
			$num = function ( $k ) use ( $p ) {
				return (int) WPPHI_Content::number( WPPHI_Content::text( $p->ID, self::vsrc( $k ) ) );
			};
			$cap = array();
			foreach ( array_keys( self::all_layouts() ) as $k ) {
				$cap[ $k ] = $num( 'cap_' . $k );
			}
			list( $meeting, $wedding ) = self::uses( $p->ID );
			$pages = array( $p->ID );
			if ( $meeting ) {
				$pages[] = (int) $c['meeting_page'];
			}
			if ( $wedding ) {
				$pages[] = (int) self::s( 'packages' )['hub_page'];
				$pages[] = (int) $c['wedding_list'];
			}
			$size = WPPHI_Content::number( WPPHI_Content::text( $p->ID, self::vsrc( 'size' ) ), true );
			$desc = WPPHI_Content::text( $p->ID, self::vsrc( 'description' ) );
			self::$posts[ $p->post_name ] = array(
				'name'        => WPPHI_Content::text( $p->ID, 'title' ),
				'type'        => $meeting ? 'MeetingRoom' : 'EventVenue',
				'size'        => $size ? (string) $size : '',
				'guests'      => (string) max( $num( 'guests' ), max( $cap ) ),
				'capacity'    => array_intersect_key( $cap, self::layouts() ),
				'description' => $desc ? $desc : WPPHI_Content::text( $p->ID, 'excerpt' ),
				'image'       => (string) get_the_post_thumbnail_url( $p->ID, 'full' ),
				'features'    => implode( "\n", WPPHI_Content::text_lines( $p->ID, self::vsrc( 'features' ) ) ),
				'pages'       => array_values( array_filter( $pages ) ),
				'post'        => $p->ID,
				'all'         => $cap,
				'for'         => array( 'meeting' => $meeting, 'wedding' => $wedding ),
			);
		}
		return self::$posts;
	}

	/** Venues of the site as short references. $use: meeting, wedding or ''. $ids: only these posts. */
	public static function refs( $use = '', $ids = null ) {
		$out = array();
		foreach ( self::from_posts() as $k => $v ) {
			if ( ( ! $use || $v['for'][ $use ] ) && ( null === $ids || in_array( $v['post'], $ids, true ) ) ) {
				$out[] = array( '@type' => $v['type'], '@id' => self::venue_id( $k ), 'name' => $v['name'], 'url' => get_permalink( $v['post'] ) );
			}
		}
		return $out;
	}

	/** The page above a venue in the breadcrumb. */
	public static function parent_page( $id ) {
		$c = self::s( 'venues' );
		if ( ! $c['post_type'] || get_post_type( $id ) !== $c['post_type'] ) {
			return 0;
		}
		list( $meeting ) = self::uses( $id );
		return (int) ( $meeting ? $c['meeting_page'] : self::s( 'packages' )['hub_page'] );
	}

	/** Offers for the packages of a venue post. */
	private static function venue_offers( $k, $v, $where = null ) {
		$id  = $v['post'];
		$tax = WPPHI_Extra::tax( WPPHI_Content::value( $id, self::vsrc( 'tax' ) ) );
		$out = WPPHI_Extra::card_offers( $id, WPPHI_Extra::cards( $id, self::vsrc( 'items' ), self::s( 'venues' )['cols'] ), 'Venue hire', WPPHI_Extra::hotel_ref(), $tax, WPPHI_Extra::currency(), $where );
		foreach ( $out as $i => $o ) {
			$out[ $i ]['name'] = $v['name'] . ' – ' . $o['name'];
		}
		return $out;
	}

	/** What only venue posts have: all photos, all layouts, ceiling, setting, their own page. */
	private static function post_node( $node, $v ) {
		$id          = $v['post'];
		$node['url'] = get_permalink( $id );
		$photos      = array_values( array_unique( array_filter( array_merge( array( $v['image'] ), WPPHI_Content::images( $id, self::vsrc( 'images' ), 50 ) ) ) ) );
		if ( $photos ) {
			$node['image'] = $photos;
		}
		$features = array();
		foreach ( self::all_layouts() as $k => $l ) {
			if ( $v['all'][ $k ] ) {
				$features[] = WPPHI_Extra::feature( $l . ' capacity', $v['all'][ $k ] ) + array( 'unitText' => 'guests' );
			}
		}
		foreach ( WPPHI_Extra::lines( $v['features'] ) as $f ) {
			$features[] = WPPHI_Extra::feature( $f );
		}
		if ( $features ) {
			$node['amenityFeature'] = $features;
		}
		$props = array();
		if ( 'EventVenue' === $node['@type'] && isset( $node['floorSize'] ) ) { // floorSize belongs to rooms only.
			$props[] = array( '@type' => 'PropertyValue', 'name' => 'Floor size', 'value' => $node['floorSize']['value'], 'unitCode' => $node['floorSize']['unitCode'] );
			unset( $node['floorSize'] );
		}
		$x = WPPHI_Content::number( WPPHI_Content::text( $id, self::vsrc( 'ceiling' ) ), true );
		if ( $x ) {
			$props[] = array( '@type' => 'PropertyValue', 'name' => 'Ceiling height', 'value' => $x, 'unitCode' => 'MTR' );
		}
		$x = WPPHI_Content::text( $id, self::vsrc( 'setting' ) );
		if ( $x ) {
			$props[] = array( '@type' => 'PropertyValue', 'name' => 'Setting', 'value' => $x );
		}
		if ( $props ) {
			$node['additionalProperty'] = $props;
		}
		return $node;
	}

	/** The meeting page: a Service held in the meeting rooms, with their packages as its catalog. */
	private static function meetings_node( $page ) {
		$c   = self::s( 'venues' );
		$url = get_permalink( $page );
		$n   = array(
			'@type'       => 'Service',
			'@id'         => $url . '#service-meetings',
			'name'        => '' !== trim( $c['meeting_name'] ) ? trim( $c['meeting_name'] ) : 'Meetings and events at ' . WPPHI_Settings::name(),
			'serviceType' => 'Meetings and events',
			'url'         => $url,
			'provider'    => WPPHI_Extra::hotel_ref(),
		);
		if ( has_excerpt( $page ) ) {
			$n['description'] = WPPHI_Content::text( $page, 'excerpt' );
		}
		if ( has_post_thumbnail( $page ) ) {
			$n['image'] = get_the_post_thumbnail_url( $page, 'full' );
		}
		$refs = self::refs( 'meeting' );
		if ( $refs ) {
			$n['availableChannel'] = array( '@type' => 'ServiceChannel', 'serviceLocation' => $refs, 'serviceUrl' => $url );
		}
		$offers = array();
		foreach ( self::from_posts() as $k => $v ) {
			foreach ( $v['for']['meeting'] ? self::venue_offers( $k, $v ) : array() as $o ) {
				if ( isset( $o['price'] ) ) { // In short: the whole offer is on the venue's page.
					unset( $o['itemOffered'], $o['priceSpecification'], $o['availability'] );
					$offers[] = $o;
				}
			}
		}
		if ( $offers ) {
			$n['hasOfferCatalog'] = array( '@type' => 'OfferCatalog', 'name' => 'Meeting packages', 'itemListElement' => $offers );
		}
		return apply_filters( 'wpphi_meeting_schema', $n );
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
		if ( isset( $v['all'] ) ) {
			$node = self::post_node( $node, $v );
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
			preg_match_all( '/(' . $cur . ')?\s*(' . WPPHI_Content::NUMBER . ')\s*(\+\+|' . $cur . ')?\s*(\+\+|net\b|nett\b|incl[a-z.]*|excl[a-z.]*)?/iu', $hay, $all, PREG_SET_ORDER );
			foreach ( $all as $m ) {
				if ( empty( $m[1] ) && empty( $m[3] ) ) {
					continue; // a number with no currency ("2 nights")
				}
				$price = WPPHI_Content::amount( $m[2] );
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
			if ( $cur && preg_match( '/' . WPPHI_Content::NUMBER . '/u', $last, $m ) ) {
				$out[] = array(
					'name'     => $cells[0],
					'price'    => WPPHI_Content::amount( $m[0] ),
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
			$n = WPPHI_Content::price( $t );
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
			if ( WPPHI_Extra::full() ) {
				$price['currency'] = WPPHI_Extra::currency( $price['currency'] );
			}
		}
		if ( $price && self::src( 'tax' ) ) {
			$tax          = WPPHI_Extra::tax( WPPHI_Content::value( $post_id, self::src( 'tax' ) ) );
			$price['tax'] = null === $tax ? $price['tax'] : $tax;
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
		$own  = WPPHI_Content::date( $post_id, self::src( 'valid_from' ) );
		$from = $own ? $own : $from;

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
			$list = WPPHI_Extra::page( self::s( 'venues' )['wedding_list'] );
			if ( $list && $list === (int) $post_id && self::refs( 'wedding' ) ) {
				$node['availableChannel'] = array( '@type' => 'ServiceChannel', 'serviceLocation' => self::refs( 'wedding' ) );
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
		if ( null !== $p['price']['tax'] || WPPHI_Extra::full() ) {
			$node['priceSpecification'] = WPPHI_Extra::price_spec( $p['price']['price'], $p['price']['currency'], null === $p['price']['tax'] ? null : (bool) $p['price']['tax'] );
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
		$photos = self::src( 'gallery' ) ? WPPHI_Content::images( $post_id, self::src( 'gallery' ), 50 ) : array();
		if ( $photos ) {
			$node['image'] = array_values( array_unique( array_merge( isset( $node['image'] ) ? (array) $node['image'] : array(), $photos ) ) );
		}
		$x = (int) WPPHI_Content::number( WPPHI_Content::text( $post_id, self::src( 'guests' ) ) );
		if ( $x ) {
			$node['eligibleQuantity'] = array( '@type' => 'QuantitativeValue', 'maxValue' => $x, 'unitText' => 'guests' );
		}
		foreach ( WPPHI_Extra::rows( $post_id, self::src( 'extras' ), array( 'name', 'price' ) ) as $r ) {
			$x = (float) WPPHI_Content::price( $r['price'] );
			if ( $r['name'] && $x ) {
				$node['addOn'][] = array( '@type' => 'Offer', 'name' => WPPHI_Extra::plain( $r['name'] ), 'price' => $x, 'priceCurrency' => $p['price']['currency'] );
			}
		}
		if ( WPPHI_Extra::full() ) {
			$node['availability'] = 'https://schema.org/InStock';
		}
		$refs = self::src( 'venues' ) ? self::refs( '', WPPHI_Content::post_ids( $post_id, self::src( 'venues' ) ) ) : array();
		if ( $refs ) {
			$service['availableChannel'] = array( '@type' => 'ServiceChannel', 'serviceLocation' => $refs );
		}
		$items = array( $service );
		foreach ( $p['inclusions'] as $inc ) {
			$items[] = array(
				'@type' => 'Service',
				'name'  => $inc,
			);
		}
		$node['itemOffered'] = 1 === count( $items ) && ! WPPHI_Extra::full() ? $items[0] : $items;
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
		if ( WPPHI_Extra::full() && has_post_thumbnail( $hub ) ) {
			$node['image'] = get_the_post_thumbnail_url( $hub, 'full' );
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
		$vc = self::s( 'venues' );
		if ( $vc['post_type'] && is_singular( $vc['post_type'] ) ) {
			$id = get_queried_object_id();
			WPPHI_Schema::add_faq( WPPHI_Extra::faq( $id, self::vsrc( 'faq' ) ) );
			foreach ( self::from_posts() as $k => $v ) {
				foreach ( $id === $v['post'] ? self::venue_offers( $k, $v, array( '@id' => self::venue_id( $k ) ) ) : array() as $o ) {
					$out['add'][] = $o + array( 'seller' => WPPHI_Extra::hotel_ref() );
				}
			}
		} elseif ( $vc['post_type'] && self::is_page( (int) $vc['meeting_page'] ) ) {
			$out['add'][] = self::meetings_node( get_queried_object_id() );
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

		$o                  = &$out['venues'];
		$o['post_type']     = isset( $v['post_type'] ) ? sanitize_key( $v['post_type'] ) : '';
		$o['type']          = isset( $v['type'] ) && 'EventVenue' === $v['type'] ? 'EventVenue' : 'MeetingRoom';
		$o['meeting_page']  = isset( $v['meeting_page'] ) ? absint( $v['meeting_page'] ) : 0;
		$o['meeting_name']  = isset( $v['meeting_name'] ) ? sanitize_text_field( $v['meeting_name'] ) : '';
		$o['wedding_list']  = isset( $v['wedding_list'] ) ? absint( $v['wedding_list'] ) : 0;
		$o['cols']          = WPPHI_Extra::clean_columns( isset( $v['cols'] ) ? (array) $v['cols'] : array() );
		foreach ( array_keys( self::post_fields() ) as $f ) {
			$o['map'][ $f ] = WPPHI_Extra::clean_source( isset( $v['map'][ $f ] ) ? $v['map'][ $f ] : '' );
		}
		unset( $o );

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
		) + WPPHI_Content::pick(
			$post_type,
			array(
				'valid_from' => array( '/valid_from|start_date/' ),
				'tax'        => array( '/(^|_)tax/' ),
				'gallery'    => array( '/gallery|images$|photos$/' ),
				'guests'     => array( '/guests?$|max_pax/' ),
				'venues'     => array( '/venues?$/' ),
				'extras'     => array( '/extras?$|add_?ons?$/' ),
			),
			array( 'extras' => array_keys( WPPHI_Extra::repeaters( $post_type ) ) )
		);
	}

	/** Best guesses for a venue post type's fields. */
	public static function guess_posts( $post_type ) {
		$want = array(
			'use'         => array( '/(^|_)(use|used_for|purpose)$/', 'tax' => '/use|type|cat/' ),
			'description' => array( '/description$/', '/details$/' ),
			'images'      => array( '/gallery|images$|photos$/' ),
			'size'        => array( '/(size|area|sqm)$/' ),
			'ceiling'     => array( '/ceiling|(^|_)height$/' ),
			'setting'     => array( '/setting$|indoor/' ),
			'features'    => array( '/features$|facilities$|equipment$/' ),
			'guests'      => array( '/(max|up_to|guests|capacity|pax)$/' ),
			'tax'         => array( '/(^|_)tax/' ),
			'faq'         => array( '/faq|question/' ),
			'items'       => array( '/package|price|rate/' ),
		);
		$re   = array( 'ushape' => 'u_?shape', 'hsquare' => 'h_?square|hollow', 'afterparty' => 'after_?party', 'theatre' => 'theat(re|er)', 'classroom' => 'class_?room', 'boardroom' => 'board_?room' );
		foreach ( array_keys( self::all_layouts() ) as $k ) {
			$want[ 'cap_' . $k ] = array( '/(^|_)(' . ( isset( $re[ $k ] ) ? $re[ $k ] : $k ) . ')($|_)/' );
		}
		$rep = array_keys( WPPHI_Extra::repeaters( $post_type ) );
		return WPPHI_Content::pick( $post_type, $want, array( 'faq' => $rep, 'items' => $rep ) );
	}
}
