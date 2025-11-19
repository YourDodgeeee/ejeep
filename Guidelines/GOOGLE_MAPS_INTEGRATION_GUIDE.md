# Google Maps Directions Integration Guide

This system integrates with Google Maps Directions API to fetch, store, and display routes between coordinates. It automatically saves all route data and steps to the database for future use and map display.

## 🚀 Quick Start

### 1. Get Google Maps API Key

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the **Directions API**
4. Go to **Credentials** → **Create Credentials** → **API Key**
5. Restrict the API key to only the Directions API for security
6. Copy your API key

### 2. Configure API Key

Add your API key to your `.env` file:

```env
GOOGLE_MAPS_API_KEY=your_api_key_here
```

### 3. Test the Integration

Run the test command with your API key:

```bash
php artisan test:google-maps-directions --api-key=YOUR_API_KEY
```

This will fetch directions for the user's specific coordinates (16.1479079, 120.3869888 → 16.0507123, 120.3382644) and save them to the database.

### 4. View the Map

Visit the map page to see the route displayed:

```
http://your-domain/map
```

## 📊 Database Schema

### Google Directions Table
- **google_directions**: Stores main route information
- **google_direction_steps**: Stores individual steps/waypoints

### Key Fields
- **Origin/Destination**: Coordinates and addresses
- **Route Summary**: Overview of the route
- **Overview Polyline**: Encoded polyline for the entire route
- **Distance/Duration**: Total route metrics
- **Steps**: Individual navigation steps with coordinates

## 🔌 API Endpoints

### 1. Fetch User's Specific Route
**GET** `/api/google-maps/directions/user-route`

Fetches directions for the hardcoded coordinates (16.1479079, 120.3869888 → 16.0507123, 120.3382644).

```bash
curl http://your-domain/api/google-maps/directions/user-route
```

### 2. Get Directions Between Any Points
**POST** `/api/google-maps/directions`

```json
{
    "origin_lat": 16.1479079,
    "origin_lng": 120.3869888,
    "destination_lat": 16.0507123,
    "destination_lng": 120.3382644,
    "travel_mode": "driving",
    "waypoints": "optional_waypoints",
    "avoid": "tolls,highways"
}
```

### 3. Get All Saved Directions
**GET** `/api/google-maps/directions`

Returns paginated list of all saved directions.

### 4. Get Specific Direction
**GET** `/api/google-maps/directions/{id}`

Get complete details of a specific direction including all steps.

### 5. Get Route Coordinates for Map Display
**GET** `/api/google-maps/directions/{id}/coordinates`

Returns coordinates array perfect for displaying polylines on maps.

```json
{
    "success": true,
    "data": {
        "direction_id": 1,
        "origin": {
            "lat": 16.1479079,
            "lng": 120.3869888,
            "address": "Origin Address"
        },
        "destination": {
            "lat": 16.0507123,
            "lng": 120.3382644,
            "address": "Destination Address"
        },
        "overview_polyline": "encoded_polyline_string",
        "coordinates": [
            {"lat": 16.1479079, "lng": 120.3869888},
            {"lat": 16.1478000, "lng": 120.3870000},
            // ... more coordinates
        ],
        "total_distance_km": 12.5,
        "total_duration_minutes": 25
    }
}
```

### 6. Get Step-by-Step Directions
**GET** `/api/google-maps/directions/{id}/steps`

Returns detailed step-by-step navigation instructions.

## 🗺️ Map Display

### Web Interface
Visit `/map` to see an interactive map with:
- Route polylines
- Origin and destination markers
- Step markers (every 5th step to avoid clutter)
- Route information panel
- Dropdown to select different routes

### Map Features
- **Polyline Display**: Shows the complete route path
- **Markers**: Green for origin, red for destination, blue for steps
- **Info Windows**: Click step markers for detailed instructions
- **Auto-fit**: Map automatically fits to show the entire route
- **Route Selection**: Dropdown to switch between different saved routes

## 💾 Data Storage

### Automatic Caching
- All API responses are stored in the database
- Subsequent requests for the same route use cached data
- No duplicate API calls for identical routes
- Significant cost savings on Google Maps API usage

### Data Structure
```php
// Main direction record
GoogleDirection {
    origin_lat, origin_lng,
    destination_lat, destination_lng,
    origin_address, destination_address,
    total_distance_meters, total_duration_seconds,
    overview_polyline, route_summary,
    travel_mode, raw_response
}

// Individual steps
GoogleDirectionStep {
    step_order, instructions, html_instructions,
    start_lat, start_lng, end_lat, end_lng,
    distance_meters, duration_seconds,
    polyline, maneuver, travel_mode
}
```

## 🔧 Usage Examples

### Fetch and Display User Route
```bash
# 1. Fetch directions for user coordinates
curl -X GET http://your-domain/api/google-maps/directions/user-route

# 2. Get the route ID from response, then view on map
open http://your-domain/map/1
```

### Programmatic Usage
```php
use App\Services\GoogleMapsService;

$googleMaps = new GoogleMapsService();

// Get directions for specific coordinates
$direction = $googleMaps->getOrFetchDirections(
    16.1479079, 120.3869888,  // origin
    16.0507123, 120.3382644,  // destination
    'driving'
);

// Get route coordinates for map display
$coordinates = $direction->getRouteCoordinates();

// Get step-by-step instructions
$steps = $direction->steps;
```

### Frontend JavaScript
```javascript
// Load direction data
fetch('/api/google-maps/directions/1/coordinates')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Create polyline from coordinates
            const polyline = new google.maps.Polyline({
                path: data.data.coordinates,
                geodesic: true,
                strokeColor: '#FF0000',
                strokeOpacity: 1.0,
                strokeWeight: 4
            });
            polyline.setMap(map);
        }
    });
```

## 🎯 Key Features

1. **Complete Route Storage**: Every route and step saved to database
2. **Polyline Display**: Routes displayed as polylines on maps
3. **Step-by-Step Navigation**: Detailed turn-by-turn directions
4. **Automatic Caching**: No duplicate API calls
5. **Multiple Travel Modes**: Driving, walking, bicycling, transit
6. **Waypoint Support**: Add intermediate stops
7. **Route Avoidance**: Avoid tolls, highways, ferries
8. **Interactive Map**: Web interface with markers and info windows
9. **API Integration**: RESTful endpoints for all functionality
10. **Cost Optimization**: Smart caching reduces API usage

## 🔒 Security Notes

- Restrict your Google Maps API key to only the Directions API
- Consider IP restrictions for production use
- Monitor API usage in Google Cloud Console
- Set up billing alerts to avoid unexpected charges

## 📈 Performance Benefits

- **Caching**: Identical routes served from database
- **Reduced API Calls**: Significant cost savings
- **Fast Response**: Database queries faster than API calls
- **Offline Capability**: Cached routes work without internet
- **Batch Processing**: Multiple routes can be pre-fetched

## 🛠️ Troubleshooting

### Common Issues

1. **API Key Error**: Ensure key is valid and Directions API is enabled
2. **Quota Exceeded**: Check Google Cloud Console for usage limits
3. **No Results**: Verify coordinates are valid and accessible
4. **Map Not Loading**: Check if Google Maps JavaScript API key is set

### Debug Commands
```bash
# Test API integration
php artisan test:google-maps-directions --api-key=YOUR_KEY

# Check database
php artisan tinker
>>> App\Models\GoogleDirection::count()
>>> App\Models\GoogleDirectionStep::count()
```

This integration provides a complete solution for fetching, storing, and displaying Google Maps directions with full route tracking capabilities!
