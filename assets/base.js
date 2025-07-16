// base.js
import './bootstrap.js';
import './styles/app.css';
import Alpine from 'alpinejs';
import { headerShadow } from './js/components/header-shadow.js';
import { toastManager } from './js/components/toast.js';

Alpine.data('headerShadow', headerShadow);
Alpine.data('toastManager', toastManager);

export { Alpine };
