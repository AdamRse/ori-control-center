// Services page: forwards live unit states (occ:live → channel "services") to the servicesList component.
import { listen } from '../core/live';

export default function services() {
    listen('services', 'services.updated', (payload) => {
        document.dispatchEvent(new CustomEvent('services:live', { detail: payload }));
    });
}
