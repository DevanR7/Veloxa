<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;

class EfakturExportController extends Controller
{
    public function index()
    {
        return Inertia::render('EfakturExport/Index');
    }

    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $invoices = Invoice::with(['client', 'items.product', 'tax'])
            ->whereHas('tax', function ($query) {
                $query->where('tax_type', 'ppn');
            })
            ->whereBetween('order_date', [$request->start_date, $request->end_date])
            ->whereNotNull('efaktur_number')
            ->orderBy('order_date', 'asc')
            ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'No PPN invoices found with assigned NSFP in the selected date range.');
        }

        $csvData = [];
        // Header
        $csvData[] = ['FK', 'KD_JENIS_TRANSAKSI', 'FG_PENGGANTI', 'NOMOR_FAKTUR', 'MASA_PAJAK', 'TAHUN_PAJAK', 'TANGGAL_FAKTUR', 'NPWP', 'NAMA', 'ALAMAT_LENGKAP', 'JUMLAH_DPP', 'JUMLAH_PPN', 'JUMLAH_PPNBM', 'ID_KETERANGAN_TAMBAHAN', 'FG_UANG_MUKA', 'UANG_MUKA_DPP', 'UANG_MUKA_PPN', 'UANG_MUKA_PPNBM', 'REFERENSI'];
        $csvData[] = ['OF', 'KODE_OBJEK', 'NAMA_OBJEK', 'HARGA_SATUAN', 'JUMLAH_BARANG', 'HARGA_TOTAL', 'DISKON', 'DPP', 'PPN', 'TARIF_PPNBM', 'PPNBM'];

        foreach ($invoices as $invoice) {
            $client = $invoice->client;
            
            // KD_JENIS_TRANSAKSI is usually 01, 04, etc. Defaults to 01 for standard sales.
            $kdJenisTransaksi = '01'; 
            $fgPengganti = '0'; // 0 = Normal, 1 = Pengganti
            
            // Format NPWP: must be 15 digits
            $npwp = preg_replace('/[^0-9]/', '', $client->tax_id_number ?? '000000000000000');
            if (empty($npwp) || strlen($npwp) < 15) $npwp = '000000000000000';
            
            $masaPajak = Carbon::parse($invoice->order_date)->format('m');
            $tahunPajak = Carbon::parse($invoice->order_date)->format('Y');
            $tanggalFaktur = Carbon::parse($invoice->order_date)->format('d/m/Y');
            
            $dpp = floor($invoice->dpp);
            $ppn = floor($invoice->ppn);
            
            $csvData[] = [
                'FK',
                $kdJenisTransaksi,
                $fgPengganti,
                $invoice->efaktur_number,
                $masaPajak,
                $tahunPajak,
                $tanggalFaktur,
                $npwp,
                $client->company_name ?? $client->first_name . ' ' . $client->last_name,
                str_replace(["\r", "\n"], " ", $client->billing_address ?? '-'),
                $dpp,
                $ppn,
                0, // PPNBM
                '', // ID_KETERANGAN_TAMBAHAN
                0, // FG_UANG_MUKA
                0, // UANG_MUKA_DPP
                0, // UANG_MUKA_PPN
                0, // UANG_MUKA_PPNBM
                $invoice->invoice_number // REFERENSI
            ];

            foreach ($invoice->items as $item) {
                $itemDpp = floor($item->total_price); // Assuming total_price is before tax
                $itemPpn = floor($itemDpp * ($invoice->tax->rate / 100));

                $csvData[] = [
                    'OF',
                    $item->product->sku ?? '000',
                    $item->item_description ?? $item->product->name,
                    floor($item->unit_price),
                    $item->quantity,
                    $itemDpp,
                    0, // DISKON (if applied per item, put here)
                    $itemDpp,
                    $itemPpn,
                    0, // TARIF PPNBM
                    0  // PPNBM
                ];
            }

            // Mark as exported
            $invoice->is_efaktur_exported = true;
            $invoice->efaktur_exported_at = now();
            $invoice->save();
        }

        $filename = "eFaktur_" . Carbon::now()->format('Ymd_His') . ".csv";

        $output = fopen('php://temp', 'w');
        foreach ($csvData as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
