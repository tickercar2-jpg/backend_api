<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Station extends Model
{
    //
    use HasFactory;

    protected $fillable = ['company_id', 'name', 'city', 'address'];

    public function company()
    {
        return $this->belongsTo(Companie::class);
    }

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    public function departures()
    {
        return $this->hasMany(Trip::class, 'departure_station_id');
    }

    public function arrivals()
    {
        return $this->hasMany(Trip::class, 'arrival_station_id');
    }
}
