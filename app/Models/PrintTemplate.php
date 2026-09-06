<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class PrintTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'module',
        'name',
        'description',
        'paper_size',
        'orientation',
        'margins',
        'header_config',
        'columns_config',
        'footer_config',
        'styling_config',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'margins' => 'array',
        'header_config' => 'array',
        'columns_config' => 'array',
        'footer_config' => 'array',
        'styling_config' => 'array',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Scope query to a specific module.
     */
    public function scopeForModule(Builder $query, string $module): Builder
    {
        return $query->where('module', $module);
    }

    /**
     * Scope query to active templates.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Set this template as the default for its module.
     */
    public function makeDefault(): void
    {
        static::where('module', $this->module)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }
}
