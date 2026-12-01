<?php
/**
 * Fields: the ACF field groups, registered in code (only when ACF is active).
 */

if (function_exists('acf_add_local_field_group')) {
    acf_add_local_field_group(array(
        'key' => 'group_course_syllabus',
        'title' => 'Course Syllabus',
        'fields' => array(
            array(
                'key' => 'field_course_lessons',
                'label' => 'Select Root Lessons',
                'name' => 'course_root_lessons',
                'type' => 'relationship',
                'instructions' => 'Select the top-level Lessons (Modules) for this course.',
                'post_type' => array('lesson'),
                'return_format' => 'id',
            ),
            array(
                'key' => 'field_course_closed',
                'label' => 'Course closed',
                'name' => 'course_closed',
                'type' => 'true_false',
                'message' => 'Show this course as coming soon and hide access buttons.',
                'default_value' => 0,
                'ui' => 1,
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'course',
                ),
            ),
        ),
    ));

    acf_add_local_field_group(array(
        'key' => 'group_lesson_header',
        'title' => 'Lesson Header',
        'fields' => array(
            array(
                'key' => 'field_lesson_subtitle',
                'label' => 'Subtitle',
                'name' => 'subtitle',
                'type' => 'text',
                'instructions' => 'Optional subtitle displayed beneath the lesson title.',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'lesson',
                ),
            ),
        ),
    ));
}
