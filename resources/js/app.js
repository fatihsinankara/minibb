import Alpine from 'alpinejs';
import markdownEditor from './markdown-editor';

Alpine.data('markdownEditor', markdownEditor);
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
