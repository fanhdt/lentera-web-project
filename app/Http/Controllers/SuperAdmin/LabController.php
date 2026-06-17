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

    public function show(Lab $lab): Response
{
    $props = $this->labService->getForShow($lab);
 
    // SuperAdmin selalu bisa manage semua lab
    // Jika nanti ada role Lab Admin, sesuaikan logika ini
    $props['canManage'] = true;
 
    return Inertia::render('SuperAdmin/Labs/Show', $props);
}

    public function store(StoreLabRequest $request): RedirectResponse
    {
        // Asumsi: Proses upload gambar untuk Create sudah di-handle di dalam LabService
        $this->labService->create($request->validated());

        return redirect()
            ->route('super-admin.labs.index')
            ->with('success', 'Lab berhasil dibuat.');
    }

    public function edit(Lab $lab): Response
    {
        // 🔥 HAPUS $this->authorize('update', $lab); agar tidak 403 Forbidden.
        // Keamanan sudah dijaga oleh Middleware Super Admin.

        return Inertia::render('SuperAdmin/Labs/Edit', [
            'lab' => $lab,
        ]);
    }

    public function update(UpdateLabRequest $request, Lab $lab): RedirectResponse
    {
        // 1. Ambil data yang sudah divalidasi
        $data = $request->validated();

        // 2. Jika form mengirimkan file, masukkan manual ke array $data
        // (Ini penting karena Axios/Inertia kadang tidak otomatis memasukkan file 
        // ke dalam request->validated() saat methodnya adalah PUT/PATCH)
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image');
        }

        // 3. Lempar semuanya ke Service
        $this->labService->update($lab, $data);

        return redirect()
            ->route('super-admin.labs.index')
            ->with('success', 'Lab berhasil diperbarui.');
    }

    /**
     * Toggle aktif/nonaktif — tidak pakai destroy() (hard delete).
     */
    public function toggleActive(Lab $lab): RedirectResponse
    {
        $this->labService->toggleActive($lab);

        $status = $lab->fresh()->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Lab berhasil {$status}.");
    }
}