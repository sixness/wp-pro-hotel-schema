<?php
/**
 * Settings model: one option (wpphi_settings) holding the hotel's facts, its policies and the schema options.
 * Every output (widget, shortcodes, dynamic tags, JSON-LD) reads from here, so they always agree.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Settings {

	/** @var array|null */
	private static $cache = null;

	/** Hotel types offered in the settings (schema.org LodgingBusiness subtypes). */
	public static function hotel_types() {
		return array(
			'Hotel'           => 'Hotel',
			'Resort'          => 'Resort',
			'LodgingBusiness' => 'Lodging business (general)',
			'BedAndBreakfast' => 'Bed and breakfast',
			'Hostel'          => 'Hostel',
			'Motel'           => 'Motel',
			'Campground'      => 'Campground',
		);
	}

	/** The policies every new site starts with. Answers start empty: an empty answer is never shown. */
	public static function default_policies() {
		return array(
			'checkin'      => array(
				'label'    => 'Check-in',
				'question' => 'What time is check-in?',
				'answer'   => 'Check-in is from {checkin_time}.',
				'icon'     => 'checkin',
				'enabled'  => 1,
			),
			'checkout'     => array(
				'label'    => 'Check-out',
				'question' => 'What time is check-out?',
				'answer'   => 'Check-out is until {checkout_time}.',
				'icon'     => 'checkout',
				'enabled'  => 1,
			),
			'children'     => array(
				'label'    => 'Children',
				'question' => 'Are children welcome?',
				'answer'   => '',
				'icon'     => 'child',
				'enabled'  => 1,
			),
			'pets'         => array(
				'label'    => 'Pets',
				'question' => 'Are pets allowed?',
				'answer'   => '',
				'icon'     => 'paw',
				'enabled'  => 1,
			),
			'fees'         => array(
				'label'    => 'Fees',
				'question' => 'Are there any extra fees or taxes?',
				'answer'   => '',
				'icon'     => 'coins',
				'enabled'  => 1,
			),
			'cancellation' => array(
				'label'    => 'Cancellation',
				'question' => 'What is the cancellation policy?',
				'answer'   => '',
				'icon'     => 'calendar',
				'enabled'  => 1,
			),
			'parking'      => array(
				'label'    => 'Parking',
				'question' => 'Is parking available?',
				'answer'   => '',
				'icon'     => 'car',
				'enabled'  => 1,
			),
		);
	}

	public static function defaults() {
		return array(
			'hotel'    => array(
				'type'          => 'Hotel',
				'name'          => '',
				'description'   => '',
				'address_full'  => '',
				'street'        => '',
				'locality'      => '',
				'region'        => '',
				'postal'        => '',
				'country'       => 'TH',
				'phone'         => '',
				'email'         => '',
				'line_id'       => '',
				'website'       => '',
				'map_url'       => '',
				'booking_url'   => '',
				'lat'           => '',
				'lng'           => '',
				'image'         => '',
				'logo'          => '',
				'price_range'   => '',
				'star_rating'   => '',
				'rooms'         => '',
				'same_as'       => '',
				'checkin_time'  => '',
				'checkout_time' => '',
				'pets'          => '',
			),
			'policies' => self::default_policies(),
			'schema'   => array(
				'hotel'       => 'auto',
				'hotel_where' => 'front',
				'faq'         => 'on',
				'faq_combine' => 'on',
				'full'        => 'off',
			),
			'display'  => array(
				'time_format' => '',
			),
			'hotel_src' => array(
				'source' => '',
				'map'    => array(),
			),
		) + WPPHI_Content::defaults() + WPPHI_Venues::defaults() + WPPHI_Spa::defaults();
	}

	/** All settings, merged with defaults. */
	public static function get() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved    = get_option( WPPHI_OPTION, null );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) ) {
			self::$cache = $defaults;
			return self::$cache;
		}
		$out = array();
		foreach ( array( 'hotel', 'schema', 'display', 'hotel_src' ) as $group ) {
			$out[ $group ] = array_merge( $defaults[ $group ], isset( $saved[ $group ] ) && is_array( $saved[ $group ] ) ? $saved[ $group ] : array() );
		}
		foreach ( array( 'rooms', 'offers' ) as $kind ) {
			$x            = isset( $saved[ $kind ] ) && is_array( $saved[ $kind ] ) ? $saved[ $kind ] : array();
			$out[ $kind ] = array_merge( $defaults[ $kind ], $x );
			$out[ $kind ]['map'] = array_merge( $defaults[ $kind ]['map'], isset( $x['map'] ) && is_array( $x['map'] ) ? $x['map'] : array() );
		}
		$vd = WPPHI_Venues::defaults();
		$sv = isset( $saved['venues'] ) && is_array( $saved['venues'] ) ? $saved['venues'] : array();
		$out['venues'] = array_merge( $vd['venues'], $sv );
		$out['venues']['items'] = isset( $sv['items'] ) && is_array( $sv['items'] ) ? $sv['items'] : array();
		$out['spa'] = array_merge( $defaults['spa'], isset( $saved['spa'] ) && is_array( $saved['spa'] ) ? $saved['spa'] : array() );
		$sp = isset( $saved['packages'] ) && is_array( $saved['packages'] ) ? $saved['packages'] : array();
		$out['packages'] = array_merge( $vd['packages'], $sp );
		$out['packages']['map'] = array_merge( $vd['packages']['map'], isset( $sp['map'] ) && is_array( $sp['map'] ) ? $sp['map'] : array() );
		// Policies keep the saved order and the saved set (deleted ones stay deleted).
		$out['policies'] = isset( $saved['policies'] ) && is_array( $saved['policies'] ) ? $saved['policies'] : $defaults['policies'];
		foreach ( $out['policies'] as $id => $p ) {
			$out['policies'][ $id ] = array_merge(
				array(
					'label'    => '',
					'question' => '',
					'answer'   => '',
					'icon'     => 'info',
					'enabled'  => 1,
				),
				is_array( $p ) ? $p : array()
			);
		}
		self::$cache = $out;
		return self::$cache;
	}

	public static function flush() {
		self::$cache = null;
		WPPHI_Venues::flush();
	}

	/** One hotel field: from the site-info source when it is mapped there, otherwise as typed here. */
	public static function hotel( $key ) {
		$from = WPPHI_Source::hotel( $key );
		if ( null !== $from ) {
			return $from;
		}
		return self::typed( $key );
	}

	/** The value typed in Hotel Info (ignoring the site-info source). */
	public static function typed( $key ) {
		$s = self::get();
		return isset( $s['hotel'][ $key ] ) ? (string) $s['hotel'][ $key ] : '';
	}

	public static function schema_opt( $key ) {
		$s = self::get();
		return isset( $s['schema'][ $key ] ) ? (string) $s['schema'][ $key ] : '';
	}

	/** Hotel name, falling back to the site title. */
	public static function name() {
		$n = self::hotel( 'name' );
		return '' !== $n ? $n : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	public static function website() {
		$w = self::hotel( 'website' );
		return '' !== $w ? $w : home_url( '/' );
	}

	/** "14:00" → site's time format (or the plugin's own format). */
	public static function format_time( $hhmm ) {
		$hhmm = trim( (string) $hhmm );
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $hhmm, $m ) ) {
			return $hhmm;
		}
		$s      = self::get();
		$format = '' !== $s['display']['time_format'] ? $s['display']['time_format'] : get_option( 'time_format', 'H:i' );
		$ts     = gmmktime( (int) $m[1], (int) $m[2], 0, 1, 1, 2000 );
		return function_exists( 'wp_date' ) ? wp_date( $format, $ts, new DateTimeZone( 'UTC' ) ) : gmdate( $format, $ts );
	}

	/** "14:00" → "14:00:00" for schema.org. */
	public static function schema_time( $hhmm ) {
		return preg_match( '/^(\d{1,2}):(\d{2})$/', trim( (string) $hhmm ), $m ) ? sprintf( '%02d:%02d:00', $m[1], $m[2] ) : '';
	}

	public static function line_url() {
		$id = trim( self::hotel( 'line_id' ) );
		if ( '' === $id ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $id ) ) {
			return $id;
		}
		return 'https://line.me/R/ti/p/@' . rawurlencode( ltrim( $id, '@' ) );
	}

	public static function phone_link() {
		return WPPHI_Site_Info::link( 'phone', self::hotel( 'phone' ) );
	}

	public static function map_link() {
		$m = self::hotel( 'map_url' );
		if ( '' !== $m ) {
			return $m;
		}
		$lat = self::hotel( 'lat' );
		$lng = self::hotel( 'lng' );
		if ( '' !== $lat && '' !== $lng ) {
			return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $lat . ',' . $lng );
		}
		$addr = self::address();
		return '' !== $addr ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( self::name() . ', ' . $addr ) : '';
	}

	/** Address on one line. */
	public static function address() {
		$full = trim( preg_replace( '/\s*[\r\n]+\s*/', ', ', self::hotel( 'address_full' ) ) );
		if ( '' !== $full ) {
			return rtrim( $full, '.' );
		}
		$parts = array();
		foreach ( array( 'street', 'locality', 'region', 'postal' ) as $k ) {
			$v = trim( self::hotel( $k ) );
			if ( '' !== $v ) {
				$parts[] = $v;
			}
		}
		$line    = implode( ', ', $parts );
		$country = trim( self::hotel( 'country' ) );
		$names   = array(
			'TH' => 'Thailand',
			'KH' => 'Cambodia',
			'LA' => 'Laos',
			'VN' => 'Vietnam',
			'MM' => 'Myanmar',
			'MY' => 'Malaysia',
		);
		if ( '' !== $country ) {
			$country = isset( $names[ strtoupper( $country ) ] ) ? $names[ strtoupper( $country ) ] : $country;
			$line   .= ( '' !== $line ? ', ' : '' ) . $country;
		}
		return $line;
	}

	/** Values for {placeholders} inside policy answers. */
	public static function placeholders() {
		return array(
			'{hotel_name}'    => self::name(),
			'{checkin_time}'  => self::format_time( self::hotel( 'checkin_time' ) ),
			'{checkout_time}' => self::format_time( self::hotel( 'checkout_time' ) ),
			'{phone}'         => self::hotel( 'phone' ),
			'{email}'         => self::hotel( 'email' ),
			'{line_id}'       => self::hotel( 'line_id' ),
			'{address}'       => self::address(),
		);
	}

	public static function fill( $text ) {
		return strtr( (string) $text, self::placeholders() );
	}

	/**
	 * Policies ready to show: enabled, with a non-empty answer, placeholders filled.
	 *
	 * @param array $only Policy ids to keep (in this order is NOT applied — settings order wins). Empty = all.
	 * @return array id => array( label, question, answer, icon )
	 */
	public static function policies( $only = array() ) {
		$s   = self::get();
		$out = array();
		$only = array_filter( array_map( 'sanitize_key', (array) $only ) );
		foreach ( $s['policies'] as $id => $p ) {
			if ( $only && ! in_array( (string) $id, $only, true ) ) {
				continue;
			}
			if ( empty( $p['enabled'] ) ) {
				continue;
			}
			foreach ( array( 'checkin_time', 'checkout_time' ) as $t ) {
				if ( false !== strpos( $p['answer'], '{' . $t . '}' ) && '' === self::hotel( $t ) ) {
					$p['answer'] = ''; // "Check-in is from ." says nothing.
				}
			}
			$answer = trim( self::fill( $p['answer'] ) );
			if ( '' === $answer ) {
				continue;
			}
			$question = trim( self::fill( $p['question'] ) );
			$label    = trim( self::fill( $p['label'] ) );
			$out[ $id ] = array(
				'label'    => '' !== $label ? $label : $question,
				'question' => '' !== $question ? $question : $label,
				'answer'   => $answer,
				'icon'     => $p['icon'],
			);
		}
		return $out;
	}

	/** Every policy id => label, for pickers (including ones without an answer yet). */
	public static function policy_choices() {
		$s   = self::get();
		$out = array();
		foreach ( $s['policies'] as $id => $p ) {
			$out[ $id ] = '' !== $p['label'] ? $p['label'] : ( '' !== $p['question'] ? $p['question'] : $id );
		}
		return $out;
	}

	/**
	 * A single value for shortcodes and dynamic tags.
	 * Fields: name, type, description, address, street, locality, region, postal, country, phone, phone_link,
	 * email, email_link, line_id, line_url, website, map_url, lat, lng, price_range, star_rating, rooms,
	 * checkin_time, checkout_time, policy:{id} (answer), policy_question:{id}.
	 */
	public static function field( $field ) {
		$field = trim( (string) $field );
		if ( 0 === strpos( $field, 'policy:' ) || 0 === strpos( $field, 'policy_question:' ) ) {
			list( $kind, $id ) = explode( ':', $field, 2 );
			$all = self::policies( array( $id ) );
			if ( ! isset( $all[ sanitize_key( $id ) ] ) ) {
				return '';
			}
			return 'policy' === $kind ? $all[ sanitize_key( $id ) ]['answer'] : $all[ sanitize_key( $id ) ]['question'];
		}
		if ( 'fax' === $field || preg_match( '/^(contact|contact_link|profile):/', $field ) ) {
			return WPPHI_Site_Info::field( $field );
		}
		switch ( $field ) {
			case 'name':
				return self::name();
			case 'address':
				return self::address();
			case 'phone_link':
				return self::phone_link();
			case 'email_link':
				return '' !== self::hotel( 'email' ) ? 'mailto:' . self::hotel( 'email' ) : '';
			case 'line_url':
				return self::line_url();
			case 'website':
				return self::website();
			case 'booking_url':
				return self::hotel( 'booking_url' );
			case 'map_url':
				return self::map_link();
			case 'checkin_time':
			case 'checkout_time':
				return self::format_time( self::hotel( $field ) );
			default:
				return self::hotel( $field );
		}
	}

	/** Fields offered in pickers (dynamic tags, admin cheat sheet). */
	public static function field_choices() {
		$out = array(
			'name'          => 'Hotel name',
			'address'       => 'Address (one line)',
			'phone'         => 'Phone',
			'email'         => 'Email',
			'line_id'       => 'LINE ID',
			'checkin_time'  => 'Check-in time',
			'checkout_time' => 'Check-out time',
			'booking_url'   => 'Booking link',
			'description'   => 'Description',
			'street'        => 'Street address',
			'locality'      => 'City / district',
			'region'        => 'Province / region',
			'postal'        => 'Postal code',
			'country'       => 'Country code',
			'price_range'   => 'Price range',
			'star_rating'   => 'Star rating',
			'rooms'         => 'Number of rooms',
		);
		if ( WPPHI_Site_Info::on() ) {
			$out['fax'] = 'Fax';
			foreach ( WPPHI_Site_Info::contacts() as $id => $c ) {
				$out[ 'contact:' . $id ] = $c['label'];
			}
		}
		foreach ( self::policy_choices() as $id => $label ) {
			$out[ 'policy:' . $id ] = 'Policy: ' . $label;
		}
		return $out;
	}

	public static function link_choices() {
		$out = array(
			'phone_link'  => 'Phone (call)',
			'email_link'  => 'Email',
			'line_url'    => 'LINE',
			'map_url'     => 'Google Maps',
			'booking_url' => 'Book now',
			'website'     => 'Website',
		);
		if ( WPPHI_Site_Info::on() ) {
			foreach ( WPPHI_Site_Info::contacts() as $id => $c ) {
				if ( 'text' !== $c['type'] ) {
					$out[ 'contact_link:' . $id ] = $c['label'];
				}
			}
			foreach ( WPPHI_Site_Info::profiles() as $name => $label ) {
				$out[ 'profile:' . $name ] = $label;
			}
		}
		return $out;
	}

	/** Choices with today's value beside each, for the Elementor pickers. Empty facts are marked. */
	public static function with_values( $choices ) {
		foreach ( $choices as $k => $label ) {
			$v = preg_replace( '#^(tel:|mailto:|https?://(www\.)?)#i', '', (string) self::field( $k ) );
			$choices[ $k ] = $label . ( '' !== $v ? ' · ' . wp_html_excerpt( $v, 36, '…' ) : ' (ยังไม่ได้กรอก)' );
		}
		return $choices;
	}

	/* ---------------------------------------------------------------------
	 * Saving
	 * ------------------------------------------------------------------ */

	/** Clean a submitted (or imported) settings array. */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$out = $d;
		$in  = is_array( $in ) ? $in : array();

		$h = isset( $in['hotel'] ) && is_array( $in['hotel'] ) ? $in['hotel'] : array();
		foreach ( $d['hotel'] as $k => $default ) {
			$v = isset( $h[ $k ] ) ? wp_unslash( $h[ $k ] ) : $default;
			if ( is_array( $v ) ) {
				$v = '';
			}
			switch ( $k ) {
				case 'description':
				case 'same_as':
				case 'address_full':
					$v = sanitize_textarea_field( $v );
					break;
				case 'email':
					$v = sanitize_email( $v );
					break;
				case 'website':
				case 'map_url':
				case 'booking_url':
				case 'image':
				case 'logo':
					$v = esc_url_raw( trim( $v ) );
					break;
				case 'lat':
				case 'lng':
					$v = preg_replace( '/[^0-9.\-]/', '', $v );
					break;
				case 'type':
					$v = array_key_exists( $v, self::hotel_types() ) ? $v : 'Hotel';
					break;
				case 'country':
					$v = strtoupper( substr( sanitize_text_field( $v ), 0, 2 ) );
					break;
				case 'checkin_time':
				case 'checkout_time':
					$v = preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', trim( $v ) ) ? trim( $v ) : '';
					break;
				case 'pets':
					$v = in_array( $v, array( '', 'yes', 'no' ), true ) ? $v : '';
					break;
				case 'star_rating':
					$v = '' === trim( $v ) ? '' : (string) max( 1, min( 5, (float) $v ) );
					break;
				case 'rooms':
					$v = '' === trim( $v ) ? '' : (string) absint( $v );
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			$out['hotel'][ $k ] = $v;
		}

		// Policies: list of rows in display order.
		$out['policies'] = array();
		$rows            = isset( $in['policies'] ) && is_array( $in['policies'] ) ? $in['policies'] : array();
		$icons           = array_keys( WPPHI_Render::icons() );
		foreach ( $rows as $key => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$row = wp_unslash( $row );
			$id  = isset( $row['id'] ) && '' !== $row['id'] ? sanitize_key( $row['id'] ) : '';
			$key = sanitize_key( (string) $key );
			if ( '' === $id && '' !== $key && ! is_numeric( $key ) && 0 !== strpos( $key, 'new-' ) ) {
				$id = $key; // imported settings keyed by id
			}
			if ( '' === $id && ! empty( $row['label'] ) ) {
				$id = sanitize_key( remove_accents( str_replace( ' ', '-', strtolower( (string) $row['label'] ) ) ) ); // new row
			}
			if ( '' === $id || is_numeric( $id ) ) {
				$id = 'policy-' . substr( md5( wp_json_encode( $row ) . microtime() ), 0, 6 );
			}
			while ( isset( $out['policies'][ $id ] ) ) {
				$id .= '-2';
			}
			$out['policies'][ $id ] = array(
				'label'    => sanitize_text_field( isset( $row['label'] ) ? $row['label'] : '' ),
				'question' => sanitize_text_field( isset( $row['question'] ) ? $row['question'] : '' ),
				'answer'   => sanitize_textarea_field( isset( $row['answer'] ) ? $row['answer'] : '' ),
				'icon'     => isset( $row['icon'] ) && in_array( $row['icon'], $icons, true ) ? $row['icon'] : 'info',
				'enabled'  => empty( $row['enabled'] ) ? 0 : 1,
			);
		}

		$sc                            = isset( $in['schema'] ) && is_array( $in['schema'] ) ? $in['schema'] : array();
		$out['schema']['hotel']        = isset( $sc['hotel'] ) && in_array( $sc['hotel'], array( 'auto', 'standalone', 'off' ), true ) ? $sc['hotel'] : 'auto';
		$out['schema']['hotel_where']  = isset( $sc['hotel_where'] ) && in_array( $sc['hotel_where'], array( 'front', 'all' ), true ) ? $sc['hotel_where'] : 'front';
		if ( isset( $sc['faq_combine'] ) ) {
			$out['schema']['faq_combine'] = 'off' === $sc['faq_combine'] ? 'off' : 'on';
		} else {
			$out['schema']['faq_combine'] = empty( $sc['faq_present'] ) ? 'on' : 'off';
		}
		if ( isset( $sc['faq'] ) ) {
			$out['schema']['faq'] = 'off' === $sc['faq'] ? 'off' : 'on';
		} else {
			// Unticked checkbox on the settings page.
			$out['schema']['faq'] = empty( $sc['faq_present'] ) ? 'on' : 'off';
		}
		$out['schema']['full']         = isset( $sc['full'] ) && 'on' === $sc['full'] ? 'on' : 'off';
		$out['display']['time_format'] = isset( $in['display']['time_format'] ) ? sanitize_text_field( wp_unslash( $in['display']['time_format'] ) ) : '';
		$out                           = array_merge( $out, WPPHI_Content::sanitize( $in ), WPPHI_Venues::sanitize( $in ), WPPHI_Spa::sanitize( $in ) );
		$out['hotel_src']              = WPPHI_Source::sanitize( isset( $in['hotel_src'] ) ? $in['hotel_src'] : array() );

		return $out;
	}

	public static function save( $clean ) {
		update_option( WPPHI_OPTION, $clean, true );
		self::flush();
	}
}
