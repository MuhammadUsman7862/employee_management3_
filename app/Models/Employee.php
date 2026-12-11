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
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    public const EMPLOYMENT_STATUSES = ['active', 'probation', 'on_leave', 'resigned'];

    /** Allowed values for ?sort= on the list page. */
    public const SORTS = ['name', 'joining_date', 'department'];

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
        'employment_status',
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

    /** One or many departments. Many values are combined with OR (whereIn). */
    public function scopeInDepartments(Builder $query, array|int|string $ids): Builder
    {
        return $query->whereIn($query->getModel()->qualifyColumn('department_id'), Arr::wrap($ids));
    }

    /** One or many designations (OR). */
    public function scopeWithDesignations(Builder $query, array|int|string $ids): Builder
    {
        return $query->whereIn($query->getModel()->qualifyColumn('designation_id'), Arr::wrap($ids));
    }

    /** One or many employment statuses (OR). */
    public function scopeWithStatuses(Builder $query, array|string $statuses): Builder
    {
        return $query->whereIn($query->getModel()->qualifyColumn('employment_status'), Arr::wrap($statuses));
    }

    // Short names kept for older code and for Tinker practice.
    public function scopeInDepartment(Builder $query, $id): Builder
    {
        return $query->inDepartments($id);
    }

    public function scopeWithDesignation(Builder $query, $id): Builder
    {
        return $query->withDesignations($id);
    }

    public function scopeJoinedOnOrAfter(Builder $query, $date): Builder
    {
        return $query->where('hire_date', '>=', $date);
    }

    /** Uses "before the next day", so the end date is included and the index on hire_date can be used. */
    public function scopeJoinedOnOrBefore(Builder $query, $date): Builder
    {
        return $query->where('hire_date', '<', Carbon::parse($date)->addDay()->toDateString());
    }

    /** Either side of the range may be empty. */
    public function scopeJoinedBetween(Builder $query, $from = null, $to = null): Builder
    {
        return $query
            ->when(filled($from), fn ($q) => $q->joinedOnOrAfter($from))
            ->when(filled($to), fn ($q) => $q->joinedOnOrBefore($to));
    }

    /**
     * Search by name, email and/or employee code.
     * Every word typed must match one of the chosen fields ("ali khan" finds Ali Khan).
     *
     * @param  array|null  $fields  any of: name, email, code (default: all three)
     */
    public function scopeSearch(Builder $query, ?string $term, ?array $fields = null): Builder
    {
        $fields = $fields ?: ['name', 'email', 'code'];
        $words  = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $like = "%{$word}%";

            $query->where(function (Builder $q) use ($like, $fields) {
                $q->when(in_array('name', $fields, true), fn ($q) => $q
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like))
                  ->when(in_array('email', $fields, true), fn ($q) => $q->orWhere('email', 'like', $like))
                  ->when(in_array('code', $fields, true), fn ($q) => $q->orWhere('employee_code', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * Apply every filter that was given. Different filters are combined with AND.
     * Each part is added only when its value is present (when()).
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(filled($filters['search'] ?? null), fn ($q) => $q->search($filters['search'], $filters['search_in'] ?? null))
            ->when(! empty($filters['department_id']), fn ($q) => $q->inDepartments($filters['department_id']))
            ->when(! empty($filters['designation_id']), fn ($q) => $q->withDesignations($filters['designation_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->withStatuses($filters['status']))
            ->joinedBetween($filters['joined_from'] ?? null, $filters['joined_to'] ?? null)
            ->when(($filters['trashed'] ?? null) === 'only', fn ($q) => $q->onlyTrashed())
            ->when(($filters['trashed'] ?? null) === 'with', fn ($q) => $q->withTrashed());
    }

    /**
     * Sort by name, joining date or department name.
     * Only the values in SORTS are accepted. The last orderBy('id') keeps pages stable.
     */
    public function scopeSortBy(Builder $query, ?string $sort, ?string $direction = 'asc'): Builder
    {
        $direction = strtolower((string) $direction) === 'desc' ? 'desc' : 'asc';

        return match ($sort) {
            'joining_date' => $query->orderBy('hire_date', $direction)->orderBy('id'),

            // Sub-query on departments: no join, no raw SQL.
            'department'   => $query
                ->orderBy(
                    Department::query()->select('name')
                        ->whereColumn('departments.id', $query->getModel()->qualifyColumn('department_id')),
                    $direction
                )
                ->orderBy('first_name')->orderBy('last_name')->orderBy('id'),

            default        => $query->orderBy('first_name', $direction)->orderBy('last_name', $direction)->orderBy('id'),
        };
    }

    /** The list page: eager loading + filters + sorting + pagination, in one place. */
    public static function listing(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return static::query()
            ->with(['department:id,name', 'designation:id,title'])   // 2 extra queries in total, not 2 per row
            ->withCount('projects')                                   // a sub-query, no extra query
            ->filter($filters)
            ->sortBy($filters['sort'] ?? null, $filters['direction'] ?? 'asc')
            ->paginate($perPage)
            ->withQueryString();                                      // keeps the filters in the page links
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
