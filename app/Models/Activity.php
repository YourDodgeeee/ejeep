<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_number',
        'time_in',
        'jeep_number',
        'latitude',
        'longitude',
    ];

    protected $appends = ['ride_date','ride_time'];

    public function getRideDateAttribute()
    {
        $timestamp = $this->time_in ?? $this->created_at;

        return $timestamp ? Carbon::parse($timestamp)->format('M d, Y') : null;
    }

    public function getRideTimeAttribute()
    {
        $timestamp = $this->time_in ?? $this->created_at;

        return $timestamp ? Carbon::parse($timestamp)->format('H:i A') : null;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_number', 'student_number');
    }

    public function jeep(): BelongsTo
    {
        return $this->belongsTo(Jeep::class, 'jeep_number', 'jeep_number');
    }
}
