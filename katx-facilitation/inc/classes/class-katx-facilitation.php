<?php
/**
 * Katx_Disclaimers class.
 * Setup Katx_Disclaimers for single article pages.
 *
 * @package katx-disclaimers
 */

namespace KATX_FACILITATION\Katx_Facilitation\Inc;
use WP_Query; // Ensure WP_Query is properly imported
use KATX_FACILITATION\Katx_Facilitation\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Disclaimers
 */
class Katx_Facilitation {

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
	public static $post_types = array( 'facilitation' );

	/**
	 * Construct method.
	 */
	protected function __construct() {
		$this->setup_hooks();
	}

	public $route_posttype = 'facilitation';


	public $current_redis_data = array();

	public $current_post_id = null;

	public static $authorization_key = '111';

	/**
	 * To setup action/filter.
	 *
	 * @return void
	 */
	protected function setup_hooks() {
		add_filter( 'pre_get_posts', array( $this, 'posts_for_current_author' ) );
		add_action( 'save_post', array( $this, 'prepare_data' ), 10, 1 );
		add_action( 'save_post', array( $this, 'prepare_data_help_mapping' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		add_action( 'acf/input/admin_footer', array( $this, 'validate_datepicker' ) );
		add_filter('acf/prepare_field/name=priceCurrency', array( $this, 'acf_read_only_price_currency_field' ));	
		
		add_filter('acf/load_field/name=help_section', function ($field) {
			global $wpdb;
		
			// Fetch Help Sections from the database
			$sections = $wpdb->get_results("SELECT id, name, `order` FROM {$wpdb->prefix}help_sections ORDER BY `order` ASC");
		
			// Populate choices
			$field['choices'] = [];
			foreach ($sections as $section) {
				$field['choices'][$section->id] = $section->name;
			}
		
			return $field;
		});

		add_filter('acf/fields/relationship/query/name=helpVideo', function ($args, $field, $post_id) {
			// Check if the current post type is 'help_mapping'
			if (get_post_type($post_id) !== 'help_mapping') {
				return $args; // Return original query args if not 'help_mapping'
			}
		
			// Restrict posts to post type 'video'
			//$args['post_type'] = 'video';
		
			// Get authors with meta 'is_system_mentor' set to 'Yes'
			$authors = get_users([
				'meta_key'   => 'only_for_admin_is_system_mentor',
				'meta_value' => 'Yes',
				'fields'     => 'ID', // Retrieve only IDs
			]);
		
			// If authors found, filter posts by those authors
			if (!empty($authors)) {
				$args['author__in'] = $authors;
			} else {
				// If no matching authors, return no posts
				$args['post__in'] = [0];
			}
		
			return $args;
		}, 10, 3);
		
		
		
		add_filter('acf/load_field/name=help_subsection', function ($field) {
			global $wpdb;
		
			// Get the current Help Section ID (if available)
			$current_section = isset($_GET['help_section']) ? intval($_GET['help_section']) : null;
		
			if ($current_section) {
				// Fetch subsections for the selected section
				$subsections = $wpdb->get_results(
					$wpdb->prepare("SELECT id, name, `order` FROM {$wpdb->prefix}help_subsections WHERE section_id = %d ORDER BY `order` ASC", $current_section)
				);
		
				// Populate choices
				$field['choices'] = [];
				foreach ($subsections as $subsection) {
					$field['choices'][$subsection->id] = $subsection->name;
				}
			}
		
			return $field;
		});
		

		add_filter('acf/load_value/name=help_subsection', function ($value, $post_id, $field) {
			// Get the saved value from post meta
			$saved_value = get_post_meta($post_id, $field['name'], true);
		
			// Debugging (optional): Check the value being loaded
			error_log('Loaded value for help_subsection: ' . print_r($saved_value, true));
		
			// If a saved value exists, return it; otherwise, return the default ACF value
			return $saved_value ? $saved_value : $value;
		}, 10, 3);
		
		
		
		
		add_action('acf/input/admin_footer', function () {
			global $post;
		
			// Ensure this is the `help_mapping` post type
			if (!$post || $post->post_type !== 'help_mapping') {
				return;
			}
		
			$saved_section = get_post_meta($post->ID, 'help_section', true);
			$saved_subsection = get_post_meta($post->ID, 'help_subsection', true);
			?>
			<script>
				(function ($) {
					$(document).ready(function () {
						// Get saved values for Help Section and Subsection
						const savedSection = '<?php echo esc_js($saved_section); ?>';
						const savedSubsection = '<?php echo esc_js($saved_subsection); ?>';
		
						const subsectionField = $('[data-name="help_subsection"] select');
						const sectionField = $('[data-name="help_section"] select');
		
						// If there's a saved Help Section, load its subsections
						if (savedSection) {
							$.ajax({
								url: ajaxurl,
								method: 'GET',
								data: {
									action: 'load_help_subsections',
									help_section: savedSection,
									post_type: 'help_mapping',
								},
								success: function (response) {
									if (response.success) {
										const subsections = response.data;
		
										// Populate the Subsection field
										subsectionField.empty();
										$.each(subsections, function (id, name) {
											const selected = id === savedSubsection ? 'selected' : '';
											subsectionField.append(new Option(name, id, false, selected));
										});
									}
								},
							});
						}
		
						// Handle change event for Help Section field
						sectionField.on('change', function () {
							const selectedSection = $(this).val();
		
							// Clear existing options
							subsectionField.empty();
		
							if (!selectedSection) return;
		
							// Fetch subsections dynamically
							$.ajax({
								url: ajaxurl,
								method: 'GET',
								data: {
									action: 'load_help_subsections',
									help_section: selectedSection,
									post_type: 'help_mapping',
								},
								success: function (response) {
									if (response.success) {
										const subsections = response.data;
										$.each(subsections, function (id, name) {
											subsectionField.append(new Option(name, id));
										});
									}
								},
							});
						});
					});
				})(jQuery);
			</script>
			<?php
		});
		

		add_action('wp_ajax_load_help_subsections', function () {
			global $wpdb;
		
			// Validate post type
			if (!isset($_GET['post_type']) || $_GET['post_type'] !== 'help_mapping') {
				wp_send_json_error('Invalid post type');
			}
		
			// Fetch Help Section ID from request
			$help_section_id = intval($_GET['help_section']);
		
			if (!$help_section_id) {
				wp_send_json_error('Invalid Help Section ID');
			}
		
			// Fetch subsections for the selected section
			$subsections = $wpdb->get_results(
				$wpdb->prepare("SELECT id, name, `order` FROM {$wpdb->prefix}help_subsections WHERE section_id = %d ORDER BY `order` ASC", $help_section_id)
			);
		
			// Prepare response
			$response = [];
			foreach ($subsections as $subsection) {
				$response[$subsection->id] = $subsection->name;
			}
		
			wp_send_json_success($response);
		});
		


		
		
		add_action('admin_init', function () {
			global $wpdb;
		
			// Table names
			$section_table = $wpdb->prefix . 'help_sections';
			$subsection_table = $wpdb->prefix . 'help_subsections';
		
			// SQL for creating the sections table
			$section_table_sql = "CREATE TABLE IF NOT EXISTS $section_table (
				id INT AUTO_INCREMENT PRIMARY KEY, -- Auto-increment ID for the section
				name VARCHAR(255) NOT NULL,
				`order` INT NOT NULL
			);";
		
			// SQL for creating the subsections table
			$subsection_table_sql = "CREATE TABLE IF NOT EXISTS $subsection_table (
				id INT AUTO_INCREMENT PRIMARY KEY, -- Auto-increment ID for the subsection
				section_id INT NOT NULL,
				name VARCHAR(255) NOT NULL,
				`order` INT NOT NULL,
				FOREIGN KEY (section_id) REFERENCES $section_table(id) ON DELETE CASCADE
			);";
		
			// Create tables
			require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
			dbDelta($section_table_sql);
			dbDelta($subsection_table_sql);
		
			// Define sections and subsections dynamically
			$sections = [
				[
					'name' => 'Section 1',
					'order' => 1,
					'subsections' => [
						['name' => 'Subsection 1.1', 'order' => 1],
						['name' => 'Subsection 1.2', 'order' => 2],
					],
				],
				[
					'name' => 'Section 2',
					'order' => 2,
					'subsections' => [
						['name' => 'Subsection 2.1', 'order' => 1],
						['name' => 'Subsection 2.2', 'order' => 2],
						['name' => 'Subsection 2.3', 'order' => 3],
					],
				],
				[
					'name' => 'Section 3',
					'order' => 3,
					'subsections' => [
						['name' => 'Subsection 3.1', 'order' => 1],
					],
				],
			];
		
			// Check if data already exists (to avoid duplicate inserts)
			$existing_sections = $wpdb->get_var("SELECT COUNT(*) FROM $section_table");
			if ($existing_sections > 0) {
				return; // Data already exists, skip insertion
			}
		
			// Insert sections and subsections dynamically
			foreach ($sections as $section) {
				
				// Insert section
				$wpdb->query(
					$wpdb->prepare(
						"INSERT INTO `$section_table` (`name`, `order`) VALUES (%s, %d)",
						$section['name'],
						$section['order']
					)
				);
		
				// Get the inserted section ID
				$section_id = $wpdb->insert_id;
				
				
				// Insert subsections for the current section
				foreach ($section['subsections'] as $subsection) {
					$wpdb->query(
						$wpdb->prepare(
							"INSERT INTO `$subsection_table` (`section_id`, `name`, `order`) VALUES (%d, %s, %d)",
							$section_id,
							$subsection['name'],
							$subsection['order']
						)
					);
				
					// Debugging: Check for errors
					if ($wpdb->last_error) {
						error_log('Error inserting subsection: ' . $wpdb->last_error);
					}
				}
				
			}
		});


		// Create admin menu pages for Sections and Subsections
		add_action('admin_menu', function() {
			// Add Section management page
			add_submenu_page(
				'edit.php?post_type=help_mapping',
				'Manage Sections',
				'Manage Sections',
				'manage_options', // Permissions check
				'manage_sections',
				array($this, 'display_sections_page') // Callback function for displaying sections page
			);
		
			// Add Subsection management page
			add_submenu_page(
				'edit.php?post_type=help_mapping',
				'Manage Subsections',
				'Manage Subsections',
				'manage_options', // Permissions check
				'manage_subsections',
				array($this, 'display_subsections_page') // Callback function for displaying subsections page
			);
		});
		
		// Display Sections Page
				
			}

