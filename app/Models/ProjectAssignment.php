<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Custom pivot model for the employee_project table.
 * It lets us cast the extra pivot fields (for example assigned_date becomes a date object).
 */
class ProjectAssignment extends Pivot
{
    public const STATUSES = ['active', 'on_hold', 'completed'];

    protected $table = 'employee_project';

    protected $casts = [
        'assigned_date' => 'date',
    ];
}
