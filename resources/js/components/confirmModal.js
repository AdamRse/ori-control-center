// Confirmation modal (see components/modal-confirm.blade.php).
// The dialog is teleported to <body>, so the x-data element and cancel button are kept as references.
export default () => ({
    open: false,
    root: null,
    cancelButton: null,

    init() {
        this.root = this.$el;
    },

    registerCancel(el) {
        this.cancelButton = el;
    },

    show() {
        this.open = true;
        this.$nextTick(() => this.cancelButton?.focus());
    },

    cancel() {
        this.open = false;
    },

    confirm() {
        this.open = false;
        this.root.dispatchEvent(new CustomEvent('confirmed', { bubbles: true }));

        if (this.root.hasAttribute('data-submit')) {
            this.root.closest('form')?.requestSubmit();
        }
    },
});
