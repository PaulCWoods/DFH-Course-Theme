<?php
/**
 * Paid content: one rule for who can read a lesson, applied on every route
 * WordPress publishes it through, not only the lesson template.
 *
 * - Its content: the_content, which the template, REST, feeds, search and
 *   listings all pass through, and its excerpt (oEmbed, the SEO plugin)
 * - REST: the lesson's footnotes (post meta), and the SEO plugin's head
 * - Listings: no archive and no search results for lessons (the post type's
 *   registration), and lessons kept out of the site's feeds
 * - The PDFs that downloads link to: left out of the public media endpoint
 *
 * The files themselves are still public URLs in uploads, for anyone who has
 * one: moving them behind a check is a separate piece of work.
 */

/**
 * Whether the current visitor may read a lesson: anyone who can edit it, and
 * anyone enrolled in a course it belongs to (in any course, for a lesson in
 * none). The single place to change when a lesson can be opened to everyone.
 */
function dfh_user_can_read_lesson($post_id = null)
{
    $post = get_post($post_id);
    if (!$post || 'lesson' !== $post->post_type) {
        return true;
    }
    if (current_user_can('edit_post', $post->ID)) {
        return true;
    }
    $courses = dfh_get_courses_for_lesson($post->ID);
    if (!$courses) {
        return dfh_user_has_course_access();
    }
    foreach ($courses as $course_id) {
        if (dfh_user_has_course_access(0, $course_id)) {
            return true;
        }
    }
    return false;
}

/* A lesson's content, for someone who can't read it, is nothing. Before
   do_blocks (9), so no block (footnotes included) renders */
function dfh_protect_lesson_content($content)
{
    $post = get_post();
    if ($post && 'lesson' === $post->post_type && !dfh_user_can_read_lesson($post)) {
        return '';
    }
    return $content;
}
add_filter('the_content', 'dfh_protect_lesson_content', 1);
add_filter('the_content_feed', 'dfh_protect_lesson_content', 1);
add_filter('the_excerpt_rss', 'dfh_protect_lesson_content', 1);

/* REST: what the_content doesn't cover (the footnotes are post meta) */
function dfh_protect_lesson_rest($response, $post)
{
    if (dfh_user_can_read_lesson($post)) {
        return $response;
    }
    $data = $response->get_data();
    if (isset($data['content'])) {
        $data['content'] = array('rendered' => '', 'protected' => true);
    }
    if (isset($data['meta']['footnotes'])) {
        $data['meta']['footnotes'] = '';
    }
    unset($data['yoast_head'], $data['yoast_head_json']);
    $response->set_data($data);
    return $response;
}
add_filter('rest_prepare_lesson', 'dfh_protect_lesson_rest', 10, 2);

/* No lessons in the site's feeds (only titles would show, but they'd be
   links readers can't open) */
function dfh_lessons_out_of_feeds($query)
{
    if ($query->is_main_query() && $query->is_feed() && 'lesson' === $query->get('post_type')) {
        $query->set('post_type', 'post');
    }
}
add_action('pre_get_posts', 'dfh_lessons_out_of_feeds');

/* Excerpts are made from the content outside the loop too (oEmbed's
   description, the SEO plugin), so they're checked by their own post */
function dfh_protect_lesson_excerpt($excerpt, $post = null)
{
    return dfh_user_can_read_lesson($post) ? $excerpt : '';
}
add_filter('get_the_excerpt', 'dfh_protect_lesson_excerpt', 1, 2);

/* After the SEO plugin (10), which adds its own description */
function dfh_protect_lesson_oembed($data, $post)
{
    if (!dfh_user_can_read_lesson($post)) {
        unset($data['description']);
    }
    return $data;
}
add_filter('oembed_response_data', 'dfh_protect_lesson_oembed', 20, 2);

/* The media endpoint lists every upload with its URL: PDFs (the downloads)
   only for people who can upload files. The endpoint applies its own
   mime_type parameter after this filter, so the PDFs are left out by ID */
function dfh_pdf_ids()
{
    return get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'post_mime_type' => 'application/pdf',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ));
}

function dfh_hide_pdfs_from_rest($args)
{
    if (!current_user_can('upload_files')) {
        $args['post__not_in'] = array_merge($args['post__not_in'] ?? array(), dfh_pdf_ids());
    }
    return $args;
}
add_filter('rest_attachment_query', 'dfh_hide_pdfs_from_rest');

/* And one PDF asked for by its ID */
function dfh_hide_pdf_from_rest($result, $server, $request)
{
    if (null === $result && !current_user_can('upload_files')
        && preg_match('#^/wp/v2/media/(\d+)#', $request->get_route(), $match)
        && 'application/pdf' === get_post_mime_type((int) $match[1])) {
        return new WP_Error('rest_post_invalid_id', __('Invalid post ID.'), array('status' => 404));
    }
    return $result;
}
add_filter('rest_pre_dispatch', 'dfh_hide_pdf_from_rest', 10, 3);
