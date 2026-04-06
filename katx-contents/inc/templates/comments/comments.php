<span id="show_comments_container" class="button">Show Comments</span>
<div class="comments_container katx_no_display">
    <div class="new_comment_div">
        <?php
        $content   = '';
        $editor_id = 'mycustomcontenteditor';
        $settings  = array(
            'media_buttons' => false
        );

        wp_editor( $content, $editor_id, $settings );
        ?>
        <br />
        <span id="add_new_comment" class="button button-primary">Add New Comment</span>
    </div>
    <hr />
    <div class="acf-label acf-field">
        <label><h4>All Comments</h4></label>
    </div>
    <div class="all_comments"></div>
</div>