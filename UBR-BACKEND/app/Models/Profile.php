<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bio',
        'birthday',
        'city',
        'gender',
        'profession',
        'education_level',
        'denomination',
        'practice_frequency',
        'church_engagement',
        'conversion_years',
        'church_name',
        'ministry',
        'latitude',
        'longitude',
        'country',
        'location_updated_at',
        'preferred_min_age',
        'preferred_max_age',
        'preferred_denomination',
        'max_distance',
        'match_notifications',
        'message_notifications',
        'system_notifications',
        'spiritual_notifications',
        'email_notifications',
        'push_notifications',
        'quiet_hours_enabled',
        'quiet_hours_start',
        'quiet_hours_end'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function photos()
    {
        return $this->hasMany(Photo::class);
    }
}