			function display_sections_page() {
				global $wpdb;
			
				// Table for sections
				$section_table = $wpdb->prefix . 'help_sections';
			
				// Fetch all sections from the database
				$sections = $wpdb->get_results("SELECT * FROM $section_table ORDER BY `order` ASC");
			
				// Output the HTML for the Sections page
				?>
				<div class="wrap">
					<h1>Manage Sections</h1>
			
					<!-- Add/Edit Section -->
					<form method="POST" action="">
						<h2><?php echo isset($_GET['edit_section_id']) ? 'Edit Section' : 'Add New Section'; ?></h2>
						<table class="form-table">
							<tr>
								<th><label for="section_name">Section Name</label></th>
								<td><input type="text" name="section_name" id="section_name" required value="<?php echo isset($_GET['edit_section_id']) ? esc_attr($wpdb->get_var($wpdb->prepare("SELECT name FROM $section_table WHERE id = %d", intval($_GET['edit_section_id'])))) : ''; ?>" /></td>
							</tr>
							<tr>
								<th><label for="section_order">Section Order</label></th>
								<td><input type="number" min ="1" name="section_order" id="section_order" required value="<?php echo isset($_GET['edit_section_id']) ? esc_attr($wpdb->get_var($wpdb->prepare("SELECT `order` FROM $section_table WHERE id = %d", intval($_GET['edit_section_id'])))) : ''; ?>" /></td>
							</tr>
						</table>
						<input type="submit" name="<?php echo isset($_GET['edit_section_id']) ? 'update_section' : 'add_section'; ?>" class="button-primary" value="<?php echo isset($_GET['edit_section_id']) ? 'Update Section' : 'Add Section'; ?>" />
						<?php if (isset($_GET['edit_section_id'])) : ?>
							<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_sections'); ?>" class="button">Cancel</a>
						<?php endif; ?>
					</form>
			
					<!-- Existing Sections -->
					<h2>Existing Sections</h2>
					<table class="widefat fixed">
						<thead>
							<tr>
								<th>Name</th>
								<th>Order</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($sections as $section) : ?>
								<tr>
									<td><?php echo esc_html($section->name); ?></td>
									<td><?php echo esc_html($section->order); ?></td>
									<td>
										<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_sections&edit_section_id=' . esc_attr($section->id)); ?>">Edit</a> |
										<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_sections&delete_section_id=' . esc_attr($section->id)); ?>" onclick="return confirm('Are you sure you want to delete this section?');">Delete</a> |
										<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . esc_attr($section->id)); ?>">Manage Subsections</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			
				<?php
				// Handle section insertion
				if (isset($_POST['add_section'])) {
					$name = sanitize_text_field($_POST['section_name']);
					$order = intval($_POST['section_order']);
			
					$wpdb->insert($section_table, [
						'name' => $name,
						'order' => $order
					]);
					echo "<script>location.reload(true);</script>";
					exit;
				}
			
