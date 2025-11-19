<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GoogleMapsService;
use App\Models\GoogleDirection;

class TestGoogleMapsDirections extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:google-maps-directions {--api-key=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Google Maps Directions API integration with user coordinates';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🗺️  Testing Google Maps Directions API Integration');
        $this->newLine();

        // Check if API key is provided
        $apiKey = $this->option('api-key');
        if (!$apiKey) {
            $this->error('❌ Google Maps API key is required!');
            $this->info('Usage: php artisan test:google-maps-directions --api-key=YOUR_API_KEY');
            $this->newLine();
            $this->info('To get an API key:');
            $this->info('1. Go to https://console.cloud.google.com/');
            $this->info('2. Create a new project or select existing one');
            $this->info('3. Enable the Directions API');
            $this->info('4. Create credentials (API Key)');
            $this->info('5. Restrict the key to Directions API');
            return 1;
        }

        // Set the API key in config
        config(['services.google_maps.api_key' => $apiKey]);

        $this->info('📍 Testing with user coordinates:');
        $this->info('   Origin: 16.1479079, 120.3869888');
        $this->info('   Destination: 16.0507123, 120.3382644');
        $this->newLine();

        try {
            $googleMapsService = new GoogleMapsService();
            
            $this->info('⏳ Fetching directions from Google Maps API...');
            
            $direction = $googleMapsService->getDirectionsForUserCoordinates();
            
            if ($direction) {
                $this->info('✅ Directions fetched and saved successfully!');
                $this->newLine();
                
                $this->info('📊 Route Information:');
                $this->table(
                    ['Property', 'Value'],
                    [
                        ['ID', $direction->id],
                        ['Origin Address', $direction->origin_address ?? 'N/A'],
                        ['Destination Address', $direction->destination_address ?? 'N/A'],
                        ['Total Distance', $direction->total_distance_km . ' km'],
                        ['Total Duration', $direction->total_duration_minutes . ' minutes'],
                        ['Average Speed', $direction->average_speed_kmh . ' km/h'],
                        ['Number of Steps', $direction->steps->count()],
                        ['Travel Mode', ucfirst($direction->travel_mode)],
                    ]
                );
                
                $this->newLine();
                $this->info('🗺️  You can now view the route on the map:');
                $this->info('   URL: ' . url('/map/' . $direction->id));
                $this->newLine();
                
                $this->info('📋 API Endpoints available:');
                $this->info('   GET /api/google-maps/directions/' . $direction->id);
                $this->info('   GET /api/google-maps/directions/' . $direction->id . '/coordinates');
                $this->info('   GET /api/google-maps/directions/' . $direction->id . '/steps');
                
            } else {
                $this->error('❌ Failed to fetch directions from Google Maps API');
                $this->info('Please check:');
                $this->info('1. API key is valid and has Directions API enabled');
                $this->info('2. Internet connection is working');
                $this->info('3. API quotas are not exceeded');
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}