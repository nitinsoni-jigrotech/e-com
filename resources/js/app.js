import './bootstrap';

import Alpine from 'alpinejs';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-quill-editor]').forEach((editorEl) => {
        const targetId = editorEl.getAttribute('data-target');
        const textarea = targetId ? document.getElementById(targetId) : null;
        if (!textarea) {
            return;
        }

        const quill = new Quill(editorEl, {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ header: [2, 3, 4, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link', 'blockquote', 'clean'],
                ],
            },
        });

        if (textarea.value) {
            quill.clipboard.dangerouslyPasteHTML(textarea.value);
        }

        const sync = () => {
            const html = quill.root.innerHTML;
            textarea.value = html === '<p><br></p>' ? '' : html;
        };

        quill.on('text-change', sync);
        textarea.closest('form')?.addEventListener('submit', sync);
    });
});
