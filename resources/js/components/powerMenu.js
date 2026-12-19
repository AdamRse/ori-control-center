// Header reboot / poweroff (partials/app/header.blade.php): modal + mandatory confirmation box (checked server-side too).
import { HttpError, postJson } from '../core/http';

export default (url) => ({
    open: false,
    action: 'reboot',
    confirmed: false,
    busy: false,
    error: '',
    done: '',

    show() {
        Object.assign(this, { open: true, action: 'reboot', confirmed: false, error: '', done: '' });
    },

    cancel() {
        if (!this.busy) this.open = false;
    },

    async submit() {
        if (!this.confirmed || this.busy) return;
        this.busy = true;
        this.error = '';

        try {
            this.done = (await postJson(url.replace('__action__', this.action), { confirmed: true })).message;
        } catch (error) {
            this.error = error instanceof HttpError ? error.message : 'Erreur réseau.';
        } finally {
            this.busy = false;
        }
    },
});
