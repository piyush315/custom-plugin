<?php
/**
 * Katx_Promocodes class.
 * Setup Katx_Promocodes for single article pages.
 *
 * @package katx-promocodes
 */

namespace KATX_PROMOCODES\Katx_Promocodes\Inc;

use KATX_PROMOCODES\Katx_Promocodes\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Promocodes
 */
class Katx_Promocodes {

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
	public static $post_types = array( 'promocodes' );

	/**
	 * Current edit postid in admin.
	 *
	 * @var int
	 */
	public static $edit_post_id = null;

	public $redis_data      = array();
	public $redis_post_data = null;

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
		add_filter('acf/validate_value/name=offerId',  array($this, 'katx_validate_unique_offerId'), 10, 4);
		add_filter('acf/validate_value/name=headline',  array($this, 'katx_validate_unique_headline'), 10, 4);

		add_filter('acf/validate_value/name=offer_start_time_epoch',  array($this, 'katx_validate_offer_start_date'), 10, 4);
		add_filter('acf/validate_value/name=offer_end_time',  array($this, 'katx_validate_offer_end_date'), 10, 4);

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		// add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		
	}
	function katx_validate_unique_offerId($valid, $value, $field, $input) {
		// Stop if validation has already failed
		if (!$valid) {
			return $valid;
		}
	
		// Get the post ID being edited
		$post_id = isset($_POST['post_ID']) ? $_POST['post_ID'] : null;
	
		// Check if the offerId already exists for the current post
		if ($post_id) {
			$current_offerId = get_post_meta($post_id, 'offerId', true);
	
			// If the offerId hasn't changed, skip validation
			if ($current_offerId === $value) {
				return $valid;
			}
		}
	
		// Check if the offerId already exists in the database (for other posts)
		global $wpdb;
		$exists = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'offerId' AND meta_value = %s AND post_id != %d",
			$value,
			$post_id
		));
	
		if ($exists) {
			return 'This Offer ID is already in use.';
		}
	
		return $valid;
	}
	
	
	function katx_validate_unique_headline($valid, $value, $field, $input) {
		// Stop if validation has already failed
		if (!$valid) {
			return $valid;
		}
	
		// Get the post ID being edited
		$post_id = isset($_POST['post_ID']) ? $_POST['post_ID'] : null;
	
		// Check if the headline already exists for the current post
		if ($post_id) {
			$current_headline = get_post_meta($post_id, 'headline', true);
	
			// If the headline hasn't changed, skip validation
			if ($current_headline === $value) {
				return $valid;
			}
		}
	
		// Check if the headline already exists in the database (for other posts)
		global $wpdb;
		$exists = $wpdb->get_var($wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'headline' AND meta_value = %s AND post_id != %d",
			$value,
			$post_id
		));
	
		if ($exists) {
			return 'This headline is already in use.';
		}
	
		return $valid;
	}

// Function to validate the Offer Start Date
function katx_validate_offer_start_date($valid, $value, $field, $input) {
    // Stop if validation has already failed
    if (!$valid) {
        return $valid;
    }

    // Get the Offer End Date from POST data
    $offer_end_date = isset($_POST['acf']['field_66e0625bf3791']) ? $_POST['acf']['field_66e0625bf3791'] : null;

    // Convert the Start Date and Current Date to comparable timestamps
    $start_date_timestamp = strtotime(str_replace('/', '-', $value)); // Assuming value is in d/m/Y
    $current_date_timestamp = strtotime(date('Y-m-d')); // Current date

    // Check if Offer Start Date is earlier than the current date
    if ($start_date_timestamp < $current_date_timestamp) {
        return 'The Offer Start Date cannot be earlier than the current date.';
    }

    // If Offer End Date is set, validate that Start Date is not after the End Date
    if ($offer_end_date) {
        $end_date_timestamp = strtotime(str_replace('/', '-', $offer_end_date));
        if ($start_date_timestamp > $end_date_timestamp) {
            return 'The Offer Start Date cannot be after the Offer End Date.';
        }

    }

    return $valid;
}

