<?php
// app/Http/Controllers/LabAdmin/BookingController.php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\RejectBookingRequest;
use App\Models\Booking;
use App\Models\Lab;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    // List semua booking di lab ini
    public function index(Request $request, Lab $lab)
    {
        $bookings = $this->bookingService->getPaginatedByLab(
            $lab,
            $request->only('status', 'date', 'type')
        );

        return Inertia::render('LabAdmin/Bookings/Index', [
            'lab'      => $lab,
            'bookings' => $bookings,
            'filters'  => $request->only('status', 'date', 'type'),
        ]);
    }

    // Detail booking
    public function show(Lab $lab, Booking $booking)
    {
        $booking->load(['user', 'items.labItem', 'reviewer']);

        return Inertia::render('LabAdmin/Bookings/Show', [
            'lab'     => $lab,
            'booking' => $booking,
        ]);
    }

    // Approve
    public function approve(Lab $lab, Booking $booking)
    {
        abort_if(!$booking->isPending(), 403, 'Hanya booking pending yang bisa diapprove.');

        $this->bookingService->approve($booking, auth()->user());



        return back()->with('success', 'Booking berhasil disetujui.');
    }

    // Reject
    public function reject(RejectBookingRequest $request, Lab $lab, Booking $booking)
    {
        abort_if(!$booking->isPending(), 403, 'Hanya booking pending yang bisa direject.');

        $this->bookingService->reject($booking, auth()->user(), $request->validated('reason'));

        return back()->with('success', 'Booking berhasil ditolak.');
    }

    public function updateStatus(Request $request, Lab $lab, Booking $booking)
    {
        // Pastikan admin berhak di lab ini dan booking milik lab ini
        abort_if(!auth()->user()->isAdminOfLab($lab->id), 403);
        abort_if($booking->lab_id !== $lab->id, 404);

        $request->validate([
            'status' => 'required|in:approved,rejected,active,completed',
            'notes'  => 'nullable|string'
        ]);

        $booking->status = $request->status;

        // Simpan catatan (notes) jika admin mengisinya saat pengembalian
        if ($request->filled('notes')) {
            $booking->notes = $request->notes;
        }

        $booking->save();

        return back()->with('success', 'Status peminjaman berhasil diperbarui.');
    }
}
