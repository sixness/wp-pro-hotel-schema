<?php
/**
 * Spa: a post type with one post per treatment group becomes Service JSON-LD with an Offer per treatment
 * and length; the spa itself is a DaySpa inside the hotel. Its facts (hours, phone, facilities …) are typed
 * in the settings or read from an options page or post, field by field.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Spa {

	/** Fields of a spa post: key => label. */
	public static function fields() {
		return array(
			'description' => 'Description (when there is no excerpt)',
			'type'        => 'Kind of service (e.g. Facial)',
			'also_called' => 'Other names, comma separated',
			'audience'    => 'For whom',
			'category'    => 'Category',
			'booking_url' => 'Booking link',
			'faq'         => 'Questions and answers (repeater)',
			'items'       => 'Treatments and prices (repeater)',
		);
	}

	/** Facts of the spa: key => label. */
	public static function facts() {
		return array(
			'name'        => 'Spa name',
			'description' => 'Short description',
			'open'        => 'Opens at',
			'close'       => 'Closes at',
			'days'        => 'Open days (empty = every day)',
			'phone'       => 'Phone (empty = the hotel\'s)',
			'email'       => 'Email (empty = the hotel\'s)',
			'reserve_url' => 'Booking link',
			'price_range' => 'Price range (empty = from the treatment prices)',
			'tax'         => 'Tax in the prices (included / excluded)',
			'rooms'       => 'Number of treatment rooms',
			'facilities'  => 'Facilities, one per line',
			'languages'   => 'Languages, comma separated',
			'photos'      => 'Photos',
		);
	}

	public static function defaults() {
		return array(
			'spa' => array(
				'post_type' => '',
				'page'      => 0,
				'currency'  => '',
				'map'       => array(),
				'cols'      => array(),
				'source'    => '',
				'fact_map'  => array(),
				'facts'     => array(),
			),
		);
	}

	private static function s() {
		return WPPHI_Settings::get()['spa'];
	}

	private static function src( $key ) {
		$m = self::s()['map'];
		return isset( $m[ $key ] ) ? (string) $m[ $key ] : '';
	}

	public static function on() {
		$pt = self::s()['post_type'];
		return $pt && post_type_exists( $pt );
	}

	/** A fact, as saved: from the chosen field, else as typed. */
	public static function fact( $key ) {
		$s = self::s();
		if ( $s['source'] && ! empty( $s['fact_map'][ $key ] ) ) {
			$v = WPPHI_Source::raw_value( $s['source'], $s['fact_map'][ $key ] );
			return is_string( $v ) ? trim( $v ) : $v;
		}
		return isset( $s['facts'][ $key ] ) ? trim( (string) $s['facts'][ $key ] ) : '';
	}

	private static function fact_text( $key ) {
		$v = self::fact( $key );
		return WPPHI_Extra::plain( is_array( $v ) ? implode( ', ', array_filter( $v, 'is_scalar' ) ) : $v );
	}

	private static function page() {
		return WPPHI_Extra::page( self::s()['page'] );
	}

	public static function id() {
		$p = self::page();
		return ( $p ? get_permalink( $p ) : home_url( '/' ) ) . '#spa';
	}

	public static function name() {
		$p = self::page();
		return self::fact_text( 'name' ) ? self::fact_text( 'name' ) : ( $p ? WPPHI_Content::text( $p, 'title' ) : 'Spa' );
	}

	public static function ref() {
		$p = self::page();
		return array( '@type' => 'DaySpa', '@id' => self::id(), 'name' => self::name() ) + ( $p ? array( 'url' => get_permalink( $p ) ) : array() );
	}

	public static function posts() {
		static $ids = array();
		$pt = self::s()['post_type'];
		if ( ! self::on() ) {
			return array();
		}
		if ( ! isset( $ids[ $pt ] ) ) {
			$ids[ $pt ] = get_posts( array( 'post_type' => $pt, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'fields' => 'ids', 'suppress_filters' => false ) );
		}
		return $ids[ $pt ];
	}

	private static function cards( $id ) {
		return WPPHI_Extra::cards( $id, self::src( 'items' ), self::s()['cols'] );
	}

	/** Weekdays in a list or text; none means every day. */
	private static function days() {
		$week = array( 'Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday' );
		$text = self::fact_text( 'days' );
		$out  = array();
		foreach ( $week as $k => $d ) {
			if ( preg_match( '/\b' . $k . '/i', $text ) ) {
				$out[] = $d;
			}
		}
		if ( 2 === count( $out ) && preg_match( '/\b(\w{3})\w*\s*(?:-|–|to)\s*(\w{3})/iu', $text, $m ) ) { // "Mon – Sat"
			$list = array_values( $week );
			$a    = array_search( ucfirst( strtolower( $m[1] ) ), array_keys( $week ), true );
			$b    = array_search( ucfirst( strtolower( $m[2] ) ), array_keys( $week ), true );
			if ( false !== $a && false !== $b ) {
				for ( $out = array(), $i = $a; ; $i = ( $i + 1 ) % 7 ) {
					$out[] = $list[ $i ];
					if ( $i === $b ) {
						break;
					}
				}
			}
		}
		return $out ? $out : array_values( $week );
	}

	/** The spa as a business of its own, at the hotel's address. */
	public static function spa_node() {
		$page  = self::page();
		$hotel = array_intersect_key( WPPHI_Schema::hotel_node(), array_flip( array( 'telephone', 'email', 'address', 'geo', 'currenciesAccepted', 'paymentAccepted' ) ) );
		$n     = array(
			'@type'              => 'DaySpa',
			'@id'                => self::id(),
			'name'               => self::name(),
			'url'                => $page ? get_permalink( $page ) : home_url( '/' ),
			'parentOrganization' => WPPHI_Extra::hotel_ref(),
			'containedInPlace'   => WPPHI_Extra::hotel_ref(),
		) + $hotel;
		foreach ( array( 'description' => 'description', 'phone' => 'telephone', 'email' => 'email', 'price_range' => 'priceRange' ) as $f => $prop ) {
			if ( self::fact_text( $f ) ) {
				$n[ $prop ] = self::fact_text( $f );
			}
		}
		if ( empty( $n['priceRange'] ) ) {
			$all = array();
			foreach ( self::posts() as $id ) {
				$all = array_merge( $all, WPPHI_Extra::prices( self::cards( $id ) ) );
			}
			if ( $all ) {
				$n['priceRange'] = WPPHI_Extra::money( min( $all ), self::currency() ) . ( max( $all ) > min( $all ) ? ' – ' . number_format( max( $all ) ) : '' );
			}
		}
		$img = WPPHI_Extra::urls( is_array( self::fact( 'photos' ) ) ? self::fact( 'photos' ) : WPPHI_Extra::lines( self::fact( 'photos' ) ) );
		if ( ! $img && $page && has_post_thumbnail( $page ) ) {
			$img = array( get_the_post_thumbnail_url( $page, 'full' ) );
		}
		if ( $img ) {
			$n['image'] = $img;
		}
		$open  = WPPHI_Source::time( self::fact_text( 'open' ) );
		$close = WPPHI_Source::time( self::fact_text( 'close' ) );
		if ( $open && $close ) {
			$n['openingHoursSpecification'] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => self::days(), 'opens' => $open, 'closes' => $close );
		}
		foreach ( WPPHI_Extra::lines( self::fact( 'facilities' ) ) as $x ) {
			$n['amenityFeature'][] = WPPHI_Extra::feature( $x );
		}
		if ( (int) self::fact_text( 'rooms' ) ) {
			$n['amenityFeature'][] = WPPHI_Extra::feature( 'Treatment rooms', (int) self::fact_text( 'rooms' ) );
		}
		$x = WPPHI_Extra::lines( self::fact( 'languages' ), true );
		if ( $x ) {
			$n['knowsLanguage'] = $x;
		}
		if ( self::fact_text( 'reserve_url' ) ) {
			$n['potentialAction'] = WPPHI_Extra::reserve( self::fact_text( 'reserve_url' ) );
		}
		return $n;
	}

	private static function currency() {
		return WPPHI_Extra::currency( self::s()['currency'] );
	}

	/** Service of one spa post. $full: with every treatment. */
	public static function service_node( $id, $full = true ) {
		$url = get_permalink( $id );
		$n   = array( '@type' => 'Service', '@id' => $url . '#service', 'name' => WPPHI_Content::text( $id, 'title' ), 'url' => $url );
		$d   = has_excerpt( $id ) ? WPPHI_Content::text( $id, 'excerpt' ) : WPPHI_Content::text( $id, self::src( 'description' ) );
		if ( $d ) {
			$n['description'] = $d;
		}
		if ( ! $full ) {
			return $n;
		}
		$who = self::ref();
		unset( $who['url'] );
		$type             = WPPHI_Content::text( $id, self::src( 'type' ) );
		$n['serviceType'] = $type ? $type : $n['name'];
		$n['provider']    = $who;
		$x                = WPPHI_Extra::lines( WPPHI_Content::text( $id, self::src( 'also_called' ) ), true );
		if ( $x ) {
			$n['alternateName'] = $x;
		}
		$x = WPPHI_Content::text( $id, self::src( 'audience' ) );
		if ( $x ) {
			$n['audience'] = array( '@type' => 'Audience', 'audienceType' => $x );
		}
		$x = WPPHI_Content::text( $id, self::src( 'category' ) );
		if ( $x ) {
			$n['category'] = $x;
		}
		if ( has_post_thumbnail( $id ) ) {
			$n['image'] = get_the_post_thumbnail_url( $id, 'full' );
		}
		$cards = self::cards( $id );
		if ( $cards ) {
			$n['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => $n['name'] . ' menu',
				'itemListElement' => WPPHI_Extra::card_offers( $id, $cards, $n['serviceType'], $who, WPPHI_Extra::tax( self::fact( 'tax' ) ), self::currency() ),
			);
		}
		$p = WPPHI_Extra::prices( $cards );
		if ( $p ) {
			$n['offers'] = array( '@type' => 'AggregateOffer', 'lowPrice' => min( $p ), 'highPrice' => max( $p ), 'priceCurrency' => self::currency(), 'offerCount' => count( $p ) );
		}
		$book = WPPHI_Content::text( $id, self::src( 'booking_url' ) );
		$book = $book ? $book : self::fact_text( 'reserve_url' );
		if ( $book ) {
			$n['potentialAction'] = WPPHI_Extra::reserve( $book );
		}
		return apply_filters( 'wpphi_spa_service_schema', $n, $id );
	}

	/** @return array add => nodes, remove => @ids */
	public static function for_request() {
		$out = array( 'add' => array(), 'remove' => array() );
		if ( ! self::on() ) {
			return $out;
		}
		if ( is_singular( self::s()['post_type'] ) ) {
			$id = get_queried_object_id();
			WPPHI_Schema::add_faq( WPPHI_Extra::faq( $id, self::src( 'faq' ) ) );
			$out['add'][] = self::service_node( $id );
			$out['add'][] = apply_filters( 'wpphi_spa_schema', self::spa_node() );
		} elseif ( self::page() && is_page( self::page() ) ) {
			$n = self::spa_node();
			$l = array();
			foreach ( self::posts() as $id ) {
				$l[] = array( '@type' => 'Offer', 'itemOffered' => self::service_node( $id, false ) );
			}
			if ( $l ) {
				$n['hasOfferCatalog'] = array( '@type' => 'OfferCatalog', 'name' => $n['name'] . ' treatments', 'itemListElement' => $l );
			}
			$out['add'][] = apply_filters( 'wpphi_spa_schema', $n );
		}
		return $out;
	}

	public static function preview() {
		$p = self::posts();
		return $p ? array( self::spa_node(), self::service_node( $p[0] ) ) : array();
	}

	/** Best guesses for a spa post type's fields. */
	public static function guess( $post_type ) {
		$rep = WPPHI_Extra::repeaters( $post_type );
		return WPPHI_Content::pick(
			$post_type,
			array(
				'description' => array( '/intro/', '/description$/', '/details$/' ),
				'type'        => array( '/service_type|treatment_type/' ),
				'also_called' => array( '/also_called|alternate|other_names?/' ),
				'audience'    => array( '/audience|for_whom|suitable/' ),
				'category'    => array( 'tax' => '/cat/' ),
				'booking_url' => array( '/book.*(url|link)/', '/reserv.*(url|link)/' ),
				'faq'         => array( '/faq|question/' ),
				'items'       => array( '/treatment|menu|package|price_list|service/' ),
			),
			array( 'faq' => array_keys( $rep ), 'items' => array_keys( $rep ) )
		);
	}

	/** Best guesses for the spa's facts in a source. */
	public static function guess_facts( $source ) {
		$re  = array(
			'name'        => '/spa_name$/',
			'description' => '/spa_(description|intro|about)$/',
			'open'        => '/spa_(open|opens|open_time|opening_time)$/',
			'close'       => '/spa_(close|closes|close_time|closing_time)$/',
			'days'        => '/spa_(open_)?days$/',
			'phone'       => '/spa_(phone|tel)/',
			'email'       => '/spa_e?mail$/',
			'reserve_url' => '/spa_(reserve|reservation|booking|book)/',
			'price_range' => '/spa_price_range$/',
			'tax'         => '/spa_tax/',
			'rooms'       => '/spa_(treatment_)?rooms$/',
			'facilities'  => '/spa_(facilities|amenities)$/',
			'languages'   => '/spa_languages?$/',
			'photos'      => '/spa_(photos|images|gallery|image|photo)$/',
		);
		$out = array();
		foreach ( $re as $k => $r ) {
			$m         = preg_grep( $r, array_keys( WPPHI_Source::source_fields( $source ) ) );
			$out[ $k ] = $m ? (string) reset( $m ) : '';
		}
		return $out;
	}

	public static function sanitize( $in ) {
		$x   = isset( $in['spa'] ) && is_array( $in['spa'] ) ? wp_unslash( $in['spa'] ) : array();
		$out = self::defaults();
		$o   = &$out['spa'];

		$o['post_type'] = isset( $x['post_type'] ) ? sanitize_key( $x['post_type'] ) : '';
		$o['page']      = isset( $x['page'] ) ? absint( $x['page'] ) : 0;
		$o['currency']  = isset( $x['currency'] ) && preg_match( '/^[A-Za-z]{3}$/', trim( $x['currency'] ) ) ? strtoupper( trim( $x['currency'] ) ) : '';
		foreach ( array_keys( self::fields() ) as $f ) {
			$o['map'][ $f ] = WPPHI_Extra::clean_source( isset( $x['map'][ $f ] ) ? $x['map'][ $f ] : '' );
		}
		$o['cols']   = WPPHI_Extra::clean_columns( isset( $x['cols'] ) ? (array) $x['cols'] : array() );
		$src         = isset( $x['source'] ) ? (string) $x['source'] : '';
		$o['source'] = preg_match( '/^(option:[A-Za-z0-9_\-]+|post:\d+)$/', $src ) ? $src : '';
		foreach ( array_keys( self::facts() ) as $f ) {
			$o['fact_map'][ $f ] = isset( $x['fact_map'][ $f ] ) ? sanitize_text_field( (string) $x['fact_map'][ $f ] ) : '';
			$o['facts'][ $f ]    = isset( $x['facts'][ $f ] ) ? sanitize_textarea_field( (string) $x['facts'][ $f ] ) : '';
		}
		return $out;
	}
}
