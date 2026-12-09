<?php

namespace App\Http\Controllers;

use App\Models\Designation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignationController extends Controller
{
    public function index(Request $request): View
    {
        $designations = Designation::query()
            ->search($request->input('search'))
            ->withCount('employees')
            ->orderBy('level')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return view('designations.index', compact('designations'));
    }

    public function create(): View
    {
        return view('designations.create', ['designation' => new Designation()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Designation::create($request->validate($this->rules()));

        return redirect()->route('designations.index')->with('success', 'Designation created.');
    }

    public function edit(Designation $designation): View
    {
        return view('designations.edit', compact('designation'));
    }

    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $designation->update($request->validate($this->rules($designation)));

        return redirect()->route('designations.index')->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation): RedirectResponse
    {
        if ($designation->hasEmployees()) {
            return back()->with('error', 'This designation still has employees (including trashed ones). Move them first.');
        }

        $designation->delete();

        return redirect()->route('designations.index')->with('success', 'Designation deleted.');
    }

    private function rules(?Designation $designation = null): array
    {
        return [
            'title'       => ['required', 'string', 'max:255', Rule::unique('designations', 'title')->ignore($designation)],
            'level'       => ['required', 'integer', 'between:1,10'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
