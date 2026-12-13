let map, pickupMarker, deliveryMarker;
let pickupLocation = null;
let deliveryLocation = userSociety ? {
    lat: parseFloat(userSociety.society_lat),
    lng: parseFloat(userSociety.society_lng)
} : null;

function initMap() {
    const center = deliveryLocation || { lat: 28.6139, lng: 77.2090 };
    
    map = new google.maps.Map(document.getElementById('map'), {
        zoom: 13,
        center: center
    });

    // Show delivery location (user's society) if logged in
    if (deliveryLocation) {
        deliveryMarker = new google.maps.Marker({
            position: deliveryLocation,
            map: map,
            title: 'Your Society - ' + userSociety.society_name,
            icon: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
        });
        
        // Add info window for society
        const infoWindow = new google.maps.InfoWindow({
            content: `<div><strong>${userSociety.society_name}</strong><br>
                     House: ${userSociety.house_number}<br>
                     ${userSociety.society_address}</div>`
        });
        
        deliveryMarker.addListener('click', () => {
            infoWindow.open(map, deliveryMarker);
        });
    }

    // Click listener for pickup location
    map.addListener('click', (event) => {
        setPickupLocation(event.latLng);
    });
}

function setPickupLocation(latLng) {
    pickupLocation = latLng;
    
    if (pickupMarker) pickupMarker.setMap(null);
    
    pickupMarker = new google.maps.Marker({
        position: latLng,
        map: map,
        title: 'Pickup Location',
        icon: 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
    });

    // Reverse geocoding
    const geocoder = new google.maps.Geocoder();
    geocoder.geocode({ location: latLng }, (results, status) => {
        if (status === 'OK' && results[0]) {
            document.getElementById('pickupAddress').value = results[0].formatted_address;
            document.getElementById('pickupLat').value = latLng.lat();
            document.getElementById('pickupLng').value = latLng.lng();
            calculateDistance();
        }
    });
}

function calculateDistance() {
    if (pickupLocation && deliveryLocation) {
        const pickup = new google.maps.LatLng(pickupLocation.lat(), pickupLocation.lng());
        const delivery = new google.maps.LatLng(deliveryLocation.lat, deliveryLocation.lng);
        
        const distance = google.maps.geometry.spherical.computeDistanceBetween(
            pickup, delivery
        ) / 1000; // Convert to km

        const deliveryFee = Math.max(30, distance * 12); // Minimum ₹30, ₹12 per km
        const itemCost = parseFloat(document.getElementById('estimatedCost').value) || 0;
        const total = deliveryFee + itemCost;

        document.getElementById('distance').textContent = distance.toFixed(2);
        document.getElementById('deliveryFee').textContent = deliveryFee.toFixed(2);
        document.getElementById('itemCost').textContent = itemCost.toFixed(2);
        document.getElementById('totalCost').textContent = total.toFixed(2);
        document.getElementById('orderSummary').style.display = 'block';
        
        // Enable place order button if all required fields are filled
        const itemDescription = document.getElementById('itemDescription').value.trim();
        document.getElementById('placeOrder').disabled = !itemDescription;
    }
}

document.getElementById('detectLocation').addEventListener('click', () => {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition((position) => {
            const pos = new google.maps.LatLng(
                position.coords.latitude,
                position.coords.longitude
            );
            map.setCenter(pos);
            setPickupLocation(pos);
        });
    }
});

document.getElementById('estimatedCost').addEventListener('input', calculateDistance);
document.getElementById('itemDescription').addEventListener('input', calculateDistance);

document.getElementById('placeOrder').addEventListener('click', () => {
    if (!userSociety) {
        alert('Please login to place an order');
        return;
    }
    
    const orderData = {
        society_id: userSociety.id,
        pickup_address: document.getElementById('pickupAddress').value,
        pickup_lat: document.getElementById('pickupLat').value,
        pickup_lng: document.getElementById('pickupLng').value,
        item_description: document.getElementById('itemDescription').value,
        estimated_cost: document.getElementById('estimatedCost').value,
        delivery_fee: document.getElementById('deliveryFee').textContent
    };

    fetch('process_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert('Order placed successfully! Order ID: ' + data.order_id);
            window.location.href = 'track_order.php?id=' + data.order_id;
        } else {
            alert('Error: ' + data.message);
        }
    });
});