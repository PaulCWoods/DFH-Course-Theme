<?php
/**
 * Meta boxes: the fields on the lesson, sample lesson, course, download and
 * testimonial edit screens, and their saves.
 */

// 1. Mux Meta Box Registration (for Lessons & Sample Lessons)
function dfh_add_lesson_mux_meta_box()
{
    foreach (array('lesson', 'sample-lesson') as $screen) {
        add_meta_box(
            'dfh_mux_playback_id_box',
            'Mux Video Settings',
            'dfh_render_mux_meta_box_html',
            $screen,
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'dfh_add_lesson_mux_meta_box');

function dfh_render_mux_meta_box_html($post)
{
    wp_nonce_field('dfh_save_mux_meta_box', 'dfh_mux_nonce');
    $playback_id = get_post_meta($post->ID, 'mux_playback_id', true);
    ?>
    <div style="margin-bottom: 15px;">
        <label for="mux_playback_id" style="display: block; font-weight: 600; margin-bottom: 5px;">Mux Playback ID:</label>
        <input type="text" id="mux_playback_id" name="mux_playback_id" value="<?php echo esc_attr($playback_id); ?>"
            style="width: 100%; padding: 8px;" placeholder="e.g. C500v0293J6j02K029F301t02K...">
        <p style="font-size: 12px; color: #666; margin-top: 5px;">Paste the playback ID generated from your Mux dashboard
            for this lesson.</p>
    </div>
    <?php
}

// 2. External Links Meta Box Registration (for Lessons & Sample Lessons)
function dfh_add_lesson_links_meta_box()
{
    foreach (array('lesson', 'sample-lesson') as $screen) {
        add_meta_box(
            'dfh_lesson_links_box',
            'Lesson External Links',
            'dfh_render_links_meta_box_html',
            $screen,
            'normal',
            'high'
        );
    }
}
add_action('add_meta_boxes', 'dfh_add_lesson_links_meta_box');

function dfh_render_links_meta_box_html($post)
{
    wp_nonce_field('dfh_save_links_meta', 'dfh_links_nonce');
    $external_links = get_post_meta($post->ID, 'lesson_external_links', true);
    ?>
    <div style="margin-bottom: 10px;">
        <label style="display: block; font-weight: 600; margin-bottom: 5px;">External Links (One per line: Title |
            URL):</label>
        <textarea name="lesson_external_links" rows="4" style="width: 100%; padding: 8px;"
            placeholder="W3C Accessibility Guidelines | https://www.w3.org/WAI/standards-guidelines/&#10;A11y Project Checklist | https://www.a11yproject.com/checklist/"><?php echo esc_textarea($external_links); ?></textarea>
        <p style="font-size: 12px; color: #666; margin-top: 5px;">Format each link as `Link Title | https://url` on a new
            line.</p>
    </div>
    <?php
}

// 3. Lesson Stats Meta Box Registration (for Lessons & Sample Lessons)
function dfh_add_lesson_stats_meta_box()
{
    foreach (array('lesson', 'sample-lesson') as $screen) {
        add_meta_box(
            'dfh_lesson_stats_box',
            'Lesson Stats',
            'dfh_render_stats_meta_box_html',
            $screen,
            'normal',
            'default'
        );
    }
}
add_action('add_meta_boxes', 'dfh_add_lesson_stats_meta_box');

function dfh_render_stats_meta_box_html($post)
{
    wp_nonce_field('dfh_save_stats_meta', 'dfh_stats_nonce');
    $stats = get_post_meta($post->ID, 'lesson_stats', true);
    ?>
    <div style="margin-bottom: 10px;">
        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Lesson Stats (one per line: Label |
            Value):</label>
        <textarea name="lesson_stats" rows="4" style="width: 100%; padding: 8px;"
            placeholder="Students | 120"><?php echo esc_textarea($stats); ?></textarea>
        <p style="font-size: 12px; color: #666; margin-top: 5px;">Each line should contain a label, a pipe, then the
            number/value. A value given as a percentage (Completion | 72%) also shows as a bar; for one that isn't,
            add the percentage after another pipe (Lessons done | 18 of 25 | 72%).</p>
    </div>
    <?php
}

// 4. Associated Course Meta Box Registration (Sample Lessons Only)
function dfh_add_sample_lesson_course_meta_box()
{
    add_meta_box(
        'dfh_sample_lesson_course_box',
        'Associated Course',
        'dfh_render_sample_lesson_course_meta_box',
        'sample-lesson',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'dfh_add_sample_lesson_course_meta_box');

function dfh_render_sample_lesson_course_meta_box($post)
{
    wp_nonce_field('dfh_save_sample_lesson_course', 'dfh_sample_lesson_course_nonce');
    $associated_course_id = get_post_meta($post->ID, 'sample_lesson_course', true);
    $courses = get_posts(array(
        'post_type' => 'course',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    ?>
    <p>
        <label for="sample_lesson_course">Link this sample lesson to a course:</label>
    </p>
    <p>
        <select name="sample_lesson_course" id="sample_lesson_course" style="width: 100%;">
            <option value="">— Select Course —</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?php echo esc_attr($course->ID); ?>" <?php selected($associated_course_id, $course->ID); ?>>
                    <?php echo esc_html($course->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p class="description">The course page will be displayed as the back link.</p>
    <?php
}

/**
 * Unified Save Routine for Lesson & Sample Lesson Meta Boxes
 */
function dfh_save_lesson_meta_boxes($post_id)
{
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $post_type = get_post_type($post_id);
    if (!in_array($post_type, array('lesson', 'sample-lesson'), true)) {
        return;
    }

    // Save Mux ID
    if (isset($_POST['dfh_mux_nonce']) && wp_verify_nonce($_POST['dfh_mux_nonce'], 'dfh_save_mux_meta_box')) {
        if (isset($_POST['mux_playback_id'])) {
            update_post_meta($post_id, 'mux_playback_id', sanitize_text_field($_POST['mux_playback_id']));
        }
    }

    // Save External Links
    if (isset($_POST['dfh_links_nonce']) && wp_verify_nonce($_POST['dfh_links_nonce'], 'dfh_save_links_meta')) {
        if (isset($_POST['lesson_external_links'])) {
            update_post_meta($post_id, 'lesson_external_links', sanitize_textarea_field($_POST['lesson_external_links']));
        }
    }

    // Save Stats
    if (isset($_POST['dfh_stats_nonce']) && wp_verify_nonce($_POST['dfh_stats_nonce'], 'dfh_save_stats_meta')) {
        if (isset($_POST['lesson_stats'])) {
            update_post_meta($post_id, 'lesson_stats', sanitize_textarea_field($_POST['lesson_stats']));
        }
    }

    // Save Associated Course (Sample Lesson)
    if (isset($_POST['dfh_sample_lesson_course_nonce']) && wp_verify_nonce($_POST['dfh_sample_lesson_course_nonce'], 'dfh_save_sample_lesson_course')) {
        if (isset($_POST['sample_lesson_course'])) {
            $course_id = absint($_POST['sample_lesson_course']);
            if ($course_id) {
                update_post_meta($post_id, 'sample_lesson_course', $course_id);
            } else {
                delete_post_meta($post_id, 'sample_lesson_course');
            }
        }
    }
}
add_action('save_post_lesson', 'dfh_save_lesson_meta_boxes');
add_action('save_post_sample-lesson', 'dfh_save_lesson_meta_boxes');

/**
 * Register a meta box for linking a WooCommerce Product ID to a Course.
 */
function dfh_register_course_product_meta_box()
{
    add_meta_box(
        'dfh_course_product_id_box',
        __('WooCommerce Product ID', 'dfh'),
        'dfh_render_course_product_meta_box',
        'course',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'dfh_register_course_product_meta_box');

/**
 * Render the meta box input field.
 */
function dfh_render_course_product_meta_box($post)
{
    // Add a nonce field for security
    wp_nonce_field('dfh_save_course_product_meta', 'dfh_course_product_nonce');

    // Retrieve current value if it exists
    $product_id = get_post_meta($post->ID, '_dfh_product_id', true);
    ?>
    <p>
        <label for="dfh_product_id_field">Enter the WooCommerce Product ID for this course:</label>
    </p>
    <p>
        <input type="number" id="dfh_product_id_field" name="dfh_product_id" value="<?php echo esc_attr($product_id); ?>"
            style="width: 100%;" />
    </p>
    <?php
}

/**
 * Save the meta box value when the course is saved.
 */
function dfh_save_course_product_meta($post_id)
{
    // Check nonce
    if (!isset($_POST['dfh_course_product_nonce']) || !wp_verify_nonce($_POST['dfh_course_product_nonce'], 'dfh_save_course_product_meta')) {
        return;
    }

    // Check user permissions
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save or delete the product ID meta
    if (isset($_POST['dfh_product_id'])) {
        $product_id = sanitize_text_field($_POST['dfh_product_id']);
        if (!empty($product_id)) {
            update_post_meta($post_id, '_dfh_product_id', $product_id);
        } else {
            delete_post_meta($post_id, '_dfh_product_id');
        }
    }
}
add_action('save_post_course', 'dfh_save_course_product_meta');

function dfh_register_download_file_meta_box()
{
    add_meta_box(
        'dfh_download_file_box',
        __('PDF Attachment', 'dfh'),
        'dfh_render_download_file_meta_box',
        'download',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'dfh_register_download_file_meta_box');

function dfh_render_download_file_meta_box($post)
{
    wp_nonce_field('dfh_save_download_file', 'dfh_download_file_nonce');

    // We store the Attachment ID instead of a raw URL
    $attachment_id = get_post_meta($post->ID, '_dfh_download_attachment_id', true);
    $pdf_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';
    ?>
    <div class="dfh-media-upload-wrapper">
        <input type="hidden" id="dfh_download_attachment_id" name="dfh_download_attachment_id"
            value="<?php echo esc_attr($attachment_id); ?>" />

        <div id="dfh-pdf-preview" style="margin-bottom: 1rem; font-weight: 500;">
            <?php echo $pdf_url ? 'Selected File: <a href="' . esc_url($pdf_url) . '" target="_blank">' . esc_url($pdf_url) . '</a>' : 'No PDF selected.'; ?>
        </div>

        <button type="button" class="button" id="dfh_upload_pdf_button">Select or Upload PDF</button>
        <button type="button" class="button" id="dfh_remove_pdf_button"
            style="color: #a00; <?php echo $pdf_url ? '' : 'display:none;'; ?>">Remove PDF</button>
    </div>

    <script>
        jQuery(document).ready(function ($) {
            var file_frame;
            $('#dfh_upload_pdf_button').on('click', function (e) {
                e.preventDefault();
                if (file_frame) {
                    file_frame.open();
                    return;
                }
                file_frame = wp.media.frames.file_frame = wp.media({
                    title: 'Select PDF for Download',
                    button: { text: 'Use this PDF' },
                    library: { type: 'application/pdf' },
                    multiple: false
                });
                file_frame.on('select', function () {
                    var attachment = file_frame.state().get('selection').first().toJSON();
                    $('#dfh_download_attachment_id').val(attachment.id);
                    $('#dfh-pdf-preview').html('Selected File: <a href="' + attachment.url + '" target="_blank">' + attachment.url + '</a>');
                    $('#dfh_remove_pdf_button').show();
                });
                file_frame.open();
            });

            $('#dfh_remove_pdf_button').on('click', function (e) {
                e.preventDefault();
                $('#dfh_download_attachment_id').val('');
                $('#dfh-pdf-preview').text('No PDF selected.');
                $(this).hide();
            });
        });
    </script>
    <?php
}

function dfh_save_download_file($post_id)
{
    if (!isset($_POST['dfh_download_file_nonce']) || !wp_verify_nonce($_POST['dfh_download_file_nonce'], 'dfh_save_download_file')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if (!current_user_can('edit_post', $post_id))
        return;

    if (isset($_POST['dfh_download_attachment_id'])) {
        $attachment_id = absint($_POST['dfh_download_attachment_id']);
        if ($attachment_id) {
            update_post_meta($post_id, '_dfh_download_attachment_id', $attachment_id);
        } else {
            delete_post_meta($post_id, '_dfh_download_attachment_id');
        }
    }
}
add_action('save_post_download', 'dfh_save_download_file');

function dfh_enqueue_admin_media_scripts($hook)
{
    global $post;
    if (($hook == 'post.new.php' || $hook == 'post.php') && 'download' === $post->post_type) {
        wp_enqueue_media();
    }
}
add_action('admin_enqueue_scripts', 'dfh_enqueue_admin_media_scripts');

/**
 * Register a meta box on the Lesson post type to link a Download resource.
 */
function dfh_register_lesson_download_meta_box()
{
    add_meta_box(
        'dfh_lesson_download_box',
        __('Linked Download Resource', 'dfh'),
        'dfh_render_lesson_download_meta_box',
        'lesson', // Adjust if your lesson post type slug is different
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'dfh_register_lesson_download_meta_box');

/**
 * Render the dropdown selector of published Download posts.
 */
function dfh_render_lesson_download_meta_box($post)
{
    wp_nonce_field('dfh_save_lesson_download', 'dfh_lesson_download_nonce');

    // Retrieve currently linked download IDs (stored as an array)
    $linked_download_ids = get_post_meta($post->ID, '_dfh_linked_download_ids', true);
    if (!is_array($linked_download_ids)) {
        $linked_download_ids = $linked_download_ids ? array($linked_download_ids) : array();
    }

    // Fetch all published download posts
    $downloads = get_posts(array(
        'post_type' => 'download',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    ?>
    <p>
        <label for="dfh_linked_download_ids">Select resources for this lesson (hold Cmd/Ctrl to select multiple):</label>
    </p>
    <p>
        <select name="dfh_linked_download_ids[]" id="dfh_linked_download_ids" multiple style="width: 100%; height: 120px;">
            <?php foreach ($downloads as $download): ?>
                <option value="<?php echo esc_attr($download->ID); ?>" <?php selected(in_array($download->ID, $linked_download_ids)); ?>>
                    <?php echo esc_html($download->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <?php
}

function dfh_save_lesson_download($post_id)
{
    if (!isset($_POST['dfh_lesson_download_nonce']) || !wp_verify_nonce($_POST['dfh_lesson_download_nonce'], 'dfh_save_lesson_download')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if (!current_user_can('edit_post', $post_id))
        return;

    if (isset($_POST['dfh_linked_download_ids']) && is_array($_POST['dfh_linked_download_ids'])) {
        $download_ids = array_map('absint', $_POST['dfh_linked_download_ids']);
        update_post_meta($post_id, '_dfh_linked_download_ids', $download_ids);
    } else {
        delete_post_meta($post_id, '_dfh_linked_download_ids');
    }
}
add_action('save_post_lesson', 'dfh_save_lesson_download');

function dfh_register_course_sample_meta_box()
{
    add_meta_box(
        'dfh_course_sample_box',
        __('Featured Sample Lesson', 'dfh'),
        'dfh_render_course_sample_meta_box',
        'course',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'dfh_register_course_sample_meta_box');

function dfh_render_course_sample_meta_box($post)
{
    wp_nonce_field('dfh_save_course_sample', 'dfh_course_sample_nonce');
    $linked_sample_id = get_post_meta($post->ID, '_dfh_linked_sample_id', true);

    $samples = get_posts(array(
        'post_type' => 'sample-lesson',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    ?>
    <p>
        <select name="dfh_linked_sample_id" style="width: 100%;">
            <option value="">— None —</option>
            <?php foreach ($samples as $sample): ?>
                <option value="<?php echo esc_attr($sample->ID); ?>" <?php selected($linked_sample_id, $sample->ID); ?>>
                    <?php echo esc_html($sample->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <?php
}

function dfh_save_course_sample($post_id)
{
    if (!isset($_POST['dfh_course_sample_nonce']) || !wp_verify_nonce($_POST['dfh_course_sample_nonce'], 'dfh_save_course_sample'))
        return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if (!current_user_can('edit_post', $post_id))
        return;

    if (isset($_POST['dfh_linked_sample_id'])) {
        $sample_id = absint($_POST['dfh_linked_sample_id']);
        if ($sample_id) {
            update_post_meta($post_id, '_dfh_linked_sample_id', $sample_id);
        } else {
            delete_post_meta($post_id, '_dfh_linked_sample_id');
        }
    }
}
add_action('save_post_course', 'dfh_save_course_sample');

function dfh_register_testimonial_meta_box()
{
    add_meta_box(
        'dfh_testimonial_details_box',
        __('Student Details', 'dfh'),
        'dfh_render_testimonial_meta_box',
        'testimonial',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'dfh_register_testimonial_meta_box');

function dfh_render_testimonial_meta_box($post)
{
    wp_nonce_field('dfh_save_testimonial_meta', 'dfh_testimonial_nonce');
    $author_title = get_post_meta($post->ID, '_dfh_testimonial_author_title', true);
    $author_url = get_post_meta($post->ID, '_dfh_testimonial_author_url', true);
    ?>
    <p>
        <label for="dfh_testimonial_author_title"><strong>Author Title / Role / Company:</strong></label><br />
        <input type="text" id="dfh_testimonial_author_title" name="dfh_testimonial_author_title"
            value="<?php echo esc_attr($author_title); ?>" style="width: 100%; margin-top: 5px;"
            placeholder="e.g. Senior Frontend Developer" />
    </p>
    <p style="margin-top: 15px;">
        <label for="dfh_testimonial_author_url"><strong>Website / Portfolio URL (Optional):</strong></label><br />
        <input type="url" id="dfh_testimonial_author_url" name="dfh_testimonial_author_url"
            value="<?php echo esc_attr($author_url); ?>" style="width: 100%; margin-top: 5px;"
            placeholder="https://example.com" />
    </p>
    <?php
}

function dfh_save_testimonial_meta($post_id)
{
    if (!isset($_POST['dfh_testimonial_nonce']) || !wp_verify_nonce($_POST['dfh_testimonial_nonce'], 'dfh_save_testimonial_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if (!current_user_can('edit_post', $post_id))
        return;

    if (isset($_POST['dfh_testimonial_author_title'])) {
        update_post_meta($post_id, '_dfh_testimonial_author_title', sanitize_text_field($_POST['dfh_testimonial_author_title']));
    }
    if (isset($_POST['dfh_testimonial_author_url'])) {
        update_post_meta($post_id, '_dfh_testimonial_author_url', esc_url_raw($_POST['dfh_testimonial_author_url']));
    }
}
add_action('save_post_testimonial', 'dfh_save_testimonial_meta');
