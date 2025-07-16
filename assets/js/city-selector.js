// assets/js/city-selector.js
export const citySelector = (data, initialState = '', initialCity = '') => {
    return {
        allCities: data,
        selectedState: initialState,
        selectedCity: initialCity,
        get filteredCities() {
            if (!this.selectedState) return [];
            
            const stateEntry = this.allCities.find(s =>
                s.acronym === this.selectedState || s.name === this.selectedState
            );
            return stateEntry ? stateEntry.cities : [];
        },
        init() {
        }
    };
};