<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EmployeeDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'title',
        'original_name',
        'file_path',
        'file_type',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    protected static function booted(): void
    {
        // Delete the real file when the database row is deleted.
        static::deleted(function (EmployeeDocument $document) {
            Storage::disk('public')->delete($document->file_path);
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function getHumanSizeAttribute(): string
    {
        $kb = $this->file_size / 1024;

        return $kb >= 1024 ? round($kb / 1024, 1) . ' MB' : round($kb, 1) . ' KB';
    }
}
