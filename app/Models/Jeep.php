<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jeep extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'jeep_number',
        'plate_number',
        'build_number',
        'access_token',
        'driver_name',
        'route',
        'lat',
        'lng',
        'headed',
        'status',
        'trip_status',
        'fcm_token',
    ];

    /**
     * Get the users monitoring this jeep
     */
    public function monitoringUsers()
    {
        return $this->belongsToMany(User::class, 'user_monitored_jeeps', 'jeep_id', 'user_id')
            ->withPivot('notifications_enabled')
            ->withTimestamps();
    }

    /**
     * Get all routes for this jeep
     */
    public function routes()
    {
        return $this->hasMany(Route::class);
    }

    /**
     * Get the current active route for this jeep
     */
    public function activeRoute()
    {
        return $this->hasOne(Route::class)->where('status', 'active');
    }

    /**
     * Get the latest route for this jeep
     */
    public function latestRoute()
    {
        return $this->hasOne(Route::class)->latest();
    }
}
