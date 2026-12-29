/** Number of `char` right before (step -1) or from (step 1) a position. */
function runLength(text, position, char, step) {
    let length = 0;

    while (text[position + (step < 0 ? -1 - length : length)] === char) {
        length++;
    }

    return length;
}

function longestBacktickRun(text) {
    return Math.max(0, ...(text.match(/`+/g) ?? []).map((run) => run.length));
}

export default ({ previewUrl, texts }) => ({
    ready: false,
    preview: false,
    loading: false,
    html: '',
    message: '',

    init() {
        this.ready = true;
    },

    get field() {
        return this.$refs.field;
    },

    /** Replace a range and select part of the result, keeping the browser's undo history. */
    replace(start, end, text, selectFrom = text.length, selectTo = selectFrom) {
        const field = this.field;
        field.focus();
        field.setSelectionRange(start, end);

        const done = text === '' ? document.execCommand('delete') : document.execCommand('insertText', false, text);

        if (!done) {
            field.setRangeText(text, start, end);
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }

        field.setSelectionRange(start + selectFrom, start + selectTo);
    },

    /** Put a marker around the selection, or take it off when it is already there. */
    wrap(marker) {
        const { value, selectionStart, selectionEnd } = this.field;
        const selected = value.slice(selectionStart, selectionEnd);

        // Markers next to spaces are not Markdown, so leave outer spaces outside.
        const start = selectionStart + (selected.length - selected.trimStart().length);
        const text = selected.trim();
        const end = start + text.length;

        if (text === '') {
            this.replace(selectionStart, selectionEnd, marker + marker, marker.length);
            return;
        }

        const run = Math.min(runLength(value, start, marker[0], -1), runLength(value, end, marker[0], 1));
        const wrapped = marker === '*' ? run % 2 === 1 : run >= marker.length;

        if (wrapped) {
            this.replace(start - marker.length, end + marker.length, text, 0, text.length);
            return;
        }

        // Emphasis cannot span paragraphs, so every line gets its own markers.
        const result = text.replace(/^([^\S\n]*)(\S.*?)([^\S\n]*)$/gm, `$1${marker}$2${marker}$3`);
        const multiline = text.includes('\n');
        this.replace(start, end, result, multiline ? 0 : marker.length, result.length - (multiline ? 0 : marker.length));
    },

    /** Prefix every selected line, or remove the prefix when all lines have it. */
    prefixLines(type) {
        const { value, selectionStart, selectionEnd } = this.field;
        const start = value.lastIndexOf('\n', selectionStart - 1) + 1;
        const nextBreak = value.indexOf('\n', Math.max(selectionStart, selectionEnd - 1));
        const end = nextBreak === -1 ? value.length : nextBreak;
        const lines = value.slice(start, end).split('\n');

        const pattern = { list: /^- /, ordered: /^\d+\. /, quote: /^> ?/ }[type];
        const prefix = { list: () => '- ', ordered: (index) => `${index + 1}. `, quote: () => '> ' }[type];

        const result = lines.every((line) => pattern.test(line))
            ? lines.map((line) => line.replace(pattern, ''))
            : lines.map((line, index) => prefix(index) + line);
        const text = result.join('\n');

        this.replace(start, end, text, lines.length > 1 ? 0 : text.length, text.length);
    },

    code() {
        const { value, selectionStart: start, selectionEnd: end } = this.field;
        const selected = value.slice(start, end);

        if (!selected.includes('\n')) {
            const fence = '`'.repeat(longestBacktickRun(selected) + 1);
            const pad = selected.includes('`') ? ' ' : '';
            const offset = fence.length + pad.length;
            this.replace(start, end, fence + pad + selected + pad + fence, offset, offset + selected.length);
            return;
        }

        const fence = '`'.repeat(Math.max(3, longestBacktickRun(selected) + 1));
        const before = start === 0 || value[start - 1] === '\n' ? '' : '\n';
        const after = end === value.length || value[end] === '\n' ? '' : '\n';
        const body = selected.replace(/\n$/, '');
        const offset = before.length + fence.length + 1;
        this.replace(start, end, `${before}${fence}\n${body}\n${fence}${after}`, offset, offset + body.length);
    },

    link(image = false) {
        const { value, selectionStart: start, selectionEnd: end } = this.field;
        const selected = value.slice(start, end).trim();
        const isUrl = /^https?:\/\/\S+$/.test(selected);
        const label = isUrl ? '' : selected || (image ? texts.imageAlt : '');
        const url = isUrl ? selected : 'https://';
        const open = image ? '![' : '[';
        const text = `${open}${label}](${url})`;
        const urlStart = open.length + label.length + 2;

        if (label === '') {
            this.replace(start, end, text, open.length);
        } else {
            this.replace(start, end, text, urlStart, urlStart + url.length);
        }
    },

    quote({ author, text }) {
        this.preview = false;

        this.$nextTick(() => {
            const value = this.field.value;
            const intro = `**${texts.wrote.replace(':author', author.replace(/([_*\\])/g, '\\$1'))}**`;
            const lines = [intro, '', ...text.trim().split(/\r?\n/)].map((line) => `> ${line}`.trimEnd());
            const gap = value.trim() === '' ? '' : value.endsWith('\n\n') ? '' : value.endsWith('\n') ? '\n' : '\n\n';

            this.replace(value.length, value.length, `${gap}${lines.join('\n')}\n\n`);
            this.field.scrollIntoView({ block: 'center' });
        });
    },

    async showPreview() {
        this.preview = true;
        this.html = '';

        if (this.field.value.trim() === '') {
            this.message = texts.nothing;
            return;
        }

        this.message = texts.loading;
        this.loading = true;

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ body: this.field.value }),
            });

            if (!response.ok) {
                throw new Error(`Preview failed with ${response.status}`);
            }

            this.html = (await response.json()).html;
            this.message = '';
        } catch {
            this.message = texts.failed;
        } finally {
            this.loading = false;
        }
    },
});
