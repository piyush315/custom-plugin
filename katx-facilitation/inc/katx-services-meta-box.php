<?php

function katx_add_service_meta_box() {
    add_meta_box(
        'katx_service_meta_box',       // ID of the meta box
        'Select Service',              // Title of the meta box
        'katx_service_meta_box_callback', // Callback to render the meta box
        'facilitation',                // The CPT slug
        'normal',                      // Context (where to display)
        'high'                      // Priority
    );
}
add_action('add_meta_boxes', 'katx_add_service_meta_box');

function katx_service_meta_box_callback($post) {
    // Retrieve saved values if they exist
    $selected_service_id = get_post_meta($post->ID, 'facilitation_selected_service_id', true);
    $selected_service_name = get_post_meta($post->ID, 'facilitation_selected_service_name', true); // Fetching saved service name

    // Get the current user ID
    $current_user_id = get_current_user_id();

    // Retrieve the repeater field for the current user
    $only_for_admin = get_field('only_for_admin', 'user_' . $current_user_id);

    // Check if the group field exists and is not empty
    if ($only_for_admin && isset($only_for_admin['service'])) {
        // Get the repeater field 'service' from the group
        $services = $only_for_admin['service'];

        // Output a dropdown for selecting a service
        echo '<select name="facilitation_service_id" id="facilitation_service_id">';
        echo '<option value="">Select a service</option>'; // Default option

        // Populate the dropdown with service names and store service IDs
        foreach ($services as $service) {
            $service_name = $service['service_name'];
            $service_id = $service['service_id']; // Assuming this is the subfield for service ID
            $selected = ($service_id == $selected_service_id) ? 'selected' : ''; // Mark selected option
            echo '<option value="' . esc_attr($service_id) . '" ' . $selected . '>' . esc_html($service_name) . '</option>';
        }

        echo '</select>';
    } else {
        echo 'No services available.';
    }
}

function katx_save_service_meta_box_data($post_id) {
    if (array_key_exists('facilitation_service_id', $_POST)) {
        // Save the selected service ID
        $selected_service_id = sanitize_text_field($_POST['facilitation_service_id']);
        update_post_meta($post_id, 'facilitation_selected_service_id', $selected_service_id);
        
        // Now, find the service name by ID and save it as well
        $current_user_id = get_current_user_id();
        $only_for_admin = get_field('only_for_admin', 'user_' . $current_user_id);
        if ($only_for_admin && isset($only_for_admin['service'])) {
            foreach ($only_for_admin['service'] as $service) {
                if ($service['service_id'] == $selected_service_id) {
                    // Save the corresponding service name
                    update_post_meta($post_id, 'facilitation_selected_service_name', sanitize_text_field($service['service_name']));
                    break; // Exit loop once found
                }
            }
        }
    }
}
add_action('save_post', 'katx_save_service_meta_box_data');
