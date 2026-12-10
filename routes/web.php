<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\NPlusOneDemoController;
use App\Http\Controllers\ProjectAssignmentController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/employees');

// Employees (soft delete + restore)
Route::resource('employees', EmployeeController::class);
Route::patch('employees/{employee}/restore', [EmployeeController::class, 'restore'])
    ->withTrashed()->name('employees.restore');
Route::delete('employees/{employee}/force-delete', [EmployeeController::class, 'forceDelete'])
    ->withTrashed()->name('employees.force-delete');

// Employee documents
Route::post('employees/{employee}/documents', [EmployeeDocumentController::class, 'store'])
    ->name('employees.documents.store');
Route::get('documents/{document}/download', [EmployeeDocumentController::class, 'download'])
    ->name('documents.download');
Route::delete('documents/{document}', [EmployeeDocumentController::class, 'destroy'])
    ->name('documents.destroy');

// Departments and designations
Route::resource('departments', DepartmentController::class);
Route::resource('designations', DesignationController::class)->except('show');

// Projects and assignments (many-to-many with pivot data)
Route::resource('projects', ProjectController::class);
Route::post('projects/{project}/assignments', [ProjectAssignmentController::class, 'store'])
    ->name('projects.assignments.store');
Route::patch('projects/{project}/assignments/{employee}', [ProjectAssignmentController::class, 'update'])
    ->name('projects.assignments.update');
Route::delete('projects/{project}/assignments/{employee}', [ProjectAssignmentController::class, 'destroy'])
    ->name('projects.assignments.destroy');
Route::post('employees/{employee}/assignments', [ProjectAssignmentController::class, 'storeForEmployee'])
    ->name('employees.assignments.store');

// N+1 problem demonstration
Route::get('demo/n-plus-one', NPlusOneDemoController::class)->name('demo.n-plus-one');
