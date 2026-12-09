<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    // Only these columns can be filled with create() / update().
    protected $fillable = ['name', 'description'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** Reusable query: search by name. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), fn ($q) => $q->where('name', 'like', "%{$term}%"));
    }

    /** True if any employee (even a soft-deleted one) still belongs here. */
    public function hasEmployees(): bool
    {
        return $this->employees()->withTrashed()->exists();
    }
}
