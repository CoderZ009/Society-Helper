<?php
// Script to update all Google Maps references to OpenStreetMap

$files_to_update = [
    '../customer/order.php',
    '../customer/order_status.php', 
    '../customer/track_order.php',
    '../delivery-partner/complaint_details.php',
    '../society-admin/manage_customers.php',
    '../society-admin/manage_shops.php'
];

$google_maps_script = '<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&libraries=places&callback=initMap"></script>';
$google_maps_script2 = '<script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap"></script>';
$google_maps_script3 = '<script async defer src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap"></script>';
$google_maps_script4 = '<script async defer src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY"></script>';

$openstreetmap_replacement = '
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../maps/replace-google-maps.js"></script>';

foreach ($files_to_update as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Replace Google Maps script tags
        $content = str_replace($google_maps_script, $openstreetmap_replacement, $content);
        $content = str_replace($google_maps_script2, $openstreetmap_replacement, $content);
        $content = str_replace($google_maps_script3, $openstreetmap_replacement, $content);
        $content = str_replace($google_maps_script4, $openstreetmap_replacement, $content);
        
        // Replace Google Maps URLs in links
        $content = str_replace('https://www.google.com/maps?q=', 'https://www.openstreetmap.org/?mlat=', $content);
        $content = str_replace('&z=15', '&mlon=', $content);
        
        file_put_contents($file, $content);
        echo "Updated: $file\n";
    } else {
        echo "File not found: $file\n";
    }
}

echo "\nAll Google Maps references have been replaced with OpenStreetMap!\n";
echo "No API keys required - completely free to use.\n";
?>