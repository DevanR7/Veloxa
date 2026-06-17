<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyGallery;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CompanyGalleryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-company-gallery', only: ['index']),
            new Middleware('can:manage-company-gallery', only: ['store', 'destroy', 'toggleStatus']),
        ];
    }

    /**
     * Menampilkan halaman galeri beserta form upload.
     */
    // PERBAIKAN: Menambahkan (Request $request)
    public function index(Request $request): View
    {
        $galleries = CompanyGallery::latest()->paginate(12)->appends($request->query());
        return view('admin.company_galleries.index', compact('galleries'));
    }

    /**
     * Memproses upload gambar baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'images' => 'required|array',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // Max 5MB per gambar
        ]);

        $uploadedCount = 0;

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $filename = 'gallery/' . uniqid() . '.' . $image->getClientOriginalExtension();
                
                // Opsional: Perkecil resolusi agar server tidak penuh (Maksimal dimensi 1200px)
                $img = Image::decode($image);
                $img->scaleDown(1200, 1200); 
                
                Storage::disk('public')->put($filename, (string) $img->encode());

                CompanyGallery::create([
                    'image_path' => $filename,
                    'is_active' => true, // Default langsung aktif
                ]);

                $uploadedCount++;
            }
        }

        return back()->with('success', "Berhasil mengunggah {$uploadedCount} gambar ke galeri.");
    }

    /**
     * Mengubah status aktif/nonaktif gambar.
     */
    public function toggleStatus(CompanyGallery $gallery): RedirectResponse
    {
        $gallery->update(['is_active' => !$gallery->is_active]);
        
        $status = $gallery->is_active ? 'ditampilkan' : 'disembunyikan';
        return back()->with('success', "Gambar berhasil {$status}.");
    }

    /**
     * Menghapus gambar secara permanen.
     */
    public function destroy(CompanyGallery $gallery): RedirectResponse
    {
        // Hapus file fisik dari storage
        if ($gallery->image_path && Storage::disk('public')->exists($gallery->image_path)) {
            Storage::disk('public')->delete($gallery->image_path);
        }

        // Hapus dari database
        $gallery->delete();

        return back()->with('success', 'Gambar berhasil dihapus permanen.');
    }
}
