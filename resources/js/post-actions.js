import request from './request';

export const toggleAction = ({ active, count, on, off, failed }) => ({
    active,
    count,
    on,
    off,
    busy: false,
    error: '',

    async toggle(form) {
        if (this.busy) {
            return;
        }

        this.busy = true;
        this.error = '';

        try {
            const result = await request(form.action, this.active ? 'DELETE' : 'POST');
            this.active = result.thanked ?? result.bookmarked;
            this.count = result.count ?? this.count;
        } catch (error) {
            this.error = error.text || failed;
        } finally {
            this.busy = false;
        }
    },
});

export const reportAction = ({ done, failed }) => ({
    done,
    sent: false,
    busy: false,
    error: '',

    async send(form) {
        this.busy = true;
        this.error = '';

        try {
            await request(form.action, 'POST', { reason: form.elements.reason.value });
            this.sent = true;
        } catch (error) {
            this.error = error.text || failed;
        } finally {
            this.busy = false;
        }
    },
});
