<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationSpecialization extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order', 'status'];

    protected $casts = ['status' => 'boolean', 'sort_order' => 'integer'];

    public function consultants()
    {
        return $this->belongsToMany(Consultant::class, 'consultant_specialization', 'specialization_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
