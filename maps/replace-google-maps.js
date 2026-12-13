// Universal Google Maps to OpenStreetMap replacement
// Include this script instead of Google Maps API

// Initialize Leaflet map (replaces google.maps.Map)
function createLeafletMap(elementId, options = {}) {
    const defaultOptions = {
        center: [28.4595, 77.0266],
        zoom: 12
    };
    
    const mapOptions = { ...defaultOptions, ...options };
    const map = L.map(elementId).setView(mapOptions.center, mapOptions.zoom);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    return map;
}

// Create marker (replaces google.maps.Marker)
function createLeafletMarker(map, position, options = {}) {
    const iconColor = options.icon?.includes('green') ? '#27ae60' : 
                     options.icon?.includes('red') ? '#e74c3c' : 
                     options.icon?.includes('blue') ? '#3498db' : '#e74c3c';
    
    const customIcon = L.divIcon({
        html: `<div style="background:${iconColor};width:20px;height:20px;border-radius:50%;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>`,
        iconSize: [20, 20],
        className: 'custom-marker'
    });
    
    const marker = L.marker([position.lat, position.lng], { icon: customIcon }).addTo(map);
    
    if (options.title) {
        marker.bindPopup(options.title);
    }
    
    return marker;
}

// Geocoding replacement
async function geocodeAddress(address) {
    try {
        const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&countrycodes=in&limit=1`);
        const data = await response.json();
        
        if (data.length > 0) {
            return {
                lat: parseFloat(data[0].lat),
                lng: parseFloat(data[0].lon)
            };
        }
    } catch (error) {
        console.error('Geocoding failed:', error);
    }
    return null;
}

// Distance calculation replacement
function calculateDistance(pos1, pos2) {
    const R = 6371; // Earth's radius in km
    const dLat = (pos2.lat - pos1.lat) * Math.PI / 180;
    const dLon = (pos2.lng - pos1.lng) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(pos1.lat * Math.PI / 180) * Math.cos(pos2.lat * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c; // Distance in km
}

// Google Maps compatibility layer
window.google = {
    maps: {
        Map: function(element, options) {
            const center = options.center ? [options.center.lat, options.center.lng] : [28.4595, 77.0266];
            return createLeafletMap(element.id, { center, zoom: options.zoom || 12 });
        },
        
        Marker: function(options) {
            this.position = options.position;
            this.map = null;
            this.title = options.title;
            this.icon = options.icon;
            
            this.setMap = (map) => {
                if (map && this.position) {
                    this.leafletMarker = createLeafletMarker(map, this.position, { 
                        title: this.title, 
                        icon: this.icon 
                    });
                    this.map = map;
                } else if (this.leafletMarker) {
                    this.map.removeLayer(this.leafletMarker);
                    this.leafletMarker = null;
                    this.map = null;
                }
            };
            
            this.setPosition = (position) => {
                this.position = position;
                if (this.leafletMarker) {
                    this.leafletMarker.setLatLng([position.lat, position.lng]);
                }
            };
            
            if (options.map) {
                this.setMap(options.map);
            }
        },
        
        LatLng: function(lat, lng) {
            this.lat = () => lat;
            this.lng = () => lng;
            return { lat, lng };
        },
        
        geometry: {
            spherical: {
                computeDistanceBetween: function(pos1, pos2) {
                    return calculateDistance(
                        { lat: pos1.lat(), lng: pos1.lng() },
                        { lat: pos2.lat(), lng: pos2.lng() }
                    ) * 1000; // Return in meters
                }
            }
        },
        
        Geocoder: function() {
            this.geocode = async function(request, callback) {
                const result = await geocodeAddress(request.address);
                if (result) {
                    callback([{
                        geometry: {
                            location: new google.maps.LatLng(result.lat, result.lng)
                        }
                    }], 'OK');
                } else {
                    callback([], 'ZERO_RESULTS');
                }
            };
        },
        
        InfoWindow: function(options) {
            this.content = options?.content || '';
            this.open = (map, marker) => {
                if (marker?.leafletMarker) {
                    marker.leafletMarker.bindPopup(this.content).openPopup();
                }
            };
            this.setContent = (content) => {
                this.content = content;
            };
        }
    }
};

// Initialize function for compatibility
function initMap() {
    // This function will be called automatically
    console.log('OpenStreetMap initialized as Google Maps replacement');
}

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', initMap);