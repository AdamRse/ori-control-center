// Light / dark / system segmented control (see components/theme-switcher.blade.php).
import { getTheme, setTheme } from '../core/theme';

export default () => ({
    mode: getTheme(),

    init() {
        document.addEventListener('theme:change', (event) => (this.mode = event.detail));
    },

    set(mode) {
        setTheme(mode);
    },
});
