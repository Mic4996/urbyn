// address.js
import { Alpine } from '../../base.js';
import { geoMapComponent, initializeGoogleMaps } from '../map-loader.js';
import { citySelector } from '../city-selector.js';

window.geoMapComponent = geoMapComponent;
window.initializeGoogleMaps = initializeGoogleMaps;
window.citySelector = citySelector;

window.Alpine = Alpine;
Alpine.start();