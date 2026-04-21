<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Companie extends Model
{
    //
    use HasFactory;

    protected $fillable = ['name', 'email', 'phone', 'logo'];

    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function stations()
    {
        // Spécifiez le nom correct de la clé étrangère
        return $this->hasMany(Station::class, 'company_id');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicule::class, 'company_id');
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'company_id');
    }

    public function staff()
    {
        return $this->hasMany(Staff::class, 'company_id');
    }
}
