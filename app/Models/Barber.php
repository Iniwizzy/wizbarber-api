<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barber extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'photo',
        'specialization',
        'experience_years',
        'rating',
        'is_available',
    ];

    protected $casts = [
        'experience_years' => 'integer',
        'rating' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    /**
     * Get the bookings for the barber.
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
