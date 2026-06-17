<?php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LabAdmin\StoreLabServiceRequest;
use App\Http\Requests\LabAdmin\UpdateLabServiceRequest;
use App\Models\Lab;
use App\Models\LabService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LabServiceController extends Controller
{
    private function getAdminLab(): Lab
    {
        return auth()->user()->adminLabs()->firstOrFail();
    }

    // GET /lab-admin/{lab}/services
    public function index(Lab $lab)
    {
        $this->authorizeLab($lab);

        $services = LabService::where('lab_id', $lab->id)->paginate(15);

        return inertia('LabAdmin/Services/Index', compact('lab', 'services'));
    }

    // GET /lab-admin/{lab}/services/create
    public function create(Lab $lab)
    {
        $this->authorizeLab($lab);

        return inertia('LabAdmin/Services/Create', compact('lab'));
    }

    // POST /lab-admin/{lab}/services
    public function store(StoreLabServiceRequest $request, Lab $lab)
    {
        $this->authorizeLab($lab);

        $data           = $request->validated();
        $data['lab_id'] = $lab->id;
        $data['slug']   = Str::slug($data['name']);

        // Decode peralatan dari string JSON ke Array asli PHP
        if (isset($data['equipment']) && is_string($data['equipment'])) {
            $data['equipment'] = json_decode($data['equipment'], true) ?? [];
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('services', 'public');
        }

        LabService::create($data);

        return redirect()
            ->route('lab-admin.services.index', $lab->id)
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    // GET /lab-admin/{lab}/services/{service}/edit
    public function edit(Lab $lab, LabService $service)
    {
        $this->authorizeLab($lab);
        $this->authorizeService($lab, $service);

        return inertia('LabAdmin/Services/Edit', compact('lab', 'service'));
    }

    // PUT /lab-admin/{lab}/services/{service}
    public function update(UpdateLabServiceRequest $request, Lab $lab, LabService $service)
    {
        $this->authorizeLab($lab);
        $this->authorizeService($lab, $service);

        $data         = $request->validated();
        $data['slug'] = Str::slug($data['name']);

        // Decode peralatan dari string JSON ke Array asli PHP saat update
        if (isset($data['equipment']) && is_string($data['equipment'])) {
            $data['equipment'] = json_decode($data['equipment'], true) ?? [];
        }

        // ── Upload gambar baru ────────────────────────────────────────────
        if ($request->hasFile('image')) {
            if ($service->image) {
                Storage::disk('public')->delete($service->image);
            }
            $data['image'] = $request->file('image')->store('services', 'public');
        }

        // ── Hapus gambar tanpa upload baru (flag dari Vue clearImage()) ───
        elseif ($request->boolean('remove_image')) {
            if ($service->image) {
                Storage::disk('public')->delete($service->image);
            }
            $data['image'] = null;
        }

        $service->update($data);

        return redirect()
            ->route('lab-admin.services.index', $lab->id)
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    // PATCH /lab-admin/{lab}/services/{service}/toggle-active
    public function toggleActive(Lab $lab, LabService $service)
    {
        $this->authorizeLab($lab);
        $this->authorizeService($lab, $service);

        $service->update(['is_active' => !$service->is_active]);

        $status = $service->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Layanan berhasil {$status}.");
    }

    // DELETE /lab-admin/{lab}/services/{service}
    public function destroy(Lab $lab, LabService $service)
    {
        $this->authorizeLab($lab);
        $this->authorizeService($lab, $service);

        if ($service->image) {
            Storage::disk('public')->delete($service->image);
        }

        $service->delete();

        return back()->with('success', 'Layanan berhasil dihapus.');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function authorizeLab(Lab $lab): void
    {
        if ($lab->id !== $this->getAdminLab()->id) {
            abort(403);
        }
    }

    private function authorizeService(Lab $lab, LabService $service): void
    {
        if ($service->lab_id !== $lab->id) {
            abort(403);
        }
    }
}