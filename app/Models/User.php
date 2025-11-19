<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'fname',
        'mname',
        'lname',
        'email',
        'contact_number',
        'birthdate',
        'gender',
        'student_number',
        'password',
        'role',
        'year_level',
        'course',
        'block',
        'tag_id',
        'expo_push_token',
        'device_type',    
        'token_updated_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'access_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'token_updated_at' => 'datetime',
        ];
    }

    protected $appends = ['fullname'];

    public function getFullnameAttribute()
    {
        if($this->fname && $this->lname) {
            return $this->fname . ' ' . $this->lname;
        }

        return $this->email;
    }

    public function routeNotificationForExpo()
    {
        return $this->expo_push_token;
    }

    /**
     * Get the jeeps that the user is monitoring
     */
    public function monitoredJeeps()
    {
        return $this->belongsToMany(Jeep::class, 'user_monitored_jeeps', 'user_id', 'jeep_id')
            ->withPivot('notifications_enabled')
            ->withTimestamps();
    }
}
