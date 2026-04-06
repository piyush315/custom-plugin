<?php
/**
 * Katx_Contents class.
 * Setup Katx_Contents for single article pages.
 *
 * @package katx-contents
 */

namespace KATX_CONTENTS\Katx_Contents\Inc;

use KATX_CONTENTS\Katx_Contents\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Contents
 */
class Katx_Contents {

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
	public static $post_types = array( 'article', 'photo', 'audio', 'video', 'image-carousel', 'document');

	public $new_post = 'no';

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
		add_action( 'acf/save_post', array( $this, 'prepare_data_glossary' ), 10, 1 );			
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		// add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
			add_action( 'manage_' . $posttype . '_posts_custom_column', array( $this, 'get_engagement_columns' ), 10, 2 );
		}
		add_action( 'wp_ajax_get_total_engagement_count', array( $this, 'get_total_engagement_count' ) );
		add_action( 'wp_ajax_nopriv_get_total_engagement_count', array( $this, 'get_total_engagement_count' ) );	
		add_filter('acf/validate_value/name=document_url', array( $this, 'custom_validate_pdf_url' ), 10, 4);
		add_filter('acf/validate_value/name=photo_url', array( $this, 'custom_validate_photo_url' ), 10, 4);		
		add_filter('acf/validate_value/name=video_url', array( $this, 'custom_validate_video_url' ), 10, 4);
		add_filter('acf/validate_value/name=audio_url', array( $this, 'custom_validate_audio_url' ), 10, 4);
		add_filter('acf/validate_value/name=image_url', array( $this, 'validate_image_url') , 10, 4);		
		add_filter('upload_mimes', array( $this, 'custom_mime_types' ) );
		add_action('admin_init', array( $this, 'restrict_glossary_post_type' ) );
		add_action('admin_notices', array( $this, 'show_upload_error_message' ) );
		add_filter('wp_handle_upload_prefilter', array( $this, 'validate_document_featured_image' ));	
		
		add_action( 'add_meta_boxes', array( $this, 'add_comment_meta_box' ) );	
		
	}
	function validate_image_url($valid, $value, $field, $input) {
		// Bail early if value is already invalid.
		if( !$valid ) {
			return $valid;
		}
	
		// Define allowed extensions
		$allowed_extensions = array('jpg', 'jpeg', 'png');
	
		// Get the URL path information
		$url_path = parse_url($value, PHP_URL_PATH);
	
		// Get the file extension
		$extension = pathinfo($url_path, PATHINFO_EXTENSION);
	
		// Check if the extension is allowed
		if( !in_array(strtolower($extension), $allowed_extensions) ) {
			$valid = 'Only JPEG, JPG, and PNG files are allowed in this image carousel.';
		}
	
		// Return the validation result
		return $valid;
	}

	function custom_validate_audio_url($valid, $value, $field, $input) {
		// If the value is empty, it's valid
		if (empty($value)) {
			return $valid;
		}
	
		// Allowed extensions
		$allowed_extensions = ['mp3', 'wav', 'm4a'];
	
		// Get the file extension
		$file_extension = pathinfo($value, PATHINFO_EXTENSION);
	
		// Check if the extension is allowed
		if (!in_array(strtolower($file_extension), $allowed_extensions)) {
			$valid = 'Only MP3, WAV, and M4A formats are allowed.';
		}
	
		return $valid;
	}



	function custom_validate_video_url($valid, $value, $field, $input) {
		// If the value is empty, it's valid
		if (empty($value)) {
			return $valid;
		}
	
		// Allowed extensions
		$allowed_extensions = ['mp4'];
	
		// Get the file extension
		$file_extension = pathinfo($value, PATHINFO_EXTENSION);
	
		// Check if the extension is allowed or if it's a YouTube URL
		if (!in_array(strtolower($file_extension), $allowed_extensions) && !($this->is_youtube_url($value))) {
			$valid = 'Only MP4 formats or YouTube URLs are allowed.';
		}
	
		return $valid;
	}
	
	// Function to check if the URL is a valid YouTube link
	public function is_youtube_url($url) {
		$pattern = '/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\/.+$/';
		return preg_match($pattern, $url);
	}
	

	

	function validate_document_featured_image($file) {
		// Allowed file types
		$allowed_file_types = array('image/jpeg', 'image/png', 'application/pdf');
	
		// Get the post ID from the request
		$post_id = isset($_REQUEST['post_id']) ? (int) $_REQUEST['post_id'] : 0;
	
		// Get the post type of the post being edited
		$post_type = get_post_type($post_id);
	
		// Check if the post type is 'document'
		if ($post_type === 'document') {
			// Get the file type of the uploaded file
			$file_type = $file['type'];
	
			// Check if the file type is not allowed
			if (!in_array($file_type, $allowed_file_types)) {
				// Set an error message
				$file['error'] = 'Invalid file type. Only JPG, PNG, and PDF files are allowed for the featured image.';
			}
		}
	
		return $file;
	}


	function custom_validate_document_upload_for_document_post_type2($file) {
		error_log('Upload filter called'); // Debug line
		// ...rest of the code
	}

	function show_upload_error_message() {
		if (isset($_POST['post_type']) && $_POST['post_type'] == 'document' && !empty($_FILES['upload']['error'])) {
			echo '<div class="error"><p>' . $_FILES['upload']['error'] . '</p></div>';
		}
	}


	function custom_mime_types($mimes) {
		if ( ! isset( $mimes['mp4'] ) ) {
			$mimes['mp4'] = 'video/mp4';
			$mimes['mov'] = 'video/quicktime';
		}
		return $mimes;
	}


	

	// Custom validation rule for PDF URLs
