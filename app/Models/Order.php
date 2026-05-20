<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Client;
use App\Models\OrderItem;
use App\Models\OrderChangeRequest;
use App\Models\SalesInvoice;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Models\Setting; 

class Order extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable;
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'branch_id', 
        'client_id',        
        'order_number',     
        'user_id_sales',    
        'invoice_id',       
        'order_date',
        'total_amount',
        'status',
        'order_source',
        'notes',          
    ];

    protected $casts = [
        'order_date' => 'date',
        'total_amount' => 'float',
    ];

    // =========================================================================
    // FIX BUG: GENERATOR NOMOR SO DINAMIS (ANTI DUPLICATE ENTRY 1062)
    // =========================================================================
    public static function generateOrderNumber($salesUserId = null): string
    {
        $ym = now()->format('Ym');
        $year = now()->format('Y');
        $month = now()->format('m');
        
        // --- BACA KONFIGURASI DARI SETTINGS ---
        $prefixSO = strtoupper(Setting::getValue('prefix_so', 'SO'));
        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));
        
        $prefix = $salesUserId ? $prefixSO : "CO"; 
        
        // --- MULTI-BRANCH LOGIC ---
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : $hqAlias;

        return DB::transaction(function() use ($ym, $year, $month, $salesUserId, $prefix, $branchId, $branchCode) {
            
            $isUnique = false;
            $orderNumber = '';

            // Loop Self-Healing: Mencari angka unik dari tabel sales_order_counters
            while (!$isUnique) {
                $counter = DB::table('sales_order_counters')
                    ->where('branch_id', $branchId)
                    ->where('ym', $ym)
                    ->lockForUpdate()
                    ->first();
                
                if ($counter) {
                    $nextSequence = $counter->last_sequence + 1;
                    DB::table('sales_order_counters')
                        ->where('id', $counter->id)
                        ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                } else {
                    $nextSequence = 1;
                    try {
                        DB::table('sales_order_counters')->insert([
                            'branch_id' => $branchId,
                            'ym' => $ym,
                            'last_sequence' => $nextSequence,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    } catch (\Exception $e) {
                        // Jika kena race condition saat Insert, ambil datanya dan Update
                        $counter = DB::table('sales_order_counters')->where('branch_id', $branchId)->where('ym', $ym)->lockForUpdate()->first();
                        $nextSequence = $counter->last_sequence + 1;
                        DB::table('sales_order_counters')->where('id', $counter->id)->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                    }
                }

                $sequencePadded = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
                
                // HASIL DINAMIS: {PREFIX}/{CABANG}/{TAHUN}/{BULAN}/{URUTAN}
                $orderNumber = "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";

                // Tambahkan kode sales jika ada
                if ($salesUserId) {
                    $sales = User::find($salesUserId);
                    if ($sales && $sales->sales_code) {
                        $orderNumber .= '/' . strtoupper($sales->sales_code);
                    }
                }

                // VALIDASI AKHIR: Pastikan nomor ini TIDAK ADA di tabel orders
                $exists = DB::table('orders')->where('order_number', $orderNumber)->exists();
                if (!$exists) {
                    $isUnique = true; // Aman, keluar dari loop!
                }
            }

            return $orderNumber;
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_sales', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(OrderChangeRequest::class, 'order_id', 'order_id')->latest('request_id');
    }

    public function invoice(): BelongsTo
    {
         return $this->belongsTo(SalesInvoice::class, 'invoice_id', 'invoice_id');
    }
    
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}