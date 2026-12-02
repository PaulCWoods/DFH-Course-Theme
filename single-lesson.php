<?php
$lesson_id = get_the_ID();
$user_id = get_current_user_id();
$course_id = dfh_lesson_course_id($lesson_id, $user_id);

// Only students enrolled in the lesson's course can read it, unless it's
// free. An old link to a lesson that was free says until when, and where to
// go next: the course, the newsletter, or the lesson that's free now.
if (!dfh_user_can_read_lesson($lesson_id)) {
    $free_until = dfh_lesson_free_until($lesson_id);
    $free_now = $course_id ? dfh_free_lessons_in_course($course_id) : array();
    get_header();
    get_template_part('content', 'course-header');
    ?>
    <main class="main" id="main">
        <article class="article prose font-sizing-fluid wrapper">
            <?php if ($free_until): ?>
                <h1><?php the_title(); ?></h1>
                <div class="banner banner--info prose-end">
                    <span class="icon-box" aria-hidden="true"><svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#info" /></svg></span>
                    <div class="banner__body">
                        <p class="text font-bold">This lesson was free to read until <?php echo esc_html(wp_date(get_option('date_format'), $free_until)); ?>.</p>
                        <p class="small-text">It's part of <?php echo $course_id ? esc_html(get_the_title($course_id)) : 'the course'; ?>. Get the course to read it, or subscribe to the newsletter to hear when another lesson is free.</p>
                        <div class="cluster mt-sm">
                            <?php if ($course_id): ?>
                                <a class="button button--strong button--accent" href="<?php echo esc_url(get_permalink($course_id)); ?>"><span>Get the course</span></a>
                            <?php endif; ?>
                            <a class="button" href="https://buttondown.com/designforhumans"><span>Subscribe</span></a>
                            <?php if ($free_now): ?>
                                <a class="button" href="<?php echo esc_url(get_permalink($free_now[0])); ?>"><span>Read the free lesson: <?php echo esc_html(get_the_title($free_now[0])); ?></span></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <h1>Student-only content</h1>
                <p>You need to be enrolled in the course to view this lesson.</p>
            <?php endif; ?>
            <?php if (!is_user_logged_in()): ?>
                <p><a href="<?php echo esc_url(home_url('/login/')); ?>" class="button button--strong button--accent"><span>Log
                            in</span></a>
                </p>
            <?php endif; ?>
        </article>
    </main>
    <?php
    get_footer();
    exit;
}

// Each course unlocks in order: a lesson the student hasn't reached sends
// them to their current one (or the course page, once they've finished)
if (!dfh_student_can_open_lesson($lesson_id, $course_id, $user_id)) {
    $current = dfh_get_student_current_lesson($course_id, $user_id);
    $redirect_url = is_int($current) ? get_permalink($current) : ($course_id ? get_permalink($course_id) : home_url('/'));
    wp_safe_redirect($redirect_url);
    exit;
}

// The lesson, its course and where it sits in it
$adjacent = dfh_get_adjacent_lesson($lesson_id, $course_id);
$is_completed = dfh_is_lesson_completed($lesson_id);
$is_bookmarked = dfh_is_lesson_bookmarked($lesson_id);
$playback_id = get_post_meta($lesson_id, 'mux_playback_id', true);
$lesson_code = dfh_get_lesson_hierarchy_number();
$course_lessons = $course_id ? dfh_get_course_lesson_ids($course_id) : dfh_get_ordered_lesson_tree(0);

// A free lesson, read by someone without the course: as the sample was, with
// no progress, bookmark or Complete (they need the course), and an
// invitation to get the course at the end
$free_visitor = dfh_lesson_is_free($lesson_id) && !dfh_user_has_course_access($user_id, $course_id);

// The breadcrumb goes up a level: the parent lesson, else the course
$parent_id = wp_get_post_parent_id($lesson_id);
if ($parent_id) {
    $up_url = get_permalink($parent_id);
    $up_title = get_the_title($parent_id);
} elseif ($course_id) {
    $up_url = get_permalink($course_id);
    $up_title = get_the_title($course_id);
} else {
    $up_url = home_url();
    $up_title = 'Courses home';
}

