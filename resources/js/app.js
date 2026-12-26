import Alpine from 'alpinejs';
import selectDropdown from './select-dropdown';
import browsePreference from './browse-preference';
import materialUpload from './material-upload';

window.Alpine = Alpine;
Alpine.data('selectDropdown', selectDropdown);
Alpine.data('browsePreference', browsePreference);
Alpine.data('materialUpload', materialUpload);
Alpine.start();

if (window.isSecureContext && 'serviceWorker' in navigator && document.querySelector('link[rel=manifest]')) {
    navigator.serviceWorker.register('/service-worker.js').catch(() => {
        // The online library remains usable if offline setup is unavailable.
    });
}
