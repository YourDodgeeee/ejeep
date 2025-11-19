<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RouteHistory extends Model
{
    protected $fillable = [
        'jeep_number',
        'route',
        'driver_name',
        'is_stop',
    ];
}
