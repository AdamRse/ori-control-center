// Entry point: bootstrap only (theme watcher, Alpine components, lazy page modules).
import Alpine from 'alpinejs';
import { registerComponents } from './core/components';
import { loadPageModules } from './core/modules';
import { watchTheme } from './core/theme';

window.Alpine = Alpine;

watchTheme();
registerComponents(Alpine);
Alpine.start();
loadPageModules();
