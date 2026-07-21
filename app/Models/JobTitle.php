<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobTitle extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'level',
        'min_salary',
        'max_salary',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'level' => 'integer',
        'min_salary' => 'decimal:2',
        'max_salary' => 'decimal:2',
    ];

    /**
     * Level labels for display.
     * 1=Staff, 2=Senior, 3=Supervisor, 4=Manager, 5=Director
     */
    public const LEVEL_LABELS = [
        1 => 'Staff',
        2 => 'Senior Staff',
        3 => 'Supervisor',
        4 => 'Manager',
        5 => 'Director',
    ];

    // ──────────────────────────────────────────
    // Relations
    // ──────────────────────────────────────────

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    // ──────────────────────────────────────────
    // Accessors
    // ──────────────────────────────────────────

    /**
     * Label level untuk tampilan.
     */
    public function getLevelLabelAttribute(): string
    {
        return self::LEVEL_LABELS[$this->level] ?? 'Level ' . $this->level;
    }

    /**
     * Format salary range untuk tampilan.
     * Contoh: "Rp 5.000.000 - Rp 10.000.000"
     */
    public function getSalaryRangeAttribute(): ?string
    {
        if (!$this->min_salary && !$this->max_salary) {
            return null;
        }

        $min = $this->min_salary ? 'Rp ' . number_format($this->min_salary, 0, ',', '.') : '-';
        $max = $this->max_salary ? 'Rp ' . number_format($this->max_salary, 0, ',', '.') : '-';

        return "{$min} - {$max}";
    }
}
