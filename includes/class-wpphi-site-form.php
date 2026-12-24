<?php
/**
 * The plugin's own Site Info form, for sites without ACF Pro. Same fields and same saved values as the ACF form.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Site_Form {

	/** @var string */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_post_wpphi_site_form', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/** Who may edit the facts: editors and administrators. */
	private static function cap() {
		return (string) apply_filters( 'wpphi_site_info_capability', 'edit_pages' );
	}

	public static function menu( $slug ) {
		self::$hook = (string) add_menu_page( 'Site Info.', 'Site Info.', self::cap(), $slug, array( __CLASS__, 'page' ), 'dashicons-admin-generic', '58.5' );
	}

	public static function assets( $hook ) {
		if ( '' === self::$hook || self::$hook !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wpphi-site-form', WPPHI_URL . 'assets/admin/site-form.css', array(), WPPHI_VERSION );
		wp_enqueue_script( 'wpphi-site-form', WPPHI_URL . 'assets/admin/site-form.js', array( 'jquery', 'jquery-ui-sortable' ), WPPHI_VERSION, true );
	}

	/** Tabs of the form, with the simple old fields the site had besides the standard ones. */
	private static function tabs() {
		$tabs = array();
		foreach ( WPPHI_Site_Info::form() as $tab => $rows ) {
			foreach ( $rows as $r ) {
				$tabs[ $tab ][] = array( $r[1], WPPHI_Site_Info::field_def( $r, 'field_wpphi_' . $r[1] ) );
			}
		}
		$s = WPPHI_Site_Info::state();
		foreach ( $s['more'] as $m ) {
			foreach ( $m['fields'] as $f ) {
				if ( in_array( $f['type'], array( 'text', 'textarea', 'url', 'email', 'number', 'image', 'true_false', 'select' ), true ) && empty( $f['multiple'] ) ) {
					$tabs[ $m['tab'] ][] = array( 'more:' . $f['name'], $f );
				}
			}
		}
		return $tabs;
	}

	/** Option name of a form field, without the prefix. */
	private static function option( $id ) {
		return 0 === strpos( $id, 'more:' ) ? substr( $id, 5 ) : WPPHI_Site_Info::name( $id );
	}

	private static function value( $id ) {
		return 0 === strpos( $id, 'more:' ) ? WPPHI_Site_Info::raw( substr( $id, 5 ) ) : WPPHI_Site_Info::get( $id );
	}

	/** One input. */
	private static function input( $f, $name, $v ) {
		$attr = ' name="' . esc_attr( $name ) . '"';
		$ph   = isset( $f['placeholder'] ) && '' !== $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
		$v    = is_scalar( $v ) ? (string) $v : $v;
		switch ( $f['type'] ) {
			case 'textarea':
				echo '<textarea rows="' . (int) ( ! empty( $f['rows'] ) ? $f['rows'] : 4 ) . '"' . $attr . $ph . '>' . esc_textarea( $v ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'select':
				echo '<select' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( ! empty( $f['allow_null'] ) ) {
					echo '<option value="">- Select -</option>';
				}
				$v = '' === $v && isset( $f['default_value'] ) && is_string( $f['default_value'] ) ? $f['default_value'] : $v;
				foreach ( (array) $f['choices'] as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $k, $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'true_false':
				echo '<input type="hidden" value="0"' . $attr . '><label><input type="checkbox" value="1"' . $attr . checked( (bool) $v, true, false ) . '> Yes</label>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'image':
			case 'gallery':
				$many = 'gallery' === $f['type'];
				$ids  = array_filter( array_map( 'absint', (array) $v ) );
				echo '<div class="wpphi-pics" data-many="' . ( $many ? 1 : 0 ) . '" data-name="' . esc_attr( $name . ( $many ? '[]' : '' ) ) . '"><input type="hidden" value=""' . $attr . '><div class="wpphi-pics__list">'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $ids as $id ) {
					$src = wp_get_attachment_image_url( $id, 'medium' );
					echo '<span class="wpphi-pic"><img src="' . esc_url( $src ? $src : (string) wp_get_attachment_url( $id ) ) . '" alt=""><input type="hidden" name="' . esc_attr( $name . ( $many ? '[]' : '' ) ) . '" value="' . (int) $id . '"><button type="button" class="wpphi-pic__del" aria-label="ลบรูป">&times;</button></span>';
				}
				echo '</div><button type="button" class="button wpphi-pick">' . ( $many ? 'เพิ่มรูป' : 'เลือกรูป' ) . '</button></div>';
				break;
			case 'time_picker':
				echo '<input type="time"' . $attr . ' value="' . esc_attr( WPPHI_Source::time( $v ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			default:
				$type = in_array( $f['type'], array( 'email', 'url', 'number' ), true ) ? $f['type'] : 'text';
				$more = '';
				foreach ( array( 'min', 'max', 'step', 'maxlength' ) as $k ) {
					$more .= isset( $f[ $k ] ) && '' !== $f[ $k ] ? ' ' . $k . '="' . esc_attr( $f[ $k ] ) . '"' : '';
				}
				echo '<input type="' . esc_attr( $type ) . '"' . $attr . $ph . $more . ' value="' . esc_attr( $v ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private static function row( $f, $name, $i, $values ) {
		echo '<div class="wpphi-row"><span class="wpphi-row__move dashicons dashicons-menu" title="ลากเพื่อเรียงลำดับ"></span><div class="wpphi-fields">';
		foreach ( $f['sub_fields'] as $sub ) {
			$n = "{$name}[{$i}][{$sub['name']}]";
			$v = isset( $values[ $sub['name'] ] ) ? $values[ $sub['name'] ] : '';
			if ( 'id' === $sub['name'] ) {
				echo '<input type="hidden" name="' . esc_attr( $n ) . '" value="' . esc_attr( $v ) . '">';
				continue;
			}
			self::field( $sub, $n, $v );
		}
		echo '</div><button type="button" class="button-link-delete wpphi-row__del">ลบ</button></div>';
	}

	private static function field( $f, $name, $v ) {
		$w = ! empty( $f['wrapper']['width'] ) ? (int) $f['wrapper']['width'] : 100;
		if ( 'message' === $f['type'] ) {
			echo '<div class="wpphi-f ' . ( '' !== $f['label'] ? 'wpphi-f--head' : 'wpphi-f--note' ) . '">' . ( '' !== $f['label'] ? '<h3>' . esc_html( $f['label'] ) . '</h3>' : '' ) . ( ! empty( $f['message'] ) ? '<p>' . esc_html( $f['message'] ) . '</p>' : '' ) . '</div>';
			return;
		}
		$single = ! in_array( $f['type'], array( 'repeater', 'gallery', 'image', 'true_false' ), true );
		echo '<div class="wpphi-f" data-field="' . esc_attr( $f['name'] ) . '" style="--w:' . (int) $w . '%"><' . ( $single ? 'label' : 'div' ) . '><strong>' . esc_html( $f['label'] ) . '</strong>' . ( ! empty( $f['instructions'] ) ? '<span class="description">' . esc_html( $f['instructions'] ) . '</span>' : '' );
		if ( 'repeater' === $f['type'] ) {
			echo '<div class="wpphi-rows"><input type="hidden" name="' . esc_attr( $name ) . '" value=""><div class="wpphi-rows__list">';
			foreach ( $v as $i => $r ) {
				self::row( $f, $name, $i, $r );
			}
			echo '</div><script type="text/html">';
			self::row( $f, $name, '__i__', array() );
			echo '</script><button type="button" class="button wpphi-rows__add">' . esc_html( $f['button_label'] ) . '</button></div>';
		} else {
			self::input( $f, $name, $v );
		}
		echo '</' . ( $single ? 'label' : 'div' ) . '></div>';
	}

	public static function page() {
		$prefix = WPPHI_Site_Info::prefix();
		$other  = 'options' !== $prefix;
		$tabs   = self::tabs();
		echo '<div class="wrap wpphi-si"><h1>Site Info.</h1>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>บันทึกแล้ว</p></div>';
		}
		if ( $other ) {
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( 'กำลังกรอกภาษา %s ช่องที่ว่างใช้ข้อมูลของภาษาหลัก', strtoupper( substr( $prefix, 8 ) ) ) ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wpphi_site_form"><input type="hidden" name="prefix" value="' . esc_attr( $prefix ) . '">';
		wp_nonce_field( 'wpphi_site_form' );
		echo '<nav class="nav-tab-wrapper">';
		foreach ( array_keys( $tabs ) as $i => $tab ) {
			echo '<a href="#tab-' . (int) $i . '" class="nav-tab">' . esc_html( $tab ) . '</a>';
		}
		echo '</nav>';
		foreach ( array_values( $tabs ) as $i => $rows ) {
			echo '<section class="wpphi-fields wpphi-si__tab" id="wpphi-tab-' . (int) $i . '">';
			foreach ( $rows as $r ) {
				list( $id, $f ) = $r;
				if ( 'repeater' === $f['type'] ) {
					$v = WPPHI_Site_Info::rows( $id, wp_list_pluck( $f['sub_fields'], 'name' ) );
				} elseif ( $other && in_array( $f['type'], array( 'text', 'textarea', 'url', 'email', 'number' ), true ) ) { // Only what is written in this language; the main language shows as a hint.
					$v = get_option( $prefix . '_' . self::option( $id ), '' );
					if ( '' === $v ) {
						$f['placeholder'] = wp_html_excerpt( (string) self::value( $id ), 120, '…' );
					}
				} elseif ( 'default_booking_url' === $id ) {
					$v = WPPHI_Site_Info::raw( WPPHI_Site_Info::name( $id ) ); // As typed, not the one built from the Property ID.
				} else {
					$v = '' !== $id ? self::value( $id ) : '';
				}
				self::field( $f, 'si[' . $id . ']', $v );
			}
			echo '</section>';
		}
		echo '<p class="wpphi-si__save"><button type="submit" class="button button-primary button-large">Update</button></p></form></div>';
	}

	private static function clean( $f, $v ) {
		if ( 'gallery' === $f['type'] ) {
			return array_values( array_map( 'strval', array_filter( array_map( 'absint', (array) $v ) ) ) );
		}
		$v = is_scalar( $v ) ? (string) $v : '';
		switch ( $f['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( $v );
			case 'url':
				return esc_url_raw( trim( $v ) );
			case 'email':
				return sanitize_email( $v );
			case 'number':
				return is_numeric( trim( $v ) ) ? trim( $v ) : '';
			case 'image':
				return absint( $v ) ? (string) absint( $v ) : '';
			case 'true_false':
				return $v ? '1' : '0';
			case 'select':
				return array_key_exists( $v, (array) $f['choices'] ) ? $v : '';
			case 'time_picker':
				$t = WPPHI_Source::time( $v );
				return '' !== $t ? $t . ':00' : '';
		}
		return sanitize_text_field( $v );
	}

	public static function save() {
		if ( ! current_user_can( self::cap() ) || ! WPPHI_Site_Info::on() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-pro-hotel-schema' ) );
		}
		check_admin_referer( 'wpphi_site_form' );
		$in     = isset( $_POST['si'] ) && is_array( $_POST['si'] ) ? wp_unslash( $_POST['si'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned by type below.
		$prefix = isset( $_POST['prefix'] ) ? (string) wp_unslash( $_POST['prefix'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$prefix = preg_match( '/^options(_[A-Za-z_-]{2,10})?$/', $prefix ) ? $prefix : 'options';
		foreach ( self::tabs() as $rows ) {
			foreach ( $rows as $r ) {
				list( $id, $f ) = $r;
				if ( '' === $id || ! array_key_exists( $id, $in ) ) {
					continue;
				}
				if ( 'repeater' === $f['type'] ) {
					$list = array();
					foreach ( is_array( $in[ $id ] ) ? $in[ $id ] : array() as $row ) {
						$new = array();
						foreach ( $f['sub_fields'] as $sub ) {
							$new[ $sub['name'] ] = self::clean( $sub, isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : '' );
						}
						if ( '' !== $new[ 'site_contacts' === $id ? 'value' : 'question' ] ) {
							$list[] = $new;
						}
					}
					if ( 'options' !== $prefix && $list === WPPHI_Site_Info::rows_of( 'options', $id, wp_list_pluck( $f['sub_fields'], 'name' ) ) ) {
						$list = array(); // Same as the main language: keep following it.
					}
					WPPHI_Site_Info::write( $id, $list, $prefix );
				} elseif ( 'options' !== $prefix && in_array( $v = self::clean( $f, $in[ $id ] ), array( '', array(), get_option( 'options_' . self::option( $id ), 'true_false' === $f['type'] ? '0' : '' ) ), true ) ) {
					delete_option( $prefix . '_' . self::option( $id ) ); // Empty or the same: keep following the main language.
					delete_option( '_' . $prefix . '_' . self::option( $id ) );
				} elseif ( 0 === strpos( $id, 'more:' ) ) {
					update_option( $prefix . '_' . substr( $id, 5 ), self::clean( $f, $in[ $id ] ), false );
					update_option( '_' . $prefix . '_' . substr( $id, 5 ), $f['key'], false );
				} else {
					WPPHI_Site_Info::write( $id, self::clean( $f, $in[ $id ] ), $prefix );
				}
			}
		}
		WPPHI_Site_Info::saved( $prefix );
		$tab = isset( $_POST['tab'] ) ? absint( $_POST['tab'] ) : 0;
		wp_safe_redirect( add_query_arg( 'saved', 1, WPPHI_Site_Info::url() ) . '#tab-' . $tab );
		exit;
	}
}