				// Handle section update
				if (isset($_POST['update_section']) && isset($_GET['edit_section_id'])) {
					$id = intval($_GET['edit_section_id']);
					$name = sanitize_text_field($_POST['section_name']);
					$order = intval($_POST['section_order']);
			
					$wpdb->update($section_table, [
						'name' => $name,
						'order' => $order
					], ['id' => $id]);
			
					wp_redirect(admin_url('edit.php?post_type=help_mapping&page=help_mapping_sections'));
					exit;
				}
			
				// Handle section deletion
				if (isset($_GET['delete_section_id'])) {
					$id = intval($_GET['delete_section_id']);
					$wpdb->delete($section_table, ['id' => $id]);
					
					wp_redirect(admin_url('edit.php?post_type=help_mapping&page=help_mapping_sections'));
					
					//exit;
				}
			}
			
			function display_subsections_page() {
				global $wpdb;
			
				$section_table = $wpdb->prefix . 'help_sections';
				$subsection_table = $wpdb->prefix . 'help_subsections';
			
				$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
				$sections = $wpdb->get_results("SELECT * FROM $section_table ORDER BY `order` ASC");
			
				$subsections_query = $section_id ? 
					$wpdb->prepare("SELECT * FROM $subsection_table WHERE section_id = %d ORDER BY `order` ASC", $section_id) :
					"SELECT * FROM $subsection_table ORDER BY `section_id` ASC, `order` ASC";
				$subsections = $wpdb->get_results($subsections_query);
			
				?>
				<div class="wrap">
					<h1>Manage Subsections</h1>
					<form method="POST" action="">
						<h2><?php echo isset($_GET['edit_subsection_id']) ? 'Edit Subsection' : 'Add New Subsection'; ?></h2>
						<table class="form-table">
							<tr>
								<th><label for="subsection_name">Subsection Name</label></th>
								<td><input type="text" name="subsection_name" id="subsection_name" required value="<?php echo isset($_GET['edit_subsection_id']) ? esc_attr($wpdb->get_var($wpdb->prepare("SELECT name FROM $subsection_table WHERE id = %d", intval($_GET['edit_subsection_id'])))) : ''; ?>" /></td>
							</tr>
							<tr>
								<th><label for="subsection_order">Subsection Orders</label></th>
								<td><input type="number" name="subsection_order" id="subsection_order" required value="<?php echo isset($_GET['edit_subsection_id']) ? esc_attr($wpdb->get_var($wpdb->prepare("SELECT `order` FROM $subsection_table WHERE id = %d", intval($_GET['edit_subsection_id'])))) : ''; ?>" /></td>
							</tr>
							<tr>
								<th><label for="subsection_section">Select Section</label></th>
								<td>
									<select name="subsection_section" id="subsection_section" required>
										<option value="">Select a Sections</option>
										<?php foreach ($sections as $section): ?> 
											
											<option value="<?php echo ($section->id); ?>" <?php echo (isset($_GET['section_id']) && intval($wpdb->get_var($wpdb->prepare("SELECT id FROM $section_table WHERE id = %d", intval($_GET['section_id'])))) == $section->id) ? 'selected' : ''; ?>>
												<?php echo esc_html($section->name); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
						</table>
						<input type="submit" name="<?php echo isset($_GET['edit_subsection_id']) ? 'update_subsection' : 'add_subsection'; ?>" class="button-primary" value="<?php echo isset($_GET['edit_subsection_id']) ? 'Update Subsection' : 'Add Subsection'; ?>" />
						<?php if (isset($_GET['edit_subsection_id'])) : ?>
							<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_subsections'); ?>" class="button">Cancel</a>
						<?php endif; ?>
					</form>
			
					<!-- Existing Subsections -->
					<h2>Existing Subsections</h2>
					<table class="widefat fixed">
						<thead>
							<tr>
								<th>Name</th>
								<th>Order</th>
								<th>Section</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($subsections as $subsection) : ?>
								<tr>
									<td><?php echo esc_html($subsection->name); ?></td>
									<td><?php echo esc_html($subsection->order); ?></td>
									<td><?php echo esc_html($wpdb->get_var($wpdb->prepare("SELECT name FROM $section_table WHERE id = %d", $subsection->section_id))); ?></td>
									<td>
										<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . $subsection->section_id . '&edit_subsection_id=' . esc_attr($subsection->id)); ?>">Edit</a> |
										<a href="<?php echo admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . $subsection->section_id . '&delete_subsection_id=' . esc_attr($subsection->id)); ?>" onclick="return confirm('Are you sure you want to delete this subsection?');">Delete</a>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			
				<?php
				// Handle subsection insertion
				if (isset($_POST['add_subsection'])) {
					$name = sanitize_text_field($_POST['subsection_name']);
					$order = intval($_POST['subsection_order']);
					$section_id = intval($_POST['subsection_section']);
			
					$wpdb->insert($subsection_table, [
						'name' => $name,
						'order' => $order,
						'section_id' => $section_id
					]);
			
					wp_redirect(admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . $section_id));
					exit;
				}
			
				// Handle subsection update
				if (isset($_POST['update_subsection']) && isset($_GET['edit_subsection_id'])) {
					$id = intval($_GET['edit_subsection_id']);
					$name = sanitize_text_field($_POST['subsection_name']);
					$order = intval($_POST['subsection_order']);
					$section_id = intval($_POST['subsection_section']);
			
					$wpdb->update($subsection_table, [
						'name' => $name,
						'order' => $order,
						'section_id' => $section_id
					], ['id' => $id]);
			
					wp_redirect(admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . $section_id));
					//exit;
				}
			
				// Handle subsection deletion
				if (isset($_GET['delete_subsection_id'])) {
					$id = intval($_GET['delete_subsection_id']);
					$wpdb->delete($subsection_table, ['id' => $id]);
			
					wp_redirect(admin_url('edit.php?post_type=help_mapping&page=manage_subsections&section_id=' . $section_id));
					//exit;
				}
			}
			
			
			// Helper function to get the section name by ID
			function get_section_name_by_id($section_id, $sections) {
				foreach ($sections as $section) {
					if ($section->id == $section_id) {
						return $section->name;
					}
				}
				return 'Unknown Section';
			}
			


	function acf_read_only_price_currency_field($field) {
		$field['readonly'] = 1;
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
	

	public static function get_indian_timestamp( $human_date ) {
		return strtotime( $human_date ) - ( 5.5 * 3600 );
	}
	

	 public function validate_datepicker()
	 {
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

	 public function prepare_data_help_mapping( $post_id ) {
		global $wpdb;
		$post = get_post( $post_id );

		if ( is_null( $post ) ) {
			return;
		}

		
		if (get_current_screen()->post_type != 'help_mapping') {
			return;
		}

		// Get current user ID
		$current_user_id = get_current_user_id();
		//$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );

		$default_field_values = array();
		
		$custom_fields        = array();

		$revisions = wp_get_post_revisions( $post_id );

		$section_id = get_field( 'help_section', $post_id );; // Example Section ID
		$subsection_id = get_field( 'help_subsection', $post_id ); // Example Subsection ID
		$custom_fields['helpId']     = intval($post_id);
		if ($section_id) {
			$section_details = $wpdb->get_row($wpdb->prepare(
				"SELECT name, `order` FROM {$wpdb->prefix}help_sections WHERE id = %d",
				$section_id
			));

			$custom_fields['helpSection']     = esc_html($section_details->name);
			$custom_fields['helpSectionSequence']     = esc_html($section_details->order);
		}

		if ($subsection_id) {
			$subsection_details = $wpdb->get_row($wpdb->prepare(
				"SELECT name, `order` FROM {$wpdb->prefix}help_subsections WHERE id = %d",
				$subsection_id
			));

			$custom_fields['helpSubsection']     =  esc_html($subsection_details->name);
			$custom_fields['helpSubSectionSequence']     = esc_html($subsection_details->order);
		}

		//print_r($revisions); exit;
		$revision_count = count( $revisions );
		
		$custom_fields['helpVideo']     = get_field( 'helpVideo', $post_id );		
		$custom_fields['version']     = intval($revision_count);

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'signalz:help:' . $post_id , wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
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

		if (get_post_type($post_id) != 'facilitation') {
			return;
		}

		// Get current user ID
		$current_user_id = get_current_user_id();
		//$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );

		$default_field_values = array();
		
		$custom_fields        = array();

		unset( $default_field_values['tags'] );
		unset( $default_field_values['category'] );
		unset( $default_field_values['featuredImage'] );
		unset( $default_field_values['contentBody'] );



		$custom_fields['service_id']         = 	get_post_meta($post_id, 'facilitation_selected_service_id', true);
		$custom_fields['serviceName']            = get_post_meta($post->ID, 'facilitation_selected_service_name', true);
		$custom_fields['serviceType']      = 'One-on-One';
		$custom_fields['duration']            = intval(get_field( 'duration', $post_id ));
		$custom_fields['durationUnit']     = get_field( 'durationUnit', $post_id );
		$custom_fields['price']        = intval(get_field( 'price', $post_id ));
		$custom_fields['priceCurrency']        = get_field( 'priceCurrency', $post_id );
		$custom_fields['status']        = get_field( 'status', $post_id );
		$custom_fields['mentorId']        = intval($current_user_id);
		
		

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			// echo '<pre>';print_r($redis_data);echo '</pre>';exit;
			$result = Katx_Core::set( 'mentor:facilitation:service:' . $current_user_id . ':' . $custom_fields['service_id'], wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function enqueue_admin_style() {
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			wp_register_script( 'katx_disclaimer_admin_js', KATX_FACILITATION_URL . '/assets/js/katx-disclaimer-admin.js', array( 'jquery' ), true, '1.0.0'.time() );
			wp_enqueue_script( 'katx_disclaimer_admin_js' );

			wp_enqueue_script('custom-export-script', KATX_FACILITATION_URL . '/assets/js/complaint_export.js', array('jquery'), null, true);
			wp_localize_script('custom-export-script', 'customExport', array(
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('custom_export_nonce')
			));
		}

		if ( get_current_screen()->post_type === 'help_mapping' ) {
			// Your code here
			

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

	
}
