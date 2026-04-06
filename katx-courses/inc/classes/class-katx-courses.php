<?php
/**
 * Katx_Courses class.
 * Setup Katx_Courses for single article pages.
 *
 * @package katx-courses
 */

namespace KATX_COURSES\Katx_Courses\Inc;

use KATX_COURSES\Katx_Courses\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Courses
 */
class Katx_Courses {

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

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public static $post_types = array( 'courses' );

	/**
	 * Current edit postid in admin.
	 *
	 * @var int
	 */
	public static $edit_post_id = null;

	/**
	 * Current edit postid author in admin.
	 *
	 * @var int
	 */
	public static $edit_post_author_id = null;

	/**
	 * Current edit postid author in admin.
	 *
	 * @var array
	 */
	public static $course_redis_data = array();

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

		//add_filter('acf/validate_value/name=discount', array( $this, 'validate_discount_field_callback' ), 10, 4);
		add_filter( 'pre_get_posts', array( $this, 'posts_for_current_author' ) );
		add_action( 'acf/save_post', array( $this, 'prepare_data' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		add_action( 'acf/prepare_field', array( $this, 'my_acf_render_field' ) );	
		add_action( 'acf/input/admin_footer', array( $this, 'validate_datepicker' ) );
		add_action( 'acf/input/admin_footer', array( $this, 'maxDateValidation' ) );
		add_action( 'comment_post', array( $this, 'save_comment' ), 10, 3 );
		add_filter('acf/validate_value/name=discount', array( $this, 'custom_validate_discount_for_course' ), 10, 4);
		add_filter('acf/validate_value/name=discount', array( $this, 'custom_validate_discount_for_subscriptions' ), 10, 4);
		add_filter('acf/validate_value/name=discount', array( $this, 'custom_validate_discount_for_course_packaging' ), 10, 4);
		add_filter('acf/validate_value/name=discount', array( $this, 'custom_validate_discount_for_event_management' ), 10, 4);
		
	}

	function custom_validate_discount_for_event_management( $valid, $value, $field, $input ) {
		// Check if the URL ends with .pdf

		if ( isset($_POST['post_ID']) ) 
		{
			$post_id = $_POST['post_ID'];
			// Ensure we are in the correct post type
			if ( 'event-management' === get_post_type($post_id)  ) {

				$price = $_POST['acf']['field_65a51af1fbb3a']['field_65a51e23fbb3e'];

				$discount_unit = $_POST['acf']['field_65a51af1fbb3a']['field_6665f6665b089'];				

				if ( ! empty( $value ) && $discount_unit == 'Percent' && $value >= 100) {
					$valid = 'Discount Percentage should not greater than 100 or equal to 100 ';
				}
				elseif( ! empty( $value ) && $discount_unit == 'Rupees' && $value >= $price) {
					$valid = 'Discount Price should not greater than or equal to Price';
				}

			} 
		}
		
		return $valid;
	}

	function custom_validate_discount_for_course_packaging( $valid, $value, $field, $input ) {
		// Check if the URL ends with .pdf

		if ( isset($_POST['post_ID']) ) 
		{
			$post_id = $_POST['post_ID'];
			// Ensure we are in the correct post type
			if ( 'course_package' === get_post_type($post_id)  ) {

				$price = $_POST['acf']['field_66cd44711f1d1']['field_66cd44713a74d'];

				$discount_unit = $_POST['acf']['field_66cd44711f1d1']['field_66cd44713a7f1'];	

				if ( ! empty( $value ) && $discount_unit == 'Percent' && $value >= 100) {
					$valid = 'Discount Percentage should not greater than 100 or equal to 100 ';
				}
				elseif( ! empty( $value ) && $discount_unit == 'Rupees' && $value >= $price) {
					$valid = 'Discount Price should not greater than or equal to Price';
				}

			} 
		}
		
		return $valid;
	}

	function custom_validate_discount_for_subscriptions( $valid, $value, $field, $input ) {
		if ( isset($_POST['post_ID']) ) {
			$post_id = $_POST['post_ID'];
    // Ensure we are in the correct post type
    if ( 'subscriptions' === get_post_type($post_id)  ) {
        // Ensure this is a valid check and not empty
        if ( ! empty( $value ) ) 
		{
            // Check if the repeater field 'combinations' is set in $_POST
            if ( isset($_POST['acf']['field_65ae0c0104d0e']) ) 
            {  
            	// Main repeater field key for 'combinations'
                $repeater_rows = $_POST['acf']['field_65ae0c0104d0e'];  // Get all repeater rows
				
				
                foreach( $repeater_rows as $index => $row ) {
                    // Check if both 'price' and 'discount' fields are set in this row
                    if ( isset($row['field_65ae0c0c04d0f']) && isset($row['field_66652992cc79c']) ) 
                    {  // Replace with actual field keys for 'price' and 'discount'
                        $price = $row['field_65ae0c0c04d0f'];   // Price field in this row
                        
                        $discount_unit = $row['field_66652992cc79c'];
                        
                        if ( ! empty( $value ) && $discount_unit == 'Percent' && $value >= 100) {
							$valid = 'Discount Percentage should not greater than 100 or equal to 100 ';
						}
						elseif( ! empty( $value ) && $discount_unit == 'Rupees' && $value >= $price) {
							$valid = 'Discount Price should not greater than or equal to Price';
						}
                    } 
                }
            }
        }
    } }

    return $valid;
}

	function custom_validate_discount_for_course( $valid, $value, $field, $input ) {
		// Check if the URL ends with .pdf

		if ( isset($_POST['post_ID']) ) 
		{
			$post_id = $_POST['post_ID'];
			// Ensure we are in the correct post type
			if ( 'courses' === get_post_type($post_id)  ) {

				$price = $_POST['acf']['field_65c60601d771c']['field_65c60636d771d'];

				$discount_unit = $_POST['acf']['field_65c60601d771c']['field_660ba2e0151ea'];


				if ( ! empty( $value ) && $discount_unit == 'Percent' && $value >= 100) {
					$valid = 'Discount Percentage should not greater than 100 or equal to 100 ';
				}
				elseif( ! empty( $value ) && $discount_unit == 'Rupees' && $value >= $price) {
					$valid = 'Discount Price should not greater than or equal to Price';
				}

			} 
		}
		
		return $valid;
	}


	public function validate_datepicker() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			?>
			<script type="text/javascript">
				acf.add_filter('date_picker_args', function( args, $field ){
					if ($field.data('name') === 'last_date') {
                    args['minDate'] = "0"; // Allow only current date and future dates.
                }	
					return args;
							
				});
			</script>
			<?php
		}       
	}

	public function maxDateValidation() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			?>
			<script type="text/javascript">
				acf.add_filter('date_picker_args', function( args, $field ){
					if ($field.data('name') === 'last_updated') {
                    args['maxDate'] = "0"; // Allow only current date and future dates.
                }	
					return args;
							
				});
			</script>
			<?php
		}       
	}


	function get_edit_post_id() {
		$post_id = null;
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			global $post;

			if ( ! empty( $post->ID ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
				$post_id                   = $post->ID;
				self::$edit_post_id        = $post_id;
				self::$edit_post_author_id = $post->post_author;
			}
		}

		return $post_id;
	}

	public function my_acf_render_field( $field ) {
		
		global $typenow;
		if ( 'courses' === $typenow ) {

			


			if ( ! empty( $field['_name'] ) && ( 'rating' === $field['_name'] || 'students_enrolled' === $field['_name'] ) ) {
				if ( 'rating' === $field['_name'] ) {
					if(isset(self::$course_redis_data['rating'])) {
					$field['value'] = self::$course_redis_data['rating']; }
				} elseif ( 'students_enrolled' === $field['_name'] ) {
					if(isset(self::$course_redis_data['studentsEnrolled'])) {
						$field['value'] = self::$course_redis_data['studentsEnrolled']; }

					
				}

				$field['readonly'] = true;
				$field['disabled'] = true;
			}
		}
		return $field;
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

		$custom_fields['courseId']    = intval( $default_field_values['contentId'] );
		$custom_fields['description'] = wpautop( $default_field_values['contentBody']['content'] );
		$custom_fields['courseImg']   = $default_field_values['featuredImage'];

		unset( $default_field_values['contentId'] );
		unset( $default_field_values['featuredImage'] );

		$course_information = get_field( 'course_information', $post_id );
		$instructor_details = get_field( 'instructor_details', $post_id );
		$course_features    = get_field( 'course_features', $post_id );
		$course_modules     = get_field( 'course_modules', $post_id );
		$course_pricing     = get_field( 'course_pricing', $post_id );

		// echo '<pre>';print_r($course_pricing);echo '</pre>';exit;

		$registration_last_date = ( ! empty( $course_information['course_registration_details']['last_date'] ) ) ? date( Katx_Core::$date_format, strtotime( $course_information['course_registration_details']['last_date'] ) ) : '';
		$maximum_attendees      = ( ! empty( $course_information['course_registration_details']['max_attendees'] ) ) ? intval( $course_information['course_registration_details']['max_attendees'] ) : '';
		$is_registration_open   = ( ! empty( $course_information['course_registration_details']['is_registration_open'][0] ) && 'Yes' === $course_information['course_registration_details']['is_registration_open'][0] ) ? 1 : 0;
		$registration_details   = array(
			'registrationOpen'          => $is_registration_open,
			'maxAttendees'              => $maximum_attendees,
			'registrationLastDate'      => $registration_last_date,
			'registrationLastDateEpoch' => strtotime( $course_information['course_registration_details']['last_date'] ),
		);

		if ( ! empty( $instructor_details['i_am_the_instructor'] ) && 'Yes' === $instructor_details['i_am_the_instructor'][0] ) {
			$details                = KATX_CORE::get_user_personal_details( $post->post_author );
			$instructor_details_new = array(
				'name'    => $details['full_name'],
				'profile' => $details['twitter_url'],
				'bio'     => $details['biography'],
			);
		} else {
			$instructor_details_new = array(
				'name'    => $instructor_details['name'],
				'profile' => $instructor_details['profile_url'],
				'bio'     => $instructor_details['biography'],
			);
		}

		$custom_fields['requirements'] = array();
		if ( ! empty( $course_features['course_requirements'] ) && 0 < count( $course_features['course_requirements'] ) ) {
			foreach ( $course_features['course_requirements'] as $single_val ) {
				if ( ! empty( $single_val['add_requirement'] ) ) {
					$custom_fields['requirements'][] = $single_val['add_requirement'];
				}
			}
		}

		$custom_fields['outcomes'] = array();
		if ( ! empty( $course_features['course_outcomes'] ) && 0 < count( $course_features['course_outcomes'] ) ) {
			foreach ( $course_features['course_outcomes'] as $single_val ) {
				if ( ! empty( $single_val['add_outcome'] ) ) {
					$custom_fields['outcomes'][] = $single_val['add_outcome'];
				}
			}
		}

		$course_modules_new = array();
		if ( ! empty( $course_modules ) && 0 < count( $course_modules ) ) {
			foreach ( $course_modules as $module_key => $single_module ) {
				$single_module_new                 = array();
				$single_module_new['moduleId']     = $module_key;
				$single_module_new['title']        = ( ! empty( $single_module['title'] ) ) ? $single_module['title'] : '';
				$single_module_new['content']      = ( ! empty( $single_module['content'] ) ) ? $single_module['content'] : '';
				$single_module_new['duration']     = ( ! empty( $single_module['duration'] ) ) ? intval( $single_module['duration'] ) : '';
				$single_module_new['durationUnit'] = $single_module['duration_unit'];
				$single_module_new['lessons']      = array();

				if ( ! empty( $single_module['lessons'] ) && 0 < count( $single_module['lessons'] ) ) {
					foreach ( $single_module['lessons'] as $lesson_key => $single_lesson ) {
						// print_r($single_lesson['lesson_type']);
						//  echo '<pre>';print_r($single_lesson);exit; 
						$single_lesson_new                 = array();
						$lession_type                      = $single_lesson['lesson_type'];
						$lesson_time                       = ( ! empty( $single_lesson['live_lession_date_time'] ) ) ? $single_lesson['live_lession_date_time'] : '';
						$single_lesson_new['lessonId']     = $lesson_key;
						$single_lesson_new['title']        = ( ! empty( $single_lesson['title'] ) ) ? $single_lesson['title'] : '';
						$single_lesson_new['contentType']  = ( ! empty( $single_lesson['content_type'] ) ) ? wpautop( $single_lesson['content_type'] ) : '';
						$single_lesson_new['duration']     = ( ! empty( $single_lesson['duration'] ) ) ? intval( $single_lesson['duration'] ) : '';
						$single_lesson_new['durationUnit'] = $single_lesson['duration_unit'];
						// $single_lesson_new['url']          = ( ! empty( $single_lesson['url'] ) ) ? intval( $single_lesson['url'] ) :  $single_lesson['external_hosted__url'];
						$single_lesson_new['url'] = $single_lesson['url'];
						$single_lesson_new['lessonType']   = $lession_type;
						$single_lesson_new['lessonTime']   = ( 'Live' === $lession_type ) ? date( Katx_Core::$date_format, strtotime( $lesson_time ) ) : '';
						$single_lesson_new['lessonTimeEpoch']   = ( 'Live' === $lession_type ) ? KATX_CORE::get_indian_timestamp( $lesson_time ) : '';

						// $single_lesson_new['videoUrl']     = $single_lesson['upload_video'];

						if ( 'Upload Video' === $single_lesson['attach_video'] ) {
							$single_lesson_new['url'] = $single_lesson['upload_video'];
						}
						if ( 'Live' === $lession_type ) {
							$single_lesson_new['url'] = $single_lesson['live_lession_url'];
						}
						if ( 'External Hosted' === $lession_type ) {
							$single_lesson_new['url'] = $single_lesson['external_hosted__url'];
						}

						$single_module_new['lessons'][]    = $single_lesson_new;
					}
				}

				$course_modules_new[] = $single_module_new;
			}
		}


		$custom_fields['registration']     = $registration_details;
		$custom_fields['instructor']       = $instructor_details_new;
		$custom_fields['level']            = $course_information['level'];
		$custom_fields['language']         = $course_information['language'];
		$custom_fields['duration']         = ( ! empty( $course_information['duration'] ) ) ? intval( $course_information['duration'] ) : '';
		$custom_fields['durationUnit']     = $course_information['duration_unit'];
		$custom_fields['rating']           = ( ! empty( $course_information['rating'] ) ) ? floatval( $course_information['rating'] ) : '';
		$custom_fields['studentsEnrolled'] = ( ! empty( $course_information['students_enrolled'] ) ) ? intval( $course_information['students_enrolled'] ) : '';
		$custom_fields['lectures']         = ( ! empty( $course_information['lectures'] ) ) ? intval( $course_information['lectures'] ) : '';
		$custom_fields['lastUpdated']      = ( ! empty( $course_information['last_updated'] ) ) ? date( Katx_Core::$date_format, strtotime( $course_information['last_updated'] ) ) : '';
		$custom_fields['lastUpdatedEpoch'] = ( ! empty( $course_information['last_updated'] ) ) ? strtotime( $course_information['last_updated'] ) : '';
		$custom_fields['segment']          = ( ! empty( $course_information['course_segments']['segments'] ) ) ? $course_information['course_segments']['segments'] : '';
		$custom_fields['modules']          = $course_modules_new;
		$custom_fields['price']            = ( ! empty( $course_pricing['price'] ) ) ? floatval( $course_pricing['price'] ) : '';
		$custom_fields['priceUnit']        = ( ! empty( $course_pricing['price_unit'] ) ) ? $course_pricing['price_unit'] : '';
		$custom_fields['discount']         = ( ! empty( $course_pricing['discount'] ) ) ? floatval( $course_pricing['discount'] ) : '';
		$custom_fields['discountUnit']     = $course_pricing['discount_unit'];
		$custom_fields['bestSeller']       = get_field( 'bestseller', $post_id );
		


		$redis_data = array_merge( $custom_fields, $default_field_values );
		// echo'<pre>'; print_r($redis_data); die;

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {

			$redis_data = apply_filters( 'katx_redis_data', $redis_data, $post_id );
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'mentor:course:' . $post->post_author . ':' . $post_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:course:' . $post->post_author . ':' . $post_id );
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {

			$course_reviews      = array();
			$course_reviews_html = '';

			$post_id = $this->get_edit_post_id();
			if ( ! is_null( $post_id ) && ! empty( self::$edit_post_author_id ) && 0 === count( self::$course_redis_data ) ) {
				self::$course_redis_data = Katx_Core::get( 'mentor:course:' . self::$edit_post_author_id . ':' . $post_id );

				$custom_query = array( 'FT.SEARCH', 'mentor-course-review-idx', '@courseId:[' . $post_id . ' ' . $post_id . ']' );
				$result       = Katx_Core::get( '', $custom_query );
				// echo '<pre>';print_r($result);
				if ( is_array( $result ) && 0 < count( $result ) && 0 < intval( $result[0] ) ) {
					foreach ( $result as $key => $value ) {
						if ( 0 === intval( $key ) ) {
							continue;
						}
						if ( intval( $key ) % 2 === 0 ) {
							$single_question = $result[ $key ];
							if ( is_array( $single_question ) && 0 < count( $single_question ) && ! empty( $single_question[1] ) ) {
								$single_question = $single_question[1];
								$single_question = json_decode( $single_question, true );
								if ( is_array( $single_question ) && 0 < count( $single_question ) ) {
									$course_reviews[] = $single_question;
								}
							}
						}
					}
				}
	
				if ( is_array( $course_reviews ) && 0 < count( $course_reviews ) ) {
					$course_reviews_html = '<table class="widefat fixed striped table-view-list comments wp-list-table comments-box"><tbody id="the-comment-list">';
					foreach ( $course_reviews as $single_review ) {
						$course_reviews_html = $course_reviews_html . '<tr class="comment byuser bypostauthor even thread-even depth-1 approved"><td class="comment column-comment has-row-actions column-primary"><p>' . $single_review['comment'] . '<br><b>Rating: ' . $single_review['rating'] . '</b></p></td></tr>';
					}
					$course_reviews_html = $course_reviews_html . '</tbody></table>';
				}
			}

			wp_register_script( 'katx_course_admin_js', KATX_COURSES_URL . '/assets/js/katx-course-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
			wp_enqueue_script( 'katx_course_admin_js' );
			
			wp_localize_script(
				'katx_course_admin_js',
				'course_data',
				array(
					'course_reviews_html' => $course_reviews_html,
					'liveLessonLink'      => KATX_CORE::$appointment_endpoint . 'signalz/api/v1/course/meeting',
					'lessonMinTimestamp'  => strtotime('12 hour'),
				)
			);
		}
	}

	public function change_position() {
		global $wp_meta_boxes;
		foreach ( self::$post_types as $post_type ) {
			if ( $post_type === get_current_screen()->post_type ) {
				if ( ! empty( $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'] ) ) {
					$comment_div = $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'];
					unset( $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'] );
					$wp_meta_boxes[ $post_type ]['acf_after_title']['high']['commentsdiv'] = $comment_div;
	
					$wp_meta_boxes[ $post_type ]['acf_after_title']['high'] = array_merge( array_splice( $wp_meta_boxes[ $post_type ]['acf_after_title']['high'], -1 ), $wp_meta_boxes[ $post_type ]['acf_after_title']['high'] );
				}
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

	public function save_comment( $comment_id, $comment_approved, $commentdata ) {
		if ( ! empty( $commentdata['comment_post_ID'] ) ) {
			$post_id = $commentdata['comment_post_ID'];
			$post    = get_post( $post_id );
			if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
				$comment_date = date( Katx_Core::$date_format, strtotime( $commentdata['comment_date'] ) );
				update_comment_meta( $comment_id, 'by', 'mentor' );
				update_comment_meta( $comment_id, 'type', 'telegram_notification' );
				KATX_CORE::process_telegram_comments( intval( $post_id ), intval( $commentdata['user_id'] ), $comment_date, $commentdata['comment_content'], 'Course' );
			}
		}
	}
}