<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Client extends Model
{
    //
    use HasFactory;

    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'phone',
        'email', 'identity_number', 'birth_date',
        'gender', 'loyalty_points'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
