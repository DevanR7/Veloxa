<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintTemplate;
use App\Services\PrintTemplateService;
use App\Services\ReportPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class PrintTemplateController extends Controller implements HasMiddleware
{
    protected PrintTemplateService $templateService;
    protected ReportPdfService $pdfService;

    public function __construct(PrintTemplateService $templateService, ReportPdfService $pdfService)
    {
        $this->templateService = $templateService;
        $this->pdfService = $pdfService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-print-templates', only: ['index', 'preview']),
            new Middleware('can:create-print-templates', only: ['create', 'store', 'storePaperSize', 'destroyPaperSize']),
            new Middleware('can:edit-print-templates', only: ['edit', 'update', 'setDefault', 'resetDefault', 'uploadAsset']),
            new Middleware('can:delete-print-templates', only: ['destroy']),
        ];
    }

    /**
     * Display list of print templates grouped by module.
     */
    public function index(Request $request): Response
    {
        $activeModule = $request->get('module', 'stock_opname');
        $supportedModules = $this->templateService->getSupportedModules();

        if (!array_key_exists($activeModule, $supportedModules)) {
            $activeModule = 'stock_opname';
        }

        $templates = $this->templateService->getTemplatesForModule($activeModule);

        return Inertia::render('PrintTemplates/Index', [
            'activeModule' => $activeModule,
            'supportedModules' => array_values($supportedModules),
            'templates' => $templates,
        ]);
    }

    /**
     * Show the form for creating a new template variant.
     */
    public function create(Request $request): Response
    {
        $module = $request->get('module', 'stock_opname');
        $supportedModules = $this->templateService->getSupportedModules();

        if (!array_key_exists($module, $supportedModules)) {
            $module = 'stock_opname';
        }

        $defaultData = $this->templateService->getDefaultTemplateData($module, 'standard');
        $defaultData['name'] = 'Varian Baru - ' . ($supportedModules[$module]['label'] ?? 'Dokumen');
        $defaultData['is_default'] = false;

        $availableColumns = $this->templateService->getAvailableColumns($module);
        $paperOptions = $this->templateService->getAvailablePaperSizes();

        return Inertia::render('PrintTemplates/Create', [
            'template' => $defaultData,
            'moduleInfo' => $supportedModules[$module] ?? null,
            'availableColumns' => $availableColumns,
            'paperOptions' => $paperOptions,
        ]);
    }

    /**
     * Store a new template variant.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module' => 'required|string',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'paper_size' => 'required|string',
            'orientation' => 'required|string|in:P,L',
            'margins' => 'required|array',
            'header_config' => 'required|array',
            'columns_config' => 'required|array',
            'footer_config' => 'required|array',
            'styling_config' => 'required|array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $template = PrintTemplate::create($validated);

        if (!empty($validated['is_default'])) {
            $template->makeDefault();
        }

        return redirect()->route('admin.print-templates.index', ['module' => $template->module])
            ->with('success', "Varian template \"{$template->name}\" berhasil dibuat.");
    }

    /**
     * Show the form for editing the specified template.
     */
    public function edit(PrintTemplate $printTemplate): Response
    {
        $supportedModules = $this->templateService->getSupportedModules();
        $moduleInfo = $supportedModules[$printTemplate->module] ?? null;
        $availableColumns = $this->templateService->getAvailableColumns($printTemplate->module);
        $paperOptions = $this->templateService->getAvailablePaperSizes();

        return Inertia::render('PrintTemplates/Edit', [
            'template' => $printTemplate,
            'moduleInfo' => $moduleInfo,
            'availableColumns' => $availableColumns,
            'paperOptions' => $paperOptions,
        ]);
    }

    /**
     * Save a new custom paper size permanently so it can be used across all templates.
     */
    public function storePaperSize(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'label' => 'required|string|max:100',
            'width' => 'required|numeric|min:20|max:1000',
            'height' => 'required|numeric|min:20|max:1000',
        ]);

        $newSize = $this->templateService->saveCustomPaperSize(
            $validated['label'],
            (float)$validated['width'],
            (float)$validated['height']
        );

        return response()->json([
            'success' => true,
            'message' => 'Ukuran kertas custom berhasil disimpan.',
            'data' => $newSize,
            'allPaperSizes' => $this->templateService->getAvailablePaperSizes(),
        ]);
    }

    /**
     * Delete a custom paper size permanently.
     */
    public function destroyPaperSize(string $id): \Illuminate\Http\JsonResponse
    {
        $deleted = $this->templateService->deleteCustomPaperSize($id);

        return response()->json([
            'success' => $deleted,
            'message' => $deleted ? 'Ukuran kertas custom berhasil dihapus.' : 'Gagal menghapus ukuran kertas custom.',
            'allPaperSizes' => $this->templateService->getAvailablePaperSizes(),
        ]);
    }

    /**
     * Update the specified template.
     */
    public function update(Request $request, PrintTemplate $printTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'paper_size' => 'required|string',
            'orientation' => 'required|string|in:P,L',
            'margins' => 'required|array',
            'header_config' => 'required|array',
            'columns_config' => 'required|array',
            'footer_config' => 'required|array',
            'styling_config' => 'required|array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $printTemplate->update($validated);

        if (!empty($validated['is_default'])) {
            $printTemplate->makeDefault();
        }

        return redirect()->route('admin.print-templates.index', ['module' => $printTemplate->module])
            ->with('success', "Pengaturan template \"{$printTemplate->name}\" berhasil disimpan.");
    }

    /**
     * Set the specified template as default for its module.
     */
    public function setDefault(PrintTemplate $printTemplate): RedirectResponse
    {
        $printTemplate->makeDefault();

        return back()->with('success', "Template \"{$printTemplate->name}\" berhasil dijadikan template bawaan (default).");
    }

    /**
     * Reset template to standard default schema.
     */
    public function resetDefault(PrintTemplate $printTemplate): RedirectResponse
    {
        $standard = $this->templateService->getDefaultTemplateData($printTemplate->module, 'standard');
        if (!empty($standard)) {
            $printTemplate->update([
                'paper_size' => $standard['paper_size'],
                'orientation' => $standard['orientation'],
                'margins' => $standard['margins'],
                'header_config' => $standard['header_config'],
                'columns_config' => $standard['columns_config'],
                'footer_config' => $standard['footer_config'],
                'styling_config' => $standard['styling_config'],
            ]);
        }

        return back()->with('success', "Template \"{$printTemplate->name}\" berhasil direset ke konfigurasi rekomendasi standar.");
    }

    /**
     * Delete a template variant.
     */
    public function destroy(PrintTemplate $printTemplate): RedirectResponse
    {
        $module = $printTemplate->module;
        $totalInModule = PrintTemplate::where('module', $module)->count();

        if ($totalInModule <= 1) {
            return back()->with('error', 'Tidak dapat menghapus template ini karena modul harus memiliki minimal satu template.');
        }

        $wasDefault = $printTemplate->is_default;
        $templateName = $printTemplate->name;
        $printTemplate->delete();

        if ($wasDefault) {
            $fallback = PrintTemplate::where('module', $module)->first();
            if ($fallback) {
                $fallback->makeDefault();
            }
        }

        return redirect()->route('admin.print-templates.index', ['module' => $module])
            ->with('success', "Template \"{$templateName}\" berhasil dihapus.");
    }

    /**
     * Upload an asset (company stamp or signature image) for print templates.
     */
    public function uploadAsset(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:png,jpg,jpeg,webp,svg|max:4096',
            'type' => 'nullable|string|in:stamp,signature,asset',
        ]);

        $file = $request->file('file');
        $type = $request->input('type', 'asset');
        $filename = $type . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('print_templates/assets', $filename, 'public');

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => asset('storage/' . $path),
            'filename' => $filename,
        ]);
    }

    /**
     * Live Preview PDF with sample data.
     */
    public function preview(Request $request, ?PrintTemplate $printTemplate = null)
    {
        $module = $printTemplate ? $printTemplate->module : $request->get('module', 'stock_opname');

        // If template data is sent via POST for live preview before saving
        $templateData = $request->isMethod('post') ? $request->all() : ($printTemplate ? $printTemplate->toArray() : null);

        if (is_array($templateData)) {
            $jsonFields = ['margins', 'header_config', 'columns_config', 'footer_config', 'styling_config'];
            foreach ($jsonFields as $field) {
                if (isset($templateData[$field]) && is_string($templateData[$field])) {
                    $decoded = json_decode($templateData[$field], true);
                    if (is_array($decoded)) {
                        $templateData[$field] = $decoded;
                    }
                }
            }
        }

        if ($module === 'stock_opname') {
            // Build sample products for preview
            $sampleProducts = [
                ['code' => 'BULL-ONEWAY-B12XS12XS18F-BLOW0', 'name' => 'BULL ONEWAY B1/2XS1/2XS1/8F BLOW04-410', 'unit' => 'PCS', 'system_qty' => 25],
                ['code' => 'BULL-PER-BO3700-2PCSSET', 'name' => 'BULL PER BO3700 (2PCS/SET) SPECIAL EDITION', 'unit' => 'SET', 'system_qty' => 120],
                ['code' => 'BULL-PULLEY-N1900B', 'name' => 'BULL PULLEY N1900B INDUSTRIAL HIGH GRADE', 'unit' => 'PCS', 'system_qty' => 15],
                ['code' => 'BULL-RATCHET-T-D-2X15M-BLRT02-015', 'name' => 'BULL RATCHET TIE DOWN 2"X15M BLRT02-015', 'unit' => 'PCS', 'system_qty' => 8],
                ['code' => 'BULL-RED-KW-I-8X24TX254MM-S', 'name' => 'BULL RED KW I 8"X24TX25.4MM SALE PROMO', 'unit' => 'PCS', 'system_qty' => 45],
            ];

            return $this->pdfService->generateStockOpnameWorksheetPdf(
                $sampleProducts,
                'Gudang Utama (Preview Format)',
                [
                    'category' => 'Semua Kategori',
                    'brand' => 'BULL',
                    'batch_info' => 'Preview Sample Data'
                ],
                'I',
                $templateData
            );
        }

        if ($module === 'stock_card') {
            $sampleProduct = (object)[
                'product_id' => 999,
                'product_code' => 'BULL-PER-BO3700',
                'product_name' => 'BULL PER BO3700 SPECIAL HIGH PRECISION',
                'unit' => (object)['name' => 'SET'],
                'category' => (object)['name' => 'Sparepart Industri'],
                'brand' => (object)['name' => 'BULL'],
            ];

            $sampleData = [
                (object)[
                    'date' => date('Y-m-02'),
                    'reference' => 'PO-2026-088',
                    'type' => 'Pembelian PO',
                    'branch_name' => 'Gudang Utama (Pusat)',
                    'in' => 50,
                    'out' => 0,
                    'balance' => 150,
                    'unit_cost' => 35000,
                    'tx_value' => 1750000,
                    'balance_value' => 5250000,
                ],
                (object)[
                    'date' => date('Y-m-05'),
                    'reference' => 'INV-2026-102',
                    'type' => 'Faktur Penjualan',
                    'branch_name' => 'Gudang Utama (Pusat)',
                    'in' => 0,
                    'out' => 15,
                    'balance' => 135,
                    'unit_cost' => 35000,
                    'tx_value' => 525000,
                    'balance_value' => 4725000,
                ],
                (object)[
                    'date' => date('Y-m-10'),
                    'reference' => 'STF-2026-014',
                    'type' => 'Transfer Antar Gudang',
                    'branch_name' => 'Cabang Surabaya',
                    'in' => 0,
                    'out' => 10,
                    'balance' => 125,
                    'unit_cost' => 35000,
                    'tx_value' => 350000,
                    'balance_value' => 4375000,
                ],
                (object)[
                    'date' => date('Y-m-15'),
                    'reference' => 'SOP-2026-003',
                    'type' => 'Penyesuaian Opname',
                    'branch_name' => 'Gudang Utama (Pusat)',
                    'in' => 5,
                    'out' => 0,
                    'balance' => 130,
                    'unit_cost' => 35000,
                    'tx_value' => 175000,
                    'balance_value' => 4550000,
                ],
            ];

            return $this->pdfService->generateStockCardPdf(
                $sampleProduct,
                $sampleData,
                100,
                130,
                3500000,
                4550000,
                date('Y-m-01'),
                date('Y-m-t'),
                'Gudang Utama (Preview Format)',
                'I',
                $templateData
            );
        }

        return abort(404, 'Preview untuk modul ini belum didukung.');
    }
}
