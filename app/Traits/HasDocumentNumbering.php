<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\DocumentCancellationLog;
use Illuminate\Database\Eloquent\Model;

trait HasDocumentNumbering
{
    /**
     * Cancel a document, mutate its number, and log the reason.
     * 
     * @param Model $model The document model instance.
     * @param string $numberColumn The column storing the document number (e.g., 'invoice_number').
     * @param string $reason The cancellation reason.
     * @return bool
     */
    public static function cancelDocument(Model $model, string $numberColumn, string $reason): bool
    {
        return DB::transaction(function () use ($model, $numberColumn, $reason) {
            $originalNumber = $model->{$numberColumn};
            $timestamp = now()->format('YmdHis');
            $cancelledNumber = "{$originalNumber}-VOID-{$timestamp}";

            // Create cancellation log
            DocumentCancellationLog::create([
                'branch_id' => $model->branch_id ?? (Auth::user()?->branch_id ?? null),
                'document_type' => get_class($model),
                'document_id' => $model->getKey(),
                'original_number' => $originalNumber,
                'cancelled_number' => $cancelledNumber,
                'cancelled_by' => Auth::id() ?? 1,
                'cancel_reason' => $reason,
            ]);

            // Update model
            $model->{$numberColumn} = $cancelledNumber;
            // Assuming the model might have a status column. We leave the status update to the controller if needed, or do it here.
            return $model->save();
        });
    }

    /**
     * Physically delete a canceled document and its cancellation log.
     * 
     * @param Model $model The document model instance.
     * @param string $numberColumn The column storing the document number.
     * @return void
     */
    public static function forceDestroyDocument(Model $model, string $numberColumn): void
    {
        DB::transaction(function () use ($model) {
            DocumentCancellationLog::where('document_type', get_class($model))
                ->where('document_id', $model->getKey())
                ->delete();
                
            // Menutup Celah Global: Membersihkan semua Jurnal Yatim (General Ledger records)
            // Baik jurnal original maupun reversal yang merujuk ke dokumen ini akan dihapus permanen.
            if (class_exists(\App\Models\GeneralLedger::class)) {
                \App\Models\GeneralLedger::where('reference_type', get_class($model))
                    ->where('reference_id', $model->getKey())
                    ->delete();
            }
        });
    }

    /**
     * Universal Gap Finder for generating document numbers.
     *
     * @param \Carbon\Carbon $date The transaction date.
     * @param string $prefix The base prefix (e.g., 'JUM').
     * @param string $tableName The table to search in.
     * @param string $columnName The column to search in.
     * @param callable $formatClosure Closure that receives ($sequence) and returns the full formatted string.
     * @param int|null $branchId Optional branch ID filter.
     * @param string|null $counterGroup Optional group name for the counters table.
     * @return string
     */
    public static function generateGaplessNumber(
        \Carbon\Carbon $date,
        string $prefix,
        string $tableName,
        string $columnName,
        callable $formatClosure,
        ?int $branchId = null,
        ?string $counterGroup = null,
        ?callable $sequenceCheckClosure = null
    ): string {
        $yearMonth = $date->format('Ym');
        
        return DB::transaction(function() use ($date, $prefix, $tableName, $columnName, $formatClosure, $branchId, $counterGroup, $yearMonth, $sequenceCheckClosure) {
            
            // 1. Get all used numbers in the same month that do NOT have -CANC
            // We use a LIKE pattern to filter. 
            // The exact pattern depends on the format, but typically it starts with prefix or contains year/month.
            // A safer way is to just fetch all that might match.
            // Since format closures are custom, we assume the prefix and date are somewhere in the string.
            
            $query = DB::table($tableName)
                ->where($columnName, 'NOT LIKE', '%-CANC%')
                ->where($columnName, 'NOT LIKE', '%-VOID%');
            
            if (!is_null($branchId)) {
                // Not all tables have branch_id, but if provided, filter by it.
                // We'll check if the column exists in the schema or just assume it does if branchId is passed.
                if (\Illuminate\Support\Facades\Schema::hasColumn($tableName, 'branch_id')) {
                    $query->where('branch_id', $branchId);
                }
            }

            // We need a way to filter only this month's records.
            // Instead of parsing strings, it's safer to just iterate and check uniqueness via the closure.
            // We will use the 'Loop Self-Healing' approach like in PurchaseOrder:
            
            $isUnique = false;
            $nextSeq = 1;
            $documentNumber = '';
            
            while (!$isUnique) {
                $documentNumber = $formatClosure($nextSeq);
                
                $query = DB::table($tableName)
                    ->where($columnName, 'NOT LIKE', '%-CANC%')
                    ->where($columnName, 'NOT LIKE', '%-VOID%');

                if (!is_null($branchId) && \Illuminate\Support\Facades\Schema::hasColumn($tableName, 'branch_id')) {
                    $query->where('branch_id', $branchId);
                }

                if ($sequenceCheckClosure) {
                    $pattern = $sequenceCheckClosure($nextSeq);
                    $query->where($columnName, 'LIKE', $pattern);
                } else {
                    $query->where($columnName, $documentNumber);
                }
                
                $exists = $query->exists();
                if (!$exists) {
                    $isUnique = true; 
                } else {
                    $nextSeq++;
                }
            }
            
            // 3. Update counter table if counterGroup is provided
            if ($counterGroup) {
                // Try invoice_counters by default
                $counter = DB::table('invoice_counters')
                    ->where('branch_id', $branchId)
                    ->where('ym', $yearMonth)
                    ->where('counter_group', $counterGroup)
                    ->lockForUpdate()
                    ->first();
                    
                if ($counter) {
                    if ($nextSeq > $counter->last_sequence) {
                        DB::table('invoice_counters')->where('id', $counter->id)->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
                    }
                } else {
                    try {
                        DB::table('invoice_counters')->insert([
                            'branch_id' => $branchId,
                            'ym' => $yearMonth, 
                            'counter_group' => $counterGroup, 
                            'last_sequence' => $nextSeq, 
                            'created_at' => now(), 
                            'updated_at' => now()
                        ]);
                    } catch (\Exception $e) {
                        // ignore race condition insert collision
                    }
                }
            }

            return $documentNumber;
        });
    }

