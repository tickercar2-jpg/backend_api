<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    //
        use HasFactory;

    protected $fillable = [
        'user_id', 'company_id', 'station_id',
        'first_name', 'last_name', 'phone',
        'position', 'is_active'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }
}
