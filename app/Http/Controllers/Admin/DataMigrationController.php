<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductImport;
use App\Imports\ClientImport;
use App\Models\Product;
use App\Models\Client;
use App\Exports\TemplateProductExport;
use App\Exports\TemplateClientExport;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class DataMigrationController extends Controller implements HasMiddleware
{   
    public static function middleware(): array
    {
        return [
            new Middleware('can:process-data-migration'), 
        ];
    }

    public function index(): Response
    {
        return Inertia::render('DataMigration/Index'); 
    }

    /**
     * Parse uploaded Excel file and cache row data for chunked processing
     */
    public function uploadPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:10240',
            'type' => 'required|in:products,clients',
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx atau .xls).',
            'file.max' => 'Ukuran file Excel tidak boleh melebihi 10MB.',
            'type.required' => 'Tipe migrasi data wajib ditentukan.',
            'type.in' => 'Tipe migrasi data tidak valid.',
        ]);

        try {
            $type = $request->input('type');
            $importInstance = $type === 'products' ? new ProductImport() : new ClientImport();
            $sheets = Excel::toArray($importInstance, $request->file('file'));

            if (empty($sheets) || empty($sheets[0])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'File Excel tidak berisi data yang dapat dibaca.',
                ], 422);
            }

            // Clean & filter valid rows
            $rawRows = $sheets[0];
            $validRows = [];

            foreach ($rawRows as $row) {
                if (!is_array($row)) continue;

                if ($type === 'products') {
                    $hasName = isset($row['product_name']) && trim((string) $row['product_name']) !== '';
                    $hasCode = isset($row['product_code']) && trim((string) $row['product_code']) !== '';
                    if ($hasName || $hasCode) {
                        $validRows[] = $row;
                    }
                } else {
                    $hasName = isset($row['client_name']) && trim((string) $row['client_name']) !== '';
                    if ($hasName) {
                        $validRows[] = $row;
                    }
                }
            }

            if (count($validRows) === 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak ditemukan baris data valid pada file Excel. Pastikan nama header kolom sesuai template.',
                ], 422);
            }

            $tempId = 'mig_' . Str::uuid()->toString();
            $chunkSize = 50;
            $totalRows = count($validRows);
            $totalChunks = (int) ceil($totalRows / $chunkSize);

            // Buffer in cache for 1 hour
            Cache::put("migration_{$tempId}", [
                'type' => $type,
                'rows' => $validRows,
                'filename' => $request->file('file')->getClientOriginalName(),
                'created_at' => now()->toIso8601String(),
            ], 3600);

            return response()->json([
                'status' => 'success',
                'temp_id' => $tempId,
                'total_rows' => $totalRows,
                'chunk_size' => $chunkSize,
                'total_chunks' => $totalChunks,
                'type' => $type,
                'filename' => $request->file('file')->getClientOriginalName(),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process a single chunk of rows
     */
    public function processChunk(Request $request)
    {
        $request->validate([
            'temp_id' => 'required|string',
            'chunk_index' => 'required|integer|min:0',
            'chunk_size' => 'nullable|integer|min:1|max:500',
        ]);

        $tempId = $request->input('temp_id');
        $chunkIndex = (int) $request->input('chunk_index');
        $chunkSize = (int) ($request->input('chunk_size') ?: 50);

        $cachedData = Cache::get("migration_{$tempId}");
        if (!$cachedData || !isset($cachedData['rows'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi import telah kadaluwarsa atau tidak ditemukan. Silakan unggah kembali file Anda.',
            ], 410);
        }

        $type = $cachedData['type'];
        $allRows = $cachedData['rows'];
        $totalRows = count($allRows);
        $offset = $chunkIndex * $chunkSize;

        if ($offset >= $totalRows) {
            Cache::forget("migration_{$tempId}");
            return response()->json([
                'status' => 'success',
                'chunk_index' => $chunkIndex,
                'processed_rows' => $totalRows,
                'total_rows' => $totalRows,
                'is_finished' => true,
                'stats' => ['inserted' => 0, 'updated' => 0, 'failed' => 0],
                'errors' => [],
            ]);
        }

        $chunkRows = array_slice($allRows, $offset, $chunkSize);
        $insertedCount = 0;
        $updatedCount = 0;
        $failedCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            $import = $type === 'products' ? new ProductImport() : new ClientImport();

            foreach ($chunkRows as $i => $row) {
                $actualRowNumber = $offset + $i + 1;
                try {
                    if ($type === 'products') {
                        $rawProductCode = isset($row['product_code']) ? trim((string) $row['product_code']) : '';
                        $productName = isset($row['product_name']) ? trim((string) $row['product_name']) : '';

                        $isExisting = false;
                        if (!empty($rawProductCode)) {
                            $isExisting = Product::where('product_code', $rawProductCode)->exists();
                        } elseif (!empty($productName)) {
                            $isExisting = Product::where('product_name', $productName)->exists();
                        }

                        $modelResult = $import->model($row);

                        if ($modelResult) {
                            if ($isExisting) {
                                $updatedCount++;
                            } else {
                                $insertedCount++;
                            }
                        }
                    } else {
                        // ClientImport logic
                        $clientName = $row['client_name'] ?? $row['nama_klien'] ?? $row['nama_perusahaan'] ?? null;
                        $clientName = trim((string) $clientName);
                        
                        $isExisting = false;
                        if (!empty($clientName)) {
                            $isExisting = Client::whereRaw('LOWER(client_name) = ?', [strtolower($clientName)])->exists();
                        }

                        $modelResult = $import->model($row);

                        if ($modelResult) {
                            if ($isExisting) {
                                $updatedCount++;
                            } else {
                                $insertedCount++;
                            }
                        }
                    }
                } catch (\Throwable $rowException) {
                    $failedCount++;
                    $errors[] = "Baris #{$actualRowNumber}: " . $rowException->getMessage();
                }
            }

            DB::commit();
        } catch (\Throwable $chunkException) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => "Gagal memproses batch #{$chunkIndex}: " . $chunkException->getMessage(),
            ], 500);
        }

        $processedCount = min($offset + count($chunkRows), $totalRows);
        $isFinished = $processedCount >= $totalRows;

        if ($isFinished) {
            Cache::forget("migration_{$tempId}");
        }

        return response()->json([
            'status' => 'success',
            'chunk_index' => $chunkIndex,
            'total_chunks' => (int) ceil($totalRows / $chunkSize),
            'processed_rows' => $processedCount,
            'total_rows' => $totalRows,
            'is_finished' => $isFinished,
            'stats' => [
                'inserted' => $insertedCount,
                'updated' => $updatedCount,
                'failed' => $failedCount,
            ],
            'errors' => $errors,
        ]);
    }

    /**
     * Cancel an active buffered import
     */
    public function cancelImport(Request $request)
    {
        $tempId = $request->input('temp_id');
        if ($tempId) {
            Cache::forget("migration_{$tempId}");
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Sesi migrasi data berhasil dibatalkan.',
        ]);
    }

    public function importProducts(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls']);
        
        try {
            Excel::import(new ProductImport, $request->file('file'));
            return back()->with('success', 'Data Produk berhasil diimport!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function importClients(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls']);
        
        try {
            Excel::import(new ClientImport, $request->file('file'));
            return back()->with('success', 'Data Klien berhasil diimport!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }
    
    public function downloadTemplate($type)
    {
        if ($type === 'products') {
            return Excel::download(new TemplateProductExport, 'template_products.xlsx');
        }
        if ($type === 'clients') {
            return Excel::download(new TemplateClientExport, 'template_clients.xlsx');
        }

        return back()->with('error', 'Tipe template tidak valid.');
    }
}