    /**
     * Helper to generate a standardized document number.
     * Format: {PREFIX}/{BRANCH}[/{INJECTED_MIDDLE}]/{YYYY}/{MM}/{SEQ}[/{SUFFIX}]
     * 
     * @param \Carbon\Carbon $date The transaction date.
     * @param string $basePrefix The primary prefix (e.g., 'INV'). Used for uniqueness grouping.
     * @param string $tableName The database table.
     * @param string $columnName The document number column.
     * @param string $counterGroup The group for invoice_counters.
     * @param int|null $branchId Optional branch ID override.
     * @param string|null $dynamicPrefix Optional dynamic prefix (e.g., 'INV-TX') to use instead of basePrefix in the final string.
     * @param string|null $injectedMiddle Optional string injected after branch (e.g., Supplier Code).
     * @param string|null $suffixCode Optional string injected at the very end (e.g., Sales Code).
     * @return string
     */
    public static function generateStandardNumber(
        \Carbon\Carbon $date,
        string $basePrefix,
        string $tableName,
        string $columnName,
        string $counterGroup,
        ?int $branchId = null,
        ?string $dynamicPrefix = null,
        ?string $injectedMiddle = null,
        ?string $suffixCode = null
    ): string {
        $year = $date->format('Y');
        $month = $date->format('m');
        $prefix = $dynamicPrefix ?: $basePrefix;

        if ($branchId) {
            $branch = \App\Models\Branch::find($branchId);
            $branchCode = $branch ? strtoupper($branch->code) : strtoupper(\App\Models\Setting::getValue('hq_code_alias', 'HQ'));
        } else {
            $user = \Illuminate\Support\Facades\Auth::user();
            if ($user && $user->branch) {
                $branchCode = strtoupper($user->branch->code);
                $branchId = $user->branch_id;
            } else {
                $branchCode = strtoupper(\App\Models\Setting::getValue('hq_code_alias', 'HQ'));
            }
        }

        $middle = $injectedMiddle ? "/{$injectedMiddle}" : "";
        $suffix = $suffixCode ? "/{$suffixCode}" : "";

        return self::generateGaplessNumber(
            $date,
            $prefix,
            $tableName,
            $columnName,
            function($sequence) use ($prefix, $branchCode, $year, $month, $middle, $suffix) {
                $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}{$middle}/{$year}/{$month}/{$seqPadded}{$suffix}";
            },
            $branchId,
            $counterGroup,
            function($sequence) use ($basePrefix, $branchCode, $year, $month, $middle) {
                $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$basePrefix}%/{$branchCode}{$middle}/{$year}/{$month}/{$seqPadded}%";
            }
        );
    }
}
