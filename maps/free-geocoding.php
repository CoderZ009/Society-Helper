<?php
class FreeGeocoding {
    
    // Nominatim geocoding (no API key required)
    public function geocode($address) {
        $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($address) . "&countrycodes=in&limit=1";
        
        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: Society-Delivery-System/1.0\r\n"
            ]
        ]);
        
        $response = file_get_contents($url, false, $context);
        $data = json_decode($response, true);
        
        if (!empty($data)) {
            return [
                'lat' => (float)$data[0]['lat'],
                'lng' => (float)$data[0]['lon'],
                'formatted_address' => $data[0]['display_name']
            ];
        }
        
        return null;
    }
    
    // Reverse geocoding
    public function reverseGeocode($lat, $lng) {
        $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}";
        
        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: Society-Delivery-System/1.0\r\n"
            ]
        ]);
        
        $response = file_get_contents($url, false, $context);
        $data = json_decode($response, true);
        
        return $data['display_name'] ?? null;
    }
}

// Usage example - integrate with your existing tables as needed
if ($_POST['action'] == 'geocode') {
    $geocoder = new FreeGeocoding();
    $result = $geocoder->geocode($_POST['address']);
    
    if ($result) {
        echo json_encode(['success' => true, 'coordinates' => $result]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Address not found']);
    }
}
?>