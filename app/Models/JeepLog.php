<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JeepLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'jeep_number',
        'lat',
        'lang',
        'headed',
    ];
}

