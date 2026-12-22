<?php
/**
 * Settings page: Hotel Schema (top-level menu).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Admin {

	const SLUG = 'wp-pro-hotel-schema';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_wpphi_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_wpphi_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Hotel Schema', 'wp-pro-hotel-schema' ),
			__( 'Hotel Schema', 'wp-pro-hotel-schema' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'page' ),
			'dashicons-building',
			58
		);
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wpphi-admin', WPPHI_URL . 'assets/admin/admin.css', array(), WPPHI_VERSION );
		wp_enqueue_script( 'wpphi-admin', WPPHI_URL . 'assets/admin/admin.js', array( 'jquery', 'jquery-ui-sortable' ), WPPHI_VERSION, true );
		$svgs = array();
		foreach ( array_keys( WPPHI_Render::icons() ) as $k ) {
			$svgs[ $k ] = WPPHI_Render::icon_svg( $k );
		}
		wp_add_inline_script( 'wpphi-admin', 'window.wpphiIcons = ' . wp_json_encode( $svgs ) . ';', 'before' );
		$src = array();
		foreach ( array_keys( WPPHI_Content::post_types() ) as $pt ) {
			$src[ $pt ] = array(
				'sources' => WPPHI_Content::sources( $pt ),
				'rooms'   => WPPHI_Content::guess( $pt, 'rooms' ),
				'offers'  => WPPHI_Content::guess( $pt, 'offers' ),
				'packages' => WPPHI_Venues::guess( $pt ),
			);
		}
		wp_add_inline_script( 'wpphi-admin', 'window.wpphiSources = ' . wp_json_encode( $src ) . ';', 'before' );
		$hs = array();
		foreach ( array_keys( WPPHI_Source::choices() ) as $k ) {
			$vals = array();
			foreach ( array_keys( WPPHI_Source::source_fields( $k ) ) as $f ) {
				$v           = WPPHI_Source::field_value( $k, $f );
				$vals[ $f ] = is_scalar( $v ) ? wp_html_excerpt( wp_strip_all_tags( (string) $v ), 160, '…' ) : ( is_array( $v ) && isset( $v['url'] ) ? $v['url'] : '' );
			}
			$hs[ $k ] = array(
				'fields' => WPPHI_Source::source_fields( $k ),
				'values' => $vals,
				'guess'  => WPPHI_Source::guess( $k ),
			);
		}
		wp_add_inline_script( 'wpphi-admin', 'window.wpphiHotelSources = ' . wp_json_encode( $hs ) . ';', 'before' );
	}

	/* ---------------------------------------------------------------------
	 * Save / import / export
	 * ------------------------------------------------------------------ */

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-pro-hotel-schema' ) );
		}
		check_admin_referer( 'wpphi_save' );
		$tab = isset( $_POST['wpphi_tab'] ) ? sanitize_key( $_POST['wpphi_tab'] ) : 'hotel';

		if ( ! empty( $_POST['wpphi_reset'] ) ) {
			delete_option( WPPHI_OPTION );
			WPPHI_Settings::flush();
			$msg = 'reset';
		} elseif ( ! empty( $_POST['wpphi_do_import'] ) ) {
			$json = json_decode( wp_unslash( (string) $_POST['wpphi_import'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( is_array( $json ) && isset( $json['settings'] ) ) {
				$json = $json['settings'];
			}
			if ( is_array( $json ) && ( isset( $json['hotel'] ) || isset( $json['policies'] ) ) ) {
				// sanitize() unslashes, so slash the decoded values first.
				WPPHI_Settings::save( WPPHI_Settings::sanitize( wp_slash( $json ) ) );
				$msg = 'imported';
			} else {
				$msg = 'import_failed';
			}
		} else {
			$in = isset( $_POST['wpphi'] ) && is_array( $_POST['wpphi'] ) ? $_POST['wpphi'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( ! isset( $in['policies'] ) ) {
				$in['policies'] = array();
			}
			WPPHI_Settings::save( WPPHI_Settings::sanitize( $in ) );
			$msg = 'saved';
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'tab' => $tab, 'wpphi_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-pro-hotel-schema' ) );
		}
		check_admin_referer( 'wpphi_export' );
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="hotel-schema-' . sanitize_file_name( $host ) . '.json"' );
		echo wp_json_encode(
			array(
				'plugin'   => 'wp-pro-hotel-schema',
				'version'  => WPPHI_VERSION,
				'site'     => home_url(),
				'settings' => WPPHI_Settings::get(),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	private static function text( $key, $label, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'  => 'text',
				'desc'  => '',
				'class' => 'regular-text',
				'ph'    => '',
				'rows'  => 0,
				'media' => false,
			)
		);
		$val    = WPPHI_Settings::typed( $key );
		$name   = 'wpphi[hotel][' . $key . ']';
		$id     = 'wpphi-hotel-' . $key;
		$src    = WPPHI_Source::source();
		$map    = WPPHI_Source::map();
		$can    = array_key_exists( $key, WPPHI_Source::fields() );
		$mapped = $can && '' !== $src && ! empty( $map[ $key ] );
		echo '<tr class="wpphi-hrow' . ( $mapped ? ' is-mapped' : '' ) . '" data-key="' . esc_attr( $key ) . '"><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( $can ) {
			echo '<div class="wpphi-from-wrap"' . ( '' === $src ? ' hidden' : '' ) . '>';
			$multi = 'same_as' === $key;
			echo '<select class="wpphi-map" data-key="' . esc_attr( $key ) . '" name="wpphi[hotel_src][map][' . esc_attr( $key ) . ']' . ( $multi ? '[]" multiple size="6' : '' ) . '">';
			if ( ! $multi ) {
				echo '<option value="">' . esc_html__( '— Type it here —', 'wp-pro-hotel-schema' ) . '</option>';
			}
			$cur = isset( $map[ $key ] ) ? (array) $map[ $key ] : array();
			foreach ( '' !== $src ? WPPHI_Source::source_fields( $src ) : array() as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( in_array( (string) $k, array_map( 'strval', $cur ), true ), true, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
			$now = $mapped ? WPPHI_Settings::hotel( $key ) : '';
			echo '<div class="wpphi-from">' . ( '' !== $now ? '<span class="dashicons dashicons-admin-links"></span> ' . esc_html( wp_html_excerpt( str_replace( "\n", ' · ', $now ), 160, '…' ) ) : '<em>' . esc_html__( 'Empty in the source', 'wp-pro-hotel-schema' ) . '</em>' ) . '</div>';
			echo '</div>';
		}
		echo '<div class="wpphi-typed">';
		if ( $args['rows'] ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) $args['rows'] . '" class="large-text" placeholder="' . esc_attr( $args['ph'] ) . '">' . esc_textarea( $val ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $args['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="' . esc_attr( $args['class'] ) . '" placeholder="' . esc_attr( $args['ph'] ) . '">';
			if ( $args['media'] ) {
				echo ' <button type="button" class="button wpphi-media" data-target="' . esc_attr( $id ) . '">' . esc_html__( 'Choose image', 'wp-pro-hotel-schema' ) . '</button>';
			}
		}
		if ( $args['desc'] ) {
			echo '<p class="description">' . wp_kses_post( $args['desc'] ) . '</p>';
		}
		echo '</div></td></tr>';
	}

	private static function policy_row( $id, $p, $template = false ) {
		$n     = $template ? '__i__' : esc_attr( $id );
		$name  = 'wpphi[policies][' . $n . ']';
		$icons = WPPHI_Render::icon_labels();
		?>
		<tr class="wpphi-policy<?php echo empty( $p['enabled'] ) ? ' is-off' : ''; ?>">
			<td class="wpphi-policy__handle" title="<?php esc_attr_e( 'Drag to reorder', 'wp-pro-hotel-schema' ); ?>"><span class="dashicons dashicons-menu"></span></td>
			<td class="wpphi-policy__on">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $template ? '' : $id ); ?>">
				<label class="wpphi-switch"><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $p['enabled'] ) ); ?>><span></span></label>
			</td>
			<td class="wpphi-policy__icon">
				<span class="wpphi-icon-preview"><?php echo WPPHI_Render::icon_svg( $p['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<select name="<?php echo esc_attr( $name ); ?>[icon]" class="wpphi-icon-select">
					<?php foreach ( $icons as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $p['icon'], $k ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td class="wpphi-policy__text">
				<div class="wpphi-policy__line">
					<input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $p['label'] ); ?>" placeholder="<?php esc_attr_e( 'Short label, e.g. Pets', 'wp-pro-hotel-schema' ); ?>" class="wpphi-policy__label">
					<input type="text" name="<?php echo esc_attr( $name ); ?>[question]" value="<?php echo esc_attr( $p['question'] ); ?>" placeholder="<?php esc_attr_e( 'Question, e.g. Are pets allowed?', 'wp-pro-hotel-schema' ); ?>" class="wpphi-policy__question">
				</div>
				<textarea name="<?php echo esc_attr( $name ); ?>[answer]" rows="2" placeholder="<?php esc_attr_e( 'One clear sentence. Leave empty to hide this policy everywhere.', 'wp-pro-hotel-schema' ); ?>"><?php echo esc_textarea( $p['answer'] ); ?></textarea>
				<?php if ( ! $template ) : ?>
					<code class="wpphi-policy__id">[wpp_policy id="<?php echo esc_html( $id ); ?>"]</code>
				<?php endif; ?>
			</td>
			<td class="wpphi-policy__del"><button type="button" class="button-link wpphi-del" title="<?php esc_attr_e( 'Remove', 'wp-pro-hotel-schema' ); ?>"><span class="dashicons dashicons-trash"></span></button></td>
		</tr>
		<?php
	}

	/** One Rooms / Offers mapping box. */
	private static function content_box( $kind, $title, $fields ) {
		$s    = WPPHI_Settings::get();
		$c    = $s[ $kind ];
		$pt   = $c['post_type'];
		$base = 'wpphi[' . $kind . ']';
		?>
		<div class="wpphi-box" data-kind="<?php echo esc_attr( $kind ); ?>">
			<h3><?php echo esc_html( $title ); ?></h3>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="wpphi-<?php echo esc_attr( $kind ); ?>-pt"><?php esc_html_e( 'Post type', 'wp-pro-hotel-schema' ); ?></label></th><td>
					<select id="wpphi-<?php echo esc_attr( $kind ); ?>-pt" name="<?php echo esc_attr( $base ); ?>[post_type]" class="wpphi-pt">
						<option value=""><?php esc_html_e( '— Off —', 'wp-pro-hotel-schema' ); ?></option>
						<?php foreach ( WPPHI_Content::post_types() as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $pt, $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button wpphi-detect"><?php esc_html_e( 'Detect fields', 'wp-pro-hotel-schema' ); ?></button>
					<p class="description"><?php esc_html_e( 'Detect fields fills the empty choices below from the field names. Check them, then save.', 'wp-pro-hotel-schema' ); ?></p>
				</td></tr>
				<?php foreach ( $fields as $f => $label ) : ?>
					<tr class="wpphi-map-row"><th scope="row"><?php echo esc_html( $label ); ?></th><td>
						<select name="<?php echo esc_attr( $base ); ?>[map][<?php echo esc_attr( $f ); ?>]" class="wpphi-src" data-field="<?php echo esc_attr( $f ); ?>" data-value="<?php echo esc_attr( isset( $c['map'][ $f ] ) ? $c['map'][ $f ] : '' ); ?>">
							<option value="">—</option>
							<?php foreach ( WPPHI_Content::sources( $pt ) as $group => $opts ) : ?>
								<optgroup label="<?php echo esc_attr( $group ); ?>">
									<?php foreach ( $opts as $v => $l ) : ?>
										<option value="<?php echo esc_attr( $v ); ?>" <?php selected( isset( $c['map'][ $f ] ) ? $c['map'][ $f ] : '', $v ); ?>><?php echo esc_html( $l ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php endforeach; ?>
						</select>
					</td></tr>
				<?php endforeach; ?>
				<?php if ( 'rooms' === $kind ) : ?>
					<tr><th scope="row"><?php esc_html_e( 'Room size unit', 'wp-pro-hotel-schema' ); ?></th><td>
						<select name="<?php echo esc_attr( $base ); ?>[size_unit]">
							<option value="sqm" <?php selected( $c['size_unit'], 'sqm' ); ?>>m² (sq.m.)</option>
							<option value="sqft" <?php selected( $c['size_unit'], 'sqft' ); ?>>ft² (sq.ft.)</option>
						</select>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Schema type', 'wp-pro-hotel-schema' ); ?></th><td>
						<select name="<?php echo esc_attr( $base ); ?>[type]">
							<?php foreach ( array( 'HotelRoom', 'Suite', 'Accommodation' ) as $t ) : ?>
								<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $c['type'], $t ); ?>><?php echo esc_html( $t ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
				<?php else : ?>
					<tr><th scope="row"><label for="wpphi-offer-cur"><?php esc_html_e( 'Default currency', 'wp-pro-hotel-schema' ); ?></label></th><td>
						<input type="text" id="wpphi-offer-cur" name="<?php echo esc_attr( $base ); ?>[currency]" value="<?php echo esc_attr( $c['currency'] ); ?>" class="small-text" maxlength="3">
						<p class="description"><?php esc_html_e( 'Used when the offer has no currency of its own.', 'wp-pro-hotel-schema' ); ?></p>
					</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Expired offers', 'wp-pro-hotel-schema' ); ?></th><td>
						<input type="hidden" name="<?php echo esc_attr( $base ); ?>[hide_expired_present]" value="1">
						<label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[hide_expired]" value="1" <?php checked( ! empty( $c['hide_expired'] ) ); ?>> <?php esc_html_e( 'No Offer schema once the booking period (or WP Pro Post Expiry date) has passed, and leave it out of the list', 'wp-pro-hotel-schema' ); ?></label>
						<p class="description"><?php esc_html_e( 'Dates are read from the period fields, e.g. "16 April – 31 October 2027", "Now to 19 Dec 2026" or a date picker. Text without a date (e.g. "At least 14 days before arrival") is ignored.', 'wp-pro-hotel-schema' ); ?></p>
					</td></tr>
				<?php endif; ?>
				<tr><th scope="row"><?php esc_html_e( 'List page', 'wp-pro-hotel-schema' ); ?></th><td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => esc_attr( $base ) . '[list_page]',
							'selected'          => (int) $c['list_page'],
							'show_option_none'  => __( '— None (archive only) —', 'wp-pro-hotel-schema' ),
							'option_none_value' => 0,
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'The page that lists them (e.g. Stay / Offers). It gets an ItemList; translations of the page too.', 'wp-pro-hotel-schema' ); ?></p>
				</td></tr>
			</table>
			<?php $prev = WPPHI_Content::preview( $kind ); ?>
			<?php if ( $prev ) : ?>
				<details class="wpphi-prev"><summary><?php esc_html_e( 'Preview (first published item, saved settings)', 'wp-pro-hotel-schema' ); ?></summary>
					<pre class="wpphi-preview"><?php echo esc_html( wp_json_encode( $prev, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></pre>
				</details>
			<?php endif; ?>
		</div>
		<?php
	}

	/** One venue row (card). */
	private static function venue_row( $id, $v, $choices, $template = false ) {
		$n    = $template ? '__v__' : esc_attr( $id );
		$name = 'wpphi[venues][items][' . $n . ']';
		$uid  = 'wpphi-venue-' . $n;
		?>
		<div class="wpphi-venue">
			<div class="wpphi-venue__head">
				<span class="wpphi-venue__handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'wp-pro-hotel-schema' ); ?>"></span>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $template ? '' : $id ); ?>">
				<input type="text" name="<?php echo esc_attr( $name ); ?>[name]" value="<?php echo esc_attr( $v['name'] ); ?>" placeholder="<?php esc_attr_e( 'Venue name, e.g. Tamarind Bay', 'wp-pro-hotel-schema' ); ?>" class="wpphi-venue__name">
				<select name="<?php echo esc_attr( $name ); ?>[type]">
					<?php foreach ( WPPHI_Venues::types() as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $v['type'], $k ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button-link wpphi-vdel" title="<?php esc_attr_e( 'Remove', 'wp-pro-hotel-schema' ); ?>"><span class="dashicons dashicons-trash"></span></button>
			</div>
			<div class="wpphi-venue__grid">
				<label><?php esc_html_e( 'Size', 'wp-pro-hotel-schema' ); ?><input type="text" inputmode="decimal" name="<?php echo esc_attr( $name ); ?>[size]" value="<?php echo esc_attr( $v['size'] ); ?>"></label>
				<label><?php esc_html_e( 'Up to (guests)', 'wp-pro-hotel-schema' ); ?><input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[guests]" value="<?php echo esc_attr( $v['guests'] ); ?>"></label>
				<?php foreach ( WPPHI_Venues::layouts() as $k => $l ) : ?>
					<label><?php echo esc_html( $l ); ?><input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[capacity][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( isset( $v['capacity'][ $k ] ) ? $v['capacity'][ $k ] : '' ); ?>"></label>
				<?php endforeach; ?>
			</div>
			<div class="wpphi-venue__cols">
				<div>
					<label><?php esc_html_e( 'Description', 'wp-pro-hotel-schema' ); ?><textarea name="<?php echo esc_attr( $name ); ?>[description]" rows="3"><?php echo esc_textarea( $v['description'] ); ?></textarea></label>
					<label><?php esc_html_e( 'Features (one per line)', 'wp-pro-hotel-schema' ); ?><textarea name="<?php echo esc_attr( $name ); ?>[features]" rows="2" placeholder="<?php esc_attr_e( "Sea view\nProjector and sound system", 'wp-pro-hotel-schema' ); ?>"><?php echo esc_textarea( $v['features'] ); ?></textarea></label>
					<label><?php esc_html_e( 'Photo', 'wp-pro-hotel-schema' ); ?>
						<span class="wpphi-venue__img"><input type="url" id="<?php echo esc_attr( $uid ); ?>-img" name="<?php echo esc_attr( $name ); ?>[image]" value="<?php echo esc_attr( $v['image'] ); ?>"> <button type="button" class="button wpphi-media" data-target="<?php echo esc_attr( $uid ); ?>-img"><?php esc_html_e( 'Choose', 'wp-pro-hotel-schema' ); ?></button></span>
					</label>
				</div>
				<div>
					<label><?php esc_html_e( 'Schema on these pages', 'wp-pro-hotel-schema' ); ?>
						<select name="<?php echo esc_attr( $name ); ?>[pages][]" multiple size="6">
							<?php foreach ( $choices as $pid => $title ) : ?>
								<option value="<?php echo esc_attr( $pid ); ?>" <?php selected( in_array( (int) $pid, array_map( 'intval', (array) $v['pages'] ), true ) ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php if ( ! $template ) : ?>
						<code>[wpp_venue_capacity venues="<?php echo esc_html( $id ); ?>"]</code>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	private static function venues_box() {
		$s       = WPPHI_Settings::get();
		$choices = WPPHI_Venues::page_choices();
		?>
		<div class="wpphi-box" data-kind="venues">
			<h3><?php esc_html_e( 'Meeting rooms & venues', 'wp-pro-hotel-schema' ); ?></h3>
			<?php foreach ( WPPHI_Venues::warnings() as $w ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $w ); ?></p></div>
			<?php endforeach; ?>
			<p>
				<label><?php esc_html_e( 'Size unit', 'wp-pro-hotel-schema' ); ?>
					<select name="wpphi[venues][size_unit]">
						<option value="sqm" <?php selected( $s['venues']['size_unit'], 'sqm' ); ?>>m² (sq.m.)</option>
						<option value="sqft" <?php selected( $s['venues']['size_unit'], 'sqft' ); ?>>ft² (sq.ft.)</option>
					</select></label>
				<span class="description"><?php esc_html_e( 'Leave a capacity empty when the venue does not offer that layout. "Up to" is for venues without layouts (e.g. a beach ceremony for 150).', 'wp-pro-hotel-schema' ); ?></span>
			</p>
			<div class="wpphi-venues">
				<?php
				foreach ( $s['venues']['items'] as $id => $v ) {
					$v             = array_merge( WPPHI_Venues::blank_venue(), (array) $v );
					$v['capacity'] = array_merge( WPPHI_Venues::blank_venue()['capacity'], (array) $v['capacity'] );
					self::venue_row( $id, $v, $choices );
				}
				?>
			</div>
			<p><button type="button" class="button wpphi-vadd"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add a venue', 'wp-pro-hotel-schema' ); ?></button></p>
			<script type="text/html" id="tmpl-wpphi-venue"><?php self::venue_row( '', WPPHI_Venues::blank_venue(), $choices, true ); ?></script>
		</div>
		<?php
	}

	private static function packages_box() {
		$s    = WPPHI_Settings::get();
		$c    = $s['packages'];
		$pt   = $c['post_type'];
		$base = 'wpphi[packages]';
		$find = array( 'description', 'price', 'inclusions', 'valid' );
		?>
		<div class="wpphi-box" data-kind="packages">
			<h3><?php esc_html_e( 'Packages', 'wp-pro-hotel-schema' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="wpphi-packages-pt"><?php esc_html_e( 'Post type', 'wp-pro-hotel-schema' ); ?></label></th><td>
					<select id="wpphi-packages-pt" name="<?php echo esc_attr( $base ); ?>[post_type]" class="wpphi-pt">
						<option value=""><?php esc_html_e( '— Off —', 'wp-pro-hotel-schema' ); ?></option>
						<?php foreach ( WPPHI_Content::post_types() as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $pt, $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button wpphi-detect"><?php esc_html_e( 'Detect fields', 'wp-pro-hotel-schema' ); ?></button>
					<p class="description"><?php esc_html_e( 'E.g. the wedding packages. "Find in the page text" reads the price ("Package Price: Baht 210,000 net"), the list after "Package includes" and the "valid from … until …" sentence when the site keeps them in Elementor rather than in fields.', 'wp-pro-hotel-schema' ); ?></p>
				</td></tr>
				<?php foreach ( WPPHI_Venues::package_fields() as $f => $label ) : ?>
					<?php $cur = isset( $c['map'][ $f ] ) ? $c['map'][ $f ] : ''; ?>
					<tr class="wpphi-map-row"><th scope="row"><?php echo esc_html( $label ); ?></th><td>
						<select name="<?php echo esc_attr( $base ); ?>[map][<?php echo esc_attr( $f ); ?>]" class="wpphi-src" data-field="<?php echo esc_attr( $f ); ?>" data-find="<?php echo in_array( $f, $find, true ) ? '1' : ''; ?>">
							<option value="">—</option>
							<?php if ( in_array( $f, $find, true ) ) : ?>
								<optgroup label="<?php esc_attr_e( 'Page text', 'wp-pro-hotel-schema' ); ?>"><option value="find" <?php selected( $cur, 'find' ); ?>><?php esc_html_e( 'Find in the page text', 'wp-pro-hotel-schema' ); ?></option></optgroup>
							<?php endif; ?>
							<?php foreach ( WPPHI_Content::sources( $pt ) as $group => $opts ) : ?>
								<optgroup label="<?php echo esc_attr( $group ); ?>">
									<?php foreach ( $opts as $v => $l ) : ?>
										<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $cur, $v ); ?>><?php echo esc_html( $l ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php endforeach; ?>
						</select>
					</td></tr>
				<?php endforeach; ?>
				<tr><th scope="row"><label for="wpphi-pk-type"><?php esc_html_e( 'Service type', 'wp-pro-hotel-schema' ); ?></label></th><td>
					<input type="text" id="wpphi-pk-type" name="<?php echo esc_attr( $base ); ?>[service_type]" value="<?php echo esc_attr( $c['service_type'] ); ?>" class="regular-text" placeholder="Wedding">
					<p class="description"><?php esc_html_e( 'What the packages are, e.g. Wedding, Meeting package, Honeymoon.', 'wp-pro-hotel-schema' ); ?></p>
				</td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Hub page', 'wp-pro-hotel-schema' ); ?></th><td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => esc_attr( $base ) . '[hub_page]',
							'selected'          => (int) $c['hub_page'],
							'show_option_none'  => __( '— None —', 'wp-pro-hotel-schema' ),
							'option_none_value' => 0,
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'The page that presents them (e.g. Wedding). It gets a Service with the priced packages as its catalog, and the venues shown on it.', 'wp-pro-hotel-schema' ); ?></p>
				</td></tr>
				<tr><th scope="row"><label for="wpphi-pk-name"><?php esc_html_e( 'Service name', 'wp-pro-hotel-schema' ); ?></label></th><td>
					<input type="text" id="wpphi-pk-name" name="<?php echo esc_attr( $base ); ?>[service_name]" value="<?php echo esc_attr( $c['service_name'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( trim( ( $c['service_type'] ? $c['service_type'] . ' at ' : '' ) . WPPHI_Settings::name() ) ); ?>">
				</td></tr>
				<tr><th scope="row"><label for="wpphi-pk-cur"><?php esc_html_e( 'Default currency', 'wp-pro-hotel-schema' ); ?></label></th><td>
					<input type="text" id="wpphi-pk-cur" name="<?php echo esc_attr( $base ); ?>[currency]" value="<?php echo esc_attr( $c['currency'] ); ?>" class="small-text" maxlength="3">
				</td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Expired packages', 'wp-pro-hotel-schema' ); ?></th><td>
					<input type="hidden" name="<?php echo esc_attr( $base ); ?>[hide_expired_present]" value="1">
					<label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[hide_expired]" value="1" <?php checked( ! empty( $c['hide_expired'] ) ); ?>> <?php esc_html_e( 'No schema once the valid period (or WP Pro Post Expiry date) has passed', 'wp-pro-hotel-schema' ); ?></label>
				</td></tr>
			</table>
		</div>
		<?php
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = WPPHI_Settings::get();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'hotel'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs = array(
			'hotel'    => __( 'Hotel', 'wp-pro-hotel-schema' ),
			'policies' => __( 'Policy Facts', 'wp-pro-hotel-schema' ),
			'content'  => __( 'Rooms & Offers', 'wp-pro-hotel-schema' ),
			'venues'   => __( 'Venues & Packages', 'wp-pro-hotel-schema' ),
			'schema'   => __( 'Schema', 'wp-pro-hotel-schema' ),
			'tools'    => __( 'Usage & tools', 'wp-pro-hotel-schema' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'hotel';
		}
		$msgs = array(
			'saved'         => array( 'success', __( 'Settings saved.', 'wp-pro-hotel-schema' ) ),
			'imported'      => array( 'success', __( 'Settings imported.', 'wp-pro-hotel-schema' ) ),
			'import_failed' => array( 'error', __( 'That is not a Hotel Schema settings file.', 'wp-pro-hotel-schema' ) ),
			'reset'         => array( 'warning', __( 'Settings reset to defaults.', 'wp-pro-hotel-schema' ) ),
		);
		$msg  = isset( $_GET['wpphi_msg'] ) ? sanitize_key( $_GET['wpphi_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="wrap wpphi-admin">
			<h1><?php esc_html_e( 'Hotel Schema', 'wp-pro-hotel-schema' ); ?> <span class="wpphi-ver">v<?php echo esc_html( WPPHI_VERSION ); ?></span></h1>
			<p class="wpphi-intro"><?php esc_html_e( 'Fill in the hotel facts once. The Policy Facts widget, the shortcodes, Elementor dynamic tags and the Hotel + FAQPage schema all read from here, so the website and AI search always give the same answer.', 'wp-pro-hotel-schema' ); ?></p>
			<?php if ( isset( $msgs[ $msg ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $msgs[ $msg ][0] ); ?> is-dismissible"><p><?php echo esc_html( $msgs[ $msg ][1] ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper wpphi-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::SLUG, 'tab' => $k ), admin_url( 'admin.php' ) ) ); ?>" class="nav-tab<?php echo $k === $tab ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpphi-form">
				<input type="hidden" name="action" value="wpphi_save">
				<input type="hidden" name="wpphi_tab" value="<?php echo esc_attr( $tab ); ?>" class="wpphi-current-tab">
				<?php wp_nonce_field( 'wpphi_save' ); ?>

				<?php /* ---------------- Hotel ---------------- */ ?>
				<section class="wpphi-panel" data-panel="hotel"<?php echo 'hotel' === $tab ? '' : ' hidden'; ?>>
					<div class="wpphi-box wpphi-srcbox">
						<h3><?php esc_html_e( 'Where the facts come from', 'wp-pro-hotel-schema' ); ?></h3>
						<p>
							<select name="wpphi[hotel_src][source]" class="wpphi-hsource">
								<option value=""><?php esc_html_e( 'Typed here', 'wp-pro-hotel-schema' ); ?></option>
								<?php foreach ( WPPHI_Source::choices() as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( WPPHI_Source::source(), $k ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="button" class="button wpphi-hdetect"<?php echo '' === WPPHI_Source::source() ? ' hidden' : ''; ?>><?php esc_html_e( 'Detect fields', 'wp-pro-hotel-schema' ); ?></button>
						</p>
						<p class="description"><?php esc_html_e( 'If the site already keeps its address, phone and links in a "Site Info" options page or post, choose it: each field below can then point to its field (shown with a link icon), so the widget, shortcodes and schema always follow it. Fields it doesn\'t have stay typed here.', 'wp-pro-hotel-schema' ); ?></p>
					</div>
					<h2><?php esc_html_e( 'Hotel', 'wp-pro-hotel-schema' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="wpphi-hotel-type"><?php esc_html_e( 'Type', 'wp-pro-hotel-schema' ); ?></label></th><td>
							<select id="wpphi-hotel-type" name="wpphi[hotel][type]">
								<?php foreach ( WPPHI_Settings::hotel_types() as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['hotel']['type'], $k ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
						</td></tr>
						<?php
						self::text( 'name', __( 'Hotel name', 'wp-pro-hotel-schema' ), array( 'ph' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'desc' => __( 'Empty = the site title.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'description', __( 'Short description', 'wp-pro-hotel-schema' ), array( 'rows' => 2, 'desc' => __( 'One or two sentences about the hotel (used in schema).', 'wp-pro-hotel-schema' ) ) );
						?>
					</table>

					<h2><?php esc_html_e( 'Address', 'wp-pro-hotel-schema' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						self::text( 'address_full', __( 'Address (one text)', 'wp-pro-hotel-schema' ), array( 'rows' => 2, 'desc' => __( 'Optional: the address as one text, shown as is. When the parts below are empty, schema uses it as the street address. The parts below are better for Google.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'street', __( 'Street address', 'wp-pro-hotel-schema' ), array( 'ph' => '111 Moo 5, Chaweng Beach, Bophut' ) );
						self::text( 'locality', __( 'City / district', 'wp-pro-hotel-schema' ), array( 'ph' => 'Ko Samui' ) );
						self::text( 'region', __( 'Province / region', 'wp-pro-hotel-schema' ), array( 'ph' => 'Surat Thani' ) );
						self::text( 'postal', __( 'Postal code', 'wp-pro-hotel-schema' ), array( 'class' => 'small-text', 'ph' => '84320' ) );
						self::text( 'country', __( 'Country code', 'wp-pro-hotel-schema' ), array( 'class' => 'small-text', 'ph' => 'TH', 'desc' => __( 'Two letters, e.g. TH.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'lat', __( 'Latitude', 'wp-pro-hotel-schema' ), array( 'class' => 'regular-text', 'ph' => '9.5494177' ) );
						self::text( 'lng', __( 'Longitude', 'wp-pro-hotel-schema' ), array( 'class' => 'regular-text', 'ph' => '100.0749521', 'desc' => __( 'In Google Maps, right-click the hotel and click the numbers to copy them.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'map_url', __( 'Map link', 'wp-pro-hotel-schema' ), array( 'type' => 'url', 'desc' => __( 'Optional. Empty = a Google Maps link made from the coordinates or the address.', 'wp-pro-hotel-schema' ) ) );
						?>
					</table>

					<h2><?php esc_html_e( 'Contact', 'wp-pro-hotel-schema' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						self::text( 'phone', __( 'Phone', 'wp-pro-hotel-schema' ), array( 'ph' => '+66 77 913 555', 'desc' => __( 'With the country code, as you want it shown.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'email', __( 'Email', 'wp-pro-hotel-schema' ), array( 'type' => 'email' ) );
						self::text( 'line_id', __( 'LINE ID', 'wp-pro-hotel-schema' ), array( 'ph' => '@hotelname', 'desc' => __( 'Official account ID such as @hotelname, or a full LINE link.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'booking_url', __( 'Booking link', 'wp-pro-hotel-schema' ), array( 'type' => 'url', 'desc' => __( 'The booking engine page. Added to the Hotel schema as a reserve action.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'website', __( 'Website', 'wp-pro-hotel-schema' ), array( 'type' => 'url', 'ph' => home_url( '/' ), 'desc' => __( 'Empty = this site.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'same_as', __( 'Social & review profiles', 'wp-pro-hotel-schema' ), array( 'rows' => 3, 'ph' => "https://www.facebook.com/…\nhttps://www.instagram.com/…\nhttps://www.tripadvisor.com/…", 'desc' => __( 'One link per line (schema sameAs). The LINE link is added automatically.', 'wp-pro-hotel-schema' ) ) );
						?>
					</table>

					<h2><?php esc_html_e( 'Stay facts', 'wp-pro-hotel-schema' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						self::text( 'checkin_time', __( 'Check-in time', 'wp-pro-hotel-schema' ), array( 'type' => 'time', 'class' => '', 'desc' => __( 'Used by {checkin_time} in answers and by checkinTime in schema.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'checkout_time', __( 'Check-out time', 'wp-pro-hotel-schema' ), array( 'type' => 'time', 'class' => '', 'desc' => __( 'Used by {checkout_time} in answers and by checkoutTime in schema.', 'wp-pro-hotel-schema' ) ) );
						?>
						<tr><th scope="row"><label for="wpphi-hotel-pets"><?php esc_html_e( 'Pets allowed (schema)', 'wp-pro-hotel-schema' ); ?></label></th><td>
							<select id="wpphi-hotel-pets" name="wpphi[hotel][pets]">
								<option value="" <?php selected( $s['hotel']['pets'], '' ); ?>><?php esc_html_e( 'Use the Pets policy sentence', 'wp-pro-hotel-schema' ); ?></option>
								<option value="yes" <?php selected( $s['hotel']['pets'], 'yes' ); ?>><?php esc_html_e( 'Yes', 'wp-pro-hotel-schema' ); ?></option>
								<option value="no" <?php selected( $s['hotel']['pets'], 'no' ); ?>><?php esc_html_e( 'No', 'wp-pro-hotel-schema' ); ?></option>
							</select>
						</td></tr>
						<?php
						self::text( 'star_rating', __( 'Star rating', 'wp-pro-hotel-schema' ), array( 'type' => 'number', 'class' => 'small-text', 'desc' => __( 'Official hotel stars, 1–5. Leave empty if none.', 'wp-pro-hotel-schema' ) ) );
						self::text( 'rooms', __( 'Number of rooms', 'wp-pro-hotel-schema' ), array( 'type' => 'number', 'class' => 'small-text' ) );
						self::text( 'price_range', __( 'Price range', 'wp-pro-hotel-schema' ), array( 'ph' => 'THB 3,500 – 18,000', 'desc' => __( 'E.g. "$$$" or "THB 3,500 – 18,000".', 'wp-pro-hotel-schema' ) ) );
						self::text( 'image', __( 'Main photo', 'wp-pro-hotel-schema' ), array( 'type' => 'url', 'media' => true ) );
						self::text( 'logo', __( 'Logo', 'wp-pro-hotel-schema' ), array( 'type' => 'url', 'media' => true ) );
						?>
					</table>
				</section>

				<?php /* ---------------- Policies ---------------- */ ?>
				<section class="wpphi-panel" data-panel="policies"<?php echo 'policies' === $tab ? '' : ' hidden'; ?>>
					<h2><?php esc_html_e( 'Policy Facts', 'wp-pro-hotel-schema' ); ?></h2>
					<p><?php esc_html_e( 'One clear sentence each. A policy with no answer, or switched off, is hidden everywhere (widget, shortcodes and schema). Drag to change the order.', 'wp-pro-hotel-schema' ); ?></p>
					<p class="wpphi-placeholders"><?php esc_html_e( 'You can use:', 'wp-pro-hotel-schema' ); ?>
						<?php foreach ( array_keys( WPPHI_Settings::placeholders() ) as $ph ) : ?>
							<code><?php echo esc_html( $ph ); ?></code>
						<?php endforeach; ?>
					</p>
					<table class="widefat wpphi-policies">
						<thead><tr><th></th><th><?php esc_html_e( 'On', 'wp-pro-hotel-schema' ); ?></th><th><?php esc_html_e( 'Icon', 'wp-pro-hotel-schema' ); ?></th><th><?php esc_html_e( 'Label · Question · Answer', 'wp-pro-hotel-schema' ); ?></th><th></th></tr></thead>
						<tbody>
							<?php
							foreach ( $s['policies'] as $id => $p ) {
								self::policy_row( $id, $p );
							}
							?>
						</tbody>
					</table>
					<p><button type="button" class="button wpphi-add"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add a policy', 'wp-pro-hotel-schema' ); ?></button>
						<span class="description"><?php esc_html_e( 'Ideas: breakfast, Wi-Fi, smoking, extra bed, airport transfer, payment, deposit, quiet hours.', 'wp-pro-hotel-schema' ); ?></span></p>
					<script type="text/html" id="tmpl-wpphi-policy">
						<?php
						self::policy_row(
							'',
							array(
								'label'    => '',
								'question' => '',
								'answer'   => '',
								'icon'     => 'info',
								'enabled'  => 1,
							),
							true
						);
						?>
					</script>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="wpphi-time-format"><?php esc_html_e( 'Time format', 'wp-pro-hotel-schema' ); ?></label></th><td>
							<input type="text" id="wpphi-time-format" name="wpphi[display][time_format]" value="<?php echo esc_attr( $s['display']['time_format'] ); ?>" class="small-text" placeholder="<?php echo esc_attr( get_option( 'time_format' ) ); ?>">
							<p class="description"><?php esc_html_e( 'How {checkin_time} / {checkout_time} are written. Empty = the site setting. E.g. H:i → 14:00, g:i A → 2:00 PM, g A → 2 PM.', 'wp-pro-hotel-schema' ); ?></p>
						</td></tr>
					</table>
				</section>

				<?php /* ---------------- Rooms & Offers ---------------- */ ?>
				<section class="wpphi-panel" data-panel="content"<?php echo 'content' === $tab ? '' : ' hidden'; ?>>
					<h2><?php esc_html_e( 'Rooms & Offers schema', 'wp-pro-hotel-schema' ); ?></h2>
					<p class="wpphi-intro"><?php esc_html_e( 'Point each item to the field the site already uses. Room pages get HotelRoom, offer pages get Offer, and the list pages get an ItemList — all linked to the hotel. With Rank Math or Yoast they replace the nodes with the same @id (e.g. Rank Math schema templates), so there is one room and one offer per page.', 'wp-pro-hotel-schema' ); ?></p>
					<?php self::content_box( 'rooms', __( 'Rooms', 'wp-pro-hotel-schema' ), WPPHI_Content::room_fields() ); ?>
					<?php self::content_box( 'offers', __( 'Offers', 'wp-pro-hotel-schema' ), WPPHI_Content::offer_fields() ); ?>
				</section>

				<?php /* ---------------- Venues & Packages ---------------- */ ?>
				<section class="wpphi-panel" data-panel="venues"<?php echo 'venues' === $tab ? '' : ' hidden'; ?>>
					<h2><?php esc_html_e( 'Venues & Packages schema', 'wp-pro-hotel-schema' ); ?></h2>
					<p class="wpphi-intro"><?php esc_html_e( 'Meeting rooms and event or wedding venues get MeetingRoom / EventVenue schema with their size and capacity, on the pages you choose. Packages (weddings, meetings …) get an Offer when the page shows a price, and the hub page gets a Service listing them. These are not Event schema: Event is only for a dated event such as a New Year gala.', 'wp-pro-hotel-schema' ); ?></p>
					<?php self::venues_box(); ?>
					<?php self::packages_box(); ?>
					<?php $vp = WPPHI_Venues::preview(); ?>
					<?php if ( $vp ) : ?>
						<details class="wpphi-prev"><summary><?php esc_html_e( 'Preview (saved settings)', 'wp-pro-hotel-schema' ); ?></summary>
							<pre class="wpphi-preview"><?php echo esc_html( wp_json_encode( $vp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></pre>
						</details>
					<?php endif; ?>
				</section>

				<?php /* ---------------- Schema ---------------- */ ?>
				<section class="wpphi-panel" data-panel="schema"<?php echo 'schema' === $tab ? '' : ' hidden'; ?>>
					<h2><?php esc_html_e( 'Schema (JSON-LD)', 'wp-pro-hotel-schema' ); ?></h2>
					<?php
					$seo = defined( 'RANK_MATH_VERSION' ) ? 'Rank Math' : ( defined( 'WPSEO_VERSION' ) ? 'Yoast SEO' : '' );
					?>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><?php esc_html_e( 'Hotel schema', 'wp-pro-hotel-schema' ); ?></th><td>
							<fieldset>
								<label><input type="radio" name="wpphi[schema][hotel]" value="auto" <?php checked( $s['schema']['hotel'], 'auto' ); ?>> <?php esc_html_e( 'Automatic — merge into the SEO plugin\'s schema when there is one', 'wp-pro-hotel-schema' ); ?></label><br>
								<label><input type="radio" name="wpphi[schema][hotel]" value="standalone" <?php checked( $s['schema']['hotel'], 'standalone' ); ?>> <?php esc_html_e( 'Always print its own script', 'wp-pro-hotel-schema' ); ?></label><br>
								<label><input type="radio" name="wpphi[schema][hotel]" value="off" <?php checked( $s['schema']['hotel'], 'off' ); ?>> <?php esc_html_e( 'Off', 'wp-pro-hotel-schema' ); ?></label>
							</fieldset>
							<p class="description">
								<?php
								if ( $seo ) {
									/* translators: %s: SEO plugin name */
									echo esc_html( sprintf( __( '%s is active: with Automatic, the hotel facts go into its Organization node (one hotel, one @id) instead of adding a second hotel.', 'wp-pro-hotel-schema' ), $seo ) );
								} else {
									esc_html_e( 'No Rank Math or Yoast found: Automatic prints its own script.', 'wp-pro-hotel-schema' );
								}
								?>
							</p>
						</td></tr>
						<tr><th scope="row"><?php esc_html_e( 'Where', 'wp-pro-hotel-schema' ); ?></th><td>
							<label><input type="radio" name="wpphi[schema][hotel_where]" value="front" <?php checked( $s['schema']['hotel_where'], 'front' ); ?>> <?php esc_html_e( 'Home page (every language)', 'wp-pro-hotel-schema' ); ?></label><br>
							<label><input type="radio" name="wpphi[schema][hotel_where]" value="all" <?php checked( $s['schema']['hotel_where'], 'all' ); ?>> <?php esc_html_e( 'Every page', 'wp-pro-hotel-schema' ); ?></label>
						</td></tr>
						<tr><th scope="row"><?php esc_html_e( 'FAQPage schema', 'wp-pro-hotel-schema' ); ?></th><td>
							<label><input type="checkbox" name="wpphi[schema][faq]" value="on" <?php checked( $s['schema']['faq'], 'on' ); ?>> <?php esc_html_e( 'Add FAQPage on pages that show Policy Facts', 'wp-pro-hotel-schema' ); ?></label>
							<input type="hidden" name="wpphi[schema][faq_present]" value="1">
							<p class="description"><?php esc_html_e( 'Only the policies shown on that page are included, so the schema always matches what visitors see. Several Policy Facts blocks on one page become one FAQPage.', 'wp-pro-hotel-schema' ); ?></p>
							<p><label><input type="checkbox" name="wpphi[schema][faq_combine]" value="on" <?php checked( $s['schema']['faq_combine'], 'on' ); ?>> <?php esc_html_e( 'One FAQPage per page: Elementor Accordion / Toggle widgets with "FAQ Schema" on join it', 'wp-pro-hotel-schema' ); ?></label></p>
							<p class="description"><?php esc_html_e( 'Their questions go into the same FAQPage (as plain text) instead of a second one. Turn off to leave Elementor\'s own FAQ schema as it is.', 'wp-pro-hotel-schema' ); ?></p>
						</td></tr>
					</table>
					<h3><?php esc_html_e( 'Preview', 'wp-pro-hotel-schema' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Saved settings, with every policy that has an answer. Save first to update.', 'wp-pro-hotel-schema' ); ?>
						<a href="<?php echo esc_url( 'https://search.google.com/test/rich-results?url=' . rawurlencode( home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Test the home page in Google Rich Results Test', 'wp-pro-hotel-schema' ); ?></a> ·
						<a href="<?php echo esc_url( 'https://validator.schema.org/#url=' . rawurlencode( home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Schema.org validator</a></p>
					<pre class="wpphi-preview"><?php echo esc_html( wp_json_encode( WPPHI_Schema::preview(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></pre>
				</section>

				<?php /* ---------------- Tools ---------------- */ ?>
				<section class="wpphi-panel" data-panel="tools"<?php echo 'tools' === $tab ? '' : ' hidden'; ?>>
					<h2><?php esc_html_e( 'How to show the facts', 'wp-pro-hotel-schema' ); ?></h2>
					<p><strong><?php esc_html_e( 'Elementor:', 'wp-pro-hotel-schema' ); ?></strong> <?php esc_html_e( 'the Policy Facts, Room Compare and Venue Capacity widgets are in the WP Pro category. With Elementor Pro, any text or link field can also use the dynamic tags in the "Hotel Info" group (e.g. the phone in the footer).', 'wp-pro-hotel-schema' ); ?></p>
					<table class="widefat striped wpphi-cheats">
						<thead><tr><th><?php esc_html_e( 'Shortcode', 'wp-pro-hotel-schema' ); ?></th><th><?php esc_html_e( 'Shows', 'wp-pro-hotel-schema' ); ?></th></tr></thead>
						<tbody>
							<tr><td><code>[wpp_policy_facts]</code></td><td><?php esc_html_e( 'All policies as an accordion, with FAQPage schema', 'wp-pro-hotel-schema' ); ?></td></tr>
							<tr><td><code>[wpp_policy_facts items="checkin,checkout,pets" layout="table"]</code></td><td><?php esc_html_e( 'Some policies; layout accordion, list, grid or table', 'wp-pro-hotel-schema' ); ?></td></tr>
							<tr><td><code>[wpp_policy_facts layout="grid" columns="3" title="label" icons="yes"]</code></td><td><?php esc_html_e( 'Grid of short labels with icons', 'wp-pro-hotel-schema' ); ?></td></tr>
							<tr><td><code>[wpp_venue_capacity]</code></td><td><?php esc_html_e( 'Meeting rooms and venues with size and capacity by layout (Venues & Packages)', 'wp-pro-hotel-schema' ); ?></td></tr>
							<tr><td><code>[wpp_policy id="pets"]</code></td><td><?php esc_html_e( 'One answer as plain text', 'wp-pro-hotel-schema' ); ?></td></tr>
							<?php foreach ( WPPHI_Settings::field_choices() as $f => $l ) : ?>
								<?php
								if ( 0 === strpos( $f, 'policy:' ) ) {
									continue;
								}
								$v = WPPHI_Settings::field( $f );
								?>
								<tr><td><code>[wpp_hotel field="<?php echo esc_html( $f ); ?>"]</code></td><td><?php echo esc_html( $l ); ?><?php echo '' !== $v ? ' — <em>' . esc_html( wp_html_excerpt( $v, 60, '…' ) ) . '</em>' : ''; ?></td></tr>
							<?php endforeach; ?>
							<tr><td><code>[wpp_hotel field="phone" link="yes"]</code></td><td><?php esc_html_e( 'Clickable phone. link="yes" also works for email, line_id (add friend), address (map) and website', 'wp-pro-hotel-schema' ); ?></td></tr>
						</tbody>
					</table>

					<h2><?php esc_html_e( 'Translations', 'wp-pro-hotel-schema' ); ?></h2>
					<p><?php esc_html_e( 'With WPML or Polylang the labels, questions, answers, name, description and address appear under String Translation (admin texts → wpphi_settings), so each language gets its own sentences and its own FAQPage.', 'wp-pro-hotel-schema' ); ?></p>

					<h2><?php esc_html_e( 'Copy settings to another site', 'wp-pro-hotel-schema' ); ?></h2>
					<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wpphi_export' ), 'wpphi_export' ) ); ?>"><?php esc_html_e( 'Download settings (.json)', 'wp-pro-hotel-schema' ); ?></a></p>
					<p><label for="wpphi-import"><?php esc_html_e( 'Import: paste a settings file here, then click Import.', 'wp-pro-hotel-schema' ); ?></label></p>
					<textarea id="wpphi-import" name="wpphi_import" rows="4" class="large-text code"></textarea>
					<p>
						<button type="submit" class="button" name="wpphi_do_import" value="1"><?php esc_html_e( 'Import', 'wp-pro-hotel-schema' ); ?></button>
						<button type="submit" class="button-link-delete wpphi-reset" name="wpphi_reset" value="1"><?php esc_html_e( 'Reset all settings', 'wp-pro-hotel-schema' ); ?></button>
					</p>
				</section>

				<p class="submit wpphi-submit"><?php submit_button( __( 'Save settings', 'wp-pro-hotel-schema' ), 'primary', 'submit', false ); ?></p>
			</form>
		</div>
		<?php
	}
}