// Function to validate the Offer End Date
function katx_validate_offer_end_date($valid, $value, $field, $input) {
	//echo'<pre>'; print_r($_POST);
    // Stop if validation has already failed
    if (!$valid) {
        return $valid;
    }

    // Get the Offer Start Date from POST data
     $offer_start_date = isset($_POST['acf']['field_66e05dcef3790']) ? $_POST['acf']['field_66e05dcef3790'] : null;
    // Convert the End Date and Current Date to comparable timestamps
    $end_date_timestamp = strtotime(str_replace('/', '-', $value)); // Assuming value is in d/m/Y
    $current_date_timestamp = strtotime(date('Y-m-d')); // Current date

    // Check if Offer End Date is earlier than the current date
    if ($end_date_timestamp < $current_date_timestamp) {
        return 'The Offer End Date cannot be earlier than the current date.';
    }

    // If Offer Start Date is set, validate that End Date is not before the Start Date
    if ($offer_start_date) {
        $start_date_timestamp = strtotime(str_replace('/', '-', $offer_start_date));
        if ($end_date_timestamp < $start_date_timestamp) {
            return 'The Offer End Date cannot be before the Offer Start Date.';
        }
    }

    return $valid;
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

		// Create a tag in call taxonomy, so that a call can be linked to that tag.
		KATX_CORE::katx_create_term( $post->post_title, $post->post_name, 'media-promocodes' );

		$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );
		$custom_fields        = array();
		$offerId = get_post_meta( $post_id, 'offerId', true );
		$offer_category = get_post_meta( $post_id, 'offer_category', true );
		$custom_fields['offerId']      = $offerId;
		$custom_fields['offerCategory']      = $offer_category;
		$custom_fields['offerStartTimeEpoch']      = strtotime(get_post_meta( $post_id, 'offer_start_time_epoch', true ));
		$custom_fields['offerEndTimeEpoch']      = strtotime(get_post_meta( $post_id, 'offer_end_time', true ));
		$custom_fields['limitPerUser']      = intval(get_post_meta( $post_id, 'limit_per_user', true ));
		$custom_fields['headline']      = get_post_meta( $post_id, 'headline', true );
		$custom_fields['description']      = get_post_meta( $post_id, 'description', true );
		$custom_fields['offerType']      = get_post_meta( $post_id, 'offer_type', true );
		$custom_fields['offerTnC']      = get_post_meta( $post_id, 'offer_tnc', true );
		$custom_fields['offerIcon']      = get_post_meta( $post_id, 'offer_icon', true );
		$custom_fields['discount']      = strval(get_post_meta( $post_id, 'discount', true ));
		$custom_fields['discountUnit']      = get_post_meta( $post_id, 'discount_unit', true );
		$custom_fields['couponMentorId']      = get_current_user_id();
		$custom_fields['maxDiscount']      = intval(get_post_meta( $post_id, 'max_discount', true ));
		$custom_fields['minPurchaseAmount']      = intval(get_post_meta( $post_id, 'min_purchaseamount', true ));
		$custom_fields['discountType']      = 'flat';
		$custom_fields['offersequence']      = intval(get_post_meta( $post_id, 'offersequence', true ));

		$redis_data = array_merge( $custom_fields, $default_field_values );
		

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			$mentor_id           = $post->post_author;
			// $result = Katx_Core::set( 'signalz:offer:' . $post->post_author . ':' . $offerId , wp_json_encode( $redis_data ) );
			$result = Katx_Core::set( 'signalz:offer:' . $offer_category  . ':' . $offerId , wp_json_encode( $redis_data ) );

		}

	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:promocodes:' . $post->post_author . ':' . $post_id );

			// delete the tag in call taxonomy.
			$get_term_detail = get_term_by( 'slug', $post->post_name, 'media-promocodes' );
			if ( ! empty( $get_term_detail->term_id ) ) {
				$term_id = intval( $get_term_detail->term_id );
				KATX_CORE::katx_delete_term( $term_id, 'media-promocodes' );
			}
		}
	}

	public function enqueue_admin_style() {
		// if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
		// 	wp_register_script( 'katx_subscription_admin_js', KATX_PROMOCODES_URL . '/assets/js/katx-subscription-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
		// 	wp_enqueue_script( 'katx_subscription_admin_js' );
		// }
	}

	// public function change_position() {
	// 	global $wp_meta_boxes;
	// 	foreach ( self::$post_types as $post_type ) {
	// 		if ( $post_type === get_current_screen()->post_type ) {
	// 			$tag_div = $wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ];
	// 			$cat_div = $wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ];
	// 			unset( $wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ] );
	// 			unset( $wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ] );
		
	// 			$wp_meta_boxes[ $post_type ]['side']['core'][ 'tagsdiv-' . $post_type . '-tags' ] = $tag_div;
	// 			$wp_meta_boxes[ $post_type ]['side']['core'][ $post_type . 'div' ]                = $cat_div;
	// 		}
	// 	}
	// }

	public function remove_bulk_actions_input( $actions ) {
		return array();
	}

	public function remove_count( $views ) {
		foreach ( $views as $index => $view ) {
			$views[ $index ] = preg_replace( '/ <span class="count">\([0-9]+\)<\/span>/', '', $view );
		}
	
		return $views;
	}

	public function add_subscription_count_column( $column, $post_id ) {
		switch ( $column ) {
			case 'meta_fields__pcm__active_subscription_count':
				printf( '<span class="total_votes active_subscription_count" data-id="%d">Get subscription count</span>', esc_attr( $post_id ) );
				break;
		}
	}

	public function get_active_subscription_count() {
		if (
			isset( $_POST['post_id'] ) &&
			! empty( $_POST['post_id'] )
		) {
			$post_id = sanitize_text_field( $_POST['post_id'] );
			$post    = get_post( $post_id );

			$active_subscription_count = 0;
			$custom_query              = array( 'FT.AGGREGATE', 'user-subscriptions-idx', '@mentorId:[' . $post->post_author . ' ' . $post->post_author . '] @status:{active}', 'LOAD', '1', '@subscriptionId', 'GROUPBY', '1', '@subscriptionId', 'REDUCE', 'COUNT', '0', 'as', 'num' );
			$post_redis_data           = Katx_Core::get( '', $custom_query );
			if (
				is_array( $post_redis_data )
				&& 0 < count( $post_redis_data )
				&& 0 < intval( $post_redis_data[0] )
			) {
				unset( $post_redis_data[0] );
				foreach ( $post_redis_data as $single_subscription_data ) {
					if (
						is_array( $single_subscription_data )
						&& 3 < count( $single_subscription_data )
						&& ! empty( $single_subscription_data[1] )
						&& ! empty( $single_subscription_data[3] )
						&& intval( $post_id ) === intval( $single_subscription_data[1] )
					) {
						$active_subscription_count = intval( $single_subscription_data[3] );
						break;
					}
				}
			}

			update_post_meta( $post_id, 'active_subscription_count', $active_subscription_count );

			echo wp_kses_post(
				wp_send_json(
					array(
						'active_subscription_count' => $active_subscription_count,
						'content_data'              => $post_redis_data,
					) 
				) 
			);
		}
	}

	public function disable_subscription( $post_id ) {
		//update_post_meta( $post_id, 'is_active', 'No' );
		$this->prepare_data( $post_id );
	}

	public function disable_subscriptions( $user_id ) {
		$post_ids = KATX_CORE::get_user_subscriptions( $user_id );
		if ( is_array( $post_ids ) && 0 < count( $post_ids ) ) {
			foreach ( $post_ids as $post_id ) {
				$this->disable_subscription( $post_id );
			}
		}
	}


}
