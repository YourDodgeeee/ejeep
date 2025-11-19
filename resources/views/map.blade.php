<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Maps Directions - Jeep Route Tracking</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 1rem;
            text-align: center;
        }
        
        .controls {
            background: #34495e;
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .control-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        select, button {
            padding: 0.5rem;
            border: none;
            border-radius: 4px;
            font-size: 14px;
        }
        
        button {
            background: #3498db;
            color: white;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        button:hover {
            background: #2980b9;
        }
        
        button:disabled {
            background: #7f8c8d;
            cursor: not-allowed;
        }
        
        #map {
            height: calc(100vh - 140px);
            width: 100%;
        }
        
        .info-panel {
            position: absolute;
            top: 200px;
            right: 20px;
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 300px;
            z-index: 1000;
        }
        
        .info-panel h3 {
            margin: 0 0 1rem 0;
            color: #2c3e50;
        }
        
        .info-item {
            margin-bottom: 0.5rem;
            font-size: 14px;
        }
        
        .info-label {
            font-weight: bold;
            color: #34495e;
        }
        
        .loading {
            text-align: center;
            padding: 2rem;
            color: #7f8c8d;
        }
        
        .error {
            background: #e74c3c;
            color: white;
            padding: 1rem;
            margin: 1rem;
            border-radius: 4px;
        }
        
        .success {
            background: #27ae60;
            color: white;
            padding: 1rem;
            margin: 1rem;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🗺️ Google Maps Directions - Jeep Route Tracking</h1>
        <p>View routes and directions from pickup to destination</p>
    </div>
    
    <div class="controls">
        <div class="control-group">
            <label for="directionSelect">Select Route:</label>
            <select id="directionSelect">
                <option value="">Select a route...</option>
                @foreach($directions as $dir)
                    <option value="{{ $dir->id }}" {{ $direction && $direction->id == $dir->id ? 'selected' : '' }}>
                        Route #{{ $dir->id }} - {{ $dir->origin_address ?? 'Unknown Origin' }} to {{ $dir->destination_address ?? 'Unknown Destination' }}
                    </option>
                @endforeach
            </select>
        </div>
        
        <div class="control-group">
            <button id="fetchDirectionsBtn" onclick="fetchUserDirections()">
                📍 Fetch User Route (16.1479079, 120.3869888 → 16.0507123, 120.3382644)
            </button>
            <button id="refreshBtn" onclick="refreshMap()">🔄 Refresh Map</button>
        </div>
    </div>
    
    <div id="map"></div>
    
    @if($direction)
    <div class="info-panel" id="infoPanel">
        <h3>Route Information</h3>
        <div class="info-item">
            <span class="info-label">Origin:</span> {{ $direction->origin_address ?? 'Unknown' }}
        </div>
        <div class="info-item">
            <span class="info-label">Destination:</span> {{ $direction->destination_address ?? 'Unknown' }}
        </div>
        <div class="info-item">
            <span class="info-label">Distance:</span> {{ $direction->total_distance_km }} km
        </div>
        <div class="info-item">
            <span class="info-label">Duration:</span> {{ $direction->total_duration_minutes }} minutes
        </div>
        <div class="info-item">
            <span class="info-label">Average Speed:</span> {{ $direction->average_speed_kmh }} km/h
        </div>
        <div class="info-item">
            <span class="info-label">Steps:</span> {{ $direction->steps->count() }}
        </div>
        <div class="info-item">
            <span class="info-label">Travel Mode:</span> {{ ucfirst($direction->travel_mode) }}
        </div>
    </div>
    @endif
    
    <div id="statusMessage"></div>

    <script>
        let map;
        let directionsService;
        let directionsRenderer;
        let currentDirection = null;
        
        // Initialize the map
        function initMap() {
            // Default center (Philippines)
            const defaultCenter = { lat: 16.1, lng: 120.3 };
            
            map = new google.maps.Map(document.getElementById("map"), {
                zoom: 12,
                center: defaultCenter,
                mapTypeId: google.maps.MapTypeId.ROADMAP
            });
            
            directionsService = new google.maps.DirectionsService();
            directionsRenderer = new google.maps.DirectionsRenderer({
                draggable: false,
                map: map,
                suppressMarkers: false
            });
            
            // Load initial direction if available
            @if($direction)
                loadDirection({{ $direction->id }});
            @endif
        }
        
        // Load direction data and display on map
        function loadDirection(directionId) {
            if (!directionId) return;
            
            showStatus('Loading direction data...', 'loading');
            
            fetch(`/api/map/directions/${directionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDirectionOnMap(data.data);
                        updateInfoPanel(data.data);
                        currentDirection = data.data;
                        showStatus('Direction loaded successfully!', 'success');
                    } else {
                        showStatus('Error loading direction: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showStatus('Error loading direction: ' + error.message, 'error');
                });
        }
        
        // Display direction on map using stored coordinates
        function displayDirectionOnMap(directionData) {
            if (!directionData.steps || directionData.steps.length === 0) {
                showStatus('No route steps available', 'error');
                return;
            }
            
            // Create route path from steps
            const routePath = [];
            
            // Add origin
            routePath.push({
                lat: directionData.origin.lat,
                lng: directionData.origin.lng
            });
            
            // Add all step coordinates
            directionData.steps.forEach(step => {
                routePath.push({
                    lat: step.start_location.lat,
                    lng: step.start_location.lng
                });
            });
            
            // Add final destination
            const lastStep = directionData.steps[directionData.steps.length - 1];
            routePath.push({
                lat: lastStep.end_location.lat,
                lng: lastStep.end_location.lng
            });
            
            // Create polyline
            const polyline = new google.maps.Polyline({
                path: routePath,
                geodesic: true,
                strokeColor: '#FF0000',
                strokeOpacity: 1.0,
                strokeWeight: 4
            });
            
            polyline.setMap(map);
            
            // Add markers for origin and destination
            const originMarker = new google.maps.Marker({
                position: { lat: directionData.origin.lat, lng: directionData.origin.lng },
                map: map,
                title: 'Origin: ' + directionData.origin_address,
                icon: {
                    url: 'https://maps.google.com/mapfiles/ms/icons/green-dot.png'
                }
            });
            
            const destinationMarker = new google.maps.Marker({
                position: { lat: directionData.destination.lat, lng: directionData.destination.lng },
                map: map,
                title: 'Destination: ' + directionData.destination_address,
                icon: {
                    url: 'https://maps.google.com/mapfiles/ms/icons/red-dot.png'
                }
            });
            
            // Fit map to show entire route
            const bounds = new google.maps.LatLngBounds();
            routePath.forEach(point => {
                bounds.extend(point);
            });
            map.fitBounds(bounds);
            
            // Add step markers (optional - can be toggled)
            addStepMarkers(directionData.steps);
        }
        
        // Add markers for each step
        function addStepMarkers(steps) {
            steps.forEach((step, index) => {
                if (index % 5 === 0) { // Show every 5th step to avoid clutter
                    const marker = new google.maps.Marker({
                        position: { lat: step.start_location.lat, lng: step.start_location.lng },
                        map: map,
                        title: `Step ${step.step_number}: ${step.instructions}`,
                        icon: {
                            url: 'https://maps.google.com/mapfiles/ms/icons/blue-dot.png'
                        }
                    });
                    
                    const infoWindow = new google.maps.InfoWindow({
                        content: `
                            <div>
                                <strong>Step ${step.step_number}</strong><br>
                                ${step.instructions}<br>
                                <small>Distance: ${step.distance_km} km | Duration: ${step.duration_minutes} min</small>
                            </div>
                        `
                    });
                    
                    marker.addListener('click', () => {
                        infoWindow.open(map, marker);
                    });
                }
            });
        }
        
        // Update info panel
        function updateInfoPanel(directionData) {
            const infoPanel = document.getElementById('infoPanel');
            if (!infoPanel) return;
            
            infoPanel.innerHTML = `
                <h3>Route Information</h3>
                <div class="info-item">
                    <span class="info-label">Origin:</span> ${directionData.origin_address || 'Unknown'}
                </div>
                <div class="info-item">
                    <span class="info-label">Destination:</span> ${directionData.destination_address || 'Unknown'}
                </div>
                <div class="info-item">
                    <span class="info-label">Distance:</span> ${directionData.total_distance_km} km
                </div>
                <div class="info-item">
                    <span class="info-label">Duration:</span> ${directionData.total_duration_minutes} minutes
                </div>
                <div class="info-item">
                    <span class="info-label">Average Speed:</span> ${directionData.average_speed_kmh} km/h
                </div>
                <div class="info-item">
                    <span class="info-label">Steps:</span> ${directionData.step_count}
                </div>
                <div class="info-item">
                    <span class="info-label">Travel Mode:</span> ${directionData.travel_mode.charAt(0).toUpperCase() + directionData.travel_mode.slice(1)}
                </div>
            `;
        }
        
        // Fetch directions for user's specific coordinates
        function fetchUserDirections() {
            const btn = document.getElementById('fetchDirectionsBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Fetching...';
            
            showStatus('Fetching directions from Google Maps API...', 'loading');
            
            fetch('/api/google-maps/directions/user-route', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showStatus('Directions fetched and saved successfully!', 'success');
                    // Reload the page to show the new direction
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showStatus('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showStatus('Error fetching directions: ' + error.message, 'error');
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = '📍 Fetch User Route (16.1479079, 120.3869888 → 16.0507123, 120.3382644)';
            });
        }
        
        // Refresh map
        function refreshMap() {
            if (currentDirection) {
                loadDirection(currentDirection.id);
            } else {
                showStatus('No direction loaded to refresh', 'error');
            }
        }
        
        // Show status message
        function showStatus(message, type) {
            const statusDiv = document.getElementById('statusMessage');
            statusDiv.innerHTML = `<div class="${type}">${message}</div>`;
            
            if (type === 'success' || type === 'error') {
                setTimeout(() => {
                    statusDiv.innerHTML = '';
                }, 5000);
            }
        }
        
        // Handle direction selection change
        document.getElementById('directionSelect').addEventListener('change', function() {
            const directionId = this.value;
            if (directionId) {
                loadDirection(directionId);
            }
        });
    </script>
    
    <!-- Google Maps API -->
    <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ env('GOOGLE_MAPS_API_KEY') }}&callback=initMap"></script>
</body>
</html>
