<?php

namespace App\Http\Requests;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Validates the filter, search, sort and paging parameters of the employee list.
 */
class EmployeeIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Search
            'search'      => ['nullable', 'string', 'max:100'],
            'search_in'   => ['nullable', 'array'],
            'search_in.*' => [Rule::in(['name', 'email', 'code'])],

            // Filters. Several values for one filter are allowed (they are combined with OR).
            'department_id'   => ['nullable', 'array', 'max:50', $this->allExist(Department::class)],
            'department_id.*' => ['integer'],
            'designation_id'   => ['nullable', 'array', 'max:50', $this->allExist(Designation::class)],
            'designation_id.*' => ['integer'],
            'status'      => ['nullable', 'array'],
            'status.*'    => [Rule::in(Employee::EMPLOYMENT_STATUSES)],

            // Joining date range
            'joined_from' => ['nullable', 'date'],
            'joined_to'   => ['nullable', 'date', Rule::when($this->filled('joined_from'), ['after_or_equal:joined_from'])],

            'trashed'     => ['nullable', Rule::in(['only', 'with'])],

            // Sorting and paging
            'sort'        => ['nullable', Rule::in(Employee::SORTS)],
            'direction'   => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'    => ['nullable', Rule::in([10, 25, 50])],
        ];
    }

    public function messages(): array
    {
        return [
            'joined_to.after_or_equal' => 'The "joined to" date must be the same as or after the "joined from" date.',
        ];
    }

    /** Only the validated parameters. Anything else in the URL is ignored. */
    public function filters(): array
    {
        return $this->validated();
    }

    /**
     * One query checks that every selected id exists
     * (instead of one query per id).
     */
    private function allExist(string $modelClass): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($modelClass) {
            if (! is_array($value)) {
                return;
            }

            $ids = collect($value)
                ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id))
                ->unique()
                ->values();

            if ($ids->isNotEmpty() && $modelClass::whereIn('id', $ids)->count() !== $ids->count()) {
                $fail('One or more selected values for :attribute do not exist.');
            }
        };
    }

    /**
     * Bad filters send the person back to the clean list with the error messages,
     * instead of showing an error page.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            redirect()->route('employees.index')->withErrors($validator)
        );
    }
}
