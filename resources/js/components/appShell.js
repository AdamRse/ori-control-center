// App shell state: mobile drawer + desktop sidebar collapsed to icons (persisted).
const KEY = 'occ-sidebar-collapsed';
const desktop = window.matchMedia('(min-width: 1024px)');

function readCollapsed() {
    try {
        return localStorage.getItem(KEY) === '1';
    } catch {
        return false;
    }
}

export default () => ({
    drawer: false,
    collapsed: readCollapsed(),

    init() {
        desktop.addEventListener('change', (event) => event.matches && this.closeDrawer());
    },

    openDrawer() {
        this.drawer = true;
    },

    closeDrawer() {
        this.drawer = false;
    },

    toggleCollapsed() {
        this.collapsed = !this.collapsed;

        try {
            localStorage.setItem(KEY, this.collapsed ? '1' : '0');
        } catch {
            // Storage unavailable: state kept for this page only.
        }
    },
});
