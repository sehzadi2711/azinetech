<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerLoginLog extends Model
{
    protected $table = 'customer_login_logs';
    protected $primaryKey = 'id';
    public $timestamps = false; // Adjust if necessary
}