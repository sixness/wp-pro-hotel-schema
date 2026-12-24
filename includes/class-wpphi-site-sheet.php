<?php
/**
 * Site Info as a spreadsheet: export a CSV for the team to fill in with Excel or Google Sheets, and import it back.
 *
 * One row per field, one column per language. Nothing is saved before the preview is confirmed, an empty cell changes
 * nothing, and the last import can be undone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Site_Sheet {

	const SLUG  = 'wpphi-sheet';
	const UNDO  = 'wpphi_sheet_undo';
	const CLEAR = '-';
	const SPARE = 3;

	/** Facts that are the same in every language: only the main column counts. */
	const SAME = array( 'stay_latitude', 'stay_longitude', 'stay_postal', 'stay_opened_year', 'stay_currencies' );

	/** @var array Notes about cells that were skipped. */
	private static $notes = array();

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 101 );
		foreach ( array( 'export', 'upload', 'apply', 'undo' ) as $do ) {
			add_action( 'admin_post_wpphi_sheet_' . $do, array( __CLASS__, $do ) );
		}
	}

	public static function menu() {
		if ( WPPHI_Site_Info::on() ) {
			$s = WPPHI_Site_Info::state();
			add_submenu_page( $s['slug'], 'Import / Export', 'Import / Export', WPPHI_Site_Form::cap(), self::SLUG, array( __CLASS__, 'page' ) );
		}
	}

	private static function allow( $nonce ) {
		if ( ! current_user_can( WPPHI_Site_Form::cap() ) || ! WPPHI_Site_Info::on() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-pro-hotel-schema' ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( $args = array() ) {
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG ) + $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Rows and columns
	 * ------------------------------------------------------------------ */

	/** Columns: option prefix => array( code, name ). The main language comes first. */
	public static function languages() {
		$main = (string) apply_filters( 'wpml_default_language', '' );
		$all  = apply_filters( 'wpml_active_languages', null, 'skip_missing=0' );
		$out  = array( 'options' => array( 'main', $main && isset( $all[ $main ]['translated_name'] ) ? $all[ $main ]['translated_name'] : 'Value' ) );
		foreach ( is_array( $all ) ? $all : array() as $code => $l ) {
			if ( $code !== $main && preg_match( '/^[A-Za-z_-]{2,10}$/', $code ) ) {
				$out[ 'options_' . $code ] = array( $code, ! empty( $l['translated_name'] ) ? $l['translated_name'] : strtoupper( $code ) );
			}
		}
		return $out;
	}

	/** Fields of the form: id => array( tab, field ). */
	private static function fields() {
		$out = array();
		foreach ( WPPHI_Site_Form::tabs() as $tab => $rows ) {
			foreach ( $rows as $r ) {
				if ( '' !== $r[0] && 'message' !== $r[1]['type'] ) {
					$out[ $r[0] ] = array( $tab, $r[1] );
				}
			}
		}
		return $out;
	}

	private static function one_language( $id, $f ) {
		return in_array( $f['type'], array( 'number', 'time_picker', 'true_false', 'select', 'image', 'gallery' ), true ) || in_array( $id, array_merge( self::SAME, WPPHI_Site_Info::SAME ), true );
	}

	private static function cols( $f ) {
		return array_values( wp_list_pluck( $f['sub_fields'], 'name' ) );
	}

	/** What to type, in Thai, for the third column. */
	private static function hint( $id, $f ) {
		$h = array( isset( $f['instructions'] ) ? trim( (string) $f['instructions'] ) : '' );
		switch ( $f['type'] ) {
			case 'select':
				$h[] = 'เลือก: ' . implode( ' / ', (array) $f['choices'] );
				break;
			case 'true_false':
				$h[] = 'ใส่ Yes หรือ No';
				break;
			case 'time_picker':
				$h[] = 'เช่น 14:00';
				break;
			case 'image':
				$h[] = 'ลิงก์รูปจาก Media ของเว็บนี้';
				break;
			case 'gallery':
				$h[] = 'ลิงก์รูปจาก Media ของเว็บนี้ บรรทัดละ 1 รูป';
				break;
		}
		if ( ! empty( $f['placeholder'] ) && 'select' !== $f['type'] ) {
			$h[] = 'เช่น ' . str_replace( "\n", ', ', $f['placeholder'] );
		}
		if ( self::one_language( $id, $f ) && count( self::languages() ) > 1 ) {
			$h[] = 'กรอกช่องภาษาหลักช่องเดียว';
		}
		return implode( ' | ', array_filter( $h ) );
	}

	/* ---------------------------------------------------------------------
	 * Values
	 * ------------------------------------------------------------------ */

	/** The saved value under one prefix, without falling back to the main language. */
	private static function saved_value( $id, $f, $prefix ) {
		if ( 'repeater' === $f['type'] ) {
			return WPPHI_Site_Info::rows_of( $prefix, $id, self::cols( $f ) );
		}
		$v = get_option( $prefix . '_' . WPPHI_Site_Form::option( $id ), '' );
		if ( 'site_logo' === $id && 'options' === $prefix && ! $v ) {
			$v = (string) get_theme_mod( 'custom_logo' );
		}
		if ( 'gallery' === $f['type'] ) {
			return array_values( array_map( 'strval', array_filter( array_map( 'absint', (array) $v ) ) ) );
		}
		return is_scalar( $v ) ? str_replace( "\r\n", "\n", trim( (string) $v ) ) : '';
	}

	/** Saved value → text of a cell. */
	private static function show( $f, $v ) {
		if ( is_array( $v ) ) {
			return implode( "\n", array_filter( array_map( array( 'WPPHI_Site_Info', 'image_url' ), $v ) ) );
		}
		if ( '' === $v ) {
			return '';
		}
		switch ( $f['type'] ) {
			case 'image':
				return WPPHI_Site_Info::image_url( $v );
			case 'true_false':
				return $v ? 'Yes' : 'No';
			case 'select':
				return isset( $f['choices'][ $v ] ) ? (string) $f['choices'][ $v ] : $v;
			case 'time_picker':
				return WPPHI_Source::time( $v );
		}
		return $v;
	}

	private static function pic( $text ) {
		$text = trim( $text );
		if ( ctype_digit( $text ) ) {
			return wp_attachment_is_image( (int) $text ) ? $text : '';
		}
		$id = $text ? attachment_url_to_postid( $text ) : 0;
		return $id ? (string) $id : '';
	}

	/** Text of a cell → value to save, or null (with a note) when it can't be used. */
	private static function read( $f, $text, $where ) {
		$bad = function ( $why ) use ( $where, $text ) {
			self::$notes[] = $where . ': ' . $why . ' ("' . wp_html_excerpt( $text, 60, '…' ) . '")';
			return null;
		};
		if ( preg_match( '/^#(ERROR|NAME|VALUE|REF|N\/A|NUM|DIV|NULL)/i', $text ) ) {
			return $bad( 'โปรแกรมตารางอ่านช่องนี้เป็นสูตร ใส่เครื่องหมาย \' นำหน้าแล้วพิมพ์ใหม่' );
		}
		if ( preg_match( '/^\d(\.\d+)?E\+?\d+$/i', $text ) ) {
			return $bad( 'ตัวเลขถูกโปรแกรมตารางย่อ ตั้งช่องเป็น Text แล้วพิมพ์ใหม่' );
		}
		switch ( $f['type'] ) {
			case 'true_false':
				$t = strtolower( $text );
				if ( in_array( $t, array( 'yes', 'true', '1', 'y', 'ใช่', 'มี' ), true ) ) {
					return '1';
				}
				return in_array( $t, array( 'no', 'false', '0', 'n', 'ไม่ใช่', 'ไม่มี', 'ไม่' ), true ) ? '0' : $bad( 'ต้องเป็น Yes หรือ No' );
			case 'select':
				foreach ( (array) $f['choices'] as $k => $l ) {
					if ( 0 === strcasecmp( $text, (string) $k ) || 0 === strcasecmp( $text, (string) $l ) ) {
						return (string) $k;
					}
				}
				return $bad( 'ไม่มีตัวเลือกนี้' );
			case 'time_picker':
				if ( preg_match( '/^0?\.\d+$/', $text ) ) { // Excel stores a time as part of a day.
					$min  = (int) round( (float) $text * 1440 );
					$text = sprintf( '%d:%02d', floor( $min / 60 ), $min % 60 );
				}
				$v = preg_match( '/^\d{1,2}([:.]\d{2}){0,2}\s*([ap]\.?m\.?)?\s*(น\.?)?$/iu', $text ) ? WPPHI_Source::time( $text ) : '';
				return '' !== $v ? $v . ':00' : $bad( 'อ่านเวลาไม่ได้ ใส่แบบ 14:00' );
			case 'number':
				$n = str_replace( array( ',', ' ' ), '', $text );
				if ( ! is_numeric( $n ) || ( isset( $f['min'] ) && is_numeric( $f['min'] ) && $n < $f['min'] ) || ( isset( $f['max'] ) && is_numeric( $f['max'] ) && $n > $f['max'] ) ) {
					return $bad( 'ตัวเลขไม่ถูกต้อง' );
				}
				return $n;
			case 'image':
				$v = self::pic( $text );
				return '' !== $v ? $v : $bad( 'ไม่พบรูปนี้ใน Media ของเว็บ อัปโหลดรูปก่อน' );
			case 'gallery':
				$ids = array();
				foreach ( preg_split( '/[\s]+/', $text ) as $u ) {
					$v = self::pic( $u );
					if ( '' === $v ) {
						return $bad( 'มีรูปที่ไม่พบใน Media ของเว็บ อัปโหลดรูปก่อน' );
					}
					$ids[] = $v;
				}
				return $ids;
			case 'email':
				return is_email( $text ) ? sanitize_email( $text ) : $bad( 'อีเมลไม่ถูกต้อง' );
			case 'url':
				if ( ! preg_match( '#^(https?:)?//#i', $text ) && preg_match( '#^[\w-]+(\.[\w-]+)+(/\S*)?$#', $text ) ) {
					$text = 'https://' . $text;
				}
				return preg_match( '#^(https?:)?//[^\s/]+\.\S+$#i', $text ) ? esc_url_raw( $text ) : $bad( 'ลิงก์ไม่ถูกต้อง' );
		}
		if ( ! empty( $f['maxlength'] ) && mb_strlen( $text ) > (int) $f['maxlength'] ) {
			return $bad( sprintf( 'ยาวเกิน %d ตัวอักษร', (int) $f['maxlength'] ) );
		}
		if ( preg_match( '/phone|fax/', $f['name'] ) && preg_match( '/^66\d{8,9}$/', $text ) ) {
			$text = '+' . $text; // A spreadsheet reads +66… as a number and drops the plus sign.
		}
		return WPPHI_Site_Form::clean( $f, $text );
	}

	/* ---------------------------------------------------------------------
	 * Export
	 * ------------------------------------------------------------------ */

	/** A cell a spreadsheet would run as a formula gets the usual ' in front; import takes it off again. */
	private static function guard( $v ) {
		return preg_match( '/^[=+\-@\t]/', $v ) ? "'" . $v : $v;
	}

	public static function table() {
		$langs = self::languages();
		$head  = array( 'ID', 'Section', 'Field', 'คำอธิบาย' );
		foreach ( $langs as $l ) {
			$head[] = $l[1] . ' [' . $l[0] . ']';
		}
		$note = array( '', '', 'วิธีกรอก', 'แก้เฉพาะช่องที่หัวตารางมี [ ] ห้ามแก้ช่อง ID | ช่องว่าง = ไม่เปลี่ยนข้อมูลเดิม | ใส่ - ถ้าต้องการลบข้อมูล | ภาษาอื่นที่ว่างใช้ข้อมูลภาษาหลัก' );
		$out  = array( $head, array_pad( $note, count( $head ), '' ) );
		foreach ( self::fields() as $id => $r ) {
			list( $tab, $f ) = $r;
			if ( 'repeater' === $f['type'] ) {
				$rows = array();
				foreach ( $langs as $prefix => $l ) {
					$rows[ $prefix ] = self::saved_value( $id, $f, $prefix );
				}
				$n = max( array_map( 'count', $rows ) ) + self::SPARE;
				for ( $i = 0; $i < $n; $i++ ) {
					foreach ( $f['sub_fields'] as $sub ) {
						if ( 'id' === $sub['name'] ) {
							continue;
						}
						$line = array( $id . '.' . ( $i + 1 ) . '.' . $sub['name'], $tab, $f['label'] . ' ' . ( $i + 1 ) . ': ' . $sub['label'], self::hint( $id, $sub ) );
						foreach ( $langs as $prefix => $l ) {
							$line[] = 'options' !== $prefix && self::one_language( $id, $sub ) ? '' : self::show( $sub, isset( $rows[ $prefix ][ $i ][ $sub['name'] ] ) ? $rows[ $prefix ][ $i ][ $sub['name'] ] : '' );
						}
						$out[] = $line;
					}
				}
				continue;
			}
			$line = array( $id, $tab, $f['label'], self::hint( $id, $f ) );
			foreach ( $langs as $prefix => $l ) {
				$line[] = 'options' !== $prefix && self::one_language( $id, $f ) ? '' : self::show( $f, self::saved_value( $id, $f, $prefix ) );
			}
			$out[] = $line;
		}
		return $out;
	}

	public static function csv() {
		$h = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $h, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Excel needs it to read Thai.
		foreach ( self::table() as $line ) {
			fputcsv( $h, array_map( array( __CLASS__, 'guard' ), array_map( 'strval', $line ) ), ',', '"', '' );
		}
		rewind( $h );
		return stream_get_contents( $h );
	}

	public static function export() {
		self::allow( 'wpphi_sheet_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="site-info-' . sanitize_file_name( sanitize_title( remove_accents( get_bloginfo( 'name' ) ) ) ) . '-' . wp_date( 'Y-m-d' ) . '.csv"' );
		echo self::csv(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Import: file → table → list of changes
	 * ------------------------------------------------------------------ */

	/** A CSV (any delimiter, UTF-8, UTF-16 or Thai Windows) or .xlsx file → lines, or an error text. */
	public static function parse( $data ) {
		if ( 0 === strpos( $data, "PK\x03\x04" ) ) {
			return self::xlsx( $data );
		}
		if ( 0 === strpos( $data, "\xFF\xFE" ) || 0 === strpos( $data, "\xFE\xFF" ) ) {
			$data = (string) mb_convert_encoding( substr( $data, 2 ), 'UTF-8', "\xFF" === $data[0] ? 'UTF-16LE' : 'UTF-16BE' );
		}
		$data = preg_replace( '/^\xEF\xBB\xBF/', '', $data );
		if ( ! preg_match( '//u', $data ) ) {
			$thai = function_exists( 'iconv' ) ? @iconv( 'CP874', 'UTF-8//IGNORE', $data ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $thai ) {
				return 'อ่านตัวอักษรในไฟล์ไม่ได้ บันทึกใหม่เป็น "CSV UTF-8" แล้วลองอีกครั้ง';
			}
			$data          = $thai;
			self::$notes[] = 'ไฟล์นี้ไม่ได้บันทึกเป็น UTF-8 หนังสือไทยและอังกฤษอ่านได้ แต่ภาษาอื่นอาจเพี้ยน ตรวจรายการด้านล่างก่อนยืนยัน หรือบันทึกใหม่เป็น "CSV UTF-8"';
		}
		$first = strtok( $data, "\r\n" );
		$sep   = ',';
		foreach ( array( ';', "\t" ) as $c ) {
			$sep = substr_count( (string) $first, $c ) > substr_count( (string) $first, $sep ) ? $c : $sep;
		}
		$h = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $h, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		rewind( $h );
		$out = array();
		while ( false !== ( $line = fgetcsv( $h, 0, $sep, '"', '' ) ) && count( $out ) < 3000 ) {
			$out[] = array_map( 'strval', $line );
		}
		return $out;
	}

	/** First sheet of an Excel file. */
	private static function xlsx( $data ) {
		if ( ! class_exists( 'ZipArchive' ) || ! function_exists( 'simplexml_load_string' ) ) {
			return 'เว็บนี้เปิดไฟล์ .xlsx ไม่ได้ บันทึกเป็น "CSV UTF-8" แล้วลองอีกครั้ง';
		}
		$tmp = wp_tempnam( 'wpphi-sheet' );
		file_put_contents( $tmp, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$zip = new ZipArchive();
		$xml = function ( $name ) use ( $zip ) {
			$st = $zip->statName( $name );
			return $st && $st['size'] < 20 * MB_IN_BYTES ? simplexml_load_string( (string) $zip->getFromName( $name ), 'SimpleXMLElement', LIBXML_NONET ) : false;
		};
		$text = function ( $node ) { // Plain or rich text.
			$t = (string) $node->t;
			foreach ( $node->r as $r ) {
				$t .= (string) $r->t;
			}
			return $t;
		};
		$out   = array();
		$sheet = true === $zip->open( $tmp ) ? $xml( 'xl/worksheets/sheet1.xml' ) : false;
		if ( $sheet ) {
			$strings = array();
			$ss      = $xml( 'xl/sharedStrings.xml' );
			if ( $ss ) {
				foreach ( $ss->si as $si ) {
					$strings[] = $text( $si );
				}
			}
			foreach ( $sheet->sheetData->row as $row ) {
				$line = array();
				foreach ( $row->c as $c ) {
					$col = 0;
					foreach ( str_split( preg_replace( '/[^A-Z]/', '', (string) $c['r'] ) ) as $ch ) {
						$col = $col * 26 + ord( $ch ) - 64;
					}
					if ( $col < 1 || $col > 100 ) {
						continue;
					}
					$type = (string) $c['t'];
					$v    = 'inlineStr' === $type ? $text( $c->is ) : (string) $c->v;
					$v    = 's' === $type && isset( $strings[ (int) $v ] ) ? $strings[ (int) $v ] : ( 'b' === $type ? ( $v ? 'Yes' : 'No' ) : $v );
					if ( '' === $type && preg_match( '/^\d(\.\d+)?E\+?(\d+)$/i', $v ) ) {
						$v = sprintf( '%.0f', (float) $v ); // Whole numbers such as phone numbers.
					}
					$line[ $col - 1 ] = $v;
				}
				$out[] = $line ? array_replace( array_fill( 0, max( array_keys( $line ) ) + 1, '' ), $line ) : array();
				if ( count( $out ) >= 3000 ) {
					break;
				}
			}
			$zip->close();
		}
		wp_delete_file( $tmp );
		return $out ? $out : 'อ่านไฟล์ Excel นี้ไม่ได้ บันทึกเป็น "CSV UTF-8" แล้วลองอีกครั้ง';
	}

	private static function cell( $line, $i ) {
		$v = isset( $line[ $i ] ) ? trim( str_replace( array( "\r\n", "\r", "\xC2\xA0" ), array( "\n", "\n", ' ' ), $line[ $i ] ) ) : '';
		return preg_replace( "/^'(?=[=+\-@\t])/", '', $v );
	}

	/** Lines of the file → list of changes: array( id, prefix, label, lang, old, new, value ), or an error text. */
	public static function changes( $lines ) {
		$langs = self::languages();
		$codes = array();
		foreach ( $langs as $prefix => $l ) {
			$codes[ strtolower( $l[0] ) ] = $prefix;
		}
		$at   = array();
		$body = array();
		foreach ( $lines as $n => $line ) {
			if ( $n < 10 && 0 === strcasecmp( 'ID', self::cell( $line, 0 ) ) ) {
				foreach ( array_keys( $line ) as $i ) {
					if ( preg_match( '/\[([A-Za-z_-]+)\]\s*$/', self::cell( $line, $i ), $m ) ) {
						$c = strtolower( $m[1] );
						if ( isset( $codes[ $c ] ) ) {
							$at[ $codes[ $c ] ] = $i;
						} else {
							self::$notes[] = sprintf( 'เว็บนี้ไม่มีภาษา [%s] ข้ามทั้งช่องนั้น', $m[1] );
						}
					}
				}
				$body = array_slice( $lines, $n + 1 );
				break;
			}
		}
		if ( ! $at ) {
			return 'ไม่พบหัวตารางของไฟล์นี้ ใช้ไฟล์ที่กด Export จากหน้านี้ และอย่าลบแถวแรกหรือช่อง ID';
		}
		$fields = self::fields();
		$cells  = array();
		foreach ( $body as $line ) {
			$key = self::cell( $line, 0 );
			if ( '' === $key ) {
				continue;
			}
			$id = preg_replace( '/\.\d+\.\w+$/', '', $key );
			if ( ! isset( $fields[ $id ] ) || ( 'repeater' === $fields[ $id ][1]['type'] ) === ( $id === $key ) ) {
				self::$notes[] = sprintf( 'ไม่รู้จัก ID "%s" ข้ามแถวนี้', wp_html_excerpt( $key, 60 ) );
				continue;
			}
			foreach ( $at as $prefix => $i ) {
				$v = self::cell( $line, $i );
				if ( '' !== $v ) {
					$cells[ $id ][ $prefix ][ $key ] = $v;
				}
			}
		}
		$out = array();
		foreach ( $cells as $id => $by ) {
			$f = $fields[ $id ][1];
			foreach ( $langs as $prefix => $l ) { // The main language first: translations compare with it.
				if ( ! isset( $by[ $prefix ] ) ) {
					continue;
				}
				$where = $f['label'] . ( count( $langs ) > 1 ? ' (' . $l[1] . ')' : '' );
				$old   = self::saved_value( $id, $f, $prefix );
				if ( 'repeater' === $f['type'] ) {
					$main = array();
					if ( 'options' !== $prefix ) {
						$main = self::saved_value( $id, $f, 'options' );
						foreach ( $out as $c ) {
							$main = $c['id'] === $id && 'options' === $c['prefix'] ? $c['value'] : $main;
						}
					}
					$new = self::repeat( $id, $f, $by[ $prefix ], $old, $main, $prefix, $where );
					if ( $new === $old ) {
						continue;
					}
					$text = function ( $rows ) {
						return implode( "\n", array_map( function ( $r ) {
							unset( $r['id'] );
							return implode( ' · ', array_filter( $r, 'strlen' ) );
						}, $rows ) );
					};
					$out[] = array( 'id' => $id, 'prefix' => $prefix, 'label' => $f['label'], 'lang' => $l[1], 'old' => $text( $old ), 'new' => $text( $new ), 'value' => $new );
					continue;
				}
				$cell = $by[ $prefix ][ $id ];
				if ( 'options' !== $prefix && self::one_language( $id, $f ) ) {
					self::$notes[] = $where . ': กรอกได้เฉพาะช่องภาษาหลัก ข้ามช่องนี้';
					continue;
				}
				if ( self::CLEAR === $cell ) {
					$new = 'gallery' === $f['type'] ? array() : '';
				} else {
					$new = self::read( $f, $cell, $where );
					if ( null === $new ) {
						continue;
					}
				}
				if ( $new === $old || self::show( $f, $new ) === self::show( $f, $old ) ) {
					continue;
				}
				$out[] = array( 'id' => $id, 'prefix' => $prefix, 'label' => $f['label'], 'lang' => $l[1], 'old' => self::show( $f, $old ), 'new' => self::show( $f, $new ), 'value' => $new );
			}
		}
		return $out;
	}

	/** Rows of a repeater after the cells of one language. */
	private static function repeat( $id, $f, $cells, $old, $main, $prefix, $where ) {
		$need = 'site_contacts' === $id ? 'value' : 'question';
		$cols = self::cols( $f );
		$rows = $old ? $old : $main;
		$subs = array();
		foreach ( $f['sub_fields'] as $sub ) {
			$subs[ $sub['name'] ] = $sub;
		}
		foreach ( $cells as $key => $v ) {
			preg_match( '/\.(\d+)\.(\w+)$/', $key, $m );
			$i = (int) $m[1] - 1;
			if ( $i < 0 || $i > 99 || ! isset( $subs[ $m[2] ] ) || 'id' === $m[2] ) {
				self::$notes[] = sprintf( 'ไม่รู้จัก ID "%s" ข้ามแถวนี้', wp_html_excerpt( $key, 60 ) );
				continue;
			}
			if ( 'options' !== $prefix && self::one_language( $id, $subs[ $m[2] ] ) ) {
				self::$notes[] = $where . ' ' . $m[1] . ': ' . $subs[ $m[2] ]['label'] . ' กรอกได้เฉพาะช่องภาษาหลัก ข้ามช่องนี้';
				continue;
			}
			$new = self::CLEAR === $v ? '' : self::read( $subs[ $m[2] ], $v, $where . ' ' . $m[1] . ' ' . $subs[ $m[2] ]['label'] );
			if ( null !== $new ) {
				$rows[ $i ]         = isset( $rows[ $i ] ) ? $rows[ $i ] : array_fill_keys( $cols, '' );
				$rows[ $i ][ $m[2] ] = $new;
			}
		}
		ksort( $rows );
		$out = array();
		foreach ( $rows as $i => $r ) {
			if ( '' === $r[ $need ] ) {
				if ( array_filter( array_diff_key( $r, array( 'type' => 1, 'id' => 1 ) ), 'strlen' ) ) {
					self::$notes[] = $where . ' ' . ( $i + 1 ) . ': ไม่มี ' . $subs[ $need ]['label'] . ' ข้ามรายการนี้';
				}
				continue;
			}
			if ( isset( $r['type'] ) && '' === $r['type'] ) {
				$r['type'] = is_email( $r['value'] ) ? 'email' : ( preg_match( '#^https?://#i', $r['value'] ) ? 'link' : 'phone' );
			}
			$out[] = $r;
		}
		return 'options' !== $prefix && $out === $main ? array() : $out;
	}

	/* ---------------------------------------------------------------------
	 * Upload → preview → save → undo
	 * ------------------------------------------------------------------ */

	private static function draft_key() {
		return 'wpphi_sheet_' . get_current_user_id();
	}

	public static function upload() {
		self::allow( 'wpphi_sheet_upload' );
		$f     = isset( $_FILES['sheet'] ) ? $_FILES['sheet'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$error = '';
		$list  = array();
		if ( empty( $f['tmp_name'] ) || ! empty( $f['error'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
			$error = 'ยังไม่ได้เลือกไฟล์ หรืออัปโหลดไม่สำเร็จ';
		} elseif ( $f['size'] > 5 * MB_IN_BYTES ) {
			$error = 'ไฟล์ใหญ่เกิน 5 MB';
		} else {
			$lines = self::parse( (string) file_get_contents( $f['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$list  = is_array( $lines ) ? self::changes( $lines ) : $lines;
			if ( ! is_array( $list ) ) {
				$error = $list;
				$list  = array();
			}
		}
		set_transient( self::draft_key(), array( 'error' => $error, 'changes' => $list, 'notes' => array_slice( array_unique( self::$notes ), 0, 100 ), 'file' => isset( $f['name'] ) ? sanitize_text_field( $f['name'] ) : '' ), HOUR_IN_SECONDS );
		self::back( array( 'preview' => 1 ) );
	}

	/** Options that hold one field under one prefix. */
	private static function options_of( $c, $f ) {
		$name = WPPHI_Site_Form::option( $c['id'] );
		$out  = array( $name );
		if ( 'repeater' === $f['type'] ) {
			$n = max( count( $c['value'] ), (int) get_option( $c['prefix'] . '_' . $name ) );
			for ( $i = 0; $i < $n; $i++ ) {
				foreach ( self::cols( $f ) as $col ) {
					$out[] = "{$name}_{$i}_{$col}";
				}
			}
		}
		$all = array();
		foreach ( $out as $n ) {
			$all[] = $c['prefix'] . '_' . $n;
			$all[] = '_' . $c['prefix'] . '_' . $n;
		}
		return $all;
	}

	/** Save a list of changes, and remember what was there. */
	public static function save( $changes ) {
		$fields = self::fields();
		$undo   = array( 'time' => time(), 'count' => count( $changes ), 'options' => array(), 'logo' => (int) get_theme_mod( 'custom_logo' ) );
		$seen   = array();
		foreach ( $changes as $c ) {
			if ( ! isset( $fields[ $c['id'] ] ) ) {
				continue;
			}
			$f = $fields[ $c['id'] ][1];
			foreach ( self::options_of( $c, $f ) as $o ) {
				$undo['options'][ $o ] = get_option( $o, null );
			}
			$seen[ $c['prefix'] ] = 1;
			$opt                  = WPPHI_Site_Form::option( $c['id'] );
			if ( 'options' !== $c['prefix'] && 'repeater' !== $f['type'] && in_array( $c['value'], array( '', get_option( 'options_' . $opt, '' ) ), true ) ) {
				delete_option( $c['prefix'] . '_' . $opt ); // Empty or the same: follow the main language.
				delete_option( '_' . $c['prefix'] . '_' . $opt );
			} elseif ( 0 === strpos( $c['id'], 'more:' ) ) {
				update_option( $c['prefix'] . '_' . $opt, $c['value'], false );
				update_option( '_' . $c['prefix'] . '_' . $opt, $f['key'], false );
			} else {
				WPPHI_Site_Info::write( $c['id'], $c['value'], $c['prefix'] );
			}
		}
		update_option( self::UNDO, $undo, false );
		foreach ( array_keys( $seen ) as $prefix ) {
			WPPHI_Site_Info::saved( $prefix );
		}
	}

	public static function apply() {
		self::allow( 'wpphi_sheet_apply' );
		$d = get_transient( self::draft_key() );
		if ( empty( $d['changes'] ) ) {
			self::back( array( 'msg' => 'expired' ) );
		}
		self::save( $d['changes'] );
		delete_transient( self::draft_key() );
		self::back( array( 'msg' => 'saved' ) );
	}

	public static function revert() {
		$u = get_option( self::UNDO );
		if ( empty( $u['options'] ) ) {
			return false;
		}
		$seen = array();
		foreach ( $u['options'] as $o => $v ) {
			if ( null === $v ) {
				delete_option( $o );
			} else {
				update_option( $o, $v, false );
			}
			if ( preg_match( '/^options_(?:(' . implode( '|', array_map( 'preg_quote', array_map( function ( $p ) {
				return substr( $p, 8 );
			}, array_diff( array_keys( self::languages() ), array( 'options' ) ) ) ) ) . ')_)?/', $o, $m ) ) {
				$seen[ ! empty( $m[1] ) ? 'options_' . $m[1] : 'options' ] = 1;
			}
		}
		if ( ! empty( $u['logo'] ) && array_key_exists( 'options_site_logo', $u['options'] ) ) {
			set_theme_mod( 'custom_logo', (int) $u['logo'] );
		}
		delete_option( self::UNDO );
		foreach ( array_keys( $seen ) as $prefix ) {
			WPPHI_Site_Info::saved( $prefix );
		}
		return true;
	}

	public static function undo() {
		self::allow( 'wpphi_sheet_undo' );
		self::back( array( 'msg' => self::revert() ? 'undone' : 'expired' ) );
	}

	/* ---------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	private static function form( $do, $button, $class = 'button', $inside = '' ) {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wpphi_sheet_' . esc_attr( $do ) . '">';
		wp_nonce_field( 'wpphi_sheet_' . $do );
		echo $inside . '<p><button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $button ) . '</button></p></form>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup.
	}

	public static function page() {
		$msgs = array(
			'saved'   => array( 'success', 'บันทึกข้อมูลจากไฟล์แล้ว' ),
			'undone'  => array( 'success', 'ย้อนกลับเป็นข้อมูลก่อน Import แล้ว' ),
			'expired' => array( 'error', 'ไม่มีรายการให้ทำต่อ เลือกไฟล์ใหม่อีกครั้ง' ),
		);
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$d    = isset( $_GET['preview'] ) ? get_transient( self::draft_key() ) : false; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<style>.wpphi-sheet .card{max-width:1100px;padding:4px 20px 12px}.wpphi-sheet td{white-space:pre-wrap;overflow-wrap:anywhere}.wpphi-sheet .old{color:#646970}.wpphi-sheet .new{font-weight:600}.wpphi-sheet__go{display:flex;gap:12px;align-items:center}</style>';
		echo '<div class="wrap wpphi-sheet"><h1>Site Info: Import / Export</h1><p>ส่งไฟล์ให้ทีมกรอกใน Excel หรือ Google Sheets แล้วนำกลับเข้าเว็บ</p>';
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $msgs[ $msg ][0] ) . '"><p>' . esc_html( $msgs[ $msg ][1] ) . '</p></div>';
		}
		if ( $d ) {
			self::preview( $d );
		}
		echo '<div class="card"><h2>1. Export</h2><p>ได้ไฟล์ CSV ที่มีทุกช่องของ Site Info พร้อมข้อมูลปัจจุบัน' . ( count( self::languages() ) > 1 ? ' แยกช่องตามภาษา' : '' ) . '</p>';
		self::form( 'export', 'Download CSV', 'button button-primary' );
		echo '</div><div class="card"><h2>2. ให้ทีมกรอก</h2><ul class="ul-disc"><li>Google Sheets: File &gt; Import &gt; Upload แล้วเอาเครื่องหมายหน้า "Convert text to numbers, dates, and formulas" ออก</li><li>ช่องว่าง = ไม่เปลี่ยนข้อมูลเดิม ใส่ <code>-</code> ถ้าต้องการลบข้อมูล</li><li>ห้ามแก้ช่อง ID และหัวตาราง</li></ul></div>';
		echo '<div class="card"><h2>3. Import</h2><p>ใช้ไฟล์ CSV หรือ Excel (.xlsx) ก็ได้ ถ้าทำใน Google Sheets ให้เลือก File &gt; Download ระบบจะแสดงรายการที่เปลี่ยนให้ตรวจก่อนบันทึก</p>';
		self::form( 'upload', 'ตรวจไฟล์', 'button button-primary', '<input type="file" name="sheet" accept=".csv,.xlsx,.txt,.tsv" required aria-label="ไฟล์ CSV หรือ Excel">' );
		echo '</div>';
		$u = get_option( self::UNDO );
		if ( ! empty( $u['options'] ) ) {
			echo '<div class="card"><h2>ย้อนกลับ</h2><p>' . esc_html( sprintf( 'Import ล่าสุด %s เปลี่ยน %d ช่อง ถ้าย้อนกลับ ช่องเหล่านี้จะกลับเป็นข้อมูลก่อน Import', wp_date( 'j M Y H:i', $u['time'] ), $u['count'] ) ) . '</p>';
			self::form( 'undo', 'ย้อนกลับ' );
			echo '</div>';
		}
		echo '</div>';
	}

	private static function preview( $d ) {
		if ( '' !== $d['error'] ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $d['error'] ) . '</p></div>';
			return;
		}
		$n = count( $d['changes'] );
		echo '<div class="card"><h2>' . esc_html( $n ? sprintf( 'ตรวจก่อนบันทึก: เปลี่ยน %d ช่อง', $n ) : 'ไม่มีข้อมูลที่เปลี่ยน' ) . '</h2><p>' . esc_html( $d['file'] ) . '</p>';
		if ( $d['notes'] ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html( sprintf( 'ข้ามหรือควรตรวจ %d รายการ', count( $d['notes'] ) ) ) . '</strong></p><ul class="ul-disc">';
			foreach ( $d['notes'] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ul></div>';
		}
		if ( $n ) {
			echo '<table class="widefat striped"><thead><tr><th style="width:20%">Field</th><th style="width:12%">ภาษา</th><th>เดิม</th><th>ใหม่</th></tr></thead><tbody>';
			foreach ( $d['changes'] as $c ) {
				echo '<tr><td>' . esc_html( $c['label'] ) . '</td><td>' . esc_html( $c['lang'] ) . '</td><td class="old">' . esc_html( '' !== $c['old'] ? $c['old'] : '(ว่าง)' ) . '</td><td class="new">' . esc_html( '' !== $c['new'] ? $c['new'] : '(ลบ)' ) . '</td></tr>';
			}
			echo '</tbody></table><div class="wpphi-sheet__go">';
			self::form( 'apply', 'ยืนยันและบันทึก', 'button button-primary' );
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">ยกเลิก</a></div>';
		}
		echo '</div>';
	}
}
