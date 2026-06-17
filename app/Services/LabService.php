<?php
// app/Services/LabService.php

namespace App\Services;

use App\Models\Lab;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LabService
{
    /**
     * Ambil semua lab dengan filter & pagination.
     * Kenapa di service? Kalau nanti ada filter tambahan
     * (by faculty, by status, dll), cukup ubah di sini.
     */
    public function getPaginated(array $filters = []): LengthAwarePaginator
    {
        return Lab::query()
            ->when(
                $filters['search'] ?? null,
                fn ($q, $search) => $q->where('name', 'like', "%{$search}%")
                                      ->orWhere('code', 'like', "%{$search}%")
            )
            ->when(
                isset($filters['is_active']),
                fn ($q) => $q->where('is_active', $filters['is_active'])
            )
            ->latest()
            ->paginate(10)
            ->withQueryString(); // pertahankan query string saat pindah halaman
    }

    /**
     * Buat lab baru + handle upload logo.
     */
    public function create(array $data): Lab
    {
        // 1. Cek apakah ada file 'image' dan pastikan itu benar-benar file
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            // 2. Upload fisiknya, lalu ubah wujud $data['image'] menjadi teks path (misal: 'labs/images/123.png')
            $data['image'] = $this->uploadImage($data['image']);
        } else {
            // 3. Pastikan jadi null kalau kosong agar tidak error
            $data['image'] = null;
        }

        $data['slug'] = $this->generateUniqueSlug($data['name']);

        // 4. Masukkan ke database
        return Lab::create($data);
    }
    /**
     * Update lab + handle ganti/hapus logo.
     */
    public function update(Lab $lab, array $data): Lab
    {
        // 👇 PERTAHANAN GANDA: Cek apakah data ada DAN bentuknya benar-benar File
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $this->deleteImage($lab->image);
            $data['image'] = $this->uploadImage($data['image']);
        } else {
            // Jika tidak ada file yang diunggah (atau ternyata isinya string),
            // hapus 'image' dari array agar data lama di database tidak tertimpa/hilang.
            unset($data['image']);
        }

        if (isset($data['name']) && $data['name'] !== $lab->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $lab->id);
        }

        $lab->update($data);

        return $lab->fresh();
    }

    /**
     * Toggle status aktif/nonaktif lab.
     */
    public function toggleActive(Lab $lab): Lab
    {
        $lab->update(['is_active' => ! $lab->is_active]);
        return $lab->fresh();
    }

    // ─── Private helpers ──────────────────────────────────────────

   private function uploadImage(UploadedFile $file): string
    {
        // Simpan di folder labs/images (bebas, mau labs/logos juga boleh)
        return $file->store('labs/images', 'public');
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function generateUniqueSlug(string $name, ?int $exceptId = null): string
    {
        $slug      = Str::slug($name);
        $original  = $slug;
        $count     = 1;

        while (
            Lab::where('slug', $slug)
               ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
               ->exists()
        ) {
            $slug = "{$original}-{$count}";
            $count++;
        }

        return $slug;
    }

    public function getForShow(Lab $lab): array
{
    $services = \App\Models\LabService::where('lab_id', $lab->id)
        ->where('is_active', true)
        ->orderBy('name')
        ->get()
        ->append(['image_url_formatted', 'formatted_price', 'formatted_price_per_day', 'is_external']);

    $data = [
        'lab'      => $lab,
        'services' => $services,
    ];

    if ($lab->type === 'photography') {
        $data['portfolio'] = $lab->portfolio()->get();
        $data['equipment'] = $lab->equipment()->get();
    }

    return $data;
}
    
}
