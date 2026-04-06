<?php
/**
* Katx_Events class.
* Setup Katx_Events for single article pages.
*
* @package katx-events
*/

namespace KATX_BULK_EVENTS\Katx_Bulk_Events\Inc;

use KATX_BULK_EVENTS\Katx_Bulk_Events\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
* Class Katx_Events
*/
class Katx_Bulk_Events {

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
public static $post_types = array( 'global_events' );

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
	add_action( 'admin_menu', array( $this, 'check_for_new_questions' ) );
	//add_filter('acf/validate_value/name=hero_text', 'my_acf_validate_value', 10, 4);
}




public function my_acf_validate_value( $valid, $value, $field, $input_name ) {

    // Bail early if value is already invalid.
    if( $valid !== true ) {
        return $valid;
    }

    // Prevent value from saving if it contains the companies old name.
    if( is_string($value) && strpos($value, 'Old Company Name') !== false ) {
        return __( 'Please remove mention of "Old Company Name".' );
    }
    return $valid;
}


public function check_for_new_questions() {
	global $pagenow, $typenow;
	if ( in_array( $typenow, self::$post_types, true ) ) {
		$new_posts_ids = array();
		$old_posts_ids = array();
		if ( 'edit.php' === $pagenow ) {
			// Check for new Questions.
			if ( is_user_logged_in() ) {
				$user = wp_get_current_user();
				if ( ! empty( $user->ID ) ) {
					$user_id      = $user->ID;
					
					$current_time = intval(get_option('last_updated_post'))+1;
					//echo $current_time;
					if( ! $current_time ){
						$current_time = '-inf';
					}

					

					$custom_query = array( 'FT.SEARCH', 'signalz-gloevents-idx',  '@lastUpdateAtEpoch:[' . $current_time . ' +inf]', 'SORTBY', 'impactLevel', 'Asc' );
					
	

					$result       = Katx_Core::get( '', $custom_query );

					
					if ( is_array( $result ) && 0 < count( $result ) && 0 < intval( $result[0] ) ) {
						$all_questions = array();
						foreach ( $result as $key => $value ) {
							if ( 0 === intval( $key ) ) {
								continue;
							}

							if ( intval( $key ) % 2 === 0 ) {
								$single_question = $result[ $key ];
								if ( is_array( $single_question ) && 0 < count( $single_question ) && ! empty( $single_question[3] ) ) {
									$single_question = $single_question[3];
									$single_question = json_decode( $single_question, true );
									if ( is_array( $single_question ) && 0 < count( $single_question ) ) {
										$all_questions[] = $single_question;
									}
								}
							}
						}
						
						$new_posts_data = array();
						$old_posts_data = array();
						// $all_questions = array();
						if ( is_array( $all_questions ) && 0 < count( $all_questions ) ) 
						{
							
							
							foreach ( $all_questions as $single_question ) 
								
							{
								
								if(array_key_exists('contentId', $single_question)) 
								{	
										if ( get_post_status( $single_question['contentId'] ) ) 
										{											
											
											$post_id = $single_question['contentId'];
											if ( ! empty( $post_id ) && 0 !== intval( $post_id ) ) 
											{
												$old_posts_data[] = $single_question;
												$old_posts_ids[]  = $single_question['contentId'];
											}
											

										}
										else {
											
											$new_posts_data[] = $single_question;
										} 
								}
								else {
									echo "new exit"; exit;
									$new_posts_data[] = $single_question;
								}
							}
						}


						
					
						if ( is_array( $new_posts_data ) && 0 < count( $new_posts_data ) ) 
						{
							

							
							$new_posts_ids = $this->create_bulk_event( $new_posts_data );
							
							if ( is_array( $new_posts_ids ) && 0 < count( $new_posts_ids ) ) {
								foreach ( $new_posts_ids as $new_post_id ) {
									//KATX_CORE::update_post_modified_time( $new_post_id );
									$this->prepare_data( $new_post_id );
								}
							}
							$new_posts_ids = array_unique( $new_posts_ids );
							
						}


						if ( is_array( $old_posts_data ) && 0 < count( $old_posts_data ) ) 
						{
								
								if ( is_array( $old_posts_ids ) && 0 < count( $old_posts_ids ) ) 
								{
									foreach ( $old_posts_ids as $old_posts_id ) 
									{

										wp_delete_post( $old_posts_id, true);
										
									}


									$old_post_ids = $this->create_bulk_event( $old_posts_data );
									if ( is_array( $old_post_ids ) && 0 < count( $old_post_ids ) ) 
									{
										foreach ( $old_post_ids as $old_post_id ) {
										
										$this->prepare_data( $old_post_id );
										}
									}
									$old_post_ids = array_unique( $old_post_ids );

								}
						}

			
						$this->new_posts_ids = $new_posts_ids;
						$this->old_posts_ids = $old_posts_ids;
					}
				}
			}
		}
	}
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



	$custom_fields['eventId']      = intval(get_field( "event_bulk_id", $post_id ));
	$custom_fields['eventType']      = get_field( "event_bulk_type", $post_id );
	$custom_fields['eventTimeEpoch']      = intval(get_field( "event_bulk_time", $post_id ));
	$custom_fields['source']      =  get_field( "event_bulk_source", $post_id );
	$custom_fields['headline']      = get_field( "event_bulk_Headline", $post_id );
	$custom_fields['description']      = get_field( "event_bulk_description", $post_id );
	$custom_fields['country']      =  get_field( "event_bulk_country", $post_id );
	$custom_fields['region']      = get_field( "event_bulk_region", $post_id );
	$custom_fields['impactLevel']      = get_field( "event_bulk_impact_level", $post_id );
	$custom_fields['relatedAssets']      = get_field( "related_assets", $post_id );
	$custom_fields['lastUpdateAtEpoch']      = intval($default_field_values['updated_atEpoch']);
	$custom_fields['contentId']      = $post_id;

	update_option("last_updated_post",$custom_fields['lastUpdateAtEpoch']);
	$redis_data = array_merge( $custom_fields, $default_field_values );
	
	if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
		// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
		$result = Katx_Core::set( 'signalz:globalevents:' . $custom_fields['eventId'], wp_json_encode( $redis_data ) );
		if ( false === $result ) {
			KATX_CORE::update_failed_cron_data( $post_id, $this );
		} else {
			KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
		}
	}
}

public function create_bulk_event( $new_posts_data ) {
	$created_post_ids = array();
	$user = wp_get_current_user();
	$user_id = $user->ID;
	
	foreach ( $new_posts_data as $new_post ) {
	
		$post_details                = array();
		$post_details['post_title']  = $new_post['headline'];
		$post_details['post_type']   = 'global_events';
		$post_details['post_name']   = sanitize_title( $new_post['headline'] );
		$post_details['post_status'] = 'publish';		
		$post_details['post_author'] = intval( $user_id );

		
		$post_id = wp_insert_post( $post_details, true );
		if ( ! is_wp_error( $post_id ) ) 
		{
			update_post_meta( $post_id, 'event_bulk_id', $new_post['eventId'] );				
			update_post_meta( $post_id, 'event_bulk_time', $new_post['eventTimeEpoch'] );
			update_post_meta( $post_id, 'event_bulk_source', $new_post['source'] );
			update_post_meta( $post_id, 'event_bulk_type', $new_post['eventType'] );
			update_post_meta( $post_id, 'event_bulk_description', $new_post['description'] );
			update_post_meta( $post_id, 'event_bulk_Headline', $new_post['headline'] );
			update_post_meta( $post_id, 'event_bulk_country', $new_post['country'] );
			update_post_meta( $post_id, 'event_bulk_region', $new_post['region'] );
			update_post_meta( $post_id, 'event_bulk_impact_level', $new_post['impactLevel'] );
			//update_post_meta( $post_id, 'related_assets', $new_post['relatedAssets'] );	
			if(array_key_exists('relatedAssets', $new_post))
			{				
				update_field( 'related_assets', $new_post['relatedAssets'], $post_id );
			}
			

			if ( ! is_wp_error( $post_id ) ) {
				$created_post_ids[] = $post_id;
			}
		}
	}

	return $created_post_ids;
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



public function remove_redis_data( $post_id, $post ) {
	if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
		
		$event_id = get_post_meta( $post_id, 'event_bulk_id', true );		
		
		Katx_Core::remove( 'signalz:globalevents:' . $event_id );
	}
}

public function enqueue_admin_style() {
	if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
		wp_register_script( 'katx_event_admin_js', KATX_EVENTS_BULK_URL . '/assets/js/katx-event-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
		wp_enqueue_script( 'katx_event_admin_js' );
	}
}

}
