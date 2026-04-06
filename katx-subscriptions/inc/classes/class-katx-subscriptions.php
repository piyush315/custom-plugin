<?php
/**
 * Katx_Subscriptions class.
 * Setup Katx_Subscriptions for single article pages.
 *
 * @package katx-subscriptions
 */

namespace KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc;

use KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Subscriptions
 */
class Katx_Subscriptions {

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
	public static $post_types = array( 'subscriptions' );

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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		// add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		add_action( 'acf/prepare_field', array( $this, 'my_acf_render_field' ) );
		add_action( 'manage_subscriptions_posts_custom_column', array( $this, 'add_subscription_count_column' ), 10, 2 );
		add_action( 'wp_ajax_get_active_subscription_count', array( $this, 'get_active_subscription_count' ) );
		add_action( 'wp_ajax_nopriv_get_active_subscription_count', array( $this, 'get_active_subscription_count' ) );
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

	public function my_acf_render_field( $field ) {
		$post_id = $this->get_edit_post_id();
		if ( ! empty( $field['_name'] ) && 'select_telegram_channels' === $field['_name'] ) {
			$user_id                  = get_current_user_id();
			$mentor_telegram_channels = KATX_CORE::get_telegram_channels( $user_id );
			if ( is_array( $mentor_telegram_channels ) && 0 < count( $mentor_telegram_channels ) ) {
				$field['choices'] = $mentor_telegram_channels;
			}
		}

		if (
			! is_null( $post_id )
			&& ! empty( $field['type'] )
			&& 'radio' === $field['type']
			&& 'bucket_subscription' === $field['_name']
		) {
			$field['class'] = 'might_disable call_element_disable';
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

		// Create a tag in call taxonomy, so that a call can be linked to that tag.
		KATX_CORE::katx_create_term( $post->post_title, $post->post_name, 'media-subscription' );

		$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );
		$custom_fields        = array();

		$active_subscription_count = get_post_meta( $post_id, 'active_subscription_count', true );

		if ( empty( $active_subscription_count ) ) {
			update_post_meta( $post_id, 'active_subscription_count', 0 );
		}

		$default_field_values['subscriptionId'] = $default_field_values['contentId'];
		$default_field_values['name']           = $default_field_values['title'];
		$default_field_values['image']          = $default_field_values['featuredImage'];

		unset( $default_field_values['category'] );

		$specialities       = array();
		$specialities_count = get_post_meta( $post_id, 'specialities', true );
		if ( ! empty( $specialities_count ) && 0 < intval( $specialities_count ) ) {
			$specialities_count = intval( $specialities_count );
			for ( $i = 0;$i < $specialities_count;$i++ ) {
				$specialities[] = get_post_meta( $post_id, 'specialities_' . $i . '_add_speciality', true );
			}
		}

		$features       = array();
		$features_count = get_post_meta( $post_id, 'features', true );
		if ( ! empty( $features_count ) && 0 < intval( $features_count ) ) {
			$features_count = intval( $features_count );
			for ( $i = 0;$i < $features_count;$i++ ) {
				$features[] = get_post_meta( $post_id, 'features_' . $i . '_add_feature', true );
			}
		}

		$combinations       = array();
		$combinations_count = get_post_meta( $post_id, 'combinations', true );
		if ( ! empty( $combinations_count ) && 0 < intval( $combinations_count ) ) {
			$combinations_count = intval( $combinations_count );
			for ( $i = 0;$i < $combinations_count;$i++ ) {
				$allowed_count = get_post_meta( $post_id, 'combinations_' . $i . '_allowed_count', true );
				if ( ! empty( $allowed_count ) ) {
					$allowed_count = intval( $allowed_count );
				} else {
					$allowed_count = '';
				}

				$ask_mentor_allowed = get_post_meta( $post_id, 'combinations_' . $i . '_ask_mentor_allowed', true );
				if ( is_array( $ask_mentor_allowed ) && ! empty( $ask_mentor_allowed[0] ) && 'Yes' === $ask_mentor_allowed[0] ) {
					$ask_mentor_allowed = 'Yes';
				} else {
					$ask_mentor_allowed = 'No';
				}

				$discount       = get_field( 'combinations_' . $i . '_discount', $post_id );
				$discount_final = 0;
				if ( ! empty( $discount ) ) {
					$discount_final = intval( $discount );
				}

				$combinations[ $i ] = array(
					'combinationId'    => $i,
					'combinationName'  => get_post_meta( $post_id, 'combinations_' . $i . '_combination_name', true ),
					'price'            => intval( get_post_meta( $post_id, 'combinations_' . $i . '_price', true ) ),
					'order'            => intval( get_post_meta( $post_id, 'combinations_' . $i . '_order', true ) ),
					'duration'         => intval( get_post_meta( $post_id, 'combinations_' . $i . '_duration', true ) ),
					'durationUnit'     => get_post_meta( $post_id, 'combinations_' . $i . '_duration_unit', true ),
					'description'      => wpautop( get_post_meta( $post_id, 'combinations_' . $i . '_description', true ) ),
					'allowed_count'    => $allowed_count,
					'askMentorAllowed' => $ask_mentor_allowed,
					'allowedQuestions' => intval( get_post_meta( $post_id, 'combinations_' . $i . '_allowed_questions', true ) ),
					'discount'         => $discount_final,
					'discount_unit'    => get_field( 'combinations_' . $i . '_discount_unit', $post_id ),

				);
			}
		}

		$rating = get_post_meta( $post_id, 'rating', true );
		$rating = ( ! empty( $rating ) ) ? floatval( $rating ) : '';

		$order = get_post_meta( $post_id, 'order', true );
		$order = ( ! empty( $order ) ) ? intval( $order ) : 0;

		$allowed_calls = get_post_meta( $post_id, 'allowed_calls', true );
		$allowed_calls = ( ! empty( $allowed_calls ) ) ? $allowed_calls : '';

		$capital_required = get_post_meta( $post_id, 'capital_required', true );
		$capital_required = ( ! empty( $capital_required ) ) ? intval( $capital_required ) : '';

		$custom_fields['segments'] = array();
		$segments                  = get_field( 'allowed_segments', $post_id );
		foreach ( $segments as $single_segment ) {
			$custom_fields['segments'][] = html_entity_decode( $single_segment );
		}

		$basket_type       = get_field( 'bucket_subscription', $post_id );
		$basket_type_final = 1;
		if ( 'Yes' === $basket_type ) {
			$basket_type_final = 0;
		} elseif ( 'Basket' === $basket_type ) {
			$basket_type_final = 2;
		} elseif ( 'PWTP' === $basket_type ) {
			$basket_type_final = 3;
		}

		$selected_telegram_channel_ids = get_field( 'select_telegram_channels', $post_id );
		if ( is_array( $selected_telegram_channel_ids ) && 0 < count( $selected_telegram_channel_ids ) ) {
			$selected_telegram_channel_ids = array_map( 'intval', $selected_telegram_channel_ids );
		} else {
			$selected_telegram_channel_ids = '';
		}

		$custom_fields['specialities'] = $specialities;
		$custom_fields['features']     = $features;
		$custom_fields['combinations'] = $combinations;
		$custom_fields['description']  = wpautop( get_post_meta( $post_id, 'plan_description', true ) );
		$custom_fields['order']        = $order;
		// $custom_fields['billingCycle']  = get_post_meta( $post_id, 'billing_cycle', true );
		$custom_fields['rating']             = $rating;
		$custom_fields['bestSeller']         = get_field( 'bestseller', $post_id );
		$custom_fields['basketType']         = $basket_type_final;
		$custom_fields['isActive']           = get_field( 'is_active', $post_id );
		$custom_fields['calls']              = $allowed_calls;
		$custom_fields['callFrequency']      = get_post_meta( $post_id, 'call_frequency', true );
		$custom_fields['capitalReq']         = $capital_required;
		$custom_fields['avgStopLoss']        = get_post_meta( $post_id, 'average_stop_loss', true );
		$custom_fields['callType']           = get_field( 'call_type', $post_id );
		$custom_fields['telegramChannelIds'] = $selected_telegram_channel_ids;
		$custom_fields['w_e_segmentId']      = get_post_meta( $post_id, 'webengage_segment_id', true );

		$default_field_values['contentBody']['content'] = wpautop( get_post_meta( $post_id, 'plan_description', true ) );

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			$mentor_id           = $post->post_author;
			$subscription_status = get_field( 'is_active', $post_id );

			// Create webengage segment for the subscription.
			if ( empty( $redis_data['w_e_segmentId'] ) && 'Yes' === $subscription_status ) {
				$webengage_segment_id = $this->create_webengage_segment( $mentor_id, $post_id, $subscription_status );
				if ( false !== $webengage_segment_id ) {
					$redis_data['w_e_segmentId'] = $webengage_segment_id;
					update_post_meta( $post_id, 'webengage_segment_id', $webengage_segment_id );
				}
			}

			$redis_data = apply_filters( 'katx_redis_data', $redis_data, $post_id );

			$result = Katx_Core::set( 'mentor:subscription:' . $post->post_author . ':' . $post_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:subscription:' . $post->post_author . ':' . $post_id );

			// delete the tag in call taxonomy.
			$get_term_detail = get_term_by( 'slug', $post->post_name, 'media-subscription' );
			if ( ! empty( $get_term_detail->term_id ) ) {
				$term_id = intval( $get_term_detail->term_id );
				KATX_CORE::katx_delete_term( $term_id, 'media-subscription' );
			}
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			wp_register_script( 'katx_subscription_admin_js', KATX_SUBSCRIPTIONS_URL . '/assets/js/katx-subscription-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
			wp_enqueue_script( 'katx_subscription_admin_js' );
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
		update_post_meta( $post_id, 'is_active', 'No' );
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

	public function create_webengage_segment( $mentor_id, $subscription_id, $subscription_status ) {
		$subscription_status  = 'active';
		$webengage_segment_id = false;

		$url      = KATX_CORE::$webengage_endpoint;
		$api_data = array(
			'name'            => 'mentor-' . $subscription_id, 
			'behavior'        => array(
				'logicalOperator' => 'AND', 
				'events'          => array(
					array(
						'eventName'   => 'subscription_state', 
						'function'    => 'COUNT', 
						'attribute'   => '1', 
						'operandType' => 'number', 
						'category'    => 'application', 
						'operator'    => 'GT', 
						'values'      => array(
							'0', 
						), 
						'filters'     => array(
							'expressions'     => array(
								array(
									'attribute'         => 'state', 
									'operator'          => 'EQ', 
									'type'              => 'string', 
									'values'            => array(
										$subscription_status, 
									), 
									'attributeCategory' => 'custom', 
								), 
								array(
									'attribute'         => 'subscriptionId', 
									'operator'          => 'EQ', 
									'type'              => 'string', 
									'values'            => array(
										(string) $subscription_id, 
									), 
									'attributeCategory' => 'custom', 
								), 
							), 
							'logicalOperator' => 'AND', 
						), 
					), 
				), 
			), 
			'status'          => 'ACTIVE', 
			'logicalOperator' => 'AND', 
		); 
			
		$response = wp_remote_post(
			$url,
			array(
				'method'  => 'POST',
				'timeout' => 30, // phpcs:ignore
				'body'    => wp_json_encode( $api_data ),
			)
		);

		$retrieved = '';
		if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
			$retrieved = json_decode( wp_remote_retrieve_body( $response ), true );
			if (
				! empty( $retrieved['success'] )
				&& 1 === intval( $retrieved['success'] )
				&& is_array( $retrieved['data'] )
				&& 0 < count( $retrieved['data'] )
				&& ! empty( $retrieved['data']['response']['data']['trafficSegmentData']['id'] )
			) {
				$webengage_segment_id = $retrieved['data']['response']['data']['trafficSegmentData']['id'];
			}
		}

		return $webengage_segment_id;
	}
}
