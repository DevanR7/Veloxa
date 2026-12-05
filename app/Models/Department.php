<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_department_id',
        'name',
        'code',
        'level',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'level' => 'integer',
    ];

    // ──────────────────────────────────────────
    // Relations
    // ──────────────────────────────────────────

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Parent department (atasan langsung).
     */
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_department_id');
    }

    /**
     * Child departments (bawahan langsung).
     */
    public function children()
    {
        return $this->hasMany(self::class, 'parent_department_id')->orderBy('name');
    }

    /**
     * Recursive children (semua level bawahan).
     */
    public function allChildren()
    {
        return $this->children()->withCount('employees')->with('allChildren');
    }

    // ──────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────

    /**
     * Hanya department level 0 (root / tanpa parent).
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_department_id');
    }

    // ──────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────

    /**
     * Ambil semua ID turunan (untuk filtering karyawan per hierarki).
     */
    public function getAllDescendantIds(): array
    {
        $ids = [];
        $children = self::where('parent_department_id', $this->id)->get();

        foreach ($children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $child->getAllDescendantIds());
        }

        return $ids;
    }

    /**
     * Auto-calculate level saat parent berubah.
     */
    public function calculateLevel(): int
    {
        if (!$this->parent_department_id) {
            return 0;
        }

        $parent = self::find($this->parent_department_id);
        return $parent ? $parent->level + 1 : 0;
    }

    /**
     * Full path dari root ke department ini (breadcrumb).
     * Contoh: "Company → IT → Backend Team"
     */
    public function getFullPathAttribute(): string
    {
        $path = collect([$this->name]);
        $current = $this;

        while ($current->parent_department_id) {
            $current = $current->parent;
            if (!$current) break;
            $path->prepend($current->name);
        }

        return $path->implode(' → ');
    }
}
