<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Shows the N+1 problem and its fix.
 * DB::enableQueryLog() is used ONLY to count the queries. All data comes from Eloquent.
 */
class NPlusOneDemoController extends Controller
{
    public function __invoke(): View
    {
        // Example 1: employees with department and designation (10 employees)
        $simple = [
            'lazy' => $this->measure(fn () => Employee::orderBy('id')->take(10)->get()
                ->map(fn ($e) => [$e->full_name, $e->department->name, $e->designation->title])
                ->all()),

            'eager' => $this->measure(fn () => Employee::with(['department', 'designation'])->orderBy('id')->take(10)->get()
                ->map(fn ($e) => [$e->full_name, $e->department->name, $e->designation->title])
                ->all()),
        ];

        // Example 2: nested. Departments -> employees -> designation
        $nested = [
            'lazy' => $this->measure(fn () => Department::orderBy('id')->take(5)->get()
                ->map(fn ($d) => [$d->name, $d->employees->map(fn ($e) => $e->full_name . ' (' . $e->designation->title . ')')->all()])
                ->all()),

            'eager' => $this->measure(fn () => Department::with('employees.designation')->orderBy('id')->take(5)->get()
                ->map(fn ($d) => [$d->name, $d->employees->map(fn ($e) => $e->full_name . ' (' . $e->designation->title . ')')->all()])
                ->all()),
        ];

        return view('demo.n-plus-one', compact('simple', 'nested'));
    }

    private function measure(callable $callback): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $start  = microtime(true);
        $rows   = $callback();
        $millis = round((microtime(true) - $start) * 1000, 2);

        $log = DB::getQueryLog();
        DB::disableQueryLog();

        return [
            'rows'    => $rows,
            'count'   => count($log),
            'queries' => array_slice(array_column($log, 'query'), 0, 6),
            'ms'      => $millis,
        ];
    }
}
