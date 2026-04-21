<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seat extends Model
{
    //
    protected $fillable = ['vehicule_id', 'number'];

    public function vehicule()
    {
        return $this->belongsTo(Vehicule::class);
    }
}
