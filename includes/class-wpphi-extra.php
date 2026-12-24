<?php
/**
 * Shared parts of the detailed schema: prices, tax, booking actions, rows of a repeater (treatments,
 * packages, questions, extras) and the offers made from them. Rows are read as saved, so they work
 * with ACF repeaters even when ACF is switched off.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Extra {

	/** "Complete page schema" (Schema tab): off on sites that had the plugin before 1.9.0 until switched on. */
	public static function full() {
		return 'on' === WPPHI_Settings::schema_opt( 'full' );
	}

	public static function hotel_ref() {
		return array( '@id' => WPPHI_Schema::hotel_id() );
	}

	/** A page chosen in the settings, in the current language; 0 when it is not published. */
	public static function page( $id ) {
		$id = (int) $id;
		if ( ! $id ) {
			return 0;
		}
		$type = get_post_type( $id );
		$id   = (int) apply_filters( 'wpml_object_id', $id, $type ? $type : 'page', true );
		return 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/** Currency of prices without one of their own: the first currency in Site Info, else the one in the settings. */
	public static function currency( $typed = '' ) {
		if ( WPPHI_Site_Info::on() && preg_match( '/^\s*([A-Za-z]{3})\b/', (string) WPPHI_Site_Info::get( 'stay_currencies' ), $m ) ) {
			return strtoupper( $m[1] );
		}
		if ( ! $typed ) {
			$typed = WPPHI_Settings::get()['offers']['currency'];
		}
		return $typed ? $typed : 'THB';
	}

	/** Are taxes in the price? true / false, or null when the value does not say. Reads yes/no fields, "included", "excluded", "net", "++". */
	public static function tax( $v ) {
		if ( is_array( $v ) ) {
			$v = reset( $v );
		}
		if ( is_bool( $v ) ) {
			return $v;
		}
		$v = strtolower( trim( is_scalar( $v ) ? (string) $v : '' ) );
		if ( '' === $v ) {
			return null;
		}
		if ( preg_match( '/^(0|no|false)$|\+\+|exclu|subject to|not inc|plus /', $v ) ) {
			return false;
		}
		return preg_match( '/^(1|yes|true)$|inclu|\bnet\b/', $v ) ? true : null;
	}

	public static function price_spec( $price, $currency, $tax = null, $unit = '' ) {
		$s = array( '@type' => $unit ? 'UnitPriceSpecification' : 'PriceSpecification', 'price' => $price, 'priceCurrency' => $currency );
		if ( $unit ) {
			$s['unitText'] = $unit;
		}
		if ( null !== $tax ) {
			$s['valueAddedTaxIncluded'] = $tax;
		}
		return $s;
	}

	public static function reserve( $url ) {
		return array(
			'@type'  => 'ReserveAction',
			'target' => array(
				'@type'          => 'EntryPoint',
				'urlTemplate'    => $url,
				'actionPlatform' => array( 'https://schema.org/DesktopWebPlatform', 'https://schema.org/MobileWebPlatform' ),
			),
		);
	}

	/** A booking link that leaves the site; buttons that open a form or another page are not one. */
	public static function outside( $url ) {
		return preg_match( '#^https?://#i', (string) $url ) && wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST );
	}

	public static function feature( $name, $value = true ) {
		return array( '@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => $value );
	}

	public static function plain( $html ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', (string) $html ) ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/** One item per line (or per <li>, <br>, paragraph) → list. */
	public static function lines( $text, $commas = false ) {
		if ( is_array( $text ) ) {
			$text = implode( "\n", array_filter( $text, 'is_scalar' ) );
		}
		$text = preg_replace( '#<br\s*/?>|</(?:li|p|div)>#i', "\n", (string) $text );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		return array_values( array_filter( array_map( 'trim', preg_split( $commas ? '/[,\r\n]+/' : '/[\r\n]+/', $text ) ), 'strlen' ) );
	}

	/** Image URLs from media IDs, URLs or ACF image arrays. */
	public static function urls( $v ) {
		$out = array();
		foreach ( is_array( $v ) && ! isset( $v['url'] ) ? $v : array( $v ) as $x ) {
			if ( is_array( $x ) ) {
				$x = isset( $x['url'] ) ? $x['url'] : '';
			} elseif ( is_numeric( $x ) ) {
				$x = (int) $x ? wp_get_attachment_image_url( (int) $x, 'full' ) : '';
			}
			if ( is_string( $x ) && preg_match( '#^https?://#i', $x ) ) {
				$out[] = $x;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public static function money( $n, $currency ) {
		return trim( $currency . ' ' . number_format( $n, floor( $n ) === (float) $n ? 0 : 2 ) );
	}

	/** 90 → "1 hr 30 min". */
	public static function minutes( $n ) {
		$n = (int) $n;
		return trim( ( $n >= 60 ? intdiv( $n, 60 ) . ( $n >= 120 ? ' hrs' : ' hr' ) : '' ) . ( $n % 60 ? ' ' . $n % 60 . ' min' : '' ) );
	}

	/* ---------------------------------------------------------------------
	 * Repeaters
	 * ------------------------------------------------------------------ */

	/** What the columns of a list of treatments or packages can mean: key => label. */
	public static function columns() {
		return array(
			'name'    => 'Name',
			'text'    => 'Description',
			'image'   => 'Photo',
			'for'     => 'For whom (e.g. couples)',
			'minutes' => 'Length in minutes',
			'hours'   => 'Length in hours',
			'price'   => 'Price',
			'note'    => 'Price note or unit',
		);
	}

	/** Columns of the repeaters saved on a post type: repeater => list of columns ("rates/price" is a repeater inside). */
	public static function repeaters( $post_type ) {
		static $cache = array();
		if ( isset( $cache[ $post_type ] ) ) {
			return $cache[ $post_type ];
		}
		$out = array();
		foreach ( WPPHI_Content::all_meta_keys( $post_type ) as $k ) {
			if ( preg_match( '/^(.+?)_0_(.+)$/', $k, $m ) && ! preg_match( '/_\d+_/', $m[1] ) ) {
				$col = preg_match( '/^(.+?)_\d+_(.+)$/', $m[2], $n ) ? $n[1] . '/' . $n[2] : $m[2];
				$out[ $m[1] ][ $col ] = $col;
			}
		}
		$walk = function ( $f, $pre ) use ( &$walk ) {
			$cols = array();
			foreach ( isset( $f['sub_fields'] ) ? (array) $f['sub_fields'] : array() as $s ) {
				if ( 'repeater' === $s['type'] && '' === $pre ) {
					$cols[ $s['name'] ] = $s['name'];
					$cols              += $walk( $s, $s['name'] . '/' );
				} elseif ( '' !== (string) $s['name'] ) {
					$cols[ $pre . $s['name'] ] = $pre . $s['name'];
				}
			}
			return $cols;
		};
		foreach ( WPPHI_Content::acf_fields( $post_type ) as $f ) {
			if ( 'repeater' === $f['type'] ) {
				$out[ $f['name'] ] = $walk( $f, '' ) + ( isset( $out[ $f['name'] ] ) ? $out[ $f['name'] ] : array() );
			}
		}
		foreach ( $out as $k => $cols ) { // A repeater inside is used through its own columns.
			foreach ( $cols as $c ) {
				if ( strpos( $c, '/' ) ) {
					unset( $cols[ strtok( $c, '/' ) ] );
				}
			}
			$out[ $k ] = array_values( $cols );
		}
		$cache[ $post_type ] = $out;
		return $out;
	}

	/** Which column is which, from their names. */
	public static function guess_columns( $cols, $want = null ) {
		$re  = array(
			'name'     => '/(^|_)(name|title|heading|treatment|package|item)$/',
			'text'     => '/(^|_)(text|description|desc|details?|content)$/',
			'image'    => '/(^|_)(image|photo|picture|img)$/',
			'for'      => '/(^|_)(for|audience|guests?)$/',
			'minutes'  => '/(^|_)(minutes?|mins?|duration)$/',
			'hours'    => '/(^|_)(hours?|hrs?)$/',
			'price'    => '/(^|_)(price|rate|cost)$/',
			'note'     => '/(^|_)(note|unit|suffix|remark)$/',
			'question' => '/(^|_)(question|q|title|heading)$/',
			'answer'   => '/(^|_)(answer|a|text|content|description)$/',
		);
		$out = array();
		foreach ( null === $want ? array_keys( self::columns() ) : $want as $w ) {
			$out[ $w ] = '';
			foreach ( $cols as $c ) {
				if ( preg_match( $re[ $w ], basename( $c ) ) && ! in_array( $c, $out, true ) ) {
					$out[ $w ] = $c;
					break;
				}
			}
		}
		return $out;
	}

	private static function meta( $id, $key ) {
		$v = get_post_meta( $id, $key, true );
		return is_string( $v ) ? trim( $v ) : $v;
	}

	/** Columns to read: the chosen ones, or guessed from this post's rows when none is chosen. */
	private static function use_columns( $id, $key, $chosen, $want ) {
		if ( $chosen && array_filter( $chosen ) ) {
			return $chosen + array_fill_keys( $want, '' );
		}
		$cols = array();
		foreach ( array_keys( (array) get_post_meta( $id ) ) as $k ) {
			if ( 0 === strpos( $k, $key . '_0_' ) ) {
				$c      = substr( $k, strlen( $key ) + 3 );
				$cols[] = preg_match( '/^(.+?)_\d+_(.+)$/', $c, $n ) ? $n[1] . '/' . $n[2] : $c;
			}
		}
		return self::guess_columns( array_unique( $cols ), $want );
	}

	/** Rows of a simple repeater: list of col => value. */
	public static function rows( $id, $source, $want ) {
		if ( 0 !== strpos( (string) $source, 'meta:' ) ) {
			return array();
		}
		$key  = substr( $source, 5 );
		$cols = self::use_columns( $id, $key, array(), $want );
		$out  = array();
		for ( $i = 0, $n = min( 200, (int) self::meta( $id, $key ) ); $i < $n; $i++ ) {
			$r = array();
			foreach ( $want as $w ) {
				$v       = $cols[ $w ] && ! strpos( $cols[ $w ], '/' ) ? self::meta( $id, "{$key}_{$i}_{$cols[ $w ]}" ) : '';
				$r[ $w ] = is_scalar( $v ) ? (string) $v : '';
			}
			$out[] = $r;
		}
		return $out;
	}

	/** Questions and answers of a page. */
	public static function faq( $id, $source ) {
		return array_values(
			array_filter(
				self::rows( $id, $source, array( 'question', 'answer' ) ),
				function ( $r ) {
					return '' !== $r['question'] && '' !== $r['answer'];
				}
			)
		);
	}

	/** Treatments or packages of a page: id, name, text, image, for, rates (label, minutes, price, note). */
	public static function cards( $id, $source, $chosen ) {
		if ( 0 !== strpos( (string) $source, 'meta:' ) ) {
			return array();
		}
		$key  = substr( $source, 5 );
		$cols = self::use_columns( $id, $key, $chosen, array_keys( self::columns() ) );
		$sub  = ''; // The repeater inside that holds the prices, if any.
		foreach ( array( 'minutes', 'hours', 'price', 'note' ) as $c ) {
			if ( strpos( (string) $cols[ $c ], '/' ) ) {
				$sub = strtok( $cols[ $c ], '/' );
			}
		}
		$out  = array();
		$seen = array();
		for ( $i = 0, $n = min( 200, (int) self::meta( $id, $key ) ); $i < $n; $i++ ) {
			$get = function ( $col, $j = 0 ) use ( $id, $key, $i, $cols ) {
				$c = (string) $cols[ $col ];
				if ( '' === $c ) {
					return '';
				}
				$v = self::meta( $id, "{$key}_{$i}_" . ( strpos( $c, '/' ) ? str_replace( '/', "_{$j}_", $c ) : $c ) );
				return is_scalar( $v ) ? (string) $v : '';
			};
			$name = self::plain( $get( 'name' ) );
			if ( '' === $name ) {
				continue;
			}
			$rates = array();
			for ( $j = 0, $m = $sub ? min( 50, (int) self::meta( $id, "{$key}_{$i}_{$sub}" ) ) : 1; $j < $m; $j++ ) {
				$min     = (int) WPPHI_Content::number( $get( 'minutes', $j ) );
				$min     = $min ? $min : (int) round( 60 * (float) WPPHI_Content::number( $get( 'hours', $j ), true ) );
				$rates[] = array( 'label' => self::minutes( $min ), 'minutes' => $min, 'price' => (float) WPPHI_Content::price( $get( 'price', $j ) ), 'note' => $get( 'note', $j ) );
			}
			$slug          = sanitize_title( $name );
			$seen[ $slug ] = isset( $seen[ $slug ] ) ? $seen[ $slug ] + 1 : 1;
			$out[]         = array(
				'id'    => $slug . ( $seen[ $slug ] > 1 ? '-' . $seen[ $slug ] : '' ),
				'name'  => $name,
				'text'  => self::plain( $get( 'text' ) ),
				'image' => current( self::urls( $get( 'image' ) ) ),
				'for'   => $get( 'for' ),
				'rates' => $rates,
			);
		}
		return $out;
	}

	public static function prices( $cards ) {
		$out = array();
		foreach ( $cards as $r ) {
			$out = array_merge( $out, array_filter( wp_list_pluck( $r['rates'], 'price' ) ) );
		}
		return $out;
	}

	/** One Offer per card and length. $kind is the service type; $provider and $where say who and where. */
	public static function card_offers( $id, $cards, $kind, $provider, $tax, $currency, $where = null ) {
		$out = array();
		$url = get_permalink( $id );
		foreach ( $cards as $r ) {
			$s = array( '@type' => 'Service', '@id' => "$url#{$r['id']}", 'name' => $r['name'], 'serviceType' => $kind, 'provider' => $provider );
			if ( $r['text'] ) {
				$s['description'] = $r['text'];
			}
			if ( $r['image'] ) {
				$s['image'] = $r['image'];
			}
			if ( $r['for'] ) {
				$s['audience'] = array( '@type' => 'Audience', 'audienceType' => $r['for'] );
			}
			if ( $where ) {
				$s['availableChannel'] = array( '@type' => 'ServiceChannel', 'serviceLocation' => $where );
			}
			foreach ( $r['rates'] ? $r['rates'] : array( array( 'label' => '', 'minutes' => 0, 'price' => 0, 'note' => '' ) ) as $i => $x ) {
				$o = array( '@type' => 'Offer', '@id' => "$url#{$r['id']}-" . ( $i + 1 ), 'name' => $r['name'] . ( $x['label'] ? ' – ' . $x['label'] : '' ), 'url' => "$url#{$r['id']}" );
				if ( $x['price'] ) {
					$spec               = self::price_spec( $x['price'], $currency, $tax, $x['note'] );
					$o['price']         = $x['price'];
					$o['priceCurrency'] = $currency;
					$o['availability']  = 'https://schema.org/InStock';
					if ( $x['minutes'] ) {
						$spec['@type']             = 'UnitPriceSpecification';
						$spec['referenceQuantity'] = array( '@type' => 'QuantitativeValue', 'value' => $x['minutes'], 'unitCode' => 'MIN', 'unitText' => 'minutes' );
					}
					$o['priceSpecification'] = $spec;
				}
				$o['itemOffered'] = $i ? array( '@type' => 'Service', '@id' => $s['@id'], 'name' => $s['name'] ) : $s;
				$out[]            = $o;
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	public static function clean_source( $v ) {
		return preg_match( '/^(title|excerpt|content|thumbnail|tax:[a-z0-9_\-]+|meta:[A-Za-z0-9_\-]+)$/', (string) $v ) ? (string) $v : '';
	}

	public static function clean_columns( $in ) {
		$out = array();
		foreach ( array_keys( self::columns() ) as $c ) {
			$v         = isset( $in[ $c ] ) ? (string) $in[ $c ] : '';
			$out[ $c ] = preg_match( '#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)?$#', $v ) ? $v : '';
		}
		return $out;
	}
}
