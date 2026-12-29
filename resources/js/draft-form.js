import request from './request';

const DELAY = 2000;

export default ({ url, discussionId, texts }) => ({
    state: 'idle',
    message: '',
    timer: null,
    running: null,
    dirty: false,
    leaving: false,

    show(state, message = '') {
        this.state = state;
        this.message = message;
    },

    changed() {
        this.dirty = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.save(), DELAY);
    },

    /** Save right away when the tab is hidden or closed. */
    flush() {
        if (document.visibilityState === 'hidden' && this.dirty) {
            this.save();
        }
    },

    /** One request at a time, so that a new draft is not created twice. */
    save() {
        clearTimeout(this.timer);

        if (!this.leaving) {
            this.running ??= this.send().finally(() => {
                this.running = null;
            });
        }

        return this.running;
    },

    async send() {
        const fields = this.$root.elements;
        const draft = {
            title: fields.title?.value.trim() || null,
            body: fields.body.value.trim() === '' ? null : fields.body.value,
            category_id: fields.category_id?.value || null,
            discussion_id: discussionId,
        };
        const id = this.$refs.draft.value;
        const empty = !draft.title && !draft.body;

        this.dirty = false;

        if (empty && !id) {
            this.show('idle');
            return;
        }

        this.show('saving', texts.saving);

        try {
            if (empty) {
                await request(`${url}/${id}`, 'DELETE');
                this.$refs.draft.value = '';
                this.show('idle');
            } else {
                const saved = await request(id ? `${url}/${id}` : url, id ? 'PUT' : 'POST', draft, { keepalive: document.visibilityState === 'hidden' });
                this.$refs.draft.value = saved.id;
                const time = new Date().toLocaleTimeString(document.documentElement.lang, { hour: '2-digit', minute: '2-digit' });
                this.show('saved', texts.saved.replace(':time', time));
            }
        } catch (error) {
            this.dirty = true;

            // The draft was deleted elsewhere, start a new one.
            if (error.status === 404 && id) {
                this.$refs.draft.value = '';
                return this.send();
            }

            this.show('failed', error.text || texts.failed);
        }

        // Typed while the request was on its way.
        if (this.dirty && this.state !== 'failed') {
            this.changed();
        }
    },

    /** Publishing removes the draft, so a save still on its way must finish first. */
    async submitting(event) {
        if (this.leaving) {
            return;
        }

        const { running } = this;
        clearTimeout(this.timer);
        this.leaving = true;

        if (running) {
            event.preventDefault();
            await running;
            this.$root.requestSubmit();
        }
    },
});
