<?php
// app/Http/Controllers/SuperAdmin/LabController.php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lab\StoreLabRequest;
use App\Http\Requests\Lab\UpdateLabRequest;
use App\Models\Lab;
use App\Services\LabService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LabController extends Controller
{
    public function __construct(
        private readonly LabService $labService
    ) {}

    public function index(Request $request): Response
    {
        $labs = $this->labService->getPaginated(
            $request->only('search', 'is_active')
        );

        return Inertia::render('SuperAdmin/Labs/Index', [
            'labs'    => $labs,
            'filters' => $request->only('search', 'is_active'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('SuperAdmin/Labs/Create');
    }

   public function store(StoreLabRequest $request): RedirectResponse
    {
        // Langsung kirim data yang lolos validasi ke Service
        $this->labService->create($request->validated());

        return redirect()
            ->route('super-admin.labs.index')
            ->with('success', 'Lab berhasil dibuat.');
    }
    public function edit(Lab $lab): Response
    {
        return Inertia::render('SuperAdmin/Labs/Edit', [
            'lab' => $lab,
        ]);
    }

    public function update(UpdateLabRequest $request, Lab $lab): RedirectResponse
    {
        $data = $request->validated();

        // Cek apakah ada file gambar BARU yang diunggah
        if ($request->hasFile('image')) {
            // Opsional: Hapus gambar lama dari storage agar server tidak penuh
            if ($lab->image) {
                Storage::disk('public')->delete($lab->image);
            }

            // Simpan gambar baru
            $data['image'] = $request->file('image')->store('labs', 'public');
        }

        $this->labService->update($lab, $data);

        return redirect()
            ->route('super-admin.labs.index')
            ->with('success', 'Lab berhasil diperbarui.');
    }

    /**
     * Toggle aktif/nonaktif — tidak pakai destroy() (hard delete).
     * Kenapa? Lab yang sudah punya data tidak boleh dihapus permanen.
     */
    public function toggleActive(Lab $lab): RedirectResponse
    {
        $this->labService->toggleActive($lab);

        $status = $lab->fresh()->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Lab berhasil {$status}.");
    }
}
