<?php
/**
 * Site Info: the page where the hotel types its facts once (contact, address, stay facts, policies).
 *
 * Values are saved under the option names sites already use (options_site_phone_number …), the way ACF
 * saves an options page. With ACF Pro the form is an ACF options page; without it the plugin shows its own
 * form (class-wpphi-site-form.php) on the same values, so ACF can be added or removed later. Importing an existing Site Info changes nothing in the
 * database: the plugin takes over the form, keeps every old field with its own key, and the old field
 * groups come back when the import is undone or the plugin is switched off.
 *
 * State (option wp_pro_site_info):
 *   on      1 once the plugin's Site Info is in use
 *   slug    options page the form is shown on
 *   groups  keys of the field groups it replaces
 *   fields  standard field => array( name, def ) for fields that existed before
 *   links   old "… URL" fields now built from the number or address next to them: name => array( kind, source )
 *   more    old fields the plugin has no field for: list of array( tab, fields )
 *   same_as old fields that hold social and review profiles
 *   native  1 when it was set up without ACF Pro: old ACF groups are looked for once ACF Pro appears
 *   filled  options written by the import, for undo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPPHI_Site_Info {

	const OPTION = 'wp_pro_site_info';
	const GROUP  = 'group_wpphi_site_info';

	/** @var array|null */
	private static $state = null;

	/** @var array policies as saved in the Hotel Schema settings, before any other filter */
	private static $saved_policies = array();

	public static function init() {
		add_action( 'acf/init', array( __CLASS__, 'register' ), 20 );
		add_filter( 'acf/load_field_groups', array( __CLASS__, 'replace_groups' ), 30 );
		add_filter( 'option_' . WPPHI_OPTION, array( __CLASS__, 'remember' ), 1 );
		add_filter( 'option_' . WPPHI_OPTION, array( __CLASS__, 'feed' ), 20 );
		add_filter( 'default_option_' . WPPHI_OPTION, array( __CLASS__, 'feed' ), 20 );
		add_filter( 'wpphi_hotel_schema', array( __CLASS__, 'hotel_schema' ), 20 );
		add_filter( 'acf/load_value/name=site_logo', array( __CLASS__, 'load_logo' ), 10, 2 );
		add_filter( 'acf/load_value', array( __CLASS__, 'load_translation' ), 20, 3 );
		add_action( 'acf/save_post', array( __CLASS__, 'saved' ), 20 );
		add_action( 'acf/input/admin_head', array( __CLASS__, 'form_css' ) );
		foreach ( array( 'the_content', 'elementor/frontend/the_content', 'wp_nav_menu', 'render_block' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'fill_links' ), 99 );
		}
		$s = self::state();
		foreach ( $s['on'] ? $s['links'] : array() as $name => $l ) {
			$f = function ( $saved ) use ( $l ) {
				if ( doing_action( 'admin_post_wppst_setup' ) ) { // WP Pro Site Template looks for the old link to replace it in the pages.
					return $saved;
				}
				return self::link( $l[0], self::raw( $l[1] ) );
			};
			add_filter( 'option_options_' . $name, $f );
			add_filter( 'default_option_options_' . $name, $f );
		}
	}

	public static function state() {
		if ( null === self::$state ) {
			$s           = get_option( self::OPTION, array() );
			self::$state = array_merge(
				array( 'on' => 0, 'slug' => 'site-info', 'groups' => array(), 'fields' => array(), 'links' => array(), 'more' => array(), 'same_as' => array(), 'native' => 0, 'filled' => array() ),
				is_array( $s ) ? $s : array()
			);
		}
		return self::$state;
	}

	private static function set_state( $s ) {
		update_option( self::OPTION, $s, true );
		self::$state = null;
	}

	/** ACF Pro is there to show the form. */
	public static function acf() {
		return function_exists( 'acf_add_options_page' ) && function_exists( 'acf_add_local_field_group' );
	}

	/** In use: imported or started. */
	public static function on() {
		$s = self::state();
		return (bool) $s['on'];
	}

	public static function url() {
		$s = self::state();
		return admin_url( 'admin.php?page=' . $s['slug'] );
	}

	/* ---------------------------------------------------------------------
	 * Fields
	 * ------------------------------------------------------------------ */

	/** Hotel fact => Site Info field. */
	public static function hotel_map() {
		return array(
			'name'          => 'site_name',
			'description'   => 'stay_description',
			'address_full'  => 'site_address',
			'street'        => 'stay_street',
			'locality'      => 'stay_city',
			'region'        => 'stay_province',
			'postal'        => 'stay_postal',
			'phone'         => 'site_phone_number',
			'email'         => 'site_email_1',
			'line_id'       => 'site_line_chat_url',
			'booking_url'   => 'default_booking_url',
			'map_url'       => 'stay_map_url',
			'lat'           => 'stay_latitude',
			'lng'           => 'stay_longitude',
			'image'         => 'site_default_image',
			'logo'          => 'site_logo',
			'checkin_time'  => 'stay_checkin_time',
			'checkout_time' => 'stay_checkout_time',
			'star_rating'   => 'stay_star_rating',
			'rooms'         => 'stay_number_of_rooms',
			'price_range'   => 'stay_price_range',
		);
	}

	/** Social and review profiles: field => label. */
	public static function profiles() {
		return array(
			'site_facebook_url'    => 'Facebook',
			'site_instagram_url'   => 'Instagram',
			'site_tiktok_url'      => 'TikTok',
			'site_youtube_url'     => 'YouTube',
			'site_tripadvisor_url' => 'TripAdvisor',
			'site_weibo_url'       => 'Weibo',
		);
	}

	/** Policies: field => id, label, question, icon, help. */
	public static function policies() {
		return array(
			'policy_checkin'      => array( 'checkin', 'Check-in', 'What time is check-in?', 'checkin', 'เช็คอิน ใส่ {checkin_time} แล้วเวลาจะขึ้นเอง' ),
			'policy_checkout'     => array( 'checkout', 'Check-out', 'What time is check-out?', 'checkout', 'เช็คเอาต์ ใส่ {checkout_time} แล้วเวลาจะขึ้นเอง' ),
			'policy_documents'    => array( 'documents', 'ID & minimum age', 'What do I need to check in?', 'id', 'เอกสารและอายุขั้นต่ำ' ),
			'policy_children'     => array( 'children', 'Children', 'Are children welcome?', 'child', 'เด็กพักได้ไหม อายุเท่าไรพักฟรี' ),
			'policy_extra_bed'    => array( 'extra-bed', 'Extra bed & baby cot', 'Can I request an extra bed or a baby cot?', 'bed', 'เตียงเสริม เปลเด็ก ราคา' ),
			'policy_breakfast'    => array( 'breakfast', 'Breakfast', 'Is breakfast included?', 'breakfast', 'อาหารเช้า รวมในราคาไหม เวลา ราคา' ),
			'policy_pets'         => array( 'pets', 'Pets', 'Are pets allowed?', 'paw', 'สัตว์เลี้ยง' ),
			'policy_smoking'      => array( 'smoking', 'Smoking', 'Is smoking allowed?', 'nosmoking', 'การสูบบุหรี่' ),
			'policy_fees'         => array( 'fees', 'Taxes & fees', 'Are there any extra fees or taxes?', 'coins', 'ภาษี ค่าบริการ ค่าใช้จ่ายอื่น' ),
			'policy_payment'      => array( 'payment', 'Deposit & payment', 'How do I pay, and is a deposit required?', 'card', 'มัดจำและวิธีจ่าย' ),
			'policy_cancellation' => array( 'cancellation', 'Cancellation', 'What is the cancellation policy?', 'calendar', 'เงื่อนไขการยกเลิก' ),
			'policy_parking'      => array( 'parking', 'Parking', 'Is parking available?', 'car', 'ที่จอดรถ' ),
			'policy_wifi'         => array( 'wifi', 'Wi-Fi', 'Is Wi-Fi free?', 'wifi', 'ไวไฟ / อินเทอร์เน็ต' ),
			'policy_transfer'     => array( 'transfer', 'Airport transfer', 'Does the hotel offer airport transfers?', 'shuttle', 'รถรับส่งสนามบิน' ),
		);
	}

	/** Kinds of extra contact. */
	public static function contact_types() {
		return array(
			'phone'    => 'Phone',
			'whatsapp' => 'WhatsApp',
			'email'    => 'Email',
			'fax'      => 'Fax',
			'line'     => 'LINE',
			'social'   => 'Social profile',
			'link'     => 'Link',
			'text'     => 'Text',
		);
	}

	/** The form, tab by tab: tab => list of array( type, name, label, width, help, more settings ). */
	public static function form() {
		$yn    = array( 'choices' => array( 'yes' => 'Yes', 'no' => 'No' ), 'allow_null' => 1 );
		$image = array( 'return_format' => 'url', 'preview_size' => 'medium' );
		$time  = array( 'display_format' => 'g:i a', 'return_format' => 'H:i' );
		$form  = array(
			'General'      => array(
				array( 'message', '', 'Hotel', 100, '' ),
				array( 'text', 'site_name', 'Hotel name', 50, 'ชื่อโรงแรม เว้นว่าง = ใช้ชื่อเว็บ', array( 'placeholder' => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ) ) ),
				array( 'select', 'stay_hotel_type', 'Hotel type', 50, 'ประเภทโรงแรม', array( 'choices' => WPPHI_Settings::hotel_types(), 'default_value' => 'Hotel' ) ),
				array( 'image', 'site_logo', 'Site Logo', 50, 'โลโก้ ใช้ทั้งเว็บและใน schema', $image ),
				array( 'image', 'site_default_image', 'Cover Image', 50, 'รูปหลักของโรงแรม', $image ),
				array( 'textarea', 'stay_description', 'Short description', 100, 'โรงแรมคืออะไร อยู่ที่ไหน เด่นเรื่องอะไร 1 ถึง 2 ประโยค', array( 'rows' => 3 ) ),
				array( 'message', '', 'Booking', 100, '' ),
				array( 'text', 'property_id', 'Property ID', 30, 'เลขโรงแรมใน Travelanium' ),
				array( 'url', 'default_booking_url', 'Default Booking URL', 70, 'ลิงก์จองห้อง เว้นว่าง = สร้างจาก Property ID ให้เอง' ),
				array( 'message', '', 'Contact', 100, 'ใส่แค่เบอร์และอีเมล ลิงก์กดโทรและส่งอีเมลสร้างให้เอง' ),
				array( 'text', 'site_phone_number', 'Phone', 33, 'เบอร์โทรศัพท์', array( 'placeholder' => '+66 76 000 000' ) ),
				array( 'text', 'site_fax', 'Fax', 33, 'เบอร์แฟกซ์', array( 'placeholder' => '+66 76 000 001' ) ),
				array( 'email', 'site_email_1', 'Email', 34, 'อีเมล' ),
				array(
					'repeater', 'site_contacts', 'More contacts', 100, 'เพิ่มเบอร์ อีเมล WhatsApp หรือลิงก์อื่นได้ไม่จำกัด ทุกแถวขึ้นให้เลือกใน Elementor (Dynamic Tags > Site Info)',
					array(
						'layout'       => 'block',
						'button_label' => 'Add contact',
						'sub_fields'   => array(
							array( 'select', 'type', 'Type', 25, 'ประเภท', array( 'choices' => self::contact_types(), 'default_value' => 'phone' ) ),
							array( 'text', 'label', 'Name', 35, 'ชื่อที่ใช้เรียก', array( 'placeholder' => 'Reservations' ) ),
							array( 'text', 'value', 'Number, email or link', 40, 'เบอร์ อีเมล หรือลิงก์' ),
							array( 'text', 'id', 'ID', 100, '', array( 'wrapper' => array( 'width' => '', 'class' => 'acf-hidden', 'id' => '' ) ) ),
						),
					),
				),
				array( 'message', '', 'Location', 100, '' ),
				array( 'textarea', 'site_address', 'Address', 100, 'ที่อยู่แบบที่แสดงบนเว็บ', array( 'rows' => 2 ) ),
				array( 'text', 'stay_street', 'Street address', 50, 'บ้านเลขที่และถนน (ใช้ใน schema)' ),
				array( 'text', 'stay_city', 'City / district', 50, 'เมือง / อำเภอ (ใช้ใน schema)' ),
				array( 'text', 'stay_province', 'Province', 33, 'จังหวัด' ),
				array( 'text', 'stay_postal', 'Postal code', 33, 'รหัสไปรษณีย์' ),
				array( 'text', 'stay_country', 'Country code', 34, 'รหัสประเทศ 2 ตัว เช่น TH', array( 'placeholder' => 'TH', 'maxlength' => 2 ) ),
				array( 'text', 'stay_latitude', 'Latitude', 33, 'ละติจูด เลขแรกใน Google Maps', array( 'placeholder' => '7.8804' ) ),
				array( 'text', 'stay_longitude', 'Longitude', 33, 'ลองจิจูด เลขที่สอง', array( 'placeholder' => '98.3923' ) ),
				array( 'url', 'stay_map_url', 'Google Maps link', 34, 'ลิงก์แผนที่ เว้นว่าง = สร้างให้เอง' ),
				array( 'message', '', 'Social & review profiles', 100, '' ),
			),
			'Stay facts'   => array(
				array( 'message', '', '', 100, 'ข้อมูลจริงของโรงแรม กรอกที่นี่ที่เดียว แล้วขึ้นใน Hotel schema (ข้อมูลที่ Google และ AI อ่าน) ให้เอง ช่องที่ว่างจะไม่ถูกส่งออก' ),
				array( 'time_picker', 'stay_checkin_time', 'Check-in time', 25, 'เวลาเช็คอิน', $time ),
				array( 'time_picker', 'stay_checkout_time', 'Check-out time', 25, 'เวลาเช็คเอาต์', $time ),
				array( 'number', 'stay_star_rating', 'Star rating', 25, 'จำนวนดาวที่รับรอง', array( 'min' => 1, 'max' => 5, 'step' => 0.5 ) ),
				array( 'number', 'stay_number_of_rooms', 'Number of rooms', 25, 'จำนวนห้องพัก', array( 'min' => 1 ) ),
				array( 'text', 'stay_price_range', 'Price range', 50, 'ช่วงราคาต่อคืน', array( 'placeholder' => 'THB 3,500 – 45,000' ) ),
				array( 'text', 'stay_opened_year', 'Year opened', 25, 'ปีที่เปิด (ค.ศ.)', array( 'placeholder' => '2015', 'maxlength' => 4 ) ),
				array( 'true_false', 'stay_reception_24h', '24-hour reception', 25, 'ต้อนรับ 24 ชั่วโมง', array( 'ui' => 1 ) ),
				array( 'text', 'stay_airport', 'Distance from the airport', 100, 'ระยะทางจากสนามบิน', array( 'placeholder' => '45 km from Phuket International Airport, about 1 hour by car' ) ),
				array( 'textarea', 'stay_amenities', 'Hotel facilities', 50, 'สิ่งอำนวยความสะดวก บรรทัดละ 1 อย่าง', array( 'rows' => 8, 'placeholder' => "Outdoor pool\nFree Wi-Fi\nFitness centre" ) ),
				array( 'gallery', 'stay_photos', 'Hotel photos', 50, 'รูปโรงแรม 3 ถึง 8 รูป สำหรับ schema', array( 'return_format' => 'array', 'preview_size' => 'medium' ) ),
				array( 'text', 'stay_languages', 'Languages spoken', 33, 'ภาษาที่พนักงานพูดได้', array( 'placeholder' => 'English, Thai' ) ),
				array( 'text', 'stay_payment', 'Payment accepted', 33, 'วิธีชำระเงินที่รับ', array( 'placeholder' => 'Cash, Visa, Mastercard' ) ),
				array( 'text', 'stay_currencies', 'Currency', 34, 'สกุลเงิน ตัวแรกใช้ทุกหน้า', array( 'placeholder' => 'THB' ) ),
			),
			'Policy facts' => array(
				array( 'message', '', '', 100, 'เขียนเป็นประโยคตอบแขก ใช้ทั้งบนหน้าเว็บและใน FAQ schema ข้อที่ไม่ใช้ปล่อยว่างได้' ),
				array( 'select', 'policy_pets_allowed', 'Pets allowed', 50, 'พาสัตว์เลี้ยงเข้าพักได้ไหม', $yn ),
				array( 'select', 'policy_smoking_allowed', 'Smoking allowed', 50, 'สูบบุหรี่ได้ไหม', $yn ),
			),
		);
		$thai = array(
			'site_facebook_url'    => 'ลิงก์เฟซบุ๊ก',
			'site_instagram_url'   => 'ลิงก์อินสตาแกรม',
			'site_tiktok_url'      => 'ลิงก์ติ๊กต็อก',
			'site_youtube_url'     => 'ลิงก์ยูทูบ',
			'site_tripadvisor_url' => 'ลิงก์ทริปแอดไวเซอร์',
			'site_weibo_url'       => 'ลิงก์เวยปั๋ว',
		);
		foreach ( self::profiles() as $name => $label ) {
			$form['General'][] = array( 'url', $name, $label, 50, $thai[ $name ] );
		}
		$form['General'][] = array( 'text', 'site_line_chat_url', 'LINE', 100, 'LINE ID เช่น @hotelname หรือลิงก์เต็ม' );
		foreach ( self::policies() as $name => $p ) {
			$form['Policy facts'][] = array( 'textarea', $name, $p[1], 50, $p[4], array( 'rows' => 2 ) );
		}
		$form['Policy facts'][] = array(
			'repeater', 'policy_more', 'More policies', 100, 'นโยบายข้ออื่นของโรงแรม เขียนเป็นคำถามกับคำตอบ',
			array(
				'layout'       => 'block',
				'button_label' => 'Add policy',
				'sub_fields'   => array(
					array( 'text', 'question', 'Question', 100, 'คำถาม' ),
					array( 'textarea', 'answer', 'Answer', 100, 'คำตอบ', array( 'rows' => 2 ) ),
				),
			),
		);
		return $form;
	}

	/** Names of the standard fields => type. */
	public static function names() {
		$out = array();
		foreach ( self::form() as $rows ) {
			foreach ( $rows as $r ) {
				if ( '' !== $r[1] ) {
					$out[ $r[1] ] = $r[0];
				}
			}
		}
		return $out;
	}

	/** One row of form() → an ACF field. A field the site already had keeps its key, name and type. */
	public static function field_def( $r, $key ) {
		$f = array(
			'key'          => $key,
			'type'         => $r[0],
			'name'         => $r[1],
			'label'        => $r[2],
			'instructions' => $r[4],
			'wrapper'      => array( 'width' => 100 === $r[3] ? '' : (string) $r[3], 'class' => '', 'id' => '' ),
		);
		if ( 'message' === $r[0] ) {
			$f['wrapper']['class'] = '' !== $r[2] ? 'wpphi-si-head' : 'wpphi-si-note';
			$f['message']      = $r[4];
			$f['instructions'] = '';
			$f['new_lines']    = 'wpautop';
		}
		if ( 'textarea' === $r[0] ) {
			$f['new_lines'] = '';
		}
		$f = array_merge( $f, isset( $r[5] ) ? $r[5] : array() );
		if ( isset( $f['sub_fields'] ) ) {
			foreach ( $f['sub_fields'] as $i => $sub ) {
				$f['sub_fields'][ $i ] = self::field_def( $sub, $key . '_' . $sub[1] );
			}
		}
		$s = self::state();
		if ( '' !== $r[1] && isset( $s['fields'][ $r[1] ]['def'] ) && 'field_wpphi_' . $r[1] === $key ) {
			$f = array_merge( $f, $s['fields'][ $r[1] ]['def'], array( 'label' => $f['label'], 'instructions' => $f['instructions'], 'wrapper' => $f['wrapper'] ), isset( $f['rows'] ) ? array( 'rows' => $f['rows'] ) : array() );
			if ( 'site_line_chat_url' === $r[1] ) {
				$f['type'] = 'text'; // A LINE ID is not a web address.
			}
		}
		return $f;
	}

	/** The options page and its fields. */
	public static function register() {
		if ( ! self::on() || ! self::acf() ) {
			return;
		}
		$s = self::state();
		if ( $s['native'] ) { // ACF Pro was added after the set-up: an old Site Info of the site steps aside now.
			$s['native'] = 0;
			$s           = self::take_over( $s, $s['slug'], array() );
			self::set_state( $s );
			$s = self::state();
		}
		if ( ! acf_get_options_page( $s['slug'] ) ) {
			acf_add_options_page(
				array(
					'page_title' => 'Site Info.',
					'menu_title' => 'Site Info.',
					'menu_slug'  => $s['slug'],
					'capability' => 'edit_posts',
					'icon_url'   => 'dashicons-admin-generic',
					'position'   => '58.5',
					'redirect'   => false,
				)
			);
		}
		$more = array();
		foreach ( $s['more'] as $m ) {
			$more[ $m['tab'] ] = $m['fields'];
		}
		$fields = array();
		$n      = 0;
		foreach ( self::form() as $tab => $rows ) {
			$fields[] = array( 'key' => 'field_wpphi_tab_' . sanitize_key( $tab ), 'type' => 'tab', 'name' => '', 'label' => $tab, 'placement' => 'top' );
			foreach ( $rows as $r ) {
				$fields[] = self::field_def( $r, 'field_wpphi_' . ( '' !== $r[1] ? $r[1] : 'note_' . ( ++$n ) ) );
			}
			if ( isset( $more[ $tab ] ) ) {
				$fields = array_merge( $fields, $more[ $tab ] );
				unset( $more[ $tab ] );
			}
		}
		foreach ( $more as $tab => $list ) {
			$fields[] = array( 'key' => 'field_wpphi_tab_' . substr( md5( $tab ), 0, 8 ), 'type' => 'tab', 'name' => '', 'label' => $tab, 'placement' => 'top' );
			$fields   = array_merge( $fields, $list );
		}
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Website Information',
				'fields'   => $fields,
				'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => $s['slug'] ) ) ),
				'active'   => true,
			)
		);
		// Elementor designs may still ask for the old link fields: they stay known, but are not on the form.
		$hidden = array();
		foreach ( $s['links'] as $l ) {
			if ( ! empty( $l[2] ) ) {
				$hidden[] = $l[2];
			}
		}
		if ( $hidden ) {
			acf_add_local_field_group( array( 'key' => self::GROUP . '_links', 'title' => 'Site Info links', 'fields' => $hidden, 'location' => array(), 'active' => false ) );
		}
	}

	/** Headings between the parts of a long tab. */
	public static function form_css() {
		echo '<style>.acf-fields>.acf-field.wpphi-si-head{background:#f6f7f7;padding-top:14px;padding-bottom:12px}.wpphi-si-head .acf-label{margin:0}.wpphi-si-head .acf-label label{font-size:14px;font-weight:600;margin:0}.wpphi-si-head .acf-input p,.wpphi-si-note .acf-input p{margin:2px 0 0;color:#50575e}</style>';
	}

	/** The groups this form replaces step aside while it is in use. */
	public static function replace_groups( $groups ) {
		$s = self::state();
		if ( $s['on'] && $s['groups'] ) {
			foreach ( $groups as $i => $g ) {
				if ( in_array( $g['key'], $s['groups'], true ) ) {
					$groups[ $i ]['active'] = false;
				}
			}
		}
		return $groups;
	}

	/* ---------------------------------------------------------------------
	 * Values
	 * ------------------------------------------------------------------ */

	/** Prefix of the saved values: "options", or "options_th" in another language (WPML, Polylang), as ACF does it. */
	public static function prefix() {
		if ( did_action( 'acf/init' ) && function_exists( 'acf_get_valid_post_id' ) ) {
			return (string) acf_get_valid_post_id( 'options' );
		}
		$lang = (string) apply_filters( 'wpml_current_language', '' );
		$main = (string) apply_filters( 'wpml_default_language', '' );
		return preg_match( '/^[A-Za-z_-]{2,10}$/', $lang ) && 'all' !== $lang && $lang !== $main ? 'options_' . $lang : 'options';
	}

	/** Option name of a standard field, without the prefix. */
	public static function name( $field ) {
		$s = self::state();
		return isset( $s['fields'][ $field ]['name'] ) ? $s['fields'][ $field ]['name'] : $field;
	}

	/** Save a value the way ACF would, so either form can read it. Repeaters take a list of rows. */
	public static function write( $field, $v, $prefix = 'options' ) {
		$s    = self::state();
		$name = self::name( $field );
		$key  = isset( $s['fields'][ $field ]['def']['key'] ) ? $s['fields'][ $field ]['def']['key'] : 'field_wpphi_' . $field;
		$subs = isset( $s['fields'][ $field ]['def']['sub_fields'] ) ? wp_list_pluck( $s['fields'][ $field ]['def']['sub_fields'], 'key', 'name' ) : array();
		$put  = function ( $n, $value, $ref ) use ( $prefix ) {
			update_option( "{$prefix}_{$n}", $value, false );
			update_option( "_{$prefix}_{$n}", $ref, false );
		};
		if ( ! in_array( $field, array( 'site_contacts', 'policy_more' ), true ) ) {
			$put( $name, $v, $key );
			return;
		}
		$cols = 'site_contacts' === $field ? array( 'type', 'label', 'value', 'id' ) : array( 'question', 'answer' );
		$old  = (int) get_option( "{$prefix}_{$name}" );
		$v    = array_values( (array) $v );
		foreach ( $v as $i => $row ) {
			foreach ( $cols as $c ) {
				$put( "{$name}_{$i}_{$c}", isset( $row[ $c ] ) ? $row[ $c ] : '', isset( $subs[ $c ] ) ? $subs[ $c ] : $key . '_' . $c );
			}
		}
		for ( $i = count( $v ); $i < $old; $i++ ) {
			foreach ( $cols as $c ) {
				delete_option( "{$prefix}_{$name}_{$i}_{$c}" );
				delete_option( "_{$prefix}_{$name}_{$i}_{$c}" );
			}
		}
		if ( ! $v && 'options' !== $prefix ) { // A translation without rows of its own shows the main language's.
			delete_option( "{$prefix}_{$name}" );
			return;
		}
		$put( $name, count( $v ), $key );
	}

	/** Facts that are the same in every language: always read from the main language. */
	const SAME = array( 'stay_hotel_type', 'stay_country', 'stay_reception_24h', 'policy_pets_allowed', 'policy_smoking_allowed' );

	/**
	 * A text field that a translation has not filled in yet shows its default text ("- Hotel phone no. -") in ACF.
	 * The form shows it empty instead, so saving a translation can't store that text; pages show the main language's value.
	 */
	public static function load_translation( $value, $post_id, $field ) {
		if ( ! self::on() || ! is_string( $value ) || '' === $value || ! isset( $field['default_value'], $field['name'] ) || $value !== $field['default_value'] || ! in_array( $field['type'], array( 'text', 'textarea', 'email', 'url' ), true ) || ! preg_match( '/^options_[A-Za-z_-]{2,10}$/', (string) $post_id ) || null !== get_option( $post_id . '_' . $field['name'], null ) ) {
			return $value;
		}
		return is_admin() && ! wp_doing_ajax() ? '' : get_option( 'options_' . $field['name'], '' );
	}

	/** A saved value by its option name, in the current language when there is one. */
	public static function raw( $name ) {
		$pid = in_array( $name, self::SAME, true ) ? 'options' : self::prefix();
		$v   = get_option( $pid . '_' . $name, '' );
		if ( 'options' !== $pid && ( '' === $v || null === $v || false === $v ) ) {
			$v = get_option( 'options_' . $name, '' );
		}
		return is_string( $v ) ? trim( $v ) : $v;
	}

	/** Value of a standard field, as saved. */
	public static function get( $name ) {
		$s = self::state();
		if ( 'site_logo' === $name && ! isset( $s['fields']['site_logo'] ) && get_theme_mod( 'custom_logo' ) ) {
			return (string) get_theme_mod( 'custom_logo' );
		}
		$v = self::raw( self::name( $name ) );
		if ( 'default_booking_url' === $name && '' === (string) $v && preg_match( '/^[1-9]\d*$/', (string) self::get( 'property_id' ) ) ) {
			$v = 'https://reservation.travelanium.net/propertyibe2/?propertyId=' . self::get( 'property_id' ) . '&onlineId=4';
		}
		return $v;
	}

	/** Image field → URL. */
	public static function image_url( $v ) {
		return is_numeric( $v ) ? (string) wp_get_attachment_url( (int) $v ) : (string) $v;
	}

	/** A hotel fact for WPPHI_Source, or null when Site Info has no field for it. */
	public static function hotel( $key ) {
		if ( 'same_as' === $key ) {
			$s    = self::state();
			$list = array_map( array( __CLASS__, 'get' ), array_keys( self::profiles() ) );
			foreach ( $s['same_as'] as $name ) {
				$list[] = self::raw( $name );
			}
			foreach ( self::contacts() as $c ) {
				if ( 'social' === $c['type'] ) {
					$list[] = $c['value'];
				}
			}
			return array_values( array_unique( array_filter( $list, function ( $u ) {
				return is_string( $u ) && preg_match( '#^https?://[^/]+/[^/\s]#i', $u ); // "https://www.facebook.com/" is nobody's profile.
			} ) ) );
		}
		$map = self::hotel_map();
		if ( ! isset( $map[ $key ] ) ) {
			return null;
		}
		$v = self::get( $map[ $key ] );
		return in_array( $key, array( 'image', 'logo' ), true ) ? self::image_url( $v ) : $v;
	}

	/** Rows of a repeater. */
	public static function rows( $name, $cols ) {
		$name = self::name( $name );
		$out  = array();
		for ( $i = 0, $n = (int) self::raw( $name ); $i < $n; $i++ ) {
			$row = array();
			foreach ( $cols as $c ) {
				$row[ $c ] = (string) self::raw( "{$name}_{$i}_{$c}" );
			}
			$out[] = $row;
		}
		return $out;
	}

	/** Rows of a repeater as saved under one prefix. */
	public static function rows_of( $prefix, $field, $cols ) {
		$name = self::name( $field );
		$out  = array();
		for ( $i = 0, $n = (int) get_option( "{$prefix}_{$name}" ); $i < $n; $i++ ) {
			$row = array();
			foreach ( $cols as $c ) {
				$row[ $c ] = (string) get_option( "{$prefix}_{$name}_{$i}_{$c}", '' );
			}
			$out[] = $row;
		}
		return $out;
	}

	/** Extra contacts: id => array( type, label, value ). */
	public static function contacts() {
		$out = array();
		foreach ( self::on() ? self::rows( 'site_contacts', array( 'type', 'label', 'value', 'id' ) ) : array() as $r ) {
			if ( '' !== $r['value'] && '' !== $r['id'] ) {
				$types         = self::contact_types();
				$r['label']    = '' !== $r['label'] ? $r['label'] : ( isset( $types[ $r['type'] ] ) ? $types[ $r['type'] ] : 'Contact' );
				$out[ $r['id'] ] = $r;
			}
		}
		return $out;
	}

	/** The link behind a number, address or profile: nobody types tel: or mailto:. */
	public static function link( $kind, $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		// "+66 (0)76 391 123" → +6676391123, and only the first number of "076 111 222, 076 111 333".
		$first = preg_split( '/[,;\/]|\s(?:ext|to)\b/i', $value );
		$num   = preg_replace( '/[^0-9+]/', '', str_replace( '(0)', '', $first[0] ) );
		switch ( $kind ) {
			case 'phone':
				return '' !== $num ? 'tel:' . $num : '';
			case 'fax':
				return '' !== $num ? 'fax:' . $num : '';
			case 'whatsapp':
				return preg_match( '#^https?://#i', $value ) ? $value : ( '' !== $num ? 'https://wa.me/' . ltrim( $num, '+0' ) : '' );
			case 'email':
				return is_email( $value ) ? 'mailto:' . $value : '';
			case 'line':
				return preg_match( '#^https?://#i', $value ) ? $value : 'https://line.me/R/ti/p/@' . rawurlencode( ltrim( $value, '@' ) );
			case 'link':
			case 'social':
				return preg_match( '#^(https?://|/|\#|mailto:|tel:)#i', $value ) ? $value : 'https://' . $value;
		}
		return '';
	}

	/** Extra facts for pickers and [wpp_hotel]: fax, profiles and "contact:{id}" / "contact_link:{id}". */
	public static function field( $field ) {
		if ( preg_match( '/^(contact|contact_link):(.+)$/', $field, $m ) ) {
			$all = self::contacts();
			if ( ! isset( $all[ $m[2] ] ) ) {
				return '';
			}
			$c = $all[ $m[2] ];
			return 'contact' === $m[1] ? $c['value'] : self::link( $c['type'], $c['value'] );
		}
		if ( 0 === strpos( $field, 'profile:' ) ) {
			return (string) self::get( substr( $field, 8 ) );
		}
		return (string) self::get( 'site_fax' );
	}

	/* ---------------------------------------------------------------------
	 * Site Info → Hotel Schema settings and schema
	 * ------------------------------------------------------------------ */

	public static function remember( $s ) {
		self::$saved_policies = is_array( $s ) && isset( $s['policies'] ) ? (array) $s['policies'] : array();
		return $s;
	}

	/** Site Info is the only place for these facts once it is in use. An empty answer hides the policy. */
	public static function feed( $s ) {
		if ( ! self::on() ) {
			return $s;
		}
		$s = is_array( $s ) ? $s : array();
		foreach ( array( 'type' => 'stay_hotel_type', 'country' => 'stay_country', 'pets' => 'policy_pets_allowed' ) as $k => $f ) {
			$v = (string) self::get( $f );
			if ( '' !== $v || 'pets' === $k ) {
				$s['hotel'][ $k ] = $v;
			}
		}
		$ours = array();
		foreach ( self::policies() as $field => $p ) {
			$ours[ $p[0] ] = array( 'label' => $p[1], 'question' => $p[2], 'answer' => (string) self::get( $field ), 'icon' => $p[3], 'enabled' => 1 );
		}
		foreach ( self::rows( 'policy_more', array( 'question', 'answer' ) ) as $r ) {
			if ( '' !== $r['question'] && '' !== $r['answer'] ) {
				$ours[ 'more-' . substr( md5( $r['question'] ), 0, 6 ) ] = array( 'label' => $r['question'], 'question' => $r['question'], 'answer' => $r['answer'], 'icon' => 'info', 'enabled' => 1 );
			}
		}
		$new = array();
		foreach ( self::$saved_policies as $id => $row ) { // Order, icons and labels chosen in the settings stay.
			if ( isset( $ours[ $id ] ) ) {
				$new[ $id ] = array_merge( $ours[ $id ], (array) $row, array( 'answer' => $ours[ $id ]['answer'] ) );
			} elseif ( 0 !== strpos( (string) $id, 'more-' ) ) {
				$new[ $id ] = $row;
			}
		}
		// Settings saved before Site Info was in use do not know every policy yet: then the usual order applies.
		$s['policies'] = array_diff_key( $ours, self::$saved_policies ) ? array_replace( $ours, $new ) : $new;
		return $s;
	}

	/** Policies whose sentence is typed in Site Info. */
	public static function owns_policy( $id ) {
		return self::on() && ( 0 === strpos( (string) $id, 'more-' ) || in_array( (string) $id, wp_list_pluck( self::policies(), 0 ), true ) );
	}

	private static function lines( $text, $by = '/[\r\n]+/' ) {
		return array_values( array_filter( array_map( 'trim', preg_split( $by, (string) $text ) ), 'strlen' ) );
	}

	/** Everything else schema.org knows about a hotel. */
	public static function hotel_schema( $node ) {
		if ( ! self::on() || ! is_array( $node ) ) {
			return $node;
		}
		$photos = array_values( array_filter( array_map( array( __CLASS__, 'image_url' ), array_filter( (array) self::get( 'stay_photos' ) ) ) ) );
		if ( $photos ) {
			$node['image'] = array_values( array_unique( array_merge( isset( $node['image'] ) ? (array) $node['image'] : array(), $photos ) ) );
		}
		$features = array();
		foreach ( self::lines( self::get( 'stay_amenities' ) ) as $a ) {
			$features[] = array( '@type' => 'LocationFeatureSpecification', 'name' => $a, 'value' => true );
		}
		if ( $features ) {
			$node['amenityFeature'] = $features;
		}
		$logo = self::get( 'site_logo' );
		if ( is_numeric( $logo ) && ( $img = wp_get_attachment_image_src( (int) $logo, 'full' ) ) ) {
			$node['logo'] = array( '@type' => 'ImageObject', '@id' => home_url( '/#logo' ), 'url' => $img[0], 'contentUrl' => $img[0], 'caption' => WPPHI_Settings::name() );
			if ( $img[1] > 1 && $img[2] > 1 ) {
				$node['logo'] += array( 'width' => $img[1], 'height' => $img[2] );
			}
		}
		if ( '' !== (string) self::get( 'site_fax' ) ) {
			$node['faxNumber'] = self::get( 'site_fax' );
		}
		$points = array();
		foreach ( self::contacts() as $c ) {
			$p = array( '@type' => 'ContactPoint', 'contactType' => $c['label'] );
			if ( 'phone' === $c['type'] || 'whatsapp' === $c['type'] && ! preg_match( '#^https?://#i', $c['value'] ) ) {
				$p['telephone'] = $c['value'];
			} elseif ( 'email' === $c['type'] ) {
				$p['email'] = $c['value'];
			} elseif ( 'fax' === $c['type'] ) {
				$p['faxNumber'] = $c['value'];
			} else {
				continue;
			}
			$points[] = $p;
		}
		if ( $points ) {
			$node['contactPoint'] = $points;
		}
		$comma = '/[,\r\n]+/';
		if ( $x = self::lines( self::get( 'stay_languages' ), $comma ) ) {
			$node['availableLanguage'] = $x;
		}
		if ( $x = self::lines( self::get( 'stay_currencies' ), $comma ) ) {
			$node['currenciesAccepted'] = implode( ', ', $x );
		}
		if ( $x = self::lines( self::get( 'stay_payment' ), $comma ) ) {
			$node['paymentAccepted'] = implode( ', ', $x );
		}
		if ( preg_match( '/^\d{4}$/', (string) self::get( 'stay_opened_year' ) ) ) {
			$node['foundingDate'] = self::get( 'stay_opened_year' );
		}
		if ( in_array( self::get( 'policy_smoking_allowed' ), array( 'yes', 'no' ), true ) ) {
			$node['smokingAllowed'] = 'yes' === self::get( 'policy_smoking_allowed' );
		}
		if ( self::get( 'stay_reception_24h' ) ) {
			$node['openingHours'] = 'Mo-Su 00:00-23:59';
		}
		if ( $x = self::get( 'stay_airport' ) ) {
			$node['additionalProperty'] = array( array( '@type' => 'PropertyValue', 'name' => 'Distance from the airport', 'value' => $x ) );
		}
		return $node;
	}

	/* ---------------------------------------------------------------------
	 * Link shortcuts, for places without dynamic tags (menus, blocks, free Elementor)
	 * ------------------------------------------------------------------ */

	/** "#site-phone" => fact. */
	public static function shortcuts() {
		$out = array(
			'#site-phone' => 'phone_link',
			'#site-email' => 'email_link',
			'#site-line'  => 'line_url',
			'#site-map'   => 'map_url',
			'#site-book'  => 'booking_url',
		);
		if ( self::on() ) {
			foreach ( self::profiles() as $name => $label ) {
				$out[ '#site-' . strtolower( $label ) ] = 'profile:' . $name;
			}
			foreach ( array_keys( self::contacts() ) as $id ) {
				$out[ '#site-contact-' . $id ] = 'contact_link:' . $id;
			}
		}
		return $out;
	}

	public static function fill_links( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, '#site-' ) ) {
			return $html;
		}
		$map = self::shortcuts();
		return preg_replace_callback( '/\bhref=(["\'])(?:https?:\/\/)?(#site-[a-z0-9-]+)\1/', function ( $m ) use ( $map ) {
			$url = isset( $map[ $m[2] ] ) ? WPPHI_Settings::field( $map[ $m[2] ] ) : '';
			return '' !== $url ? 'href=' . $m[1] . esc_url( $url ) . $m[1] : $m[0];
		}, $html );
	}

	/* ---------------------------------------------------------------------
	 * Saving the form
	 * ------------------------------------------------------------------ */

	/** The form shows the logo the site uses now (also when it was changed in the Customizer or Elementor). */
	public static function load_logo( $v, $post_id ) {
		$s = self::state();
		return $s['on'] && ! isset( $s['fields']['site_logo'] ) && 'options' === $post_id && get_theme_mod( 'custom_logo' ) ? (int) get_theme_mod( 'custom_logo' ) : $v;
	}

	public static function saved( $post_id ) {
		if ( ! self::on() || ! is_string( $post_id ) || 0 !== strpos( $post_id, 'options' ) ) {
			return;
		}
		$seen = array();
		for ( $i = 0, $n = (int) get_option( $post_id . '_site_contacts' ); $i < $n; $i++ ) { // Each contact keeps its ID, so a design still finds it after a rename or a new order.
			$k  = "{$post_id}_site_contacts_{$i}_id";
			$id = (string) get_option( $k, '' );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = strtolower( wp_generate_password( 6, false ) );
				update_option( $k, $id, false );
			}
			$seen[ $id ] = 1;
		}
		$s = self::state();
		if ( 'options' === $post_id && ! isset( $s['fields']['site_logo'] ) ) {
			$logo = (int) get_option( 'options_site_logo' );
			if ( $logo ) {
				set_theme_mod( 'custom_logo', $logo );
			} elseif ( null !== get_option( 'options_site_logo', null ) ) { // Cleared on the form; never filled in is not the same.
				remove_theme_mod( 'custom_logo' );
			}
		}
		self::refresh();
	}

	/** New facts must show at once, also in Elementor's saved copies of its elements. */
	public static function refresh() {
		WPPHI_Settings::flush();
		delete_post_meta_by_key( '_elementor_element_cache' );
	}

	/* ---------------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------------ */

	/** The Site Info already on this site: array( source, label, fields ) or null. */
	public static function found() {
		if ( ! self::acf() ) { // ACF was switched off, but the facts it saved are still here.
			$n = 0;
			foreach ( array_keys( self::names() ) as $name ) {
				$v  = get_option( 'options_' . $name );
				$n += empty( $v ) ? 0 : 1;
			}
			if ( $n >= 3 ) {
				return array( 'source' => 'option:site-info', 'label' => 'Site Info เดิม', 'fields' => $n, 'score' => $n );
			}
		}
		$best    = null;
		$choices = WPPHI_Source::choices();
		foreach ( $choices as $src => $label ) {
			$fields = WPPHI_Source::source_fields( $src );
			$score  = count( array_intersect_key( $fields, self::names() ) ) + count( array_filter( WPPHI_Source::guess( $src ) ) );
			if ( WPPHI_Source::source() === $src ) {
				$score += 1000;
			}
			if ( $score >= 3 && ( ! $best || $score > $best['score'] ) ) {
				$filled = 0;
				foreach ( array_keys( $fields ) as $f ) {
					$v       = WPPHI_Source::field_value( $src, $f );
					$filled += empty( $v ) ? 0 : 1;
				}
				$best = array( 'source' => $src, 'label' => preg_replace( '/^ACF options page: | \([^)]*\)$/', '', $label ), 'fields' => $filled, 'score' => $score );
			}
		}
		return $best;
	}

	/** Take over the Site Info that is on the site, or start an empty one. */
	public static function import( $source = '' ) {
		if ( self::on() ) {
			return;
		}
		$s     = self::state();
		$copy  = array();
		$map   = $source ? array_filter( WPPHI_Source::source() === $source ? WPPHI_Source::map() : WPPHI_Source::guess( $source ) ) : array();
		$typed = get_option( WPPHI_OPTION ) ? WPPHI_Settings::get() : null;
		if ( ! self::acf() ) {
			$s['native'] = 1;
		}
		if ( 0 === strpos( $source, 'option:' ) && ! self::acf() ) {
			foreach ( array( 'site_phone_url' => array( 'phone', 'site_phone_number' ), 'site_email_url' => array( 'email', 'site_email_1' ) ) as $n => $l ) {
				if ( strtolower( (string) self::raw( $n ) ) === strtolower( self::link( $l[0], self::raw( $l[1] ) ) ) ) {
					$s['links'][ $n ] = $l;
				}
			}
		} elseif ( 0 === strpos( $source, 'option:' ) ) {
			$s = self::take_over( $s, substr( $source, 7 ), $map );
		} elseif ( $source ) {
			foreach ( self::hotel_map() as $k => $name ) { // A post keeps its fields; Site Info gets a copy.
				if ( ! empty( $map[ $k ] ) ) {
					$v = in_array( $k, array( 'image', 'logo' ), true ) ? get_post_meta( (int) substr( $source, 5 ), $map[ $k ], true ) : WPPHI_Source::hotel( $k );
					$copy[ $name ] = $v;
				}
			}
			foreach ( isset( $map['same_as'] ) ? (array) $map['same_as'] : array() as $k ) {
				foreach ( array_keys( self::profiles() ) as $name ) {
					if ( false !== strpos( $k, explode( '_', $name )[1] ) ) {
						$copy[ $name ] = WPPHI_Source::field_value( $source, $k );
					}
				}
			}
		}
		$s['on'] = 1;
		self::set_state( $s );
		// Facts typed in the Hotel Schema settings fill what is still empty.
		if ( $typed ) {
			foreach ( self::hotel_map() as $k => $name ) {
				if ( empty( $copy[ $name ] ) && '' !== (string) $typed['hotel'][ $k ] ) {
					$copy[ $name ] = in_array( $k, array( 'image', 'logo' ), true ) ? attachment_url_to_postid( $typed['hotel'][ $k ] ) : $typed['hotel'][ $k ];
				}
			}
			$copy += array( 'stay_hotel_type' => $typed['hotel']['type'], 'stay_country' => $typed['hotel']['country'], 'policy_pets_allowed' => $typed['hotel']['pets'] );
			foreach ( preg_split( '/\s+/', $typed['hotel']['same_as'] ) as $u ) {
				foreach ( array_keys( self::profiles() ) as $name ) {
					if ( false !== strpos( $u, explode( '_', $name )[1] ) ) {
						$copy += array( $name => $u );
					}
				}
			}
			foreach ( self::policies() as $name => $p ) {
				if ( ! empty( $typed['policies'][ $p[0] ]['answer'] ) && ! empty( $typed['policies'][ $p[0] ]['enabled'] ) ) {
					$copy[ $name ] = $typed['policies'][ $p[0] ]['answer'];
				}
			}
		} else {
			$copy += array( 'policy_checkin' => 'Check-in is from {checkin_time}.', 'policy_checkout' => 'Check-out is until {checkout_time}.' );
		}
		$s = self::state();
		foreach ( $copy as $name => $v ) {
			$opt = 'options_' . ( isset( $s['fields'][ $name ]['name'] ) ? $s['fields'][ $name ]['name'] : $name );
			if ( ! empty( $v ) && is_scalar( $v ) && '' === (string) get_option( $opt, '' ) ) {
				update_option( $opt, (string) $v, false );
				if ( ! isset( $s['fields'][ $name ] ) ) {
					update_option( '_' . $opt, 'field_wpphi_' . $name, false );
				}
				$s['filled'][ $opt ] = (string) $v;
			}
		}
		self::set_state( $s );
		self::refresh();
	}

	/** Plan the hand-over of an ACF options page: which old field is which, which links build themselves, what else is kept. */
	private static function take_over( $s, $slug, $map ) {
		$s['slug']    = $slug;
		$s['same_as'] = isset( $map['same_as'] ) ? array_values( (array) $map['same_as'] ) : array();
		$std       = self::names();
		$old       = array(); // name => array( tab, field )
		foreach ( acf_get_field_groups( array( 'options_page' => $slug ) ) as $g ) {
			$s['groups'][] = $g['key'];
			$tab           = 'General';
			foreach ( acf_prepare_fields_for_export( (array) acf_get_fields( $g ) ) as $f ) {
				if ( 'tab' === $f['type'] ) {
					$tab = '' !== $f['label'] ? $f['label'] : $tab;
				} elseif ( '' !== $f['name'] && ! in_array( $f['type'], array( 'message', 'accordion' ), true ) ) {
					$old[ $f['name'] ] = array( $tab, $f );
				}
			}
		}
		$used = array();
		$take = function ( $name, $from ) use ( &$s, &$used, $old, $std ) {
			$simple = array( 'text', 'textarea', 'url', 'email', 'number', 'select', 'radio', 'button_group', 'image', 'time_picker', 'range' );
			if ( isset( $s['fields'][ $name ] ) || ! isset( $old[ $from ] ) || isset( $used[ $from ] ) || ( $name !== $from && ( ! in_array( $old[ $from ][1]['type'], $simple, true ) || ( 'image' === $std[ $name ] ) !== ( 'image' === $old[ $from ][1]['type'] ) ) ) ) {
				return;
			}
			$s['fields'][ $name ] = array( 'name' => $from, 'def' => $old[ $from ][1] );
			$used[ $from ]        = 1;
		};
		foreach ( array_keys( $std ) as $name ) {
			$take( $name, $name );
		}
		foreach ( self::hotel_map() as $k => $name ) {
			if ( ! empty( $map[ $k ] ) && is_string( $map[ $k ] ) ) {
				$take( $name, $map[ $k ] );
			}
		}
		foreach ( array_keys( $old ) as $n ) {
			$like = array( 'site_fax' => '/fax(_number)?$/', 'property_id' => '/^(travelanium_)?(property|hotel)_id$/' );
			foreach ( self::profiles() as $name => $label ) {
				$like[ $name ] = '/(^|_)' . strtolower( $label ) . '(_(url|link|page))?$/';
			}
			foreach ( $like as $name => $re ) {
				if ( preg_match( $re, $n ) ) {
					$take( $name, $n );
				}
			}
		}
		foreach ( $old as $n => $x ) {
			if ( isset( $used[ $n ] ) || ! preg_match( '/^((?:.*_)?(phone|telephone|tel|mobile|e?mail|fax|whatsapp)(?:_.*?)?)_(url|link)(_\d+)?$/', $n, $m ) ) {
				continue;
			}
			$kind = preg_match( '/mail/', $m[2] ) ? 'email' : ( in_array( $m[2], array( 'fax', 'whatsapp' ), true ) ? $m[2] : 'phone' );
			$no   = isset( $m[4] ) ? $m[4] : '';
			foreach ( array( $m[1] . $no, $m[1] . '_number' . $no, $m[1] . ( '' !== $no ? $no : '_1' ) ) as $base ) {
				if ( ! isset( $old[ $base ] ) ) {
					continue;
				}
				$now  = strtolower( preg_replace( '/\s+/', '', (string) self::raw( $n ) ) );
				$made = strtolower( self::link( $kind, self::raw( $base ) ) );
				if ( '' === $now || $now === $made ) { // A link that goes somewhere else stays a field of its own.
					$s['links'][ $n ] = array( $kind, $base, $x[1] );
					$used[ $n ]       = 1;
				}
				break;
			}
		}
		$more = array();
		foreach ( $old as $n => $x ) {
			if ( ! isset( $used[ $n ] ) ) {
				$more[ $x[0] ][] = $x[1];
			}
		}
		foreach ( $more as $tab => $fields ) {
			$s['more'][] = array( 'tab' => $tab, 'fields' => $fields );
		}
		return $s;
	}

	/** Back to how it was before the import. Values the import wrote and nobody changed are removed. */
	public static function undo() {
		$s = self::state();
		foreach ( $s['filled'] as $opt => $v ) {
			if ( (string) get_option( $opt, '' ) === $v ) {
				delete_option( $opt );
				delete_option( '_' . $opt );
			}
		}
		delete_option( self::OPTION );
		self::$state = null;
		self::refresh();
	}

	/* ---------------------------------------------------------------------
	 * Copy to another site
	 * ------------------------------------------------------------------ */

	/** Every filled standard field, images as addresses. */
	public static function export_values() {
		$out = array();
		foreach ( self::on() ? self::names() : array() as $name => $type ) {
			$v = self::get( $name );
			if ( 'repeater' === $type ) {
				$v = self::rows( $name, 'site_contacts' === $name ? array( 'type', 'label', 'value', 'id' ) : array( 'question', 'answer' ) );
			} elseif ( 'image' === $type ) {
				$v = self::image_url( $v );
			} elseif ( 'gallery' === $type ) {
				$v = array_values( array_filter( array_map( array( __CLASS__, 'image_url' ), array_filter( (array) $v ) ) ) );
			}
			if ( ! empty( $v ) ) {
				$out[ $name ] = $v;
			}
		}
		return $out;
	}

	/** Write values from a settings file. Images that are not in this media library are copied in. */
	public static function import_values( $in ) {
		if ( ! is_array( $in ) ) {
			return;
		}
		if ( ! self::on() ) {
			$f = self::found();
			self::import( $f ? $f['source'] : '' );
		}
		$pic = function ( $url ) {
			$url = esc_url_raw( is_string( $url ) ? $url : '' );
			if ( ! $url ) {
				return 0;
			}
			$id = attachment_url_to_postid( $url );
			if ( ! $id ) {
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$id = media_sideload_image( $url, 0, null, 'id' );
			}
			return is_wp_error( $id ) ? 0 : (int) $id;
		};
		foreach ( self::names() as $name => $type ) {
			if ( empty( $in[ $name ] ) ) {
				continue;
			}
			$v = $in[ $name ];
			if ( 'repeater' === $type ) {
				$rows = array();
				foreach ( (array) $v as $r ) {
					$rows[] = array_map( 'sanitize_textarea_field', array_filter( (array) $r, 'is_scalar' ) );
				}
				$v = $rows;
			} elseif ( 'image' === $type ) {
				$v = $pic( $v );
			} elseif ( 'gallery' === $type ) {
				$v = array_values( array_filter( array_map( $pic, array_slice( (array) $v, 0, 10 ) ) ) );
			} else {
				$v = is_scalar( $v ) ? sanitize_textarea_field( (string) $v ) : '';
				if ( 'time_picker' === $type && preg_match( '/^\d\d:\d\d$/', $v ) ) {
					$v .= ':00';
				}
			}
			if ( $v ) {
				self::write( $name, $v );
			}
		}
		self::saved( 'options' );
	}
}
