<?php
/**
 * A certificate of completion, printed to PDF from the browser as it opens.
 * Its styles are css/src/components/certificate.css. Shown by the
 * certificate route (inc/data/certificate.php) once it has checked the
 * student finished the course.
 *
 * $args: student_name, course_title, completion_date.
 */
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Certificate of Completion - <?php echo esc_html($args['course_title']); ?></title>
    <link rel="stylesheet" href="https://use.typekit.net/lrj6kun.css" />
    <link rel="stylesheet" href="<?php echo esc_url(dfh_library_css('dfh-components.css')); ?>" />
    <link rel="stylesheet" href="<?php echo esc_url(dfh_library_css('themes/dfh.css')); ?>" />
    <link rel="stylesheet" href="<?php echo esc_url(get_theme_file_uri('css/dfh-course.css') . '?v=' . filemtime(get_theme_file_path('css/dfh-course.css'))); ?>" />
</head>

<body class="certificate-page" onload="window.print();">
    <div class="certificate-wrapper">
        <h1>Certificate of Completion</h1>
        <h2>This is proudly presented to</h2>
        <div class="student-name"><?php echo esc_html($args['student_name']); ?></div>
        <p>for successfully completing the course requirements for</p>
        <div class="course-title"><?php echo esc_html($args['course_title']); ?></div>

        <div class="meta-footer">
            <div>
                <strong>Date:</strong>
                <?php echo esc_html($args['completion_date']); ?>
            </div>
            <div><strong>Design for Humans</strong></div>
        </div>
    </div>
    <span class="logo">Design for Humans</span>
</body>

</html>