function custom_validate_pdf_url( $valid, $value, $field, $input ) {
    // Check if the URL ends with .pdf
    if ( ! empty( $value ) && ! preg_match( '/\.pdf$/i', $value ) ) {
        $valid = 'URL should be a PDF file.';
    }
	
    return $valid;
}


function custom_validate_photo_url( $valid, $value, $field, $input ) {
    // Check if the URL ends with .pdf
	if ( ! empty( $value ) && ! preg_match( '/\.(jpg|jpeg|png)$/i', $value ) ) {
        $valid = 'URL should be a JPG, JPEG, or PNG file.';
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


	public function restrict_glossary_post_type() {
		if (is_admin()) {
			global $typenow;
	
			$current_user = wp_get_current_user();
			$mentor_type = get_user_meta($current_user->ID, 'only_for_admin_mentor_type', true);
	
			// Check if the user is an admin or has mentor_type 'content_creator'
			$is_allowed_user = current_user_can('administrator') || ($mentor_type === 'content_creator');
	
			// Redirect non-allowed users away from glossary post type pages
			if ($typenow == 'glossary' && !$is_allowed_user) {
				wp_redirect(admin_url());
				exit;
			}
	
			// Remove glossary post type from the admin menu for non-allowed users
			if (!$is_allowed_user) {
				remove_menu_page('edit.php?post_type=glossary');
			}
		}
	}

	public function prepare_data_glossary( $post_id ) {
		// Check if the post type is 'glossary'
		if ( get_post_type( $post_id ) !== 'glossary' ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );

		if ( is_null( $post ) ) {
			return;
		}

		$object_post_id = get_field('link_to_exist_post', $post_id);

		//$link_url = htmlspecialchars_decode(strip_tags(trim(get_permalink($object_post_id))));
		$name = htmlspecialchars_decode(strip_tags(trim(get_the_title($post_id))));
		$description =htmlspecialchars_decode(strip_tags(trim(get_field('short_description',$post_id))));

		$json_data_array = array(
			"name" => $name,
			"description" => $description,			
			"contentId" => $object_post_id,
			"contentType" => get_post_type( $object_post_id )
		);

		// Convert the associative array to a JSON string
		$json_data = json_encode($json_data_array);

		$redis_key = 'signalz:glossary';

		$score = $post_id;

		// Check the type of the existing key
$existing_key_type_query = array('TYPE', $redis_key);
$existing_key_type = Katx_Core::get('', $existing_key_type_query);

if ($existing_key_type !== 'none' && $existing_key_type !== 'zset') {
    // Delete the existing key if it is not a sorted set
    $delete_key_query = array('DEL', $redis_key);
    Katx_Core::get('', $delete_key_query);
}

// Redis query to add the JSON data to the sorted set
$custom_query = array('ZADD', $redis_key, $score, $json_data);



$result = Katx_Core::get('', $custom_query);

// Check the result and provide detailed error information
if ($result === false) {
    echo 'Failed to store data. Please check the Redis server or the query.';
} else {
    echo 'Data stored successfully.';
}

	
		// Your code for the 'glossary' post type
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

		$new_post = get_post_meta( $post_id, '_new_post', true );
		if ( empty( $new_post ) ) {
			$this->new_post = 'yes';
		}

		$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );
		$custom_fields        = array();

		$count_likes = get_post_meta( $post_id, 'count_likes', true );
		$count_comments = 	get_post_meta( $post_id, 'count_comments', true );
		$count_bookmarked = get_post_meta( $post_id, 'count_bookmarked', true );

		if ( empty( $count_likes ) ) {
			update_post_meta( $post_id, 'count_likes', 0 );
		}
		if ( empty( $count_comments ) ) {
			update_post_meta( $post_id, 'count_comments', 0 );
		}
		if ( empty( $count_bookmarked ) ) {
			update_post_meta( $post_id, 'count_bookmarked', 0 );
		}

		switch ( $post->post_type ) {
			case 'article':
				$custom_fields['contentType'] = 'Article';
				break;
			case 'audio':
				$custom_fields['contentType']   = 'Audio';
				$custom_fields['audioDuration'] = intval(get_post_meta( $post_id, 'audio_duration', true ));
				$custom_fields['audioDurationUnit'] = get_post_meta( $post_id, 'audio_duration_unit', true );
				$custom_fields['audioUrl']      = get_post_meta( $post_id, 'audio_url', true );
				$custom_fields['audioUploaded'] = get_field( 'upload_audio', $post_id );
				$attach_type                    = get_field( 'attach_audio', $post_id );
				if ( 'Add Audio URL' === $attach_type ) {
					$custom_fields['contentUrl'] = $custom_fields['audioUrl'];
				} else {
					$custom_fields['contentUrl'] = $custom_fields['audioUploaded'];
				}
				unset( $custom_fields['audioUrl'] );
				unset( $custom_fields['audioUploaded'] );
				break;
				case 'document':			
				$custom_fields['contentType']    = 'Document';				
				$custom_fields['documentURL']       = get_post_meta( $post_id, 'document_url', true );
				$custom_fields['documentUploaded']  = get_field( 'upload_document', $post_id );
				$attach_type                     = get_field( 'attach_document', $post_id );
				if ( 'Add Document Url' === $attach_type ) {
					$custom_fields['contentUrl'] = $custom_fields['documentURL'];
				} else {
					$custom_fields['contentUrl'] = $custom_fields['documentUploaded'];
				}
				unset( $custom_fields['documentURL'] );
				unset( $custom_fields['documentUploaded'] );
				break;
			case 'photo':
				$is_profile_photo    = 0;
				$db_is_profile_photo = get_field( 'my_profile_image', $post_id );
				if ( is_array( $db_is_profile_photo ) && 0 < count( $db_is_profile_photo ) ) {
					$is_profile_photo = 1;
				}
				$custom_fields['contentType']    = 'Image';
				$custom_fields['isProfileImage'] = $is_profile_photo;
				$custom_fields['photoUrl']       = get_post_meta( $post_id, 'photo_url', true );
				$custom_fields['photoUploaded']  = get_field( 'upload_photo', $post_id );
				$attach_type                     = get_field( 'attach_photo', $post_id );
				if ( 'Add Photo Url' === $attach_type ) {
					$custom_fields['contentUrl'] = $custom_fields['photoUrl'];
				} else {
					$custom_fields['contentUrl'] = $custom_fields['photoUploaded'];
				}
				unset( $custom_fields['photoUrl'] );
				unset( $custom_fields['photoUploaded'] );
				break;
			case 'video':
				$my_profile_video    = 0;
				$db_my_profile_video = get_field( 'my_profile_video', $post_id );
				if ( is_array( $db_my_profile_video ) && 0 < count( $db_my_profile_video ) ) {
					$my_profile_video = 1;
				}
				$custom_fields['contentType']    = 'Video';
				$custom_fields['isProfileVideo'] = $my_profile_video;
				$custom_fields['videoDuration']  = intval(get_post_meta( $post_id, 'video_duration', true ));
				$custom_fields['videoDurationUnit']  = get_post_meta( $post_id, 'video_duration_unit', true );
				$custom_fields['videoUrl']       = get_post_meta( $post_id, 'video_url', true );
				$custom_fields['videoUploaded']  = get_field( 'upload_video', $post_id );
				$attach_type                    = get_field( 'attach_video', $post_id );
				if ( 'Add Video URL' === $attach_type ) {
					$custom_fields['contentUrl'] = $custom_fields['videoUrl'];
				} else {
					$custom_fields['contentUrl'] = $custom_fields['videoUploaded'];
				}
				unset( $custom_fields['videoUrl'] );
				unset( $custom_fields['videoUploaded'] );
				break;
			case 'image-carousel':
				$is_profile_photo    = 0;
				$db_is_profile_photo = get_field( 'my_profile_image', $post_id );
				if ( is_array( $db_is_profile_photo ) && 0 < count( $db_is_profile_photo ) ) {
					$is_profile_photo = 1;
				}
				$custom_fields['contentType']    = 'Carousal';
				$custom_fields['isProfileImage'] = $is_profile_photo;

				$images = get_field( 'add_images', $post_id );
				$final_images = array();
				if ( is_array( $images ) && 0 < count( $images ) ) {
					foreach( $images as $key => $value ) {
						$image_src = ( ! empty( $value['upload_image'] ) ) ? $value['upload_image'] : $value['image_url'];
						$final_images[] = array(
							'imageId' => $key,
							'order' => $key,
							'contentUrl' => $image_src,
							'caption' => $value['image_caption'],
						);
					}
				}
				$custom_fields['images'] = $final_images;

				$custom_fields['featuredImageCaption'] = get_post_meta( $post_id, 'featured_image_caption', true );
				break;
		}

		$custom_fields['featured'] = 0;
		$is_featured = get_field( 'featured', $post_id );
		if ( ! empty( $is_featured ) && is_array( $is_featured ) && ! empty( $is_featured[0] ) && 'Yes' === $is_featured[0] ) {
			$custom_fields['featured'] = 1;
		}

		$custom_fields['engagementAllowed'] = KATX_CORE::get_engagement_status( $post_id );

		$content_type = get_post_meta( $post_id, 'content_type', true );
		$custom_fields['typeContent'] = ( ! empty( $content_type ) ) ? $content_type : '';

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$telegram_supported_content_types = array(
				'article' => 'Article',
				'video' => 'Video',
				'photo' => 'Image',
				'image-carousel' => 'Image Carousel',
			);
			if ( 'yes' === $this->new_post && isset( $telegram_supported_content_types[$post->post_type] ) ) {
				$mentor_name = KATX_CORE::$current_user_details['extra_details']['full_name'];
				$message = 'RA <b>' . $mentor_name . '</b> has posted a <b>' . $telegram_supported_content_types[$post->post_type] . '</b> with title <b>' . $redis_data['title'] . '</b>';
				KATX_CORE::process_telegram_message( $message, $redis_data['mentorId'], $redis_data['subscription'] );
			}

			$result = Katx_Core::set( 'mentor:content:' . $post->post_author . ':' . $post_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}

			if ( 'yes' === $this->new_post ) {
				update_post_meta( $post_id, '_new_post', 'no' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:content:' . $post->post_author . ':' . $post_id );
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			$post_id = '';
			$mentor_id = get_current_user_id();
			$all_comments_endpoint = KATX_CORE::$appointment_endpoint . 'signalz/api/v1/feeds/data/comments/';
			$single_comments_endpoint = KATX_CORE::$appointment_endpoint . 'signalz/api/v1/feeds/data/comment';
			if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
				$post_id = $this->get_edit_post_id();
			}

			// Test article and test mentor ids.
			// $post_id = 13085;
			// $mentor_id = 16;

			wp_register_script( 'katx_content_admin_js', KATX_CONTENTS_URL . '/assets/js/katx-content-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
			wp_enqueue_script( 'katx_content_admin_js' );
			wp_localize_script(
				'katx_content_admin_js',
				'content_details',
				array(
					'postID' => intval( $post_id ),
					'allCommentsEndpoint' => $all_comments_endpoint,
					'singleCommentsEndpoint' => $single_comments_endpoint,
					'mentorId' => $mentor_id,
					'mentorName' => Katx_Core::$current_user_details['extra_details']['full_name'],
					'mentorImage' => Katx_Core::$current_user_details['extra_details']['profile_image'],
				)
			);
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

	public function get_engagement_columns( $column, $post_id ) {
		global $typenow;
		switch ( $column ) {
			case 'meta_fields__pcm__count_likes':
				printf( '<span class="total_votes total_engagement" data-id="%d" data-type="likes" data-post="%s">Get total likes</span>', esc_attr( $post_id ), esc_attr( $typenow ) );
				break;
			case 'meta_fields__pcm__count_comments':
				printf( '<span class="total_votes total_engagement" data-id="%d" data-type="comments" data-post="%s">Get total comments</span>', esc_attr( $post_id ), esc_attr( $typenow ) );
				break;
			case 'meta_fields__pcm__count_bookmarked':
				printf( '<span class="total_votes total_engagement" data-id="%d" data-type="bookmarks" data-post="%s">Get total bookmarks</span>', esc_attr( $post_id ), esc_attr( $typenow ) );
				break;
		}
	}

	public function get_total_engagement_count() {
		if (
			isset( $_POST['post_id'] ) &&
			! empty( $_POST['post_id'] )
			&& isset( $_POST['engagement_type'] )
			&& ! empty( $_POST['engagement_type'] )
			&& isset( $_POST['post_type'] )
			&& ! empty( $_POST['post_type'] )
		) {
			$post_id    = sanitize_text_field( $_POST['post_id'] );
			$post_type  = sanitize_text_field( $_POST['post_type'] );
			$post       = get_post( $post_id );

			$engagement_type    = sanitize_text_field( $_POST['engagement_type'] );
			$count = 0;
			if ( 'likes' === $engagement_type ) {
				$meta_key = 'count_likes';
				$custom_query = array( 'JSON.GET', 'mentor:content:'.$post->post_author.':'.$post_id, '$.like' );
				$post_redis_data = Katx_Core::get( '', $custom_query );
				if ( ! empty( $post_redis_data ) ) {
					$post_redis_data = str_replace( array( '[',']' ), array( '', '' ), $post_redis_data );
					$count = $post_redis_data;
				}
			} else if ( 'comments' === $engagement_type ) {
				$meta_key = 'count_comments';
				$custom_query = array( 'JSON.GET', 'mentor:content:'.$post->post_author.':'.$post_id, '$.commentCount' );
				$post_redis_data = Katx_Core::get( '', $custom_query );
				if ( ! empty( $post_redis_data ) ) {
					$post_redis_data = str_replace( array( '[',']' ), array( '', '' ), $post_redis_data );
					$count = $post_redis_data;
				}
			} else {
				$meta_key = 'count_bookmarked';
				$custom_query = array( 'JSON.GET', 'mentor:content:'.$post->post_author.':'.$post_id, '$.bookmarked' );
				$post_redis_data = Katx_Core::get( '', $custom_query );
				if ( ! empty( $post_redis_data ) ) {
					$post_redis_data = str_replace( array( '[',']' ), array( '', '' ), $post_redis_data );
					$count = $post_redis_data;
				}
			}

			update_post_meta( $post_id, $meta_key, $count );

			echo wp_kses_post(
				wp_send_json(
					array(
						'engagement_type' => $engagement_type,
						'count' => $count,
						'content_data' => $post_redis_data
					) 
				) 
			);
		}
	}

	public function add_comment_meta_box( $post_type ) {
		// Limit meta box to certain post types.
		$post_types = self::$post_types;

		if ( in_array( $post_type, $post_types, true ) ) {
			add_meta_box(
				'content_comments',
				'Comments',
				array( $this, 'render_comment_meta_box_content' ),
				$post_type,
				'advanced',
				'high'
			);
		}
	}

	function get_edit_post_id() {
		$post_id = null;
		global $post;

		if ( ! empty( $post->ID ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			$post_id = $post->ID;
		}

		return $post_id;
	}

	public function render_comment_meta_box_content( $post ) {
		include_once KATX_CONTENTS_PATH . '/inc/templates/comments/comments.php';
	}
}
