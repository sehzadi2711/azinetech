<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Requirement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['description', 'service_id', 'country_id', 'industry', 'monthly_limit'];

    public function services()
    {
        return $this->belongsToMany(Service::class, 'requirement_service', 'requirement_id', 'service_id');
    }

    public function countries()
    {
        return $this->belongsToMany(Country::class, 'requirement_country', 'requirement_id', 'country_id');
    }

    public function inquiry()
    {
        return $this->belongsTo(Inquiry::class, 'inquiry_id', 'id');
    }
}
