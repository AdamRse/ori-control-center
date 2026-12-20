// Docker page: forwards live container states (occ:live → channel "docker") to the dockerList component.
import { listen } from '../core/live';

export default function docker() {
    listen('docker', 'docker.updated', (payload) => {
        document.dispatchEvent(new CustomEvent('docker:live', { detail: payload }));
    });
}