// The main action: complete this lesson and go on, or finish the course
$is_last_lesson = $course_lessons && (int) end($course_lessons) === (int) $lesson_id;
if ($is_completed && $is_last_lesson) {
    $progress_label = 'Course home';
    $progress_icon = '#house';
} elseif ($is_last_lesson) {
    $progress_label = 'Complete course';
    $progress_icon = '#check';
} else {
    $progress_label = 'Next lesson';
    $progress_icon = '#arrow-right';
}

// Progress through the course, for the panel
$completed_lessons = array_map('intval', dfh_get_completed_lessons());
$progress_total = count($course_lessons);
$progress_count = count(array_intersect($completed_lessons, $course_lessons));
$progress_percent = $progress_total ? round($progress_count / $progress_total * 100) : 0;

/**
 * Template Name: Single Lesson
 * Template Post Type: lesson
 *
 * The template for displaying all single lesson posts.
 */

get_header();
?>

<?php get_template_part('content', 'lesson-head', array(
    'code' => $lesson_code,
    'up_url' => $up_url,
    'up_title' => $up_title,
    'playback_id' => $playback_id,
    'progress' => !$free_visitor,
)); ?>
<main class="main main--flush" id="main">
    <article id="post-<?php the_ID(); ?>" <?php post_class('stack gap-0 min-h-full'); ?>>
        <header class="lesson-header prose font-sizing-fluid bg-darker color-scheme-dark">
            <div class="wrapper">
                <?php if ($free_visitor): ?>
                    <p class="small-heading">Free lesson</p>
                <?php endif; ?>
                <h1 class="lesson-header__title"><?php the_title(); ?></h1>
                <?php
                $lesson_subtitle = function_exists('get_field') ? get_field('subtitle') : get_post_meta($lesson_id, 'subtitle', true);
                if ($lesson_subtitle): ?>
                    <p class="small-heading"><?php echo esc_html($lesson_subtitle); ?></p>
                <?php endif; ?>
                <?php if ($is_completed): ?>
                    <p class="status status--plain status--success"><svg class="icon" width="1em" height="1em"
                            aria-hidden="true" focusable="false">
                            <use href="#check" />
                        </svg><span class="status__text">Complete</span></p>
                <?php endif; ?>
            </div>
        </header>
        <?php get_template_part('content', 'lesson-video', array('playback_id' => $playback_id)); ?>
        <div class="lesson-content">
            <div class="wrapper article__main">
                <div class="lesson-body article__body prose font-sizing-fluid"><?php the_content(); ?></div>
                <aside class="lesson-aside article__aside stack gap-cushion-lg rule" aria-label="Lesson resources">
                    <?php if (!$free_visitor): ?>
                    <div class="lesson-bookmark print:hide">
                        <?php // The label says the state ("Bookmarked"), so this isn't a pressed toggle ?>
                        <button type="button" id="dfh-bookmark-btn"
                            class="button<?php echo $is_bookmarked ? ' button--strong' : ''; ?>"
                            data-lesson-id="<?php echo esc_attr($lesson_id); ?>"
                            data-nonce="<?php echo esc_attr(wp_create_nonce('dfh_bookmark_nonce')); ?>">
                            <span
                                class="dfh-bookmark-label"><?php echo $is_bookmarked ? 'Bookmarked' : 'Bookmark'; ?></span>
                            <svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false">
                                <use href="<?php echo $is_bookmarked ? '#bookmark-filled' : '#bookmark'; ?>" />
                            </svg>
                            <svg class="icon spinner" width="1em" height="1em" aria-hidden="true" focusable="false">
                                <use href="#loader-circle" />
                            </svg>
                        </button>
                    </div>
                    <?php endif; ?>
                    <?php get_template_part('content', 'lesson-resources', array('lesson_id' => $lesson_id)); ?>
                </aside>
            </div>
        </div>
        <div class="lesson-explore stack print:hide">
            <?php
            $children_html = dfh_render_lesson_children($lesson_id, $course_id);
            if ($children_html): ?>
                <section class="wrapper stack" aria-labelledby="lesson-children-heading">
                    <h2 class="heading" id="lesson-children-heading">Lessons in this section</h2>
                    <nav class="navigation-tree navigation-tree--ruled navigation-tree--compact max-w-md"
                        aria-labelledby="lesson-children-heading">
                        <?php echo $children_html; ?>
                    </nav>
                </section>
            <?php endif; ?>
            <?php if ($free_visitor): ?>
                <section class="wrapper stack mt-auto" aria-labelledby="free-lesson-next">
                    <h2 class="heading" id="free-lesson-next">Enjoyed this lesson?</h2>
                    <p class="text">It's one of <?php echo esc_html(count($course_lessons)); ?> lessons in <?php echo $course_id ? esc_html(get_the_title($course_id)) : 'the course'; ?>. Get the course to read the rest and keep track of your progress.</p>
                    <div class="cluster">
                        <a href="<?php echo esc_url($course_id ? get_permalink($course_id) : home_url('/')); ?>" class="button button--strong button--accent">
                            <span>Get the course</span>
                            <svg class="icon icon--dir" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#arrow-right" /></svg>
                        </a>
                    </div>
                </section>
            <?php else: ?>
            <div class="wrapper mt-auto">
                <div class="cluster cluster--end">
                    <?php if ($adjacent['previous']): ?>
                        <a href="<?php echo esc_url(get_permalink($adjacent['previous'])); ?>"
                            class="button button--subtle me-auto">
                            <svg class="icon icon--dir" width="1em" height="1em" aria-hidden="true" focusable="false">
                                <use href="#arrow-left" />
                            </svg>
                            <span>Previous lesson</span>
                        </a>
                    <?php endif; ?>
                    <p class="small-text" role="status" id="dfh-complete-status"></p>
                    <button type="button" id="dfh-complete-btn" class="button button--strong button--accent"
                        data-lesson-id="<?php echo esc_attr($lesson_id); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('dfh_progress_nonce')); ?>">
                        <span><?php echo esc_html($progress_label); ?></span>
                        <svg class="icon icon--dir" width="1em" height="1em" aria-hidden="true" focusable="false">
                            <use href="<?php echo esc_attr($progress_icon); ?>" />
                        </svg>
                        <svg class="icon spinner" width="1em" height="1em" aria-hidden="true" focusable="false">
                            <use href="#loader-circle" />
                        </svg>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </article>
    <?php if (!$free_visitor): ?>
    <dialog id="course-progress" class="dialog dialog--drawer" aria-labelledby="course-progress-title" closedby="any">
        <article class="card">
            <header class="card__header">
                <h2 class="card__title heading" id="course-progress-title">
                    <?php if ($course_id): ?>
                        <a class="link link--plain"
                            href="<?php echo esc_url(get_permalink($course_id)); ?>"><?php echo esc_html(get_the_title($course_id)); ?></a>
                    <?php else: ?>
                        Course
                    <?php endif; ?>
                </h2>
                <button type="button" class="button button--plain button--icon" commandfor="course-progress"
                    command="close">
                    <span class="sr-only">Close</span>
                    <svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false">
                        <use href="#x" />
                    </svg>
                </button>
            </header>
            <div class="card__body card__body--scrollable stack" tabindex="0" aria-labelledby="course-progress-title">
                <div class="field">
                    <div class="field__header">
                        <label for="course-progress-bar" class="field__label label">Your progress</label>
                        <span class="small-text"><?php echo esc_html($progress_percent); ?>% complete</span>
                    </div>
                    <progress id="course-progress-bar" class="progress progress--sm" max="100"
                        value="<?php echo esc_attr($progress_percent); ?>"><?php echo esc_html($progress_percent); ?>%</progress>
                </div>
                <nav class="navigation-tree navigation-tree--compact" aria-label="Lessons">
                    <?php echo dfh_render_lesson_tree($course_id); ?>
                </nav>
            </div>
            <footer class="card__footer">
                <a href="<?php echo esc_url(home_url()); ?>" class="brand">
                    <svg class="brand__mark icon" width="1em" height="1em" aria-hidden="true" focusable="false">
                        <use href="#brand-design-for-humans"></use>
                    </svg>
                    <span class="brand__name">Courses</span>
                </a>
            </footer>
        </article>
    </dialog>
    <?php endif; ?>
    <div class="toast-stack" popover="manual" role="status" aria-label="Notifications" id="dfh-toasts"></div>
</main>
<?php
get_footer();
