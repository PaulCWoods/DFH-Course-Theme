/**
 * The lesson page: Complete and go on, the bookmark toggle and their Toasts.
 * Loaded on lessons the visitor can read (inc/assets.php), which sets
 * window.dfhLesson.ajaxUrl before it.
 */
(() => {
    const { ajaxUrl } = window.dfhLesson;
    const toasts = document.getElementById('dfh-toasts');
    if (!toasts) return;
    toasts.showPopover();

    // A Toast: success ones go after 6 seconds unless hovered or focused;
    // errors stay until dismissed (WCAG 2.2.1)
    const toast = (title, intent = 'success') => {
        const item = document.createElement('div');
        item.className = `banner banner--${intent} banner--round toast`;
        item.innerHTML = `<span class="icon-box" aria-hidden="true"><svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#${intent === 'danger' ? 'Error' : 'Check'}"/></svg></span>
            <div class="banner__body"><p class="text font-bold"></p></div>
            <button type="button" class="button button--icon banner__action"><svg class="icon" width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#x"/></svg><span class="sr-only">Dismiss</span></button>`;
        item.querySelector('p').textContent = title;
        item.querySelector('button').addEventListener('click', () => item.remove());
        toasts.append(item);
        if (intent === 'danger') return;
        const close = () => { if (!item.matches(':hover, :focus-within')) item.remove(); else setTimeout(close, 1000); };
        setTimeout(close, 6000);
    };

    const post = (data) => fetch(ajaxUrl, { method: 'POST', body: new URLSearchParams(data) }).then((r) => r.json());

    // Busy: keep the Button's focus and name, block a second press
    const busy = (button, on) => {
        button.classList.toggle('is-busy', on);
        on ? button.setAttribute('aria-disabled', 'true') : button.removeAttribute('aria-disabled');
    };

    const complete = document.getElementById('dfh-complete-btn');
    const completeStatus = document.getElementById('dfh-complete-status');
    complete?.addEventListener('click', () => {
        if (complete.classList.contains('is-busy')) return;
        busy(complete, true);
        completeStatus.textContent = 'Saving your progress…';
        post({ action: 'dfh_mark_complete', lesson_id: complete.dataset.lessonId, nonce: complete.dataset.nonce })
            .then((data) => {
                if (!data.success || !data.data.next_url) throw new Error();
                completeStatus.textContent = 'Saved. Opening the next page…';
                window.location.href = data.data.next_url;
            })
            .catch(() => {
                busy(complete, false);
                completeStatus.textContent = 'Your progress wasn’t saved. Check your connection and try again.';
            });
    });

    const bookmark = document.getElementById('dfh-bookmark-btn');
    bookmark?.addEventListener('click', () => {
        if (bookmark.classList.contains('is-busy')) return;
        busy(bookmark, true);
        post({ action: 'dfh_toggle_bookmark', lesson_id: bookmark.dataset.lessonId, nonce: bookmark.dataset.nonce })
            .then((data) => {
                if (!data.success) throw new Error();
                const on = Boolean(data.data.is_bookmarked);
                bookmark.classList.toggle('button--strong', on);
                bookmark.querySelector('.dfh-bookmark-label').textContent = on ? 'Bookmarked' : 'Bookmark';
                bookmark.querySelector('.icon:not(.spinner) use').setAttribute('href', on ? '#bookmark-filled' : '#bookmark');
                toast(on ? 'Lesson bookmarked' : 'Bookmark removed');
            })
            .catch(() => toast('The bookmark wasn’t saved. Try again.', 'danger'))
            .finally(() => busy(bookmark, false));
    });
})();
