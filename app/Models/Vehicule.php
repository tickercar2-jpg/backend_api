<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicule extends Model
{
    //
    protected $fillable = ['company_id', 'name', 'total_seats'];

    public function company()
    {
        return $this->belongsTo(Companie::class);
    }

    public function seats()
    {
        return $this->hasMany(Seat::class);
    }

       public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeMinSeats($query, $seats)
    {
        return $query->where('total_seats', '>=', $seats);
    }

    public function scopeMaxSeats($query, $seats)
    {
        return $query->where('total_seats', '<=', $seats);
    }
}
