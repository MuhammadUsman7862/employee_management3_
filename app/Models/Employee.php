<?php

namespace App\Models;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    // Table name and primary key follow Laravel conventions (employees / id),
    // so we do not need to set $table or $primaryKey here.

    protected $fillable = [
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'hire_date',
        'salary',
        'is_active',
        'address',
        'department_id',
        'designation_id',
    ];

    // Attribute casting
    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date'     => 'date',
        'salary'        => 'decimal:2',
        'is_active'     => 'boolean',
    ];

    /* ------------------------------------------------------------------
     | Model events
     * ----------------------------------------------------------------*/
    protected static function booted(): void
    {
        // Auto-generate an employee code when none is given.
        static::creating(function (Employee $employee) {
            if (blank($employee->employee_code)) {
                $employee->employee_code = static::generateCode();
            }
        });

        // When an employee is permanently deleted, remove the uploaded files too.
        static::forceDeleting(function (Employee $employee) {
            $employee->documents->each->delete();
        });

        static::deleted(function (Employee $employee) {
            Log::info(($employee->isForceDeleting() ? 'Permanently deleted' : 'Soft deleted')
                . " employee {$employee->employee_code}");
        });

        static::restored(function (Employee $employee) {
            Log::info("Restored employee {$employee->employee_code}");
        });
    }

    /* ------------------------------------------------------------------
     | Relationships
     * ----------------------------------------------------------------*/
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    /** Many-to-many: an employee works on many projects (extra data lives on the pivot). */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)
            ->using(ProjectAssignment::class)
            ->withPivot('assigned_date', 'project_role', 'status')
            ->withTimestamps();
    }

    /* ------------------------------------------------------------------
     | Accessors and mutators
     * ----------------------------------------------------------------*/
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "{$this->first_name} {$this->last_name}");
    }

    protected function firstName(): Attribute
    {
        return Attribute::make(set: fn ($value) => Str::title(trim($value)));
    }

    protected function lastName(): Attribute
    {
        return Attribute::make(set: fn ($value) => Str::title(trim($value)));
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn ($value) => Str::lower(trim($value)));
    }

    /* ------------------------------------------------------------------
     | Reusable query logic (scopes and helper methods)
     * ----------------------------------------------------------------*/
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    public function scopeInDepartment(Builder $query, $departmentId): Builder
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeWithDesignation(Builder $query, $designationId): Builder
    {
        return $query->where('designation_id', $designationId);
    }

    /**
     * Search by name, email, phone, employee code, department or designation.
     * Every word typed must match something, so "ali engineering" works.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $words = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $like = "%{$word}%";

            $query->where(function (Builder $q) use ($like) {
                $q->where('first_name', 'like', $like)
                  ->orWhere('last_name', 'like', $like)
                  ->orWhere('email', 'like', $like)
                  ->orWhere('phone', 'like', $like)
                  ->orWhere('employee_code', 'like', $like)
                  ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                  ->orWhereHas('designation', fn ($d) => $d->where('title', 'like', $like));
            });
        }

        return $query;
    }

    /** One place for the list page: search + filters + trashed + paging. */
    public static function listing(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $status  = $filters['status'] ?? null;
        $trashed = $filters['trashed'] ?? null;

        return static::query()
            ->with(['department:id,name', 'designation:id,title'])
            ->withCount('projects')
            ->search($filters['search'] ?? null)
            ->when($filters['department_id'] ?? null, fn ($q, $id) => $q->inDepartment($id))
            ->when($filters['designation_id'] ?? null, fn ($q, $id) => $q->withDesignation($id))
            ->when($status === 'active', fn ($q) => $q->active())
            ->when($status === 'inactive', fn ($q) => $q->inactive())
            ->when($trashed === 'only', fn ($q) => $q->onlyTrashed())
            ->when($trashed === 'with', fn ($q) => $q->withTrashed())
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public static function stats(): array
    {
        return [
            'total'    => static::count(),
            'active'   => static::active()->count(),
            'inactive' => static::inactive()->count(),
            'trashed'  => static::onlyTrashed()->count(),
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'EMP-' . strtoupper(Str::random(6));
        } while (static::withTrashed()->where('employee_code', $code)->exists());

        return $code;
    }
}
