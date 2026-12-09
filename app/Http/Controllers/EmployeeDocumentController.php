<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    public function store(Request $request, Employee $employee): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file'  => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('file');
        $path = $file->store("employee-documents/{$employee->id}", 'public');

        // Creating through the relationship fills employee_id for us.
        $employee->documents()->create([
            'title'         => $request->input('title'),
            'original_name' => $file->getClientOriginalName(),
            'file_path'     => $path,
            'file_type'     => $file->getClientOriginalExtension(),
            'file_size'     => $file->getSize(),
        ]);

        return back()->with('success', 'Document uploaded.');
    }

    public function download(EmployeeDocument $document): StreamedResponse
    {
        return Storage::disk('public')->download($document->file_path, $document->original_name);
    }

    public function destroy(EmployeeDocument $document): RedirectResponse
    {
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }
}
