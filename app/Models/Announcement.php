<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'status',
        'photo',
    ];

    protected $appends = ['created_date','display_photo'];

    public function getCreatedDateAttribute()
    {
        if($this->created_at) {
            return Carbon::parse($this->created_at)->format('M d, Y H:i A');
        }

        return '';
    }

    public function getDisplayPhotoAttribute()
    {
        if($this->photo) {
            return config('app.ip_url') . '/' . $this->photo;
        }

        return '';
    }

    /**
     * Get the user that owns the announcement.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
