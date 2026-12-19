// Entry point: bootstrap only (Alpine components + lazy page modules).
import Alpine from 'alpinejs';
import { registerComponents } from './core/components';
import { loadPageModules } from './core/modules';

window.Alpine = Alpine;

registerComponents(Alpine);
Alpine.start();
loadPageModules();
