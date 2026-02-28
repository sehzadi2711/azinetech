<?php

namespace App\Models;

use App\Models\Api\Customer;
use App\Models\Api\CustomerSubscriptionService;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles; // Import the HasRoles trait
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles; // Use the HasRoles trait

    protected $table = "kyx_master";

    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'role', // This should be your existing field if you use custom role handling
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function services()
    {
        return $this->hasMany(CustomerSubscriptionService::class, 'kyx_cust_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'kyx_id', 'id');
    }
}
