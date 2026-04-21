<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    //
    protected $fillable = [
        'company_id',
        'departure_station_id',
        'arrival_station_id',
        'vehicule_id',
        'departure_time',
        'arrival_time',
        'price',
        'days',
        'from',
        'to',
    ];

    public function company()
    {
        return $this->belongsTo(Companie::class);
    }

    public function departureStation()
    {
        return $this->belongsTo(Station::class, 'departure_station_id');
    }

    public function arrivalStation()
    {
        return $this->belongsTo(Station::class, 'arrival_station_id');
    }

    public function vehicule()
    {
        return $this->belongsTo(Vehicule::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
