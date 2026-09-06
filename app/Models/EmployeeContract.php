<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasDocumentNumbering;

class EmployeeContract extends Model
{
    use HasFactory, SoftDeletes, HasDocumentNumbering;

    protected $primaryKey = 'contract_id';

    protected $fillable = [
        'employee_id',
        'parent_contract_id',
        'department_id',
        'job_title_id',
        'contract_number',
        'contract_type',
        'contract_category',
        'sequence_number',
        'start_date',
        'effective_date',
        'end_date',
        'probation_end_date',
        'basic_salary',
        'document_path',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'effective_date' => 'datetime',
        'end_date' => 'datetime',
        'probation_end_date' => 'datetime',
        'basic_salary' => 'decimal:2',
        'document_path' => 'array',
        'sequence_number' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class, 'job_title_id');
    }

    public function getStatusAttribute($value)
    {
        if ($value === 'active' && !empty($this->attributes['end_date'])) {
            $endDate = \Carbon\Carbon::parse($this->attributes['end_date']);
            if ($endDate->isPast()) {
                return 'expired';
            }
        }
        return $value;
    }

    // ──────────────────────────────────────────
    // Contract Chain Relations (Addendum System)
    // ──────────────────────────────────────────

    /**
     * Kontrak induk (untuk renewal/addendum/amendment).
     */
    public function parentContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_contract_id', 'contract_id');
    }

    /**
     * Kontrak turunan (renewals, addenda, amendments).
     */
    public function childContracts(): HasMany
    {
        return $this->hasMany(self::class, 'parent_contract_id', 'contract_id')
                    ->orderBy('sequence_number');
    }

    /**
     * Hanya addendum dari kontrak ini.
     */
    public function amendments(): HasMany
    {
        return $this->hasMany(self::class, 'parent_contract_id', 'contract_id')
                    ->whereIn('contract_category', ['addendum', 'amendment'])
                    ->orderBy('sequence_number');
    }

    // ──────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────

    /**
     * Hanya kontrak utama (bukan addendum/amendment).
     */
    public function scopeOriginals($query)
    {
        return $query->whereIn('contract_category', ['new', 'renewal']);
    }

    // ──────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────

    /**
     * Ambil rantai kontrak lengkap dari root hingga semua turunan.
     * Returns: [root_contract, child_1, child_2, ...]
     */
    public function getContractChain(): array
    {
        // Naik ke root
        $root = $this;
        while ($root->parent_contract_id) {
            $root = $root->parentContract;
            if (!$root) break;
        }

        // Kumpulkan semua turunan secara rekursif
        $chain = collect([$root]);
        $this->collectChildren($root, $chain);

        return $chain->sortBy('sequence_number')->values()->all();
    }

    /**
     * Recursive helper untuk mengumpulkan child contracts.
     */
    private function collectChildren($contract, &$chain): void
    {
        $children = self::where('parent_contract_id', $contract->contract_id)
            ->orderBy('sequence_number')
            ->get();

        foreach ($children as $child) {
            $chain->push($child);
            $this->collectChildren($child, $chain);
        }
    }

    /**
     * Label kategori kontrak untuk tampilan.
     */
    public function getCategoryLabelAttribute(): string
    {
        return match($this->contract_category) {
            'new' => 'Kontrak Baru',
            'renewal' => 'Perpanjangan',
            'addendum' => 'Addendum',
            'amendment' => 'Amandemen',
            default => $this->contract_category,
        };
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_ctr', 'CTR'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'employee_contracts',
            'contract_number',
            'employee_contracts',
            $branchId
        );
    }
}
