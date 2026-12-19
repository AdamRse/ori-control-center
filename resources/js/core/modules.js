// Lazy-loads pages/<name>.js for each [data-module="<name>"] element; the module's default export receives the element.
const pages = import.meta.glob('../pages/*.js');

export function loadPageModules(root = document) {
    root.querySelectorAll('[data-module]').forEach(async (el) => {
        const loader = pages[`../pages/${el.dataset.module}.js`];

        if (!loader) {
            console.warn(`Module de page introuvable : ${el.dataset.module}`);
            return;
        }

        const { default: init } = await loader();
        init?.(el);
    });
}
