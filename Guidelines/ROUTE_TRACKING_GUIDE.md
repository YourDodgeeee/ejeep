# Jeep Route Tracking System

This system allows you to record and track complete routes of jeeps from pickup points to destinations, storing detailed waypoint data with timestamps, distances, and speeds.

## Database Schema

### Routes Table
- **routes**: Stores individual route sessions (trips from pickup to destination)
- **route_waypoints**: Stores individual GPS points along each route

### Key Features
- Complete route recording from pickup to destination
- Automatic waypoint addition during location updates
- Distance and time calculations between waypoints
- Route statistics (total distance, duration, average speed)
- Route status management (active, completed, cancelled)

## API Endpoints

### 1. Start a New Route
**POST** `/api/routes/start`

Start tracking a new route for a jeep.

```json
{
    "jeep_number": "JEEP001",
    "route_name": "Main Campus Route",
    "pickup_location": "Main Gate",
    "destination_location": "Library",
    "pickup_lat": 14.5995,
    "pickup_lng": 120.9842,
    "destination_lat": 14.6000,
    "destination_lng": 120.9850
}
```

**Response:**
```json
{
    "success": true,
    "message": "Route started successfully",
    "route": {
        "id": 1,
        "route_name": "Main Campus Route",
        "jeep_number": "JEEP001",
        "pickup_location": "Main Gate",
        "destination_location": "Library",
        "status": "active",
        "started_at": "2025-10-16T08:56:06.000000Z",
        "completed_at": null,
        "total_distance": null,
        "total_duration": null,
        "average_speed": null,
        "waypoint_count": 1
    }
}
```

### 2. Add Waypoint to Active Route
**POST** `/api/routes/waypoint`

Add a GPS waypoint to the currently active route.

```json
{
    "jeep_number": "JEEP001",
    "latitude": 14.5997,
    "longitude": 120.9845,
    "heading": 45.5,
    "speed": 25.0,
    "accuracy": 5.0,
    "altitude": 10.0
}
```

### 3. Complete a Route
**POST** `/api/routes/complete`

Mark the current route as completed.

```json
{
    "jeep_number": "JEEP001",
    "destination_lat": 14.6000,
    "destination_lng": 120.9850
}
```

### 4. Cancel a Route
**POST** `/api/routes/cancel`

Cancel the current active route.

```json
{
    "jeep_number": "JEEP001"
}
```

### 5. Get Route Details
**GET** `/api/routes/{routeId}`

Get complete details of a specific route including all waypoints.

### 6. Get All Routes for a Jeep
**GET** `/api/routes/jeep/{jeepNumber}`

Get paginated list of all routes for a specific jeep.

### 7. Get Active Route
**GET** `/api/routes/jeep/{jeepNumber}/active`

Get the currently active route for a jeep.

### 8. Get Route Statistics
**GET** `/api/routes/jeep/{jeepNumber}/statistics`

Get statistical summary of all routes for a jeep.

```json
{
    "success": true,
    "jeep_number": "JEEP001",
    "statistics": {
        "total_routes": 15,
        "completed_routes": 12,
        "cancelled_routes": 3,
        "total_distance_km": 245.67,
        "total_duration_hours": 18.5,
        "average_speed_kmh": 13.28
    }
}
```

## Automatic Waypoint Recording

The system automatically adds waypoints to active routes when jeep locations are updated via the existing location API:

**POST** `/api/jeeps` (existing endpoint)

When a jeep sends location updates, the system will:
1. Update the jeep's current location
2. If there's an active route, automatically add the location as a waypoint
3. Only add waypoints if sufficient time (30 seconds) or distance (50 meters) has passed since the last waypoint

## Usage Examples

### Complete Route Tracking Workflow

1. **Start Route** (when jeep begins trip):
```bash
curl -X POST http://your-domain/api/routes/start \
  -H "Content-Type: application/json" \
  -d '{
    "jeep_number": "JEEP001",
    "route_name": "Morning Route",
    "pickup_location": "Main Gate",
    "destination_location": "Library",
    "pickup_lat": 14.5995,
    "pickup_lng": 120.9842
  }'
```

2. **Send Location Updates** (existing functionality):
```bash
curl -X POST http://your-domain/api/jeeps \
  -H "Content-Type: application/json" \
  -d '{
    "jeep_number": "JEEP001",
    "lat": 14.5997,
    "lng": 120.9845,
    "headed": 45.5
  }'
```

3. **Complete Route** (when jeep reaches destination):
```bash
curl -X POST http://your-domain/api/routes/complete \
  -H "Content-Type: application/json" \
  -d '{
    "jeep_number": "JEEP001",
    "destination_lat": 14.6000,
    "destination_lng": 120.9850
  }'
```

### Retrieve Route Data

**Get all routes for a jeep:**
```bash
curl http://your-domain/api/routes/jeep/JEEP001
```

**Get specific route with waypoints:**
```bash
curl http://your-domain/api/routes/1
```

**Get route statistics:**
```bash
curl http://your-domain/api/routes/jeep/JEEP001/statistics
```

## Data Structure

### Route Object
- `id`: Unique route identifier
- `jeep_id`: Reference to jeep
- `route_name`: Human-readable route name
- `pickup_location`: Starting point name
- `destination_location`: End point name
- `pickup_lat/lng`: Starting coordinates
- `destination_lat/lng`: End coordinates
- `started_at`: Route start timestamp
- `completed_at`: Route completion timestamp
- `status`: active, completed, or cancelled
- `total_distance`: Total distance in kilometers
- `total_duration`: Total duration in seconds
- `average_speed`: Average speed in km/h
- `waypoint_count`: Number of waypoints recorded

### Waypoint Object
- `id`: Unique waypoint identifier
- `route_id`: Reference to route
- `latitude/longitude`: GPS coordinates
- `heading`: Direction in degrees
- `speed`: Speed in km/h
- `accuracy`: GPS accuracy in meters
- `altitude`: Altitude in meters
- `sequence_number`: Order in route
- `distance_from_previous`: Distance from previous waypoint in meters
- `time_from_previous`: Time from previous waypoint in seconds
- `recorded_at`: Timestamp when recorded

## Benefits

1. **Complete Journey Tracking**: Record every route from pickup to destination
2. **Detailed Analytics**: Distance, duration, speed, and efficiency metrics
3. **Historical Data**: Access to all past routes for analysis
4. **Automatic Recording**: No manual intervention needed during trips
5. **Flexible API**: Easy integration with existing jeep tracking systems
6. **Performance Optimized**: Smart waypoint filtering to avoid data bloat

## Integration Notes

- The route tracking system integrates seamlessly with existing jeep location updates
- No changes needed to existing mobile apps - they continue sending location data as before
- Route tracking is optional - jeeps can operate without active routes
- All existing functionality remains unchanged
- New route APIs are available for enhanced tracking capabilities
