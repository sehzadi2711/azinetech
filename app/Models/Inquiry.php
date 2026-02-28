<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $table = 'inquiries';
    protected $fillable = [
        'name',
        'sales_person_id',
        'company_name',
        'email',
        'country',
        'phone',
        'monthly_volume',
        'services',
        'message',
        'status',
        'created_by',
        'updated_by'
    ];

    public function requirements()
    {
        return $this->hasMany(Requirement::class, 'inquiry_id', 'id');
    }
}
