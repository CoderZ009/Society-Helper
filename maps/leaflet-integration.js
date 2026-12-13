// Initialize map with OpenStreetMap
const map = L.map('map').setView([28.4595, 77.0266], 15);

// Add OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

// Custom icons
const customerIcon = L.divIcon({
    html: '<div style="background:#27ae60;width:20px;height:20px;border-radius:50%;border:2px solid white;"></div>',
    iconSize: [20, 20],
    className: 'custom-marker'
});

const shopIcon = L.divIcon({
    html: '<div style="background:#3498db;width:20px;height:20px;border-radius:50%;border:2px solid white;"></div>',
    iconSize: [20, 20],
    className: 'custom-marker'
});

const deliveryIcon = L.divIcon({
    html: '<div style="background:#e74c3c;width:20px;height:20px;border-radius:50%;border:2px solid white;"></div>',
    iconSize: [20, 20],
    className: 'custom-marker'
});

// Sample data
const orderData = {
    customer: { lat: 28.459500, lng: 77.026600, name: 'Green Valley Society' },
    shop: { lat: 28.458000, lng: 77.025000, name: 'Local Grocery Store' },
    deliveryPartner: { lat: 28.458500, lng: 77.025500, name: 'John Doe' }
};

// Markers
let deliveryPartnerMarker, customerMarker, shopMarker, routeLine;

// Initialize markers
function initializeMarkers() {
    customerMarker = L.marker([orderData.customer.lat, orderData.customer.lng], {icon: customerIcon})
        .addTo(map)
        .bindPopup(`<b>Delivery Address</b><br>${orderData.customer.name}`);

    shopMarker = L.marker([orderData.shop.lat, orderData.shop.lng], {icon: shopIcon})
        .addTo(map)
        .bindPopup(`<b>Shop</b><br>${orderData.shop.name}`);

    deliveryPartnerMarker = L.marker([orderData.deliveryPartner.lat, orderData.deliveryPartner.lng], {icon: deliveryIcon})
        .addTo(map)
        .bindPopup(`<b>Delivery Partner</b><br>${orderData.deliveryPartner.name}`);
}

// Get route using OpenRouteService
async function getRoute(start, end) {
    try {
        const response = await fetch(`https://api.openrouteservice.org/v2/directions/driving-car?api_key=5b3ce3597851110001cf6248YOUR_API_KEY&start=${start[1]},${start[0]}&end=${end[1]},${end[0]}`);
        const data = await response.json();
        return data.features[0];
    } catch (error) {
        // Fallback: simple straight line
        return {
            geometry: {
                coordinates: [[start[1], start[0]], [end[1], end[0]]]
            },
            properties: { summary: { duration: 900 } }
        };
    }
}

// Draw route on map
async function drawRoute() {
    const route = await getRoute(
        [orderData.deliveryPartner.lng, orderData.deliveryPartner.lat],
        [orderData.customer.lng, orderData.customer.lat]
    );

    if (routeLine) {
        map.removeLayer(routeLine);
    }

    const coordinates = route.geometry.coordinates.map(coord => [coord[1], coord[0]]);
    routeLine = L.polyline(coordinates, {color: '#3887be', weight: 5, opacity: 0.75}).addTo(map);

    // Update ETA
    const eta = Math.round((route.properties?.summary?.duration || 900) / 60);
    document.getElementById('eta').textContent = `${eta} mins`;
}

// Geocoding with Nominatim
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

// Update delivery partner location
function updateLocation() {
    // Simulate movement
    orderData.deliveryPartner.lat += (Math.random() - 0.5) * 0.001;
    orderData.deliveryPartner.lng += (Math.random() - 0.5) * 0.001;
    
    deliveryPartnerMarker.setLatLng([orderData.deliveryPartner.lat, orderData.deliveryPartner.lng]);
    drawRoute();
}

// Initialize everything
initializeMarkers();
drawRoute();

// Auto-update every 30 seconds
setInterval(updateLocation, 30000);