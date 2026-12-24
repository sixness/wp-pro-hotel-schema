<?php
/**
 * JSON-LD: Hotel (or Resort / LodgingBusiness …) from the settings, and FAQPage from the Policy Facts
 * shown on the page.
 *
 * Hotel schema modes
 * - auto:       when Rank Math or Yoast prints a schema graph, the hotel facts are merged into its
 *               Organization node (same @id, so search engines see ONE hotel), as on Nora Buri.
 *               Without an SEO plugin it prints its own <script>.
 * - standalone: always print its own <script>.
 * - off:        no Hotel schema.
 *
 * Rooms & Offers (class-wpphi-content.php): HotelRoom on room pages, Offer on offer pages and ItemList
 * on the room / offer list pages, built from the site's own fields and linked to the hotel by @id. With
 * an SEO plugin they replace its nodes that have the same @id (e.g. Rank Math schema templates).
 *
 * FAQPage is printed in the footer, only on pages that actually show Policy Facts (widget or shortcode
 * with schema on), only with the answers shown there — schema always matches what visitors see.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Schema {

	/** @var array question => answer, collected while the page renders. */
	private static $faq = array();

	private static $hotel_done = false;

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'hook' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_faq' ), 99 );
		add_filter( 'elementor/widget/render_content', array( __CLASS__, 'take_elementor_faq' ), 99, 2 );
		// With Elementor's element cache, static widgets are stored as HTML and not rendered again; FAQ
		// widgets with "FAQ Schema" must render on every visit for their questions to join the FAQPage.
		add_filter( 'elementor/element/is_dynamic_content', array( __CLASS__, 'faq_widgets_dynamic' ), 10, 3 );
	}

	public static function faq_widgets_dynamic( $dynamic, $raw, $element = null ) {
		if ( $dynamic || ! is_array( $raw ) || empty( $raw['widgetType'] ) ) {
			return $dynamic;
		}
		if ( in_array( $raw['widgetType'], array( 'accordion', 'toggle', 'nested-accordion' ), true )
			&& isset( $raw['settings']['faq_schema'] ) && 'yes' === $raw['settings']['faq_schema']
			&& 'off' !== WPPHI_Settings::schema_opt( 'faq' ) && 'off' !== WPPHI_Settings::schema_opt( 'faq_combine' ) ) {
			return true;
		}
		return $dynamic;
	}

	/**
	 * Elementor's Accordion / Toggle / Nested Accordion print their own FAQPage when "FAQ Schema" is on.
	 * With "One FAQPage per page" on, their questions join this plugin's FAQPage instead, so a page
	 * with an FAQ accordion and Policy Facts has one FAQPage (as Google expects), not two.
	 */
	public static function take_elementor_faq( $content, $widget ) {
		if ( ! is_string( $content ) || false === strpos( $content, 'FAQPage' ) || 'off' === WPPHI_Settings::schema_opt( 'faq' ) || 'off' === WPPHI_Settings::schema_opt( 'faq_combine' ) ) {
			return $content;
		}
		if ( ! in_array( $widget->get_name(), array( 'accordion', 'toggle', 'nested-accordion' ), true ) || is_admin() || self::is_editor() ) {
			return $content;
		}
		return preg_replace_callback(
			'#<script type="application/ld\+json">(.*?)</script>#s',
			function ( $m ) {
				$data = json_decode( $m[1], true );
				if ( ! is_array( $data ) || 'FAQPage' !== ( isset( $data['@type'] ) ? $data['@type'] : '' ) || empty( $data['mainEntity'] ) ) {
					return $m[0];
				}
				$items = array();
				foreach ( (array) $data['mainEntity'] as $q ) {
					$name = isset( $q['name'] ) ? self::plain( $q['name'] ) : '';
					$text = isset( $q['acceptedAnswer']['text'] ) ? self::plain( $q['acceptedAnswer']['text'] ) : '';
					if ( '' !== $name && '' !== $text ) {
						$items[] = array(
							'question' => $name,
							'answer'   => $text,
						);
					}
				}
				if ( ! $items ) {
					return $m[0];
				}
				self::add_faq( $items );
				return '';
			},
			$content
		);
	}

	private static function plain( $html ) {
		$t = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', rtrim( $t, '`' ) ) );
	}

	/** @var array Room / offer / list nodes for this request, and @ids to drop from an SEO plugin's graph. */
	private static $extra = array( 'add' => array(), 'remove' => array() );

	private static $hotel_on = false;

	private static $extra_done = false;

	public static function hook() {
		if ( is_admin() || is_feed() || is_404() ) {
			return;
		}
		$mode           = WPPHI_Settings::schema_opt( 'hotel' );
		self::$hotel_on = 'off' !== $mode && self::hotel_here();
		self::$extra    = WPPHI_Content::for_request();
		foreach ( array( WPPHI_Venues::for_request(), WPPHI_Spa::for_request() ) as $more ) {
			self::$extra['add']    = array_merge( self::$extra['add'], $more['add'] );
			self::$extra['remove'] = array_merge( self::$extra['remove'], $more['remove'] );
		}
		if ( ! self::$hotel_on && ! self::$extra['add'] && ! self::$extra['remove'] ) {
			return;
		}
		if ( 'standalone' !== $mode && defined( 'RANK_MATH_VERSION' ) ) {
			add_filter( 'rank_math/json_ld', array( __CLASS__, 'merge_rank_math' ), 99, 2 );
			// Our own scripts: rooms / offers / lists, and the hotel if Rank Math printed no graph here.
			add_action( 'wp_head', array( __CLASS__, 'print_fallback' ), 999 );
			return;
		}
		if ( 'standalone' !== $mode && defined( 'WPSEO_VERSION' ) ) {
			add_filter( 'wpseo_schema_graph', array( __CLASS__, 'merge_yoast' ), 99, 2 );
			add_action( 'wp_head', array( __CLASS__, 'print_fallback' ), 999 );
			return;
		}
		add_action( 'wp_head', array( __CLASS__, 'print_all' ), 20 );
	}

	/** The hotel's @id that rooms and offers point to. */
	public static function hotel_id() {
		$mode = WPPHI_Settings::schema_opt( 'hotel' );
		if ( 'standalone' !== $mode && ( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ) ) {
			return trailingslashit( home_url() ) . '#organization';
		}
		return trailingslashit( home_url() ) . '#hotel';
	}

	private static function strip( array $node ) {
		unset( $node['_own'] );
		return $node;
	}

	public static function print_all() {
		if ( ! self::$hotel_done && self::$hotel_on ) {
			self::print_script( array( '@context' => 'https://schema.org' ) + self::hotel_node(), 'wpphi-hotel' );
		}
		self::$hotel_done = true;
		if ( ! self::$extra_done ) {
			foreach ( self::$extra['add'] as $node ) {
				self::print_script( array( '@context' => 'https://schema.org' ) + self::strip( $node ), 'wpphi-' . strtolower( $node['@type'] ) );
			}
			self::$extra_done = true;
		}
	}

	public static function print_fallback() {
		self::print_all();
	}

	/** Whether the Hotel schema belongs on this request. */
	public static function hotel_here() {
		if ( 'all' === WPPHI_Settings::schema_opt( 'hotel_where' ) ) {
			return true;
		}
		return is_front_page() || ( is_home() && 'posts' === get_option( 'show_on_front' ) );
	}

	/** Is this the Elementor editor / preview? Then nothing is collected. */
	private static function is_editor() {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/* ---------------------------------------------------------------------
	 * Hotel node
	 * ------------------------------------------------------------------ */

	/** The hotel as a schema.org node (without @context). */
	public static function hotel_node() {
		$h    = function ( $k ) {
			return trim( WPPHI_Settings::hotel( $k ) );
		};
		$node = array(
			'@type' => $h( 'type' ) ? $h( 'type' ) : 'Hotel',
			'@id'   => trailingslashit( home_url() ) . '#hotel',
			'name'  => WPPHI_Settings::name(),
			'url'   => WPPHI_Settings::website(),
		);
		if ( $h( 'description' ) ) {
			$node['description'] = $h( 'description' );
		}
		if ( $h( 'phone' ) ) {
			$node['telephone'] = $h( 'phone' );
		}
		if ( $h( 'email' ) ) {
			$node['email'] = $h( 'email' );
		}
		if ( $h( 'image' ) ) {
			$node['image'] = $h( 'image' );
		}
		if ( $h( 'logo' ) ) {
			$node['logo'] = $h( 'logo' );
			if ( empty( $node['image'] ) ) {
				$node['image'] = $h( 'logo' );
			}
		}

		$address = array( '@type' => 'PostalAddress' );
		foreach ( array(
			'street'   => 'streetAddress',
			'locality' => 'addressLocality',
			'region'   => 'addressRegion',
			'postal'   => 'postalCode',
			'country'  => 'addressCountry',
		) as $k => $prop ) {
			if ( $h( $k ) ) {
				$address[ $prop ] = $h( $k );
			}
		}
		$full = trim( preg_replace( '/\s*[\r\n]+\s*/', ', ', $h( 'address_full' ) ) );
		if ( '' !== $full && empty( $address['streetAddress'] ) ) {
			// One address text (e.g. from Site Info): the whole line as streetAddress, postcode picked out.
			$address['streetAddress'] = rtrim( $full, '.' );
			if ( empty( $address['postalCode'] ) && preg_match( '/\b(\d{5})\b/', $full, $pm ) ) {
				$address['postalCode'] = $pm[1];
			}
		}
		if ( count( $address ) > 2 ) { // more than @type + country
			$node['address'] = $address;
		}

		if ( '' !== $h( 'lat' ) && '' !== $h( 'lng' ) ) {
			$node['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $h( 'lat' ),
				'longitude' => (float) $h( 'lng' ),
			);
		}
		$map = WPPHI_Settings::map_link();
		if ( $map && ( $h( 'map_url' ) || isset( $node['geo'] ) ) ) {
			$node['hasMap'] = $map;
		}
		if ( $h( 'price_range' ) ) {
			$node['priceRange'] = $h( 'price_range' );
		}
		if ( $h( 'star_rating' ) ) {
			$node['starRating'] = array(
				'@type'       => 'Rating',
				'ratingValue' => $h( 'star_rating' ),
			);
		}
		if ( $h( 'rooms' ) ) {
			$node['numberOfRooms'] = (int) $h( 'rooms' );
		}
		$in  = WPPHI_Settings::schema_time( $h( 'checkin_time' ) );
		$out = WPPHI_Settings::schema_time( $h( 'checkout_time' ) );
		if ( $in ) {
			$node['checkinTime'] = $in;
		}
		if ( $out ) {
			$node['checkoutTime'] = $out;
		}

		// petsAllowed: yes/no → true/false; otherwise the Pets policy sentence (schema.org allows text).
		if ( 'yes' === $h( 'pets' ) || 'no' === $h( 'pets' ) ) {
			$node['petsAllowed'] = 'yes' === $h( 'pets' );
		} else {
			$pets = WPPHI_Settings::policies( array( 'pets' ) );
			if ( isset( $pets['pets'] ) ) {
				$node['petsAllowed'] = $pets['pets']['answer'];
			}
		}

		if ( $h( 'booking_url' ) ) {
			$node['potentialAction'] = array(
				'@type'  => 'ReserveAction',
				'target' => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $h( 'booking_url' ),
				),
			);
		}

		$same = array_filter( array_map( 'trim', preg_split( '/[\r\n]+/', (string) $h( 'same_as' ) ) ) );
		$line = WPPHI_Settings::line_url();
		if ( $line ) {
			$same[] = $line;
		}
		$same = array_values( array_unique( array_filter( array_map( 'esc_url_raw', $same ) ) ) );
		if ( $same ) {
			$node['sameAs'] = $same;
		}

		if ( WPPHI_Extra::full() ) {
			$places = self::places();
			if ( $places ) {
				$node['containsPlace'] = $places;
			}
		}
		return apply_filters( 'wpphi_hotel_schema', $node );
	}

	/** Rooms, venues and the spa, named by the hotel. */
	private static function places() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out  = array();
		$type = WPPHI_Content::settings( 'rooms' )['type'];
		foreach ( WPPHI_Content::list_posts( 'rooms' ) as $id ) {
			$out[] = array( '@type' => $type ? $type : 'HotelRoom', '@id' => WPPHI_Content::room_id( $id ), 'name' => WPPHI_Content::text( $id, 'title' ), 'url' => get_permalink( $id ) );
		}
		foreach ( WPPHI_Venues::venues() as $k => $v ) {
			$out[] = array( '@type' => $v['type'], '@id' => WPPHI_Venues::venue_id( $k ), 'name' => $v['name'] ) + ( empty( $v['post'] ) ? array() : array( 'url' => get_permalink( $v['post'] ) ) );
		}
		if ( WPPHI_Spa::posts() ) {
			$out[] = WPPHI_Spa::ref();
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Merging into SEO plugins' graphs
	 * ------------------------------------------------------------------ */

	private static function same_id( $a, $b ) {
		return untrailingslashit( str_replace( '/#', '#', (string) $a ) ) === untrailingslashit( str_replace( '/#', '#', (string) $b ) );
	}

	/** Merge the hotel, rooms / offers / lists into an SEO plugin's graph (by @id). */
	public static function merge_into( array $graph ) {
		if ( self::$hotel_on ) {
			$graph = self::merge_hotel( $graph );
		}
		foreach ( self::$extra['remove'] as $id ) {
			foreach ( $graph as $key => $node ) {
				if ( is_array( $node ) && ! empty( $node['@id'] ) && self::same_id( $node['@id'], $id ) ) {
					unset( $graph[ $key ] );
				}
			}
		}
		// Rooms, offers and lists are printed in their own script (SEO plugins turn numbers and booleans
		// into strings). Their node with the same @id in the SEO graph keeps only what this plugin doesn't
		// write (e.g. mainEntityOfPage), so the two never disagree; search engines join them by @id.
		foreach ( self::$extra['add'] as $node ) {
			$own = isset( $node['_own'] ) ? (array) $node['_own'] : array();
			foreach ( $graph as $key => $g ) {
				if ( ! is_array( $g ) || empty( $g['@id'] ) || ! self::same_id( $g['@id'], $node['@id'] ) ) {
					continue;
				}
				foreach ( array_merge( $own, array_keys( self::strip( $node ) ) ) as $k ) {
					if ( '@id' !== $k ) {
						unset( $graph[ $key ][ $k ] );
					}
				}
				$graph[ $key ]['@type'] = $node['@type'];
			}
		}
		self::$hotel_done = true;
		return $graph;
	}

	/**
	 * Merge the hotel into a list of graph nodes. Nodes using the site's #organization @id (there can be
	 * two, e.g. Rank Math's Organization plus a Local SEO / custom Hotel node) become one node carrying
	 * every type; the hotel settings fill or replace their properties.
	 */
	private static function merge_hotel( array $graph ) {
		$hotel = self::hotel_node();
		// SEO plugins print false as "" (Rank Math): give booleans as the text schema.org also accepts.
		array_walk_recursive(
			$hotel,
			function ( &$v ) {
				if ( is_bool( $v ) ) {
					$v = $v ? 'true' : 'false';
				}
			}
		);
		$org_id = trailingslashit( home_url() ) . '#organization';

		$first = null;
		foreach ( $graph as $key => $node ) {
			if ( ! is_array( $node ) || empty( $node['@id'] ) || ! self::same_id( $node['@id'], $org_id ) ) {
				continue;
			}
			if ( null === $first ) {
				$first = $key;
				continue;
			}
			$graph[ $first ] = self::merge_nodes( $graph[ $first ], $node );
			unset( $graph[ $key ] );
		}

		if ( null === $first ) {
			$hotel['@id'] = $org_id;
			$graph[]      = $hotel;
		} else {
			unset( $hotel['@id'] );
			$graph[ $first ] = self::merge_nodes( $graph[ $first ], $hotel );
		}
		return $graph;
	}

	/** $b wins for its non-empty properties; @type becomes the union. */
	public static function merge_nodes( array $a, array $b ) {
		$types = array_values(
			array_unique(
				array_merge( (array) ( isset( $a['@type'] ) ? $a['@type'] : array() ), (array) ( isset( $b['@type'] ) ? $b['@type'] : array() ) )
			)
		);
		// Put the lodging type first (Hotel / Resort …), Organization-like types after.
		usort(
			$types,
			function ( $x, $y ) {
				$rank = function ( $t ) {
					return array_key_exists( $t, WPPHI_Settings::hotel_types() ) ? 0 : 1;
				};
				return $rank( $x ) - $rank( $y );
			}
		);
		foreach ( $b as $k => $v ) {
			if ( '@type' === $k || '@id' === $k || '' === $v || array() === $v || null === $v ) {
				continue;
			}
			if ( 'address' === $k && isset( $a['address'] ) && is_array( $a['address'] ) && is_array( $v ) ) {
				$a['address'] = array_merge( $a['address'], $v );
				continue;
			}
			if ( 'sameAs' === $k && isset( $a['sameAs'] ) ) {
				$a['sameAs'] = array_values( array_unique( array_merge( (array) $a['sameAs'], (array) $v ) ) );
				continue;
			}
			$a[ $k ] = $v;
		}
		$a['@type'] = 1 === count( $types ) ? $types[0] : $types;
		return $a;
	}

	public static function merge_rank_math( $data, $jsonld = null ) {
		if ( ! is_array( $data ) || ! $data ) {
			return $data;
		}
		return self::merge_into( $data );
	}

	public static function merge_yoast( $graph, $context = null ) {
		if ( ! is_array( $graph ) ) {
			return $graph;
		}
		return array_values( self::merge_into( $graph ) );
	}

	/* ---------------------------------------------------------------------
	 * FAQPage
	 * ------------------------------------------------------------------ */

	/** Called by the renderer for every Policy Facts block shown with schema on. */
	public static function add_faq( array $items ) {
		if ( 'off' === WPPHI_Settings::schema_opt( 'faq' ) || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || self::is_editor() ) {
			return;
		}
		foreach ( $items as $p ) {
			$q = trim( $p['question'] );
			if ( '' !== $q && ! isset( self::$faq[ $q ] ) ) {
				self::$faq[ $q ] = $p['answer'];
			}
		}
	}

	public static function faq_node( array $qa ) {
		$main = array();
		foreach ( $qa as $q => $a ) {
			$main[] = array(
				'@type'          => 'Question',
				'name'           => $q,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $a,
				),
			);
		}
		$url = is_singular() ? get_permalink() : home_url( '/' );
		return apply_filters(
			'wpphi_faq_schema',
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'@id'        => strtok( (string) $url, '#' ) . '#faq',
				'mainEntity' => $main,
			)
		);
	}

	public static function print_faq() {
		if ( ! self::$faq ) {
			return;
		}
		self::print_script( self::faq_node( self::$faq ), 'wpphi-faq' );
		self::$faq = array();
	}

	public static function print_script( $data, $id ) {
		echo "\n" . '<script type="application/ld+json" class="' . esc_attr( $id ) . '">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** For the admin preview: what the JSON-LD looks like with every policy that has an answer. */
	public static function preview() {
		$qa = array();
		foreach ( WPPHI_Settings::policies() as $p ) {
			$qa[ $p['question'] ] = $p['answer'];
		}
		$out = array( array( '@context' => 'https://schema.org' ) + self::hotel_node() );
		if ( $qa ) {
			$faq        = self::faq_node( $qa );
			$faq['@id'] = home_url( '/policies/#faq' );
			$out[]      = $faq;
		}
		return $out;
	}
}
