// assets/js/map-loader.js

// Importa o Loader do Google Maps
import { Loader } from '@googlemaps/js-api-loader';

// Define o componente Alpine.js para o mapa
function geoMapComponent() {
    return {
        // Propriedades do nosso componente
        map: null,
        marker: null,
        geocoder: null,
        google: null,
        mapData: {},
        infoWindow: null,
        showAlert: false,
        alertMessage: '',
        coords: {
            lat: 0,
            lng: 0,
        },

        // O método init() do Alpine é chamado quando o componente é carregado
        init() {

            const lat = parseFloat(this.$refs.lat.value || 0);
            const lng = parseFloat(this.$refs.lng.value || 0);

            this.coords.lat = lat;
            this.coords.lng = lng;

            // Adiciona um "escutador" que espera pelo nosso evento customizado
            this.$el.addEventListener('google-maps-ready', (event) => {
                this.google = event.detail.google;
                this.setupMap();
            });

            document.addEventListener('state-changed', (e) => {
                if (this.map) {
                    this.map.setZoom(5);
                    this.getLocationByQueryAddress(e.detail.value + ", Brasil");
                }
            });

            document.addEventListener('city-changed', (e) => {
                if (this.map) {
                    this.map.setZoom(16);
                    this.getLocationByQueryAddress(e.detail.value + " - " + e.detail.state + ", Brasil");
                }
            });
        },
        submitForm() {
            if (!this.coords.lat || !this.coords.lng) {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: {
                        type: 'error',
                        message: 'Por favor, selecione um ponto no mapa.'
                    }
                }));
                return;
            }
            this.$el.submit();
        },
        // O método que contém a sua lógica original de criação do mapa
        setupMap() {

            if (!this.google || !this.google.maps || !this.google.maps.InfoWindow) {
                console.error('Google Maps API não carregada corretamente');
                return;
            }

            this.geocoder = new this.google.maps.Geocoder();
            this.infoWindow = new this.google.maps.InfoWindow();

            this.mapData = this.$refs.mapEl.dataset.map ? JSON.parse(this.$refs.mapEl.dataset.map)[0] : {};
            const useGeolocation = this.mapData.meetMe || (this.coords.lat === 0 && this.coords.lng === 0);

            if (useGeolocation && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => this.loadMap({ lat: pos.coords.latitude, lng: pos.coords.longitude }, this.mapData),
                    err => this.handleGeolocationError(err)
                );
            } else {
                this.loadMap({ lat: this.coords.lat, lng: this.coords.lng }, this.mapData);
            }
        },
        async loadMap(position, mapData = { disableUi: false, draggable: true }, zoom = 15) {
            this.$refs.mapEl.classList.remove('hidden');

            const { Map } = await this.google.maps.importLibrary("maps");
            const { AdvancedMarkerElement } = await this.google.maps.importLibrary("marker");

            const map = new Map(this.$refs.mapEl, {
                center: position,
                zoom: zoom,
                disableDefaultUI: mapData.disableUi,
                mapTypeControl: false,
                scrollwheel: false,
                streetViewControl: false,
                mapTypeId: this.google.maps.MapTypeId.ROADMAP,
                mapId: "DEMO_MAP_ID" //"93ccac6b35bde0593b46cb98"
            });
            this.map = map;
            this.marker = new AdvancedMarkerElement({
                map,
                position: position,
                title: "Arraste para ajustar a localização",
                gmpDraggable: this.mapData.draggable
            });

            // Botão 'Encontrar-me'
            const button = this.createFindMeButton();
            const controlDiv = document.createElement('div');
            controlDiv.appendChild(button);
            this.map.controls[google.maps.ControlPosition.RIGHT_CENTER].push(controlDiv);

            // Adiciona o listener para o final do arrasto
            this.marker.addListener('dragend', (event) => {
                const pos = event.latLng;
                this.coords.lat = pos.lat();
                this.coords.lng = pos.lng();
                this.geocodeByLatLng(pos);
            });

            /* if(this.mapData.meetMe) {
                // Dispara a geocodificação para preencher os campos do formulário
                const latLng = new this.google.maps.LatLng(position);
                this.geocodeByLatLng(latLng);
            } */
        },
        
        handleGeolocationError(error) {
            this.showAlert = true;
            this.alertMessage = error.code === 1
                ? 'Permissão de localização negada.'
                : `Erro ao obter localização: ${error.message}`;
        },
        geocodeByLatLng(latlng) {
            if (!this.geocoder || !this.map) return;
            
            this.geocoder.geocode({ location: latlng }, (results, status) => {
                if (status === this.google.maps.GeocoderStatus.OK && results[0]) {
                    const data = results[0];
                    const position = {
                        lat: data.geometry.location.lat(),
                        lng: data.geometry.location.lng()
                    };
                    this.map.setCenter(position);
                    this.marker.position = position;
                    this.coords.lat = position.lat;
                    this.coords.lng = position.lng;
                    this.fillAddressFromComponents(data.address_components);
                }
            });
        },
        getLocationByQueryAddress(query) {
            if (!this.geocoder || !this.map) return;
            
            this.geocoder.geocode({ address: query }, (results, status) => {
                if (status === this.google.maps.GeocoderStatus.OK && results[0]) {
                    const data = results[0];
                    const geometryLocation = data.geometry.location;
                    
                    const position = { 
                        lat: geometryLocation.lat(), 
                        lng: geometryLocation.lng() 
                    };
                    
                    this.map.setCenter(position);
                    this.marker.position = position;
                    this.coords.lat = position.lat;
                    this.coords.lng = position.lng;
                    this.fillAddressFromComponents(data.address_components);
                }
            });
        },
        fillAddressFromComponents(components) {
            let tempState = null;
            let tempCity = null;
            this.$refs.lat.value = this.coords.lat;
            this.$refs.lng.value = this.coords.lng;

            for (const comp of components) {
                const val = comp.long_name;
                switch (comp.types[0]) {
                    case 'street_number':
                        this.setValue(this.$refs.number, val); 
                        break;
                    case 'route':
                        this.setValue(this.$refs.street, val); 
                        break;
                    case 'sublocality_level_1':
                    case 'sublocality':
                    case 'neighborhood':
                        this.setValue(this.$refs.neighborhood, val); 
                        break;
                    case 'postal_code':
                        this.setValue(this.$refs.postalCode, val); 
                        break;
                    case 'administrative_area_level_1':
                        tempState = comp.short_name;
                        break;
                    case 'administrative_area_level_2':
                        tempCity = val;
                        break;
                }
            }

            if (tempState) {
                this.setState(tempState);
                // Aguarda Alpine atualizar a lista de cidades (reatividade)
                setTimeout(() => {
                    if (tempCity) {
                        this.setCity(tempCity);
                    }
                }, 50);
            }
        },
        setCity(value) {
            var el = document.querySelector('[data-id="city"]');
            if (!el) return;
            const data = Alpine.$data(el);
            data.selectedCity = value;
        },
        setState(value) {
            const el = document.querySelector('[data-id="state"]');
            if (!el) return;
            const data = Alpine.$data(el);
            data.selectedState = value;
        },
        setValue(el, value) {
            if (el) el.value = value;
        },
        requestPermission() {
            navigator.permissions.query({ name: 'geolocation' }).then(result => {
                if (result.state !== 'denied') {
                    this.showAlert = false;
                    this.initMap();
                } else {
                    alert('Permissão de localização ainda negada. Ajuste manualmente nas configurações.');
                }
            });
        },

        createFindMeButton() {
            const btn = document.createElement('button');
            btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 512 512" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M256 0c17.7 0 32 14.3 32 32V66.7C368.4 80.1 431.9 143.6 445.3 224H480c17.7 0 32 14.3 32 32s-14.3 32-32 32H445.3C431.9 368.4 368.4 431.9 288 445.3V480c0 17.7-14.3 32-32 32s-32-14.3-32-32V445.3C143.6 431.9 80.1 368.4 66.7 288H32c-17.7 0-32-14.3-32-32s14.3-32 32-32H66.7C80.1 143.6 143.6 80.1 224 66.7V32c0-17.7 14.3-32 32-32zM128 256c0 70.7 57.3 128 128 128s128-57.3 128-128s-57.3-128-128-128s-128 57.3-128 128zm128 80c-44.2 0-80-35.8-80-80s35.8-80 80-80s80 35.8 80 80s-35.8 80-80 80z"/></svg>`;
            btn.className = 'bg-white border border-gray-300 h-10 mr-2 p-2 rounded shadow shadow-sm text-gray-600 w-10 cursor-pointer';
            btn.title = 'Encontrar-me';
            btn.type = 'button';
            btn.addEventListener('click', async () => {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        async (pos) => {
                            const position = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                            this.map.setCenter(position);
                            this.map.setZoom(16);
                            this.marker.position = position;
                            this.coords.lat = pos.coords.latitude;
                            this.coords.lng = pos.coords.longitude;
                            // Dispara a geocodificação para preencher os campos do formulário
                            const latLng = new this.google.maps.LatLng(pos.coords.latitude, pos.coords.longitude);
                            this.geocodeByLatLng(latLng);
                        },
                        () => this.handleGeolocationError({ code: 1, message: 'Negado pelo usuário' })
                    );
                }
            });

            return btn;
        }
    };
}

// Cria a função que carrega a API do Google e dispara o evento
async function initializeGoogleMaps() {
    const apiKey = window.googleMapsApiKey;
    if (!apiKey) {
        console.error('Chave de API do Google Maps não encontrada! defina: window.googleMapsApiKey = apiKey ');
        return;
    }

    const loader = new Loader({
        apiKey: apiKey,
        version: "weekly",
        libraries: ["geocoding", "places", "marker"]
    });

    try {
        const google = await loader.load();
        const mapComponentElement = document.querySelector('#geo-map');
        if (mapComponentElement) {
            mapComponentElement.dispatchEvent(new CustomEvent('google-maps-ready', { 
                detail: { google: google },
                bubbles: true 
            }));
        }
    } catch (e) {
        console.error("Falha ao carregar a API do Google Maps", e);
    }
}

// Exportamos as funções para que possam ser importadas em outros ficheiros
export { geoMapComponent, initializeGoogleMaps };