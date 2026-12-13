let pickupLocation = null, deliveryLocation = null;

function getCurrentLocation(type) {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition((position) => {
            const pos = new google.maps.LatLng(
                position.coords.latitude,
                position.coords.longitude
            );
            
            if (type === 'pickup') {
                setPickupLocation(pos);
                initPickupMap(pos);
            } else {
                setDeliveryLocation(pos);
                initDeliveryMap(pos);
            }
        });
    }
}

function initPickupMap(center) {
    const pickupMap = new google.maps.Map(document.getElementById('pickup-map'), {
        zoom: 15,
        center: center
    });
    
    const pickupMarker = new google.maps.Marker({
        position: center,
        map: pickupMap,
        title: 'Pickup Location',
        icon: 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
    });
    
    pickupMap.addListener('click', (event) => {
        pickupMarker.setPosition(event.latLng);
        setPickupLocation(event.latLng);
    });
}

function initDeliveryMap(center) {
    const deliveryMap = new google.maps.Map(document.getElementById('delivery-map'), {
        zoom: 15,
        center: center
    });
    
    const deliveryMarker = new google.maps.Marker({
        position: center,
        map: deliveryMap,
        title: 'Delivery Location',
        icon: 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
    });
    
    deliveryMap.addListener('click', (event) => {
        deliveryMarker.setPosition(event.latLng);
        setDeliveryLocation(event.latLng);
    });
}

function setPickupLocation(latLng) {
    pickupLocation = latLng;
    
    // Reverse geocoding
    const geocoder = new google.maps.Geocoder();
    geocoder.geocode({ location: latLng }, (results, status) => {
        if (status === 'OK' && results[0]) {
            document.getElementById('pickup_address').value = results[0].formatted_address;
            document.getElementById('pickup_lat').value = latLng.lat();
            document.getElementById('pickup_lng').value = latLng.lng();
            calculateDistance();
        }
    });
}

function setDeliveryLocation(latLng) {
    deliveryLocation = latLng;
    
    // Reverse geocoding
    const geocoder = new google.maps.Geocoder();
    geocoder.geocode({ location: latLng }, (results, status) => {
        if (status === 'OK' && results[0]) {
            document.getElementById('delivery_address').value = results[0].formatted_address;
            document.getElementById('delivery_lat').value = latLng.lat();
            document.getElementById('delivery_lng').value = latLng.lng();
            calculateDistance();
        }
    });
}

function calculateDistance() {
    if (pickupLocation && deliveryLocation) {
        const distance = google.maps.geometry.spherical.computeDistanceBetween(
            pickupLocation, deliveryLocation
        ) / 1000; // Convert to km

        const deliveryFee = Math.max(40, distance * 40); // ₹40 per km as requested
        const estimatedTime = Math.max(10, Math.round((distance / 25) * 60 + 5)); // 25 km/h + 5 min pickup
        
        // Show checkout summary
        showCheckoutSummary(distance, deliveryFee, estimatedTime);
    }
}

function showCheckoutSummary(distance, deliveryFee, estimatedTime) {
    const summaryHTML = `
        <div class="checkout-summary" style="border: 2px solid #3498db; padding: 20px; margin: 20px 0; border-radius: 10px; background: #f8f9fa;">
            <h3 style="color: #2c3e50; margin-bottom: 15px;">📋 Order Summary</h3>
            <div style="display: flex; justify-content: space-between; margin: 10px 0;">
                <span><strong>📍 Distance:</strong></span>
                <span>${distance.toFixed(2)} km</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin: 10px 0;">
                <span><strong>💰 Delivery Fee:</strong></span>
                <span>₹${deliveryFee.toFixed(0)} (₹40/km)</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin: 10px 0;">
                <span><strong>⏱️ Estimated Time:</strong></span>
                <span>${estimatedTime} minutes</span>
            </div>
            <hr style="margin: 15px 0;">
            <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold; color: #27ae60;">
                <span>Total Amount:</span>
                <span>₹${deliveryFee.toFixed(0)}</span>
            </div>
            <button onclick="proceedToCheckout()" style="width: 100%; padding: 15px; background: #27ae60; color: white; border: none; border-radius: 5px; font-size: 16px; margin-top: 15px; cursor: pointer;">Proceed to Checkout</button>
        </div>
    `;
    
    // Remove existing summary if any
    const existingSummary = document.querySelector('.checkout-summary');
    if (existingSummary) existingSummary.remove();
    
    // Add summary after the form
    document.getElementById('orderForm').insertAdjacentHTML('afterend', summaryHTML);
}

function proceedToCheckout() {
    const orderData = {
        pickup_address: document.getElementById('pickup_address').value,
        pickup_lat: document.getElementById('pickup_lat').value,
        pickup_lng: document.getElementById('pickup_lng').value,
        delivery_address: document.getElementById('delivery_address').value,
        delivery_lat: document.getElementById('delivery_lat').value,
        delivery_lng: document.getElementById('delivery_lng').value,
        item_description: document.querySelector('textarea[name="item_description"]').value,
        payment_method: document.querySelector('input[name="payment_method"]:checked').value,
        distance: google.maps.geometry.spherical.computeDistanceBetween(pickupLocation, deliveryLocation) / 1000,
        delivery_fee: Math.max(40, (google.maps.geometry.spherical.computeDistanceBetween(pickupLocation, deliveryLocation) / 1000) * 40)
    };
    
    // Store order data and redirect to login/checkout
    sessionStorage.setItem('pendingOrder', JSON.stringify(orderData));
    window.location.href = 'login.php';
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

document.getElementById('placeOrder').addEventListener('click', () => {
    const orderData = {
        pickup_address: document.getElementById('pickupAddress').value,
        pickup_lat: document.getElementById('pickupLat').value,
        pickup_lng: document.getElementById('pickupLng').value,
        delivery_address: document.getElementById('deliveryAddress').value,
        delivery_lat: document.getElementById('deliveryLat').value,
        delivery_lng: document.getElementById('deliveryLng').value,
        item_description: document.getElementById('itemDescription').value,
        estimated_cost: document.getElementById('estimatedCost').value
    };

    fetch('process_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'login_required') {
            sessionStorage.setItem('pendingOrder', JSON.stringify(orderData));
            window.location.href = 'login.php';
        } else if (data.status === 'success') {
            alert('Order placed successfully! Order ID: ' + data.order_id);
            window.location.href = 'track_order.php?id=' + data.order_id;
        }
    });
});