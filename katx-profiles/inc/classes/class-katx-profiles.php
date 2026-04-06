<?php
/**
 * Katx_Profiles class.
 * Setup Katx_Profiles for single article pages.
 *
 * @package katx-profiles
 */

namespace KATX_PROFILES\Katx_Profiles\Inc;

use KATX_PROFILES\Katx_Profiles\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;
use KATX_SUBSCRIPTIONS\Katx_Subscriptions\Inc\Katx_Subscriptions;

/**
 * Class Katx_Profiles
 */
class Katx_Profiles {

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
	public static $post_types = array( 'user-edit.php', 'profile.php' );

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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		add_action( 'user_register', array( $this, 'prepare_data' ), 10, 2 );
		add_action( 'profile_update', array( $this, 'prepare_data' ), 10, 2 );
		add_action( 'delete_user', array( $this, 'remove_redis_data' ), 10, 1 );
		add_action( 'acf/prepare_field', array( $this, 'my_acf_render_field' ) );
		add_action( 'wp_ajax_get_telegram_auth', array( $this, 'get_telegram_auth' ) );
		add_action( 'wp_ajax_nopriv_get_telegram_auth', array( $this, 'get_telegram_auth' ) );
		add_action( 'wp_ajax_get_telegram_session_key', array( $this, 'get_telegram_session_key' ) );
		add_action( 'wp_ajax_nopriv_get_telegram_session_key', array( $this, 'get_telegram_session_key' ) );

	}


	public function my_acf_render_field( $field ) {
		if ( ! empty( $field['_name'] ) && 'affiliations' === $field['_name'] && ! current_user_can( 'manage_options' ) ) {
			$user_id = get_current_user_id();
			if ( ! empty( $_GET['user_id'] ) ) {
				$user_id = intval( $_GET['user_id'] );
			}
			if ( ! empty( $user_id ) ) {
				$user_affiliations = get_user_meta( $user_id, 'professional_information_affiliations', true );
				if ( ! empty( $user_affiliations ) && 0 < intval( $user_affiliations ) ) {
					$field['readonly'] = 1;
					$all_subfields     = $field['sub_fields'];
					if ( is_array( $all_subfields ) && 0 < count( $all_subfields ) ) {
						foreach ( $all_subfields as $key => $value ) {
							$value['readonly']           = 1;
							$field['sub_fields'][ $key ] = $value;
						}
					}
					$field['wrapper']['class'] = 'disable_affiliations';
				}
			}
		}

		return $field;
	}

	public function prepare_data( $user_id, $old_user_data ) {
		$default_field_values = array();
		$custom_fields        = array();

		if ( is_array( $old_user_data ) && 0 < count( $old_user_data ) ) {
			$default_field_values = array(
				'mentorId' => $user_id,
				'email'    => $old_user_data['user_email'],
			);
		} else {
			$default_field_values = array(
				'mentorId' => $user_id,
				'email'    => $old_user_data->data->user_email,
			);
		}

		$user_meta = get_user_meta( $user_id );

		
		$first_name = isset($user_meta['personal_information_first_name'][0]) ? $user_meta['personal_information_first_name'][0] : '';
		$last_name  = isset($user_meta['personal_information_last_name'][0]) ? $user_meta['personal_information_last_name'][0] : '';
		$mobile     = isset($user_meta['personal_information_mobile'][0]) ? $user_meta['personal_information_mobile'][0] : '';
		$address    = isset($user_meta['personal_information_address'][0]) ? $user_meta['personal_information_address'][0] : '';
		$state      = isset($user_meta['personal_information_state'][0]) ? $user_meta['personal_information_state'][0] : '';
		$city       = isset($user_meta['personal_information_city'][0]) ? $user_meta['personal_information_city'][0] : '';
		$pin        = isset($user_meta['personal_information_pin'][0]) ? $user_meta['personal_information_pin'][0] : '';
		$biography  = isset($user_meta['personal_information_biography'][0]) ? $user_meta['personal_information_biography'][0] : '';

		$profile_image = get_field( 'personal_information_profile_image', 'user_' . $user_id );

		$support_contact_number  = isset($user_meta['personal_information_support_contact_number'][0]) ? $user_meta['personal_information_support_contact_number'][0] : '';
$support_email_address   = isset($user_meta['personal_information_support_email_address'][0]) ? $user_meta['personal_information_support_email_address'][0] : '';
$education_count         = isset($user_meta['personal_information_education'][0]) ? $user_meta['personal_information_education'][0] : '';

		$education       = array();
		for ( $i = 0;$i < $education_count;$i++ ) {
			$education[] = array(
				'degree'         => $user_meta[ 'personal_information_education_' . $i . '_degree' ][0],
				'school'         => $user_meta[ 'personal_information_education_' . $i . '_school' ][0],
				'graduationYear' => $user_meta[ 'personal_information_education_' . $i . '_graduation_year' ][0],
			);
		}

		$languages_count  = isset($user_meta['personal_information_languages'][0]) ? $user_meta['personal_information_languages'][0] : '';
		$languages       = array();
		for ( $i = 0;$i < $languages_count;$i++ ) {
			$languages[] = $user_meta[ 'personal_information_languages_' . $i . '_add_language' ][0];
		}

		$total_experience = isset($user_meta['professional_information_total_experience'][0]) ? $user_meta['professional_information_total_experience'][0] : '';
		$company_name     = isset($user_meta['professional_information_company_name'][0]) ? $user_meta['professional_information_company_name'][0] : '';
		$designation      = isset($user_meta['professional_information_designation'][0]) ? $user_meta['professional_information_designation'][0] : '';
		$nearest_sebi_office = isset($user_meta['professional_information_nearest_sebi_office'][0]) ? $user_meta['professional_information_nearest_sebi_office'][0] : '';
		$complete_sebi_office_address = isset($user_meta['professional_information_complete_sebi_office_address'][0]) ? $user_meta['professional_information_complete_sebi_office_address'][0] : '';
		$registered_as = isset($user_meta['professional_information_registered_as'][0]) ? $user_meta['professional_information_registered_as'][0] : '';
		$skills_count          = isset($user_meta['professional_information_skills'][0]) ? $user_meta['professional_information_skills'][0] : '';
		$skills       = array();
		for ( $i = 0;$i < $skills_count;$i++ ) {
			$skills[] = $user_meta[ 'professional_information_skills_' . $i . '_add_skill' ][0];
		}

		$specialities_count    = isset($user_meta['professional_information_specialities'][0]) ? $user_meta['professional_information_specialities'][0] : '';
		$specialities       = array();
		for ( $i = 0;$i < $specialities_count;$i++ ) {
			$specialities[] = $user_meta[ 'professional_information_specialities_' . $i . '_add_speciality' ][0];
		}

		
		$certifications_count  = isset($user_meta['professional_information_certifications'][0]) ? $user_meta['professional_information_certifications'][0] : '';
		$certifications       = array();
		for ( $i = 0;$i < $certifications_count;$i++ ) {
			$certifications[] = $user_meta[ 'professional_information_certifications_' . $i . '_add_certification' ][0];
		}

		$affiliations_count    = isset($user_meta['professional_information_affiliations'][0]) ? $user_meta['professional_information_affiliations'][0] : '';
		$affiliations       = array();
		for ( $i = 0;$i < $affiliations_count;$i++ ) {
			$affiliations[] = array(
				'entity'              => $user_meta[ 'professional_information_affiliations_' . $i . '_entity' ][0],
				'registrationId'      => $user_meta[ 'professional_information_affiliations_' . $i . '_registration_id' ][0],
				'affiliationValidity' => $user_meta[ 'professional_information_affiliations_' . $i . '_affiliation_validity' ][0],
			);
		}
		$affiliation_validity  = isset($user_meta['professional_information_affiliation_validity'][0]) ? $user_meta['professional_information_affiliation_validity'][0] : '';

		$signature = get_field( 'terms_signature', 'user_' . $user_id );

		$videoUrl = get_field( 'professional_information_videoUrl', 'user_' . $user_id );

		$custom_fields['fName']      = $first_name;
		$custom_fields['lName']      = $last_name;
		$custom_fields['phNum']      = ! empty( $mobile ) ? intval( $mobile ) : '';
		$custom_fields['address']    = $address;
		$custom_fields['state']      = $state;
		$custom_fields['city']       = $city;
		$custom_fields['pin']        = ! empty( $pin ) ? intval( $pin ) : '';
		$custom_fields['bio']        = $biography;
		$custom_fields['profileImg'] = $profile_image;
		$custom_fields['education']  = $education;
		$custom_fields['languages']  = $languages;

		$custom_fields['expYears']       = ! empty( $total_experience ) ? intval( $total_experience ) : '';
		$custom_fields['designation']    = $designation;
		$custom_fields['companyName']    = $company_name;
		$custom_fields['skills']         = $skills;
		$custom_fields['specialities']   = $specialities;
		$custom_fields['certifications'] = $certifications;
		$custom_fields['affiliations']   = $affiliations;

		$custom_fields['affiliationValidity'] = $affiliation_validity;

		$custom_fields['supportContactNumber'] = ! ( empty( $support_contact_number ) ) ? $support_contact_number : '';
		$custom_fields['supportEmailAddress']  = $support_email_address;

		$custom_fields['nearestSebiOffice']         = $nearest_sebi_office;
		$custom_fields['completeSebiOfficeAddress'] = $complete_sebi_office_address;
		$custom_fields['registeredAs']              = $registered_as;
		$custom_fields['signature']              = $signature;
		$custom_fields['videoUrl']              = $videoUrl;

		$custom_fields['socialLinks'] = array(
			'linkedin'  => isset($user_meta['social_links_linkedin_url'][0]) ? $user_meta['social_links_linkedin_url'][0] : '',
			'twitter'   => isset($user_meta['social_links_twitter_url'][0]) ? $user_meta['social_links_twitter_url'][0] : '',
			'youtube'   => isset($user_meta['social_links_youtube_url'][0]) ? $user_meta['social_links_youtube_url'][0] : '',
			'instagram' => isset($user_meta['social_links_instagram_url'][0]) ? $user_meta['social_links_instagram_url'][0] : '',
			'facebook'  => isset($user_meta['social_links_facebook_url'][0]) ? $user_meta['social_links_facebook_url'][0] : '',
			'threads'   => isset($user_meta['social_links_threads_url'][0]) ? $user_meta['social_links_threads_url'][0] : '',
		);
		$custom_fields['disclaimer']  = isset($user_meta['terms_disclaimer'][0]) ? $user_meta['terms_disclaimer'][0] : '';
		$custom_fields['declaration'] = isset($user_meta['terms_declaration'][0]) ? $user_meta['terms_declaration'][0] : '';



			$service_id_count = $user_meta['only_for_admin_service'][0];
		$service_id_arr       = array();
		for ( $i = 0;$i < $service_id_count;$i++ ) {
			$default = $user_meta[ 'only_for_admin_service_' . $i . '_default' ][0];
			if ( ! empty( $default ) ) {
				$default = 1;
			} else {
				$default = 0;
			}
			$service_id_arr[] = array(
				'id'      => $user_meta[ 'only_for_admin_service_' . $i . '_service_id' ][0],
				'name'    => $user_meta[ 'only_for_admin_service_' . $i . '_service_name' ][0],
				'default' => $default,
			);
		}



		$custom_fields['featured']           = ! empty( $user_meta['only_for_admin_featured'][0] && 'Yes' === $user_meta['only_for_admin_featured'][0] ) ? 1 : 0;
		$custom_fields['order']              = ! empty( $user_meta['only_for_admin_order'][0] ) ? intval( $user_meta['only_for_admin_order'][0] ) : 0;
		$custom_fields['rating']             = ! empty( $user_meta['only_for_admin_rating'][0] ) ? floatval( $user_meta['only_for_admin_rating'][0] ) : 0;
		$custom_fields['staff_id']           = ! empty( $user_meta['only_for_admin_staff_id'][0] ) ? ( $user_meta['only_for_admin_staff_id'][0] ) : '';
		$custom_fields['meeting_License']    = ! empty( $user_meta['only_for_admin_meeting_License'][0] ) ? ( $user_meta['only_for_admin_meeting_License'][0] ) : '';
		$custom_fields['agreement_Template'] = ! empty( $user_meta['only_for_admin_agreement_Template'][0] ) ? ( $user_meta['only_for_admin_agreement_Template'][0] ) : '';
		$custom_fields['watchCallsLimit']    = ! empty( $user_meta['only_for_admin_watch_calls_limit'][0] ) ? intval( $user_meta['only_for_admin_watch_calls_limit'][0] ) : '';
		$custom_fields['persona']            = $user_meta['only_for_admin_persona'][0];
		$custom_fields['service_id']         = ! empty( $service_id_arr ) ? ( $service_id_arr ) : '';
		$custom_fields['BankAccountID']      = ! empty( $user_meta['only_for_admin_bank_account_number'][0] ) ? $user_meta['only_for_admin_bank_account_number'][0] : '';
		$custom_fields['meeting_presenterId'] = ! empty( $user_meta['only_for_admin_presenter_id'][0] ) ? $user_meta['only_for_admin_presenter_id'][0] : '';
		$custom_fields['mentorType']         = ! empty( $user_meta['only_for_admin_mentor_type'][0] ) ? $user_meta['only_for_admin_mentor_type'][0] : 'all_access';
		$custom_fields['isSystemMentor']     = ! empty( $user_meta['only_for_admin_is_system_mentor'][0] ) ? $user_meta['only_for_admin_is_system_mentor'][0] : 'Yes';
		$custom_fields['primaryValidity']    = intval( $user_meta['only_for_admin_primary_validity'][0] );
		$custom_fields['secondaryValidity']  = intval( $user_meta['only_for_admin_secondary_validity'][0] );
		$custom_fields['gstRegistered']      = ! empty( $user_meta['only_for_admin_gstRegistered'][0] ) ? $user_meta['only_for_admin_gstRegistered'][0] : '';
		$custom_fields['GSTNumber']      = ! empty( $user_meta['only_for_admin_GSTNumber'][0] ) ? $user_meta['only_for_admin_GSTNumber'][0] : '';
		$custom_fields['template_presigned']      = ! empty( $user_meta['only_for_admin_template_presigned'][0] ) ? $user_meta['only_for_admin_template_presigned'][0] : '';
		$custom_fields['invoice_prefix']      = ! empty( $user_meta['only_for_admin_invoice_prefix'][0] ) ? $user_meta['only_for_admin_invoice_prefix'][0] : '';
		$custom_fields['ra_logo']      = ! empty( $user_meta['only_for_admin_ra_logo'][0] ) ? $user_meta['only_for_admin_ra_logo'][0] : '';
		$custom_fields['referral_key']      = ! empty( $user_meta['only_for_admin_referral_key'][0] ) ? $user_meta['only_for_admin_referral_key'][0] : '';
		$custom_fields['books_customer_id']      = ! empty( $user_meta['only_for_admin_books_customer_id'][0] ) ? $user_meta['only_for_admin_books_customer_id'][0] : '';
			
	
		$tags = array();
		if ( ! empty( $user_meta['only_for_admin_seo_tags'][0] ) && 0 < intval( $user_meta['only_for_admin_seo_tags'][0] ) ) {
			$tags_count = intval( $user_meta['only_for_admin_seo_tags'][0] );
			for ( $i = 0;$i < $tags_count;$i++ ) {
				$tags[] = $user_meta[ 'only_for_admin_seo_tags_' . $i . '_add_tag' ][0];
			}
		}
		$custom_fields['tags'] = $tags;

		$custom_fields['accessMenus'] = KATX_CORE::get_admin_user_access_menus( $user_id );

		$is_telegram_active   = get_field( 'integrations_enable_telegram', 'user_' . $user_id );
		$telegram_api_key     = get_field( 'integrations_telegram_api_key', 'user_' . $user_id );
		$telegram_session_key = get_field( 'integrations_telegram_session_key', 'user_' . $user_id );

		$custom_fields['telegramApiKey']     = $telegram_api_key;
		$custom_fields['telegramSessionKey'] = $telegram_session_key;
	
		$is_disable = get_field( 'only_for_admin_disable_mentor', 'user_' . $user_id );
		if ( is_array( $is_disable ) && ! empty( $is_disable[0] ) && 'Yes' === $is_disable[0] ) {
			$is_disable = 1;
			// Disable All subscriptions of the user if its disabled.
			$subscription_object = Katx_Subscriptions::get_instance();
			$subscription_object->disable_subscriptions( $user_id );
		} else {
			$is_disable = 0;
		}
		$custom_fields['disable'] = $is_disable;

		$default_field_values['contentBody'] = array( 'content' => wpautop( $biography ) );
		$default_field_values['title']       = $first_name . ' ' . $last_name;

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) ) {
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'mentor:profile:' . $user_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $user_id, $this, 'add', 'user' );
			} else {
				KATX_CORE::update_failed_cron_data( $user_id, $this, 'remove', 'user' );
				$this->update_admin_user_fields( $user_id );
			}
		}
	}

	public function remove_redis_data( $user_id ) {
		Katx_Core::remove( 'mentor:profile:' . $user_id );
		Katx_Core::remove( 'signalz:mentor:shares:' . $user_id );
	}

	public function update_admin_user_fields( $user_id ) {
		$redis_data = KATX_CORE::get_admin_user_fields( $user_id );
		$result     = Katx_Core::set( 'signalz:mentor:shares:' . $user_id, wp_json_encode( $redis_data ) );
		if ( false === $result ) {
			KATX_CORE::update_failed_cron_data( $user_id, $this, 'add', 'user' );
		} else {
			KATX_CORE::update_failed_cron_data( $user_id, $this, 'remove', 'user' );
		}
	}

	public function enqueue_admin_style() {
		global $pagenow;
		if ( in_array( $pagenow, self::$post_types, true ) ) {
			$user_id = get_current_user_id();
			if ( ! empty( $_GET['user_id'] ) ) {
				$user_id = intval( $_GET['user_id'] );
			}
			$mobile           = get_user_meta( $user_id, 'personal_information_mobile', true );
			$telegram_api_key = get_option( 'options_telegram_settings_telegram_api_key' );
			$user_details     = array();
			if ( ! empty( $mobile ) ) {
				$user_details = array(
					'phone_number' => '+91' . $mobile,
					'mentor_id'    => $user_id,
					'api_key'      => $telegram_api_key,
				);
			}
			wp_register_script( 'katx_profile_admin_js', KATX_PROFILES_URL . '/assets/js/katx-profile-admin.js', array( 'jquery' ), true, '1.0.0' );
			wp_enqueue_script( 'katx_profile_admin_js' );
			wp_localize_script( 'katx_profile_admin_js', 'user_details', $user_details );
		}
	}

	public function get_telegram_auth() {
		$response = array(
			'success' => false,
		);
		if (
			isset( $_POST['phone_number'] )
			&& ! empty( $_POST['phone_number'] )
			&& isset( $_POST['mentor_id'] )
			&& ! empty( $_POST['mentor_id'] )
			&& isset( $_POST['api_key'] )
			&& ! empty( $_POST['api_key'] )
		) {
			$telegram_api_endpoint = get_option( 'options_telegram_settings_telegram_endpoint_url' );
			$telegram_oauth_password = sanitize_text_field( $_POST['telegram_oauth_password'] );

			$api_data              = json_encode(
				array(
					'phone_number' => sanitize_text_field( $_POST['phone_number'] ),
					'mentor_id'    => sanitize_text_field( $_POST['mentor_id'] ),
					'api_key'      => sanitize_text_field( $_POST['api_key'] ),
				) 
			);

			$headers = array(
				'Content-Type' => 'application/json',
			);
			if ( ! empty( $telegram_oauth_password ) ) {
				$headers['password'] = $telegram_oauth_password;
			}

			$api_call = wp_remote_post(
				$telegram_api_endpoint . 'userAuth',
				array(
					'method'  => 'POST',
					'timeout' => 30, // phpcs:ignore
					'headers' => $headers,
					'body'    => $api_data,
				)
			);

			$response = array(
				'data' => $api_call,
			);
			if (
				is_array( $api_call ) &&
				0 < count( $api_call ) &&
				! empty( $api_call['response'] ) &&
				! empty( $api_call['response']['code'] )
			) {
				$response['success'] = true;
			}
		}

		echo wp_kses_post(
			wp_send_json( $response ) 
		);
	}

	public function get_telegram_session_key() {
		$response = array(
			'success' => false,
		);
		if (
			isset( $_POST['phone_code'] )
			&& ! empty( $_POST['phone_code'] )
			&& isset( $_POST['mentor_id'] )
			&& ! empty( $_POST['mentor_id'] )
		) {
			$telegram_api_endpoint = get_option( 'options_telegram_settings_telegram_endpoint_url' );
			$mentor_id = sanitize_text_field( $_POST['mentor_id'] );
			$api_data  = json_encode(
				array(
					'phone_code' => sanitize_text_field( $_POST['phone_code'] ),
					'mentor_id'  => $mentor_id,
				) 
			);
			$api_call  = wp_remote_post(
				$telegram_api_endpoint . 'getAuthCode',
				array(
					'method'  => 'POST',
					'timeout' => 30, // phpcs:ignore
					'headers' => array(
						'Content-Type' => 'application/json',
					),
					'body'    => $api_data,
				)
			);

			$response = array(
				'data' => $api_call,
			);
			if (
				is_array( $api_call ) &&
				0 < count( $api_call ) &&
				! empty( $api_call['response'] ) &&
				! empty( $api_call['response']['code'] )
			) {
				$result = Katx_Core::get( 'mentor:profile:' . $mentor_id );
				if ( ! empty( $result['telegramSessionKey'] ) ) {
					update_post_meta( $mentor_id, 'integrations_telegram_session_key', $result['telegramSessionKey'] );
					$response['telegram_session_key'] = $result['telegramSessionKey'];
				}
				$response['success']   = true;
				$response['redisdata'] = $result;
			}
		}

		echo wp_kses_post(
			wp_send_json( $response ) 
		);
	}
}
