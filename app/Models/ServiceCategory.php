<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = [
        'name',
        'description',
        'specialty',
        'display_order',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function services()
    {
        return $this->hasMany(Service::class, 'category_id');
    }

    // Scope for filtering by specialty
    public function scopeBySpecialty($query, $specialty)
    {
        $allowed = match ($specialty) {
            'all' => ['hair', 'nail', 'spa', 'all'],
            'hair_nail' => ['hair', 'nail', 'all'],
            'hair_spa' => ['hair', 'spa', 'all'],
            'nail_spa' => ['nail', 'spa', 'all'],
            default => [$specialty, 'all'],
        };

        return $query->whereIn('specialty', $allowed);
    }
}