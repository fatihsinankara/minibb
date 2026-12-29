import Alpine from 'alpinejs';
import draftForm from './draft-form';
import markdownEditor from './markdown-editor';
import { reportAction, toggleAction } from './post-actions';

Alpine.data('markdownEditor', markdownEditor);
Alpine.data('draftForm', draftForm);
Alpine.data('toggleAction', toggleAction);
Alpine.data('reportAction', reportAction);
Alpine.start();

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) {
        return;
    }

    const root = document.documentElement;
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';

    try {
        localStorage.setItem('theme', root.dataset.theme);
    } catch {
        // Storage is blocked: the choice lasts until the next page.
    }
});
