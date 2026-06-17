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
use App\Models\ClientOrderItem;
use App\Models\OrderChangeRequest;
use App\Models\Invoice;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Models\Setting; 

class ClientOrder extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable;
    
    protected $table = 'orders';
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

    protected static function booted()
    {
        static::updating(function ($order) {
            if ($order->isDirty('status') && $order->status === 'rejected') {
                if (!str_contains($order->order_number, '-VOID')) {
                    $order->order_number = $order->order_number . '-VOID-' . $order->order_id;
                }
            }
        });
    }

    // =========================================================================
    // FIX BUG: GENERATOR NOMOR SO DINAMIS (ANTI DUPLICATE ENTRY 1062)
    // =========================================================================
    public static function generateOrderNumber($salesUserId = null, $orderDate = null): string
    {
        $date = $orderDate ? \Carbon\Carbon::parse($orderDate) : now();
        $ym = $date->format('Ym');
        $year = $date->format('Y');
        $month = $date->format('m');
        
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
            $nextSequence = 0;

            // Loop Self-Healing: Mencari angka urutan terkecil yang unik (belum terpakai di database / tidak ada berkas aktif)
            // Ini akan secara otomatis mendeteksi celah dan mengisi kekosongan nomor berkas
            while (!$isUnique) {
                $nextSequence++;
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

                // VALIDASI AKHIR: Pastikan nomor ini belum terpakai di berkas aktif (non soft-deleted dan tidak ditolak/rejected)
                $exists = DB::table('orders')
                    ->where('order_number', $orderNumber)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'rejected')
                    ->exists();
                    
                if (!$exists) {
                    $isUnique = true; // Aman, keluar dari loop!
                    
                    // Update counter di tabel client_order_counters agar efisien
                    $counter = DB::table('client_order_counters')
                        ->where('branch_id', $branchId)
                        ->where('ym', $ym)
                        ->lockForUpdate()
                        ->first();
                        
                    if ($counter) {
                        DB::table('client_order_counters')
                            ->where('id', $counter->id)
                            ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                    } else {
                        try {
                            DB::table('client_order_counters')->insert([
                                'branch_id' => $branchId,
                                'ym' => $ym,
                                'last_sequence' => $nextSequence,
                                'created_at' => now(),
                                'updated_at' => now()
                            ]);
                        } catch (\Exception $e) {
                            $existingCounter = DB::table('client_order_counters')
                                ->where('branch_id', $branchId)
                                ->where('ym', $ym)
                                ->lockForUpdate()
                                ->first();
                            if ($existingCounter) {
                                DB::table('client_order_counters')
                                    ->where('id', $existingCounter->id)
                                    ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                            }
                        }
                    }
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
        return $this->hasMany(ClientOrderItem::class, 'order_id', 'order_id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(OrderChangeRequest::class, 'order_id', 'order_id')->latest('request_id');
    }

    public function invoice(): BelongsTo
    {
         return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }
    
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
