<?php
/**
 * Katx_Disclaimers class.
 * Setup Katx_Disclaimers for single article pages.
 *
 * @package katx-disclaimers
 */

namespace KATX_DISCLAIMERS\Katx_Disclaimers\Inc;
use WP_Query; // Ensure WP_Query is properly imported
use KATX_DISCLAIMERS\Katx_Disclaimers\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Disclaimers
 */
class Katx_Disclaimers {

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
	public static $post_types = array( 'declaration' );

	/**
	 * Construct method.
	 */
	protected function __construct() {
		$this->setup_hooks();
	}

	public $route_posttype = 'declaration';


	public $current_redis_data = array();

	public $current_post_id = null;

	public static $authorization_key = '111';


	public $route        = '/complaints';

		public $route_required_fields = array(
		'mentorId',
		'title',		
		'complaint',
	);


	/**
	 * To setup action/filter.
	 *
	 * @return void
	 */
	protected function setup_hooks() {
		add_filter( 'pre_get_posts', array( $this, 'posts_for_current_author' ) );
		add_action( 'save_post', array( $this, 'prepare_data' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		add_action( 'deleted_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		add_action( 'rest_api_init', array( $this, 'rest_endpoints' ) );
		add_action( 'acf/input/admin_footer', array( $this, 'validate_datepicker' ) );
		add_action('admin_head', array( $this, 'add_custom_button_to_post_list' ) );
		add_action( 'admin_menu', array( $this, 'import_bulk_complaint' ) );
		add_action( 'admin_init', array( $this, 'complaint_url_submission' ) );
		add_action('wp_ajax_custom_export_action', array( $this, 'custom_export_action' ) );
	}


	public function custom_export_action() {
		check_ajax_referer('custom_export_nonce', 'nonce');

		// Check if user is logged in
		if ( ! is_user_logged_in() ) {
			wp_send_json_error('You must be logged in to export posts.');
			return;
		}

		// Get current user ID
		$current_user_id = get_current_user_id();
	
		$args = array(
			'post_type' => 'declaration',
			'posts_per_page' => -1,
			'author'         => $current_user_id,
		);
		$query = new WP_Query($args);
	
		if ($query->have_posts()) {
			$csv_output = "Content Id,Title,Complaint,Receive Date,Resolved Date,Status,Source,Subscription Name,Instance Id, User Id\n";
	
			while ($query->have_posts()) {
				$query->the_post();
				$csv_output .= get_the_ID() . ",";
				$csv_output .= '"' . get_the_title() . '",';
				$csv_output .= '"' . get_field('complaint',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('receive_date',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('resolved_date',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('status',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('source',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('subscription_name',get_the_ID()) . '",';
				$csv_output .= '"' . get_field('instanceId',get_the_ID()) . '",';				
				$csv_output .= '"' . get_field('tokenUserId',get_the_ID()) . "\"\n";
			}
	
			wp_reset_postdata();
			wp_send_json_success($csv_output);
		} else {
			wp_send_json_error();
		}
	}

	/**
	 * Create a new api endpoint for creating a new Call.
	 * Example: siteurl/api/katx/v1/calls
	 */

	 public function bulk_complaint_callback()
	{		
		?><div class="wrap">
		<h1>Bulk Import Complaints</h1>
        <form  id="csv-upload-form" method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('bulk_import_action_complaint', 'bulk_import_complaint_nonce'); ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row"><label for="bulk_import_csv">Enter CSV URL for upload</label></th>
                    <td><input type="text" id="bulk_import_csv" name="bulk_import_csv" class="regular-text" required></td>
                </tr>
            </table>
            <?php submit_button('Import Now'); ?>
			<div class="snapshot">
			<h2><a href="<?php echo get_site_url();?>/wp-content/uploads/2024/09/demo-complaints_data-6.csv" download="demo-complaints_data-6.csv">Click here to download the Complaint Demo file</a></h2>
			<h2>Demo Data</h2>
			<table border="1" class="dataframe">
  <thead>
    <tr style="text-align: right;">
      <th>Name</th>
      <th>Field Type</th>
      <th>Required</th>
      <th>Possible Values</th>
      <th>Explanation</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>Complaint Title</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Any</td>
      <td>Need to show the title of the complaint</td>
    </tr>
    <tr>
      <td>Complaint Description</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Any</td>
      <td>Need to show the description of the complaint</td>
    </tr>
    <tr>
      <td>Complaint Received Date</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Date</td>
      <td>Date format should be mm/dd/yyyy</td>
    </tr>
    <tr>
      <td>Complaint Resolved Date</td>
      <td>String</td>
      <td>Optional</td>
      <td>Date</td>
      <td>Date format should be mm/dd/yyyy</td>
    </tr>
    <tr>
      <td>Complaint Status</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Pending Acknowledgement, Open, Pending User Inputs, Closed, Rejected</td>
      <td>Need to add status here</td>
    </tr>
    <tr>
      <td>Complaint Source</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Directly from Investors, SEBI (SCORES), Other Sources (if any)</td>
      <td>Add source here if any</td>
    </tr>
    <tr>
      <td>Subscription ID</td>
      <td>String</td>
      <td>Optional</td>
      <td>We can get it from subscription data</td>
      <td>Any subscription that exists before</td>
    </tr>
    <tr>
      <td>Instance ID</td>
      <td>String</td>
      <td>Optional</td>
      <td>Any</td>
      <td>Any instance ID must ensure that it is validated.</td>
    </tr>
    <tr>
      <td>User ID</td>
      <td>String</td>
      <td>Mandatory</td>
      <td>Any</td>
      <td>Any user ID must ensure that it is validated.</td>
    </tr>
  </tbody>
</table>


		</div>
        </form>
		<div id="loader" style="display: none;">
            <div class="spinner"></div>
            <p>Uploading and processing CSV...</p>
        </div>
		</div>
		<style>
  table {
    width: 100%;
    border-collapse: collapse;
    margin: 25px 0;
    font-size: 18px;
    text-align: left;
  }
  th, td {
    padding: 12px 15px;
    border: 1px solid #ddd;
  }
  th {
    background-color: #f4f4f4;
    color: #333;
  }
  tr:nth-child(even) {
    background-color: #f9f9f9;
  }
  tr:hover {
    background-color: #f1f1f1;
  }
  table caption {
    margin-bottom: 10px;
    font-weight: bold;
    font-size: 20px;
  }
</style>
		<style>
			/* Loader animation */
#custom-export-btn.loading::after {
    content: '';
    display: inline-block;
    width: 16px;
    height: 16px;
    vertical-align: middle;
    margin-left: 10px;
    border: 2px solid rgba(0, 0, 0, 0.3);
    border-top-color: #333;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
        #loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .spinner {
            border: 4px solid rgba(0, 0, 0, 0.1);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border-top-color: #000;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>

    <script>
        document.getElementById('csv-upload-form').addEventListener('submit', function() {
            document.getElementById('loader').style.display = 'flex';
        });
    </script>
		<?php
	}

	public static function get_indian_timestamp( $human_date ) {
		return strtotime( $human_date ) - ( 5.5 * 3600 );
	}

	 public function import_bulk_complaint() {
		add_menu_page( 
			'Bulk Import Complaints', 
			'Bulk Import Complaints', 
			'edit_posts', 
			'bulk-import-complaints',
			array( $this, 'bulk_complaint_callback' ), 
			'dashicons-database-import' 
		);
	}

	public function readCSV($filename) 
	{
		
		$data = [];
		if (($handle = fopen($filename, "r")) !== FALSE) 
		{
			$headers = fgetcsv($handle, 1000, ","); // Read the header row
			while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) 
			{
				$data[] = array_combine($headers, $row); // Combine headers with row values
			}
			fclose($handle);
		}
		return $data;
	}

	public function complaint_url_submission() 
	{
		if (isset($_POST['bulk_import_complaint_nonce']) && wp_verify_nonce($_POST['bulk_import_complaint_nonce'], 'bulk_import_action_complaint') && !empty($_POST['bulk_import_csv']))
		{			
			// Perform your additional actions here
			$csv_url = sanitize_text_field($_POST['bulk_import_csv']);
			if (!preg_match('/\.csv$/i', $csv_url))
			{
				add_action('admin_notices', function(){
					echo '<div class="notice notice-error is-dismissible"><p>The current format is not CSV.</p></div>';
				});
			}
			else
			{
				global $current_user; 	
				$mentor_id = $current_user->ID;
				$api_url =get_home_url(). '/api/katx/v1/complaints'; // Replace with your API endpoint
				
				$authorization_key = get_option( 'options_bulk_import_settings_authorization_key' );
				if ( ! empty( $authorization_key ) ) {
					self::$authorization_key = $authorization_key;
				}

				
					
				// Input date in m/d/Y format

				$timestamp = time();

				// IST is UTC+5:30, so add 5.5 hours to the current time
				$ist_offset = 5.5 * 3600; // 5.5 hours in seconds

				// Calculate the IST timestamp
				$ist_timestamp = $timestamp + $ist_offset;

				// Format the IST timestamp into a readable date string
				$current_date = date("Y-m-d", $ist_timestamp);
			

					$data = $this->readCSV($csv_url);

					// Initialize arrays for storing formatted data and phone numbers

					// Define batch size
					$batchSize = 25;
					$totalRecords = count($data);
					
					?>
					
					<?php
					$k = 0; $a = 0;
					for ($i = 0; $i < $totalRecords; $i += $batchSize) {
						
						// Get a batch of records
						$batch = array_slice($data, $i, $batchSize);
						
						// Process each record in the current batch
						foreach ($batch as $row) {

							
							
							// Create a formatted array with JSON-encoded data
							$post_data = array(
								'mentorId' => intval($mentor_id),
								'title' => $row['Complaint Title'],
								'complaint' => $row['Complaint Description'],
								'subscriptionId' => $row['Subscription ID'],
								'instanceId' => $row['Instance ID'],
								'tokenUserId' => $row['User ID'],
								'receiveDate' => $row['Complaint Received Date'],
								'resolvedDate' => $row['Complaint Resolved Date'],
								'status' => $row['Complaint Status'],
								'source' => $row['Complaint Source']
							);

							

				$receiveDate = date("Y-m-d", strtotime($row['Complaint Received Date']));
				$resolvedDate = date("Y-m-d", strtotime($row['Complaint Resolved Date']));			



				// Convert dates to timestamps
				$current_timestamp = strtotime($current_date);

				$receiveDate_time = strtotime($receiveDate);

				$resolvedDate_time = strtotime($resolvedDate);
					

				// Compare the timestamps
				if ($receiveDate_time > $current_timestamp || $resolvedDate_time > $current_timestamp) {

					$a++;
					
				}
				else {
					$response = wp_remote_post($api_url, array(
						'method'  => 'POST',
						'headers' => array(
							'Authorization' => self::$authorization_key,
							'Content-Type'  => 'application/json',
						),
						'body'    => json_encode($post_data),
					));							
					
					if (is_wp_error($response)) 
					{
						
					}
					else 
					{
						$response_code = wp_remote_retrieve_response_code($response);
						
						if ($response_code == 200) {
							
							$k++;
						} 
					}
				}
							
							
						} // end foreach loop

					}		 // end for loop
					
					if($totalRecords == $k) {
				
					add_action('admin_notices', function() use ($k){
						echo '<div class="notice notice-success is-dismissible"><p>Total Updated Records: ' . $k . '</p></div>';
					});

				}
				else {
					
					add_action('admin_notices', function() use ($k, $a){
						echo '<div class="notice notice-success is-dismissible"><p>Total Updated Records: ' . $k . '</p></div>';
						echo '<div class="notice notice-error is-dismissible"><p>No of records Not Updated: ' . $a . '</p></div>';
					});	
				}
						
					//exit;

			}
		}
	}


	public function custom_api_request_with_jsons($jsonData)
	{

		$url = self::$appointment_endpoint . 'signalz/api/v1/mentor/upload/users';
	
		// Define headers
		$headers = array(
			'Authorization' => self::$appointment_auth,
			'Content-Type'  => 'application/json',
		);
		
		// Define other request arguments
		$args = array(
			'headers' => $headers,			
			'body' => $jsonData
		);

		$response = wp_remote_post($url, $args);
		
		// Handle the response
		if (is_wp_error($response)) {
			$error_message = $response->get_error_message();
			return "Something went wrong: $error_message";
		} else {
			$body = wp_remote_retrieve_body($response);				
			return $body; // Return or process the data as needed
		}
	}

	 public function add_custom_button_to_post_list() {

		global $post_type;
    
		// Check if the post type is the one you want to add the button to
		if ($post_type === 'declaration') {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function($) {
					var buttonHtml = '<a href="<?php echo admin_url('admin.php?page=bulk-import-complaints'); ?>" class="page-title-action">Bulk Import Complaints</a><a id="custom-export-btn" href="javascript:void(0);" class="page-title-action">Export All Complaint</a>';
					$('.wrap .page-title-action').after(buttonHtml);
				});
			</script>
			<?php
		}
	}

	

	 public function validate_datepicker(){
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			?>
			<script type="text/javascript">
				acf.add_filter('date_picker_args', function( args, $field ){
					if ($field.data('name') === 'receive_date' || $field.data('name') === 'resolved_date') {
                    args['maxDate'] = "0"; // Allow only current date and future dates.
                }
				
					return args;
							
				});
			</script>
			<?php
		}  
	 }
	public function rest_endpoints() {
		register_rest_route(
			'katx/v1',
			$this->route,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'register_complaint_api' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function register_complaint_api( \WP_REST_Request $request )
	{

		// Error Handling.
		$error = new \WP_Error();

		$response  = array();
		$post_data = $request->get_json_params();


		// Check authorization key in header.
		$is_authorized = KATX_CORE::check_auth( $request );
		if ( true !== $is_authorized ) {
			return $is_authorized;
		}

		// Check if API has json data.
		if ( ! is_array( $post_data ) ) {
			$error->add( 204, 'No content' );
			return $error;
		}

		// Check for required fields.
		$issue_field = KATX_CORE::check_required_fields( $this->route_required_fields, $post_data );
		if ( ! empty( $issue_field ) ) {
			$error->add( 400, $issue_field . ' key is required in json body' );
			return $error;
		}

		// Try to make a new Call.
		$status             = 500;
		$post_id            = Katx_Core::make_new_post( $this->route_posttype, $post_data );
		unset( $post_data['title'] );
		
		if ( false !== $post_id ) {
			

			$this->update_post_meta( $post_id, $post_data );
			$this->prepare_data( $post_id );
			$status                 = 200;
			$post_data['contentId'] = $post_id;
		}

		
		
		$response['status'] = $status;
		$response['data']   = $post_data;		
		return new \WP_REST_Response( $response );

	}


		public function update_post_meta( $post_id, $post_data ) {
			
		$subscription_name =  esc_html( get_the_title($post_data['subscriptionId']) );
		$subscription_ID = $post_data['subscriptionId'];
		

		update_field('receive_date', isset($post_data['receiveDate']) ? date('Y-m-d', strtotime($post_data['receiveDate'])) : date('Y-m-d'), $post_id);
		if(isset($post_data['resolvedDate'])) update_field('resolved_date', date('Y-m-d', strtotime($post_data['resolvedDate'])), $post_id);

		update_field('status', isset($post_data['status']) ? $post_data['status'] : 'Pending Acknowledgement', $post_id);
		
		update_field('source', isset($post_data['source']) ? $post_data['source'] : 'Directly from Investors', $post_id);
		update_field( 'instanceId',  $post_data['instanceId'], $post_id );
		update_field( 'subscription_name',  $subscription_name, $post_id );
		update_field( 'complaint',  $post_data['complaint'], $post_id );
		update_field( 'tokenUserId',  $post_data['tokenUserId'], $post_id );
		update_post_meta( $post_id, 'subscription_id', $subscription_ID );		
		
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

		unset( $default_field_values['tags'] );
		unset( $default_field_values['category'] );
		unset( $default_field_values['featuredImage'] );
		unset( $default_field_values['contentBody'] );

		$receive_date = get_field( 'receive_date', $post_id );
		$resolved_date = get_field( 'resolved_date', $post_id );
		$source = get_field( 'source', $post_id );
		$other_source = get_field( 'other_source', $post_id );
		$status = get_field( 'status', $post_id );
		$subscriptionId = get_post_meta( $post_id, 'subscription_id', true );		
		$instanceId = get_field( 'instanceId', $post_id );
		$tokenUserId = get_field( 'tokenUserId', $post_id );


		$custom_fields['complaint']         = 	get_field( 'complaint', $post_id );
		
		$custom_fields['resolvedDate']      = ! empty( $resolved_date ) ? date( Katx_Core::$date_format, strtotime( $resolved_date ) ) : '';
		$custom_fields['receiveDate']       = ! empty( $receive_date ) ? date( Katx_Core::$date_format, strtotime( $receive_date ) ) : '';
		$custom_fields['resolvedDateEpoch'] = ! empty( $resolved_date ) ? strtotime( $resolved_date ) : 0;
		$custom_fields['receiveDateEpoch']  = ! empty( $receive_date ) ? strtotime( $receive_date ) : '';
		$custom_fields['source']            = $source;
		$custom_fields['other_source']      = $other_source;
		$custom_fields['status']            = $status;
		$custom_fields['subscriptionId']     = intval($subscriptionId);
		$custom_fields['instanceId']        = intval($instanceId);
		$custom_fields['tokenUserId']        = $tokenUserId;

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'mentor:declaration:' . $post->post_author . ':' . $post_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			Katx_Core::remove( 'mentor:declaration:' . $post->post_author . ':' . $post_id );
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			wp_register_script( 'katx_disclaimer_admin_js', KATX_DISCLAIMERS_URL . '/assets/js/katx-disclaimer-admin.js', array( 'jquery' ), true, '1.0.0'.time() );
			wp_enqueue_script( 'katx_disclaimer_admin_js' );

			wp_enqueue_script('custom-export-script', KATX_DISCLAIMERS_URL . '/assets/js/complaint_export.js', array('jquery'), null, true);
			wp_localize_script('custom-export-script', 'customExport', array(
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('custom_export_nonce')
			));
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

	public function add_dashboard_widgets() {
		
		wp_add_dashboard_widget( 'dashboard_widget_disclaimers', 'Complaints', array( $this, 'dashboard_widget_function' ) );
	}

	public function dashboard_widget_function( $post, $callback_args ) {
		echo wp_kses_post( "<a href='".admin_url( '/edit.php?post_type=declaration' )."'>All Complaints</a>", "katx-disclaimers" );
	}
}
