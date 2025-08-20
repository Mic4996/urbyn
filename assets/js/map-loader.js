// assets/js/map-loader.js

// Importa o Loader do Google Maps
import { Loader } from '@googlemaps/js-api-loader';

/**
 * Módulo para gerenciar a funcionalidade do Google Maps.
 */
export const geoMapComponent = (mapElement, formElement, formId) => {
    
    // Propriedades do componente
    const mapRefs = {
        map: null,
        marker: null,
        geocoder: null,
        google: null,
        infoWindow: null,
        coords: {
            lat: 0,
            lng: 0,
        },
        alertElement: formElement.querySelector('.js-content-alert'),
        alertMessageElement: formElement.querySelector('.js-content-alert .message'),
        inputCordsLat: formElement.querySelector('.js-coords-lat'),
        inputCordsLng: formElement.querySelector('.js-coords-lng'),
        citySelect: formElement.querySelector('.js-city-select'),
        stateSelect: formElement.querySelector('.js-state-select'),
        inputStreet: formElement.querySelector('.js-map-street'),
        inputNeighborhood: formElement.querySelector('.js-map-neighborhood'),
        inputNumber: formElement.querySelector('.js-map-number'),
        inputComplement: formElement.querySelector('.js-map-complement'),
        inputPostalCode: formElement.querySelector('.js-map-postal-code'),
    };

    /**
     * Inicializa o componente do mapa.
     * @param {object} google Google Maps API object
     * @param {object} citySelectorInstance Instância do seletor de cidade
     */
    const init = (google, citySelectorInstance) => {
        mapRefs.google = google;
        mapRefs.geocoder = new google.maps.Geocoder();
        mapRefs.infoWindow = new google.maps.InfoWindow();

        const mapData = JSON.parse(mapElement.dataset.map || '[{}]')[0];
        
        // Adiciona um listener para o botão de solicitar permissão novamente
        const permissionButton = mapRefs.alertElement.querySelector('button');
        permissionButton.addEventListener('click', () => requestPermission(mapData, citySelectorInstance));
        
        mapRefs.coords.lat = parseFloat(mapRefs.inputCordsLat.value) || 0;
        mapRefs.coords.lng = parseFloat(mapRefs.inputCordsLng.value) || 0;
        
        const useGeolocation = mapData.meetMe || (mapRefs.coords.lat === 0 && mapRefs.coords.lng === 0);

        if (useGeolocation && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                pos => loadMap({ lat: pos.coords.latitude, lng: pos.coords.longitude }, mapData, citySelectorInstance),
                err => handleGeolocationError(err)
            );
        } else {
            loadMap({ lat: mapRefs.coords.lat, lng: mapRefs.coords.lng }, mapData, citySelectorInstance);
        }

        // Move os listeners de eventos personalizados para dentro do init, para evitar o loop
        formElement.addEventListener('state-changed-' + formId, (e) => {
            if (mapRefs.map) {
                mapRefs.map.setZoom(5);
                getLocationByQueryAddress(e.detail.value + ", Brasil", citySelectorInstance);
            }
        });

        formElement.addEventListener('city-changed-' + formId, (e) => {
            if (mapRefs.map) {
                mapRefs.map.setZoom(16);
                getLocationByQueryAddress(e.detail.value + " - " + e.detail.state + ", Brasil", citySelectorInstance);
            }
        });
    };

    const requestPermission = (mapData, citySelectorInstance) => {
            navigator.permissions.query({ name: 'geolocation' }).then(result => {
                if (result.state !== 'denied') {
                    mapRefs.alertElement.classList.add('hidden');
                    const position = { lat: mapRefs.coords.lat, lng: mapRefs.coords.lng };
                    loadMap(position, mapData, citySelectorInstance);
                } else {
                    alert('Permissão de localização ainda negada. Ajuste manualmente nas configurações.');
                }
            });
        };

    /**
     * Carrega o mapa na página.
     */
    const loadMap = async (position, mapData = {}, citySelectorInstance, zoom = 15) => {
        mapElement.classList.remove('hidden');

        const { Map } = await mapRefs.google.maps.importLibrary("maps");
        const { AdvancedMarkerElement } = await mapRefs.google.maps.importLibrary("marker");

        const map = new Map(mapElement, {
            center: position,
            zoom: zoom,
            disableDefaultUI: mapData.disableUi,
            mapTypeControl: false,
            scrollwheel: false,
            streetViewControl: false,
            mapTypeId: mapRefs.google.maps.MapTypeId.ROADMAP,
            mapId: "DEMO_MAP_ID"
        });
        mapRefs.map = map;
        mapRefs.marker = new AdvancedMarkerElement({
            map,
            position: position,
            title: "Arraste para ajustar a localização",
            gmpDraggable: mapData.draggable
        });

        const findMeButton = createFindMeButton(citySelectorInstance);
        const controlDiv = document.createElement('div');
        controlDiv.appendChild(findMeButton);
        mapRefs.map.controls[google.maps.ControlPosition.RIGHT_CENTER].push(controlDiv);

        mapRefs.marker.addListener('dragend', (event) => {
            const pos = event.latLng;
            mapRefs.coords.lat = pos.lat();
            mapRefs.coords.lng = pos.lng();
            geocodeByLatLng(pos, citySelectorInstance);
        });
        
        // Se a geolocalização foi usada, preenche os campos do formulário
        if(mapData.meetMe) {
            const latLng = new mapRefs.google.maps.LatLng(position);
            geocodeByLatLng(latLng, citySelectorInstance);
        }
    };
    
    /**
     * Trata erros de geolocalização.
     */
    const handleGeolocationError = (error) => {
        if (mapRefs.alertElement) {
            mapRefs.alertElement.classList.remove('hidden');
            mapRefs.alertMessageElement.textContent = error.code === 1 
                ? 'Permissão de localização negada.' 
                : `Erro ao obter localização: ${error.message}`;
        }
    };

    /**
     * Realiza a geocodificação inversa (coordenadas para endereço).
     */
    const geocodeByLatLng = (latlng, citySelectorInstance) => {
        if (!mapRefs.geocoder || !mapRefs.map) return;
        
        mapRefs.geocoder.geocode({ location: latlng }, (results, status) => {
            if (status === mapRefs.google.maps.GeocoderStatus.OK && results[0]) {
                const data = results[0];
                const position = {
                    lat: data.geometry.location.lat(),
                    lng: data.geometry.location.lng()
                };
                mapRefs.map.setCenter(position);
                mapRefs.marker.position = position;
                mapRefs.coords.lat = position.lat;
                mapRefs.coords.lng = position.lng;
                fillAddressFromComponents(data.address_components, citySelectorInstance);
            }
        });
    };

    /**
     * Realiza a geocodificação de um endereço (texto para coordenadas).
     */
    const getLocationByQueryAddress = (query, citySelectorInstance) => {
        if (!mapRefs.geocoder || !mapRefs.map) return;
        
        mapRefs.geocoder.geocode({ address: query }, (results, status) => {
            if (status === mapRefs.google.maps.GeocoderStatus.OK && results[0]) {
                const data = results[0];
                const geometryLocation = data.geometry.location;
                
                const position = { 
                    lat: geometryLocation.lat(), 
                    lng: geometryLocation.lng() 
                };
                
                mapRefs.map.setCenter(position);
                mapRefs.marker.position = position;
                mapRefs.coords.lat = position.lat;
                mapRefs.coords.lng = position.lng;
                fillAddressFromComponents(data.address_components, citySelectorInstance);
            }
        });
    };

    /**
     * Preenche os campos do formulário a partir dos componentes de endereço.
     */
    const fillAddressFromComponents = (components, citySelectorInstance) => {
        mapRefs.inputCordsLat.value = mapRefs.coords.lat;
        mapRefs.inputCordsLng.value = mapRefs.coords.lng;
        
        let tempState = null;
        let tempCity = null;

        for (const comp of components) {
            const val = comp.long_name;
            switch (comp.types[0]) {
                case 'street_number':
                    mapRefs.inputNumber.value = val;
                    break;
                case 'route':
                    mapRefs.inputStreet.value = val;
                    break;
                case 'sublocality_level_1':
                case 'sublocality':
                case 'neighborhood':
                    mapRefs.inputNeighborhood.value = val;
                    break;
                case 'postal_code':
                    mapRefs.inputPostalCode.value = val;
                    break;
                case 'administrative_area_level_1':
                    tempState = comp.short_name;
                    break;
                case 'administrative_area_level_2':
                    tempCity = val;
                    break;
            }
        }
        
        // Atualiza os seletores de estado e cidade diretamente, sem disparar eventos
        if (tempState) {
            mapRefs.stateSelect.value = tempState;
            citySelectorInstance.updateCities(tempState);
            if (tempCity) {
                mapRefs.citySelect.value = tempCity;
            }
        }
    };

    /**
     * Cria o botão "Encontrar-me".
     */
    const createFindMeButton = (citySelectorInstance) => {
        const btn = document.createElement('button');
        btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 512 512" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M256 0c17.7 0 32 14.3 32 32V66.7C368.4 80.1 431.9 143.6 445.3 224H480c17.7 0 32 14.3 32 32s-14.3 32-32 32H445.3C431.9 368.4 368.4 431.9 288 445.3V480c0 17.7-14.3 32-32 32s-32-14.3-32-32V445.3C143.6 431.9 80.1 368.4 66.7 288H32c-17.7 0-32-14.3-32-32s14.3-32 32-32H66.7C80.1 143.6 143.6 80.1 224 66.7V32c0-17.7 14.3-32 32-32zM128 256c0 70.7 57.3 128 128 128s128-57.3 128-128s-57.3-128-128-128s-128 57.3-128 128zm128 80c-44.2 0-80-35.8-80-80s35.8-80 80-80s80 35.8 80 80s-35.8 80-80 80z"/></svg>`;
        btn.className = 'bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 h-10 mr-2 p-2 rounded shadow-sm text-gray-600 dark:text-gray-300 w-10 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors';
        btn.title = 'Encontrar-me';
        btn.type = 'button';
        btn.addEventListener('click', () => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        const position = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                        mapRefs.map.setCenter(position);
                        mapRefs.map.setZoom(16);
                        mapRefs.marker.position = position;
                        mapRefs.coords.lat = pos.coords.latitude;
                        mapRefs.coords.lng = pos.coords.longitude;
                        const latLng = new mapRefs.google.maps.LatLng(pos.coords.latitude, pos.coords.longitude);
                        geocodeByLatLng(latLng, citySelectorInstance);
                    },
                    err => handleGeolocationError(err)
                );
            }
        });

        return btn;
    };
    
    return {
        init,
        getLocationByQueryAddress,
        submitForm: () => {
            if (mapRefs.coords.lat === 0 || mapRefs.coords.lng === 0) {
                alert('Por favor, selecione um ponto no mapa.');
                return;
            }
            formElement.submit();
        }
    };
};

/**
 * Cria a função que carrega a API do Google e dispara o evento.
 */
export async function initializeGoogleMaps(mapElement, formElement, citySelectorInstance, formId) {
    const apiKey = window.googleMapsApiKey;
    if (!apiKey) {
        console.error('Chave de API do Google Maps não encontrada!');
        return;
    }

    const loader = new Loader({
        apiKey: apiKey,
        version: "weekly",
        libraries: ["geocoding", "places", "marker"]
    });

    try {
        const google = await loader.load();
        const mapComponent = geoMapComponent(mapElement, formElement, formId);
        mapComponent.init(google, citySelectorInstance); // Passa a instância do seletor
        
    } catch (e) {
        console.error("Falha ao carregar a API do Google Maps", e);
    }
}
