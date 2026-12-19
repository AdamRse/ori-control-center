// Login form: password visibility toggle + busy state on submit (form still posts normally).
export default () => ({
    visible: false,
    busy: false,

    toggle() {
        this.visible = !this.visible;
    },

    submit() {
        this.busy = true;
    },
});
