<?php
/**
 * Katx_Events class.
 * Setup Katx_Events for single article pages.
 *
 * @package katx-events
 */

namespace KATX_EVENTS\Katx_Events\Inc;

use KATX_EVENTS\Katx_Events\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Events
 */
class Katx_Events {

	use Singleton;

	/**
	 * Stores the plugins options.
	 *
	 * @var array
	 */
	public $options;

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public $error_msg = '';


	public static $edit_post_id = null;

	public static $course_redis_data = array();

	public static $edit_post_author_id = null;

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public static $post_types = array( 'event-management' );

	/**
	 * Speaker Validation.
	 *
	 * @var bool
	 */
	public $speaker_valid = true;

	/**
	 * Construct method.
	 */
	protected function __construct() {
		$this->setup_hooks();
	}

	/**
	 * To setup action/filter.
	 *
	 * @return void
	 */
	protected function setup_hooks() {
		add_filter( 'pre_get_posts', array( $this, 'posts_for_current_author' ) );
		add_action( 'acf/save_post', array( $this, 'prepare_data' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		// add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		add_action('acf/input/admin_footer', array( $this, 'validate_datepicker' ) );
		//add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widgets' ), 11 );
		add_filter('acf/validate_value/name=speakers', array( $this, 'validate_speakers' ), 9, 4);
		add_filter('acf/validate_value/name=i_am_also_a_speaker', array( $this, 'validate_iam_speaker' ), 10, 4);
		add_action( 'acf/prepare_field', array( $this, 'my_acf_render_field' ) );
		add_action( 'acf/validate_value/name=registration_details_price', array( $this, 'acf_validate_reg_pin' ) , 10, 4);
	
	}


	function acf_validate_reg_pin($valid, $value, $field, $input_name) {

		// define our registration pin to validate submitted value against
		$reg_pin = '1234';
	
		// if submitted value is empty or false
		// remove this condition if you want the form to still validate if the field value is empty/false
		
	
		// if submitted value is a string and is not equal to our defined registration pin
		if( $value !== $reg_pin) {
	
			// field returns invalid and show this error message
			return __('Incorrect registration pin.');
	
		}

		//print_r("working"); exit;

		//print_r($valid, $value,$field,$input_name);
	
		// return field as valid, if none of the above conditions are true
		return $valid;
	
	}
	

		public function my_acf_render_field( $field ) {
			
		global $typenow;

		if ( 'event-management' === $typenow ) {
		$post_id = $this->get_edit_post_id();
		global $post;
		self::$edit_post_author_id = $post->post_author;
		
		$custom_query = array( 'JSON.GET', 'mentor:zoho:event:' . $post->post_author . ':' . $post_id );
		$result       = Katx_Core::get( '', $custom_query );

		if (!empty($result) && is_string($result)) {
		    $event_arr = json_decode($result, true); // true to return an associative array
		} else {
		    $event_arr = null; // Handle the case where the input is invalid
		}		
		
		if(isset($event_arr['eventStarLinktUrl'])) {
				$event_URL = $event_arr['eventStarLinktUrl'];	
	
				if ( ! empty( $field['_name'] ) && ( 'event_url' === $field['_name']  ) ) 
				{
					
					$field['value'] = $event_URL;
				}
		}
		if('event_url' === $field['_name'] ){
			$field['readonly'] = true;
					$field['disabled'] = true;
		}

		
	} 
		return $field;
}
	function get_edit_post_id() {
		$post_id = null;
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			global $post;

			if ( ! empty( $post->ID ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
				$post_id            = $post->ID;
				self::$edit_post_id = $post_id;
			}
		}

		return $post_id;
	}

	/**
	 * Speakers must contain 1 value if I am also a speaker checkbox is not checked. 
	 */
	public function validate_speakers( $valid, $value, $field, $input_name ) {
		// Bail early if value is already invalid.
		if( $valid !== true ) {
			return $valid;
		}

		if ( empty( $value ) ) {
			$this->speaker_valid = false;
		}

		return $valid;
	}

	/**
	 * I am also should be checked if speakers has no value.
	 */
	public function validate_iam_speaker( $valid, $value, $field, $input_name ) {
		// Bail early if value is already invalid.
		if( $valid !== true ) {
			return $valid;
		}

		if ( empty( $value ) && false === $this->speaker_valid ) {
			return false;
		}

		return $valid;
	}

	public function posts_for_current_author( $query ) {
		global $pagenow;
	
		if ( 'edit.php' != $pagenow || ! $query->is_admin || ! in_array( $query->query['post_type'], self::$post_types, true ) ) {
			return $query;
		}
			
	
		if ( ! current_user_can( 'manage_options' ) ) {
			global $user_ID;
			$query->set( 'author', $user_ID );
		}
		return $query;
	}

	public function prepare_data( $post_id ) {

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );

		if ( is_null( $post ) ) {
			return;
		}

		if ( ! empty( $post->post_type ) && ! in_array( $post->post_type, self::$post_types, true ) ) {
			return;
		}

		$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );
		$custom_fields        = array();

		$registration_details = array(
			'currency'         => get_post_meta( $post_id, 'registration_details_currency', true ),
			'registrationOpen' => ( 'Yes' === get_post_meta( $post_id, 'registration_details_is_registration_open', true ) ) ? 1 : 0,
			'maxAttendees'     => intval( get_post_meta( $post_id, 'registration_details_maximum_attendees', true ) ),
			'price'            => get_post_meta( $post_id, 'registration_details_price', true ),
			'discount'            => intval(get_post_meta( $post_id, 'registration_details_discount', true )),
			'discount_unit'            => get_post_meta( $post_id, 'registration_details_discount_unit', true ),
		);

		$speakers          = array();
		$db_speakers_count = get_post_meta( $post_id, 'speakers', true );
		if ( ! empty( $db_speakers_count ) && 0 < intval( $db_speakers_count ) ) {
			$db_speakers_count = intval( $db_speakers_count );
			for ( $i = 0;$i < $db_speakers_count;$i++ ) {
				$speakers[] = array(
					'name'           => get_post_meta( $post_id, 'speakers_' . $i . '_name', true ),
					'title'          => get_post_meta( $post_id, 'speakers_' . $i . '_title', true ),
					'bio'            => get_post_meta( $post_id, 'speakers_' . $i . '_biography', true ),
					'socialMediaUrl' => get_post_meta( $post_id, 'speakers_' . $i . '_social_media_url', true ),
					'email'          => get_post_meta( $post_id, 'speakers_' . $i . '_email', true ),
					'speakerImage'   => get_field( 'speakers_' . $i . '_speaker_image', $post_id ),
				);
			}
		}

		$iam_speaker = get_field( 'i_am_also_a_speaker', $post_id );
		if ( is_array( $iam_speaker ) && ! empty( $iam_speaker[0] ) && 'Yes' === $iam_speaker[0] ) {
			$details = KATX_CORE::get_user_personal_details( $post->post_author );
			$speakers[] = array(
				'name'           => $details['full_name'],
				'title'          => $details['designation'],
				'bio'            => $details['biography'],
				'socialMediaUrl' => $details['twitter_url'],
				'email'          => $details['email'],
				'speakerImage'   => $details['profile_image'],
			);
		}

		$details_event_date       = get_field( 'datetimelocation_details_event_date', $post_id );
		$details_event_date_epoch = ( ! empty( $details_event_date ) ) ? strtotime( $details_event_date ) : '';
		$details_event_date       = ( ! empty( $details_event_date ) ) ? date( Katx_Core::$date_format, strtotime( $details_event_date ) ) : '';

		$duration      = get_post_meta( $post_id, 'datetimelocation_details_event_duration', true );
		$duration_unit = get_post_meta( $post_id, 'datetimelocation_details_duration_unit', true );
		$event_time    = get_field( 'datetimelocation_details_event_time', $post_id );
		

		//echo $discount_unit . $discount; exit;


		$unit_conversion = array(
			'Minutes' => 'minutes',
			'Hours' => 'hours',
			'Days' => 'days',
			'Weeks' => 'weeks',
			'Months' => 'months',
		);

		$full_event_date          = explode( ' ', $details_event_date );
		$event_start_human_date   = $full_event_date[0] . ' ' . $event_time;
		$event_start_timestamp    = KATX_CORE::get_indian_timestamp( $event_start_human_date );
		$event_end_timestamp      = strtotime("+". $duration ." " . $unit_conversion[$duration_unit], strtotime( $event_start_human_date )) - ( 5.5 * 3600 );
		$event_duration_timestamp = $event_end_timestamp - $event_start_timestamp;

		$custom_fields['registration']  = $registration_details;
		$custom_fields['speakers']      = $speakers;
		$custom_fields['date']          = $event_start_human_date;
		$custom_fields['dateEpoch']     = KATX_CORE::get_indian_timestamp( $event_start_human_date );
		$custom_fields['time']          = $event_time;
		$custom_fields['duration']      = $duration;
		$custom_fields['durationUnit']  = $duration_unit;
		$custom_fields['timezone']      = get_post_meta( $post_id, 'datetimelocation_details_timezone', true );
		$custom_fields['location']      = get_post_meta( $post_id, 'datetimelocation_details_event_location', true );
		$custom_fields['description']   = get_post_meta( $post_id, 'event_short_description', true );
		$custom_fields['currentlylive'] = get_field( 'is_event_currently_live', $post_id );
		$custom_fields['eventType']     = get_post_meta( $post_id, 'event_type', true );
		$custom_fields['eventId']       = $post_id;
		$custom_fields['eventImg']      = $default_field_values['featuredImage'];
		$custom_fields['eventUrl']      = get_post_meta( $post_id, 'datetimelocation_details_event_address', true );
		$custom_fields['eventLanguage'] = get_post_meta( $post_id, 'language', true );
		$custom_fields['eventStartEpoch'] = $event_start_timestamp;
		$custom_fields['eventEndEpoch'] = $event_end_timestamp;
		$custom_fields['durationEpoch'] = $event_duration_timestamp;
		


		if ( 'Virtual' === $custom_fields['location'] ) {
			$custom_fields['eventUrl'] = html_entity_decode( get_post_meta( $post_id, 'datetimelocation_details_event_url', true ) );
		}

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {

			$redis_data = apply_filters( 'katx_redis_data', $redis_data, $post_id );
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'mentor:event:' . $post->post_author . ':' . $post_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:event:' . $post->post_author . ':' . $post_id );
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			wp_register_script( 'katx_event_admin_js', KATX_EVENTS_URL . '/assets/js/katx-event-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
			wp_enqueue_script( 'katx_event_admin_js' );
		}
	}

	public function change_position() {
		global $wp_meta_boxes;
		foreach ( self::$post_types as $post_type ) {
			if ( $post_type === get_current_screen()->post_type ) {
				$tag_div = $wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ];
				$cat_div = $wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ];
				unset( $wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ] );
				unset( $wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ] );
		
				$wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ] = $tag_div;
				$wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ]                = $cat_div;
			}
		}
	}

	public function remove_bulk_actions_input( $actions ) {
		return array();
	}

	public function remove_count( $views ) {
		foreach ( $views as $index => $view ) {
			$views[ $index ] = preg_replace( '/ <span class="count">\([0-9]+\)<\/span>/', '', $view );
		}
	
		return $views;
	}

	public function validate_datepicker() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			?>
			<script type="text/javascript">
				acf.add_filter('date_picker_args', function( args, $field ){
					args['minDate'] = "0";	// Allow only current date and future dates.
					return args;
							
				});
			</script>
			<?php
		}		
	}

	public function add_dashboard_widgets() {
		wp_add_dashboard_widget( 'dashboard_widget_events', 'Events', array( $this, 'dashboard_widget_function' ) );
	}

	public function dashboard_widget_function( $post, $callback_args ) {
		echo wp_kses_post( "<a href='".admin_url( '/edit.php?post_type=event-management' )."'>View Events</a>", "katx-events" );
	}
}