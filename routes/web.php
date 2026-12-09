<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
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
Route::resource('departments', DepartmentController::class)->except('show');
Route::resource('designations', DesignationController::class)->except('show');
