// Registers every Alpine component of components/ (1 file = 1 component, file name = component name).
const modules = import.meta.glob('../components/*.js', { eager: true });

export function registerComponents(Alpine) {
    for (const [path, module] of Object.entries(modules)) {
        const name = path.split('/').pop().replace(/\.js$/, '');
        Alpine.data(name, module.default);
    }
}
