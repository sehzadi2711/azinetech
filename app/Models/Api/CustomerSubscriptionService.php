<?php

namespace App\Models\Api;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerSubscriptionService extends Model
{
    use HasFactory;

    protected $table = 'cust_serv_subs';
}
