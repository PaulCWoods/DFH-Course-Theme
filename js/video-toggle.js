/**
 * The lesson header's video toggle: keeps the video in view as the lesson
 * scrolls (the video-stick class on <html>, styled in lesson-page.css).
 */
const videoToggle = document.getElementById('video-stick-toggle');
videoToggle?.addEventListener('click', () => {
    const on = videoToggle.getAttribute('aria-pressed') !== 'true';
    videoToggle.setAttribute('aria-pressed', String(on));
    document.documentElement.classList.toggle('video-stick', on);
});
