<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Models\SalesInvoice;
use App\Models\Client;
use App\Models\User;
use App\Models\SalesReturnItem;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class SalesReturn extends Model
{
    use HasFactory, LogsActivity, Tenantable;
    protected $primaryKey = 'return_id';

    protected $fillable = [ 
        'branch_id',
        'return_number',
        'client_id',
        'sales_invoice_id',
        'user_id',
        'return_date',
        'return_handling_type',
        'notes',
        'total_amount',
        'total_hpp_amount',
    ];

    protected $casts = [
        'return_date' => 'date',
        'total_amount' => 'float',
        'total_hpp_amount' => 'float',
    ];

    public static function generateReturnNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        // --- MULTI-BRANCH LOGIC ---
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($year, $month, $branchId, $branchCode) {
            
            // Cerdas: Cari nomor retur terakhir di bulan dan cabang ini langsung dari tabel asli
            $lastRecord = DB::table('sales_returns')
                ->where('branch_id', $branchId)
                ->whereYear('return_date', $year)
                ->whereMonth('return_date', $month)
                ->orderBy('return_id', 'desc')
                ->lockForUpdate()
                ->first();

            $nextSequence = 1;
            
            // Jika sudah ada data sebelumnya, pecah string untuk ambil angka urutannya
            if ($lastRecord && $lastRecord->return_number) {
                // Contoh: SR/HQ/2026/03/0001 -> Dipecah jadi array berdasarkan garis miring '/'
                $parts = explode('/', $lastRecord->return_number);
                $lastSeq = (int) end($parts); // Ambil bagian paling belakang (0001)
                $nextSequence = $lastSeq + 1;
            }

            // Format jadi 4 digit: 0001, 0002, dst.
            $sequencePadded = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
            
            return "SR/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
        });
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id', 'invoice_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class, 'return_id', 'return_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}