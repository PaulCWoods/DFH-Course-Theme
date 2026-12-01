/**
 * The download's PDF Attachment box: choose or upload a PDF from the media
 * library, or remove it. Loaded on the download edit screens.
 */
(() => {
    const field = document.getElementById('dfh_download_attachment_id');
    const preview = document.getElementById('dfh-pdf-preview');
    const upload = document.getElementById('dfh_upload_pdf_button');
    const remove = document.getElementById('dfh_remove_pdf_button');
    if (!field || !upload) return;

    const show = (url) => {
        preview.textContent = url ? 'Selected File: ' : 'No PDF selected.';
        if (url) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.textContent = url;
            preview.append(link);
        }
        remove.style.display = url ? '' : 'none';
    };

    let frame;
    upload.addEventListener('click', (event) => {
        event.preventDefault();
        frame ??= wp.media({
            title: 'Select PDF for Download',
            button: { text: 'Use this PDF' },
            library: { type: 'application/pdf' },
            multiple: false,
        });
        frame.off('select').on('select', () => {
            const attachment = frame.state().get('selection').first().toJSON();
            field.value = attachment.id;
            show(attachment.url);
        });
        frame.open();
    });

    remove.addEventListener('click', (event) => {
        event.preventDefault();
        field.value = '';
        show('');
    });
})();
