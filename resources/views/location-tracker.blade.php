<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Live Location Tracker</title>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"/>

<style>
    body, html { margin:0; padding:0; height:100%; }
    #map { height: 100%; }
    .info {
        position: absolute;
        top: 10px;
        left: 10px;
        background: #f8f9fa;
        padding: 10px;
        border-radius: 6px;
        font-size: 14px;
        z-index: 1000;
    }
    #error {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #f44336;
        color: white;
        padding: 8px;
        border-radius: 4px;
        display: none;
        z-index: 1000;
    }
</style>

</head>
<body>

<div id="error"></div>
<div id="map"></div>

<div class="info">
    <div>Active Users: <span id="active-users">0</span></div>
    <div>Your Location: <span id="your-location">0</span></div>
    <div>Status: <span id="status">0</span></div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Vite JS -->
@vite('resources/js/app.js')

<script>
window.REVERB_APP_KEY = "{{ env('REVERB_APP_KEY') }}";
window.REVERB_HOST = "{{ env('REVERB_HOST') }}";
window.REVERB_PORT = "{{ env('REVERB_PORT',6001) }}";
window.REVERB_SCHEME = "{{ env('REVERB_SCHEME','http') }}";
window.sessionId = "{{ session()->getId() }}";

document.addEventListener('DOMContentLoaded', () => {

    const map = L.map('map').setView([23.8103, 90.4125], 13); // default Dhaka
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

    const markers = {};
    document.getElementById('active-users').textContent = Object.keys(markers).length;

    const showError = msg => {
        const e = document.getElementById('error');
        e.textContent = msg;
        e.style.display = 'block';
        setTimeout(()=> e.style.display='none', 5000);
    };

    const updateMarker = (id, lat, lng) => {
        const isMe = id === window.sessionId;

        if(!markers[id]){
            const icon = L.divIcon({
                className:'custom-div-icon',
                html: `<div style="background-color:${isMe?'blue':'red'};width:20px;height:20px;border-radius:50%;border:2px solid white;"></div>`,
                iconSize:[20,20],
                iconAnchor:[10,10]
            });
            markers[id] = L.marker([lat,lng],{icon}).addTo(map)
            .bindPopup(`${isMe ? 'You' : 'User'}<br>${lat.toFixed(4)}, ${lng.toFixed(4)}`);
        } else {
            markers[id].setLatLng([lat,lng]);
        }

        document.getElementById('active-users').textContent = Object.keys(markers).length;

        if(isMe){
            map.setView([lat,lng],16);
            document.getElementById('your-location').textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        }
    };

    const sendLocation = (lat,lng)=>{
        fetch('{{ route("location.update") }}',{
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({latitude: lat, longitude: lng})
        }).catch(()=> showError('Failed to send location update'));
    };

    if(navigator.geolocation){
        document.getElementById('status').textContent = 'Getting Location...';
        navigator.geolocation.watchPosition(
            p=>{
                sendLocation(p.coords.latitude, p.coords.longitude);
                document.getElementById('status').textContent = 'Location Updated';
            },
            ()=>{
                showError('Location access denied. Allow location and refresh.');
                document.getElementById('status').textContent = 'Access Denied';
            },
            { enableHighAccuracy:true, timeout:20000, maximumAge:10000 }
        );
    } else {
        showError('Geolocation not supported by browser.');
    }

    if(window.Echo){
    window.Echo.channel('location-tracking')
        .listen('.location.updated', e=>{
            updateMarker(e.userId, e.latitude, e.longitude);
        });
    } else {
        showError('Real-time connection failed. Refresh page.');
    }

});
</script>
</body>
</html>