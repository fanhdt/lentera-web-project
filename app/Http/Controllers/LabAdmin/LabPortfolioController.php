<?php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lab;
use App\Models\LabPortfolio; // Pastikan Model ini sudah kamu buat
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class LabPortfolioController extends Controller
{
    private function authorizeLab(Lab $lab): void
    {
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403, 'Akses ditolak.');
    }

    // GET /lab-admin/{lab}/portfolios
    public function index(Request $request, Lab $lab)
    {
        $this->authorizeLab($lab);

        $portfolios = LabPortfolio::where('lab_id', $lab->id)
            ->latest()
            ->paginate(12);

        return Inertia::render('LabAdmin/Portfolios/Index', [
            'lab' => $lab,
            'portfolios' => $portfolios
        ]);
    }

    // GET /lab-admin/{lab}/portfolios/create
    public function create(Lab $lab)
{
    $this->authorizeLab($lab);

    // Ambil daftar unik yang sudah pernah diinput agar bisa jadi pilihan
    $categories = LabPortfolio::where('lab_id', $lab->id)
        ->whereNotNull('category')
        ->distinct()
        ->pluck('category');

    $photographers = LabPortfolio::where('lab_id', $lab->id)
        ->whereNotNull('photographer')
        ->distinct()
        ->pluck('photographer');

    return inertia('LabAdmin/Portfolios/Create', compact('lab', 'categories', 'photographers'));
}

    // POST /lab-admin/{lab}/portfolios
    public function store(Request $request, Lab $lab)
    {
        $this->authorizeLab($lab);

        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'category'     => 'nullable|string|max:100',
            'photographer' => 'nullable|string|max:150',
            'image'        => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $portfolio = new LabPortfolio($validated);
        $portfolio->lab_id = $lab->id;

        if ($request->hasFile('image')) {
            $portfolio->image_url = '/storage/' . $request->file('image')->store('portfolios', 'public');
        }

        $portfolio->save();

        return redirect()
            ->route('lab-admin.portfolios.index', $lab->id)
            ->with('success', 'Portofolio berhasil ditambahkan.');
    }

    // GET /lab-admin/{lab}/portfolios/{portfolio}/edit
    public function edit(Lab $lab, LabPortfolio $portfolio)
    {
        $this->authorizeLab($lab);
        abort_if($portfolio->lab_id !== $lab->id, 404);

        return Inertia::render('LabAdmin/Portfolios/Edit', compact('lab', 'portfolio'));
    }

    // PUT /lab-admin/{lab}/portfolios/{portfolio}
    public function update(Request $request, Lab $lab, LabPortfolio $portfolio)
    {
        $this->authorizeLab($lab);
        abort_if($portfolio->lab_id !== $lab->id, 404);

        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'category'     => 'nullable|string|max:100',
            'photographer' => 'nullable|string|max:150',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $portfolio->fill($validated);

        if ($request->hasFile('image')) {
            // Hapus gambar lama
            if ($portfolio->image_url) {
                $oldPath = str_replace('/storage/', '', $portfolio->image_url);
                Storage::disk('public')->delete($oldPath);
            }
            $portfolio->image_url = '/storage/' . $request->file('image')->store('portfolios', 'public');
        }

        $portfolio->save();

        return redirect()
            ->route('lab-admin.portfolios.index', $lab->id)
            ->with('success', 'Portofolio berhasil diperbarui.');
    }

    // DELETE /lab-admin/{lab}/portfolios/{portfolio}
    public function destroy(Lab $lab, LabPortfolio $portfolio)
    {
        $this->authorizeLab($lab);
        abort_if($portfolio->lab_id !== $lab->id, 404);

        if ($portfolio->image_url) {
            $oldPath = str_replace('/storage/', '', $portfolio->image_url);
            Storage::disk('public')->delete($oldPath);
        }

        $portfolio->delete();

        return back()->with('success', 'Portofolio berhasil dihapus.');
    }
}
