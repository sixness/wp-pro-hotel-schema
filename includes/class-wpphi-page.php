<?php
/**
 * Complete page schema (Schema tab, optional): says what every page is about. Adds the breadcrumb, the
 * main thing of the page and a fuller article to the SEO plugin's graph, or prints them itself when the
 * SEO plugin gives none, and prints Rank Math's graph without its text booleans and "&amp;".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Page {

	/** Did the SEO plugin make a graph for this page? */
	private static $graph = false;

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'hook' ), 20 );
	}

	public static function hook() {
		if ( ! WPPHI_Extra::full() || is_admin() || is_feed() || is_404() || defined( 'WPSEO_VERSION' ) ) {
			return;
		}
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'graph' ), 120 );
		add_filter( 'rank_math/schema/validated_data', array( __CLASS__, 'take_over' ), PHP_INT_MAX );
		add_action( 'wp_head', array( __CLASS__, 'without_seo_graph' ), 1000 );
	}

	private static function here() {
		return is_singular() && ! is_front_page() && ! is_singular( array( 'elementor_library', 'e-floating-buttons' ) );
	}

	/** Trail of a page: list of array( name, url ). A design with its own visible trail can pass the same one through the filter. */
	public static function crumbs( $id ) {
		$out  = array( array( 'Home', home_url( '/' ) ) );
		$add  = function ( $pid ) use ( &$out ) {
			if ( $pid ) {
				$out[] = array( WPPHI_Content::text( $pid, 'title' ), get_permalink( $pid ) );
			}
		};
		$s    = WPPHI_Settings::get();
		$type = get_post_type( $id );
		if ( is_post_type_hierarchical( $type ) && get_post_ancestors( $id ) ) {
			array_map( $add, array_reverse( get_post_ancestors( $id ) ) );
		} elseif ( 'post' === $type ) {
			$add( WPPHI_Extra::page( get_option( 'page_for_posts' ) ) );
			$cats = get_the_category( $id );
			if ( $cats ) {
				$out[] = array( html_entity_decode( $cats[0]->name, ENT_QUOTES, 'UTF-8' ), get_category_link( $cats[0] ) );
			}
		} elseif ( 'page' !== $type ) {
			$parents = array(
				$s['rooms']['post_type']    => $s['rooms']['list_page'],
				$s['offers']['post_type']   => $s['offers']['list_page'],
				$s['packages']['post_type'] => $s['packages']['hub_page'],
				$s['spa']['post_type']      => $s['spa']['page'],
				$s['venues']['post_type']   => WPPHI_Venues::parent_page( $id ),
			);
			if ( ! empty( $parents[ $type ] ) ) {
				$add( WPPHI_Extra::page( $parents[ $type ] ) );
			} elseif ( get_post_type_archive_link( $type ) ) {
				$out[] = array( get_post_type_object( $type )->labels->name, get_post_type_archive_link( $type ) );
			}
		}
		$add( $id );
		return apply_filters( 'wpphi_breadcrumb', $out, $id );
	}

	private static function crumb_node( $id ) {
		$list = array();
		foreach ( self::crumbs( $id ) as $i => $c ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] );
		}
		return array( '@type' => 'BreadcrumbList', '@id' => get_permalink( $id ) . '#breadcrumb', 'itemListElement' => $list );
	}

	/** The thing a page is about: array( type, @id ), or null. */
	public static function main( $id ) {
		$s    = WPPHI_Settings::get();
		$type = get_post_type( $id );
		if ( ! $type ) {
			return null;
		}
		switch ( $type ) {
			case $s['rooms']['post_type']:
				return array( $s['rooms']['type'], WPPHI_Content::room_id( $id ) );
			case $s['offers']['post_type']:
				return $s['offers']['hide_expired'] && WPPHI_Content::offer_expired( $id ) ? array( 'Offer', '' ) : array( 'Offer', WPPHI_Content::offer_id( $id ) );
			case $s['spa']['post_type']:
				return array( 'Service', get_permalink( $id ) . '#service' );
			case $s['venues']['post_type']:
				return array( 'Place', WPPHI_Venues::venue_id( get_post_field( 'post_name', $id ) ) );
			case $s['packages']['post_type']:
				$p = WPPHI_Venues::package( $id );
				if ( $s['packages']['hide_expired'] && WPPHI_Venues::expired( $p ) ) {
					return null;
				}
				return $p['price'] ? array( 'Offer', $p['url'] . '#offer' ) : array( 'Service', $p['url'] . '#service' );
		}
		if ( 'page' === $type ) {
			if ( WPPHI_Spa::on() && WPPHI_Extra::page( $s['spa']['page'] ) === (int) $id ) {
				return array( 'DaySpa', WPPHI_Spa::id() );
			}
			if ( $s['venues']['post_type'] && WPPHI_Extra::page( $s['venues']['meeting_page'] ) === (int) $id ) {
				return array( 'Service', get_permalink( $id ) . '#service-meetings' );
			}
			if ( $s['packages']['post_type'] && WPPHI_Extra::page( $s['packages']['hub_page'] ) === (int) $id ) {
				return array( 'Service', WPPHI_Venues::service_id() );
			}
		}
		return null;
	}

	private static function main_ref( $id ) {
		$m = self::main( $id );
		return $m && $m[1] ? array( '@id' => $m[1] ) : null;
	}

	private static function article( array $n, $post ) {
		$n['headline']  = WPPHI_Content::text( $post->ID, 'title' );
		$n['name']      = $n['headline'];
		$n['wordCount'] = count( preg_split( '/\s+/u', WPPHI_Extra::plain( do_blocks( $post->post_content ) ), -1, PREG_SPLIT_NO_EMPTY ) );
		$n['about']     = WPPHI_Extra::hotel_ref();
		$tags           = get_the_tags( $post->ID );
		if ( is_array( $tags ) ) {
			$n['keywords'] = implode( ', ', wp_list_pluck( $tags, 'name' ) );
		}
		$out = array();
		/** Rooms, offers and other pages the article shows: list of post IDs. */
		foreach ( array_unique( array_map( 'intval', (array) apply_filters( 'wpphi_article_mentions', array(), $post ) ) ) as $id ) {
			if ( 'publish' !== get_post_status( $id ) ) {
				continue;
			}
			$m = self::main( $id );
			$x = array( '@type' => $m ? $m[0] : apply_filters( 'wpphi_mention_type', 'WebPage', $id ), 'name' => WPPHI_Content::text( $id, 'title' ), 'url' => get_permalink( $id ) );
			if ( $m && $m[1] ) {
				$x['@id'] = $m[1];
			}
			$out[] = $x;
		}
		if ( $out ) {
			$n['mentions'] = $out;
		}
		return apply_filters( 'wpphi_article_schema', $n, $post );
	}

	public static function graph( $data ) {
		if ( ! is_array( $data ) || ! $data || ! self::here() ) {
			return $data;
		}
		self::$graph = true;
		$post        = get_queried_object();
		$crumb       = '';
		foreach ( $data as $n ) {
			if ( is_array( $n ) && in_array( 'BreadcrumbList', (array) ( isset( $n['@type'] ) ? $n['@type'] : '' ), true ) ) {
				$crumb = isset( $n['@id'] ) ? $n['@id'] : '-';
			}
		}
		if ( ! $crumb ) {
			$data['BreadcrumbList'] = self::crumb_node( $post->ID );
			$crumb                  = $data['BreadcrumbList']['@id'];
		}
		foreach ( $data as $k => $n ) {
			$t = (array) ( is_array( $n ) && isset( $n['@type'] ) ? $n['@type'] : '' );
			if ( array_intersect( $t, array( 'WebPage', 'FAQPage', 'ContactPage', 'AboutPage', 'CollectionPage' ) ) ) {
				if ( '-' !== $crumb ) {
					$data[ $k ]['breadcrumb'] = array( '@id' => $crumb );
				}
				$data[ $k ]['about'] = WPPHI_Extra::hotel_ref();
				if ( self::main_ref( $post->ID ) ) {
					$data[ $k ]['mainEntity'] = self::main_ref( $post->ID );
				}
			}
			if ( 'post' === $post->post_type && array_intersect( $t, array( 'BlogPosting', 'Article', 'NewsArticle' ) ) ) {
				$data[ $k ] = self::article( $n, $post );
			}
			if ( 'post' === $post->post_type && in_array( 'Person', $t, true ) ) {
				$data[ $k ] = apply_filters( 'wpphi_author_schema', $data[ $k ], $post );
			}
		}
		return $data;
	}

	/** Name, address and phone of the hotel, for pages that do not carry the whole hotel. */
	private static function hotel_short() {
		$n = array_intersect_key( WPPHI_Schema::hotel_node(), array_flip( array( '@type', 'name', 'url', 'image', 'logo', 'telephone', 'address', 'geo', 'priceRange' ) ) );
		return array( '@id' => WPPHI_Schema::hotel_id() ) + $n;
	}

	/**
	 * Rank Math passes its graph through an HTML filter while printing, which turns "&" in addresses into "&amp;"
	 * and true / false into "1" / "". So the finished graph is taken over here and printed as it is.
	 */
	public static function take_over( $data ) {
		if ( ! is_array( $data ) || ! doing_action( 'wp_head' ) ) {
			return $data;
		}
		$types = array_keys( WPPHI_Settings::hotel_types() );
		foreach ( $data as $k => $n ) {
			if ( ! is_array( $n ) || ! isset( $n['@type'] ) || ! array_intersect( (array) $n['@type'], $types ) ) {
				continue;
			}
			if ( isset( $n['@id'] ) && WPPHI_Schema::hotel_id() === $n['@id'] ) {
				$hotel      = WPPHI_Schema::hotel_node();
				$short      = self::hotel_short();
				$n['@type'] = array_values( array_unique( array_merge( (array) $short['@type'], (array) $n['@type'] ) ) );
				$n         += $short;
				unset( $n['openingHours'] ); // Rank Math's own value is 9 to 5 for every site.
				if ( isset( $hotel['openingHours'] ) ) {
					$n['openingHours'] = $hotel['openingHours'];
				}
			}
			array_walk_recursive(
				$n,
				function ( &$v, $key ) {
					if ( in_array( $key, array( 'petsAllowed', 'smokingAllowed', 'value' ), true ) && in_array( $v, array( 'true', 'false' ), true ) ) {
						$v = 'true' === $v;
					}
				}
			);
			$data[ $k ] = $n;
		}
		$data = array_filter(
			$data,
			function ( $n ) { // Bare references: the full room or offer is printed on its own.
				return ! is_array( $n ) || array_diff( array_keys( $n ), array( '@id', '@type', 'mainEntityOfPage' ) );
			}
		);
		array_walk_recursive(
			$data,
			function ( &$v ) {
				if ( is_string( $v ) ) {
					$v = html_entity_decode( $v, ENT_QUOTES, 'UTF-8' );
				}
			}
		);
		if ( $data ) {
			WPPHI_Schema::print_script( array( '@context' => 'https://schema.org', '@graph' => array_values( $data ) ), 'rank-math-schema' );
		}
		return array();
	}

	/** Pages where the SEO plugin prints no graph. */
	public static function without_seo_graph() {
		if ( self::$graph || ! self::here() ) {
			return;
		}
		$post = get_queried_object();
		$url  = get_permalink( $post );
		$n    = array(
			'@type'         => 'WebPage',
			'@id'           => $url . '#webpage',
			'url'           => $url,
			'name'          => WPPHI_Extra::plain( wp_get_document_title() ),
			'description'   => WPPHI_Extra::plain( $post->post_excerpt ),
			'inLanguage'    => get_bloginfo( 'language' ),
			'datePublished' => get_the_date( 'c', $post ),
			'dateModified'  => get_the_modified_date( 'c', $post ),
			'isPartOf'      => array( '@type' => 'WebSite', '@id' => home_url( '/#website' ), 'url' => home_url( '/' ), 'name' => get_bloginfo( 'name' ) ),
			'about'         => WPPHI_Extra::hotel_ref(),
			'breadcrumb'    => array( '@id' => $url . '#breadcrumb' ),
			'mainEntity'    => self::main_ref( $post->ID ),
		);
		if ( has_post_thumbnail( $post ) ) {
			$n['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => get_the_post_thumbnail_url( $post, 'full' ) );
		}
		$nodes = array( self::crumb_node( $post->ID ), array_filter( $n ) );
		if ( ! WPPHI_Schema::hotel_here() || 'off' === WPPHI_Settings::schema_opt( 'hotel' ) ) {
			$nodes[] = self::hotel_short();
		}
		if ( 'post' === $post->post_type ) {
			$author  = array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ) );
			$nodes[] = self::article(
				array_filter(
					array(
						'@type'            => 'BlogPosting',
						'@id'              => $url . '#article',
						'mainEntityOfPage' => $url,
						'datePublished'    => get_the_date( 'c', $post ),
						'dateModified'     => get_the_modified_date( 'c', $post ),
						'description'      => WPPHI_Extra::plain( $post->post_excerpt ),
						'image'            => get_the_post_thumbnail_url( $post, 'full' ),
						'author'           => apply_filters( 'wpphi_author_schema', $author, $post ),
						'publisher'        => WPPHI_Extra::hotel_ref(),
					)
				),
				$post
			);
		}
		foreach ( $nodes as $x ) {
			WPPHI_Schema::print_script( array( '@context' => 'https://schema.org' ) + $x, 'wpphi-page' );
		}
	}
}
