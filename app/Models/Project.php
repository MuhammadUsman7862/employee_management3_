<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Project extends Model
{
    use HasFactory;

    public const STATUSES = ['planned', 'active', 'on_hold', 'completed'];

    protected $fillable = ['name', 'description', 'start_date', 'end_date', 'status'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    /** Many-to-many: a project has many employees (through the pivot table). */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class)
            ->using(ProjectAssignment::class)
            ->withPivot('assigned_date', 'project_role', 'status')
            ->withTimestamps();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), fn ($q) => $q->where('name', 'like', "%{$term}%"));
    }
}
