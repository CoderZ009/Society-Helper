// Initialize map
const map = L.map('map').setView([28.4595, 77.0266], 13);

// Add OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

let selectedMarker = null;
let selectedLocation = null;

// Custom marker icon
const customIcon = L.divIcon({
    html: '<div style="background:#e74c3c;width:25px;height:25px;border-radius:50%;border:3px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);"></div>',
    iconSize: [25, 25],
    className: 'custom-marker'
});

// Map click handler
map.on('click', function(e) {
    const lat = e.latlng.lat;
    const lng = e.latlng.lng;
    
    selectLocation(lat, lng);
});

// Select location function
async function selectLocation(lat, lng) {
    // Remove existing marker
    if (selectedMarker) {
        map.removeLayer(selectedMarker);
    }
    
    // Add new marker
    selectedMarker = L.marker([lat, lng], {icon: customIcon}).addTo(map);
    
    // Store coordinates
    selectedLocation = { lat, lng };
    
    // Update coordinates display
    document.getElementById('coordinates').textContent = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
    
    // Get address from coordinates
    try {
        const address = await reverseGeocode(lat, lng);
        document.getElementById('selected-address').textContent = address || 'Address not found';
    } catch (error) {
        document.getElementById('selected-address').textContent = 'Selected location';
    }
    
    // Notify parent window if in iframe
    if (window.parent !== window) {
        window.parent.postMessage({
            type: 'locationSelected',
            data: { lat, lng, address: document.getElementById('selected-address').textContent }
        }, '*');
    }
}

// Search address function
async function searchAddress() {
    const query = document.getElementById('address-search').value;
    if (!query) return;
    
    try {
        const result = await geocodeAddress(query);
        if (result) {
            map.setView([result.lat, result.lng], 16);
            selectLocation(result.lat, result.lng);
        } else {
            alert('Address not found');
        }
    } catch (error) {
        alert('Search failed');
    }
}

// Geocoding function
async function geocodeAddress(address) {
    const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&countrycodes=in&limit=1`);
    const data = await response.json();
    
    if (data.length > 0) {
        return {
            lat: parseFloat(data[0].lat),
            lng: parseFloat(data[0].lon),
            display_name: data[0].display_name
        };
    }
    return null;
}

// Reverse geocoding function
async function reverseGeocode(lat, lng) {
    const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
    const data = await response.json();
    return data.display_name;
}

// Get current location
function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            map.setView([lat, lng], 16);
            selectLocation(lat, lng);
        });
    }
}

// Add current location button
const locationButton = L.control({position: 'topright'});
locationButton.onAdd = function(map) {
    const div = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-custom');
    div.innerHTML = '<button onclick="getCurrentLocation()" style="background:white;border:none;padding:5px;cursor:pointer;">📍</button>';
    return div;
};
locationButton.addTo(map);

// Enter key search
document.getElementById('address-search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchAddress();
    }
});