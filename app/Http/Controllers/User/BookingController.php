<?php
// app/Http/Controllers/User/BookingController.php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Lab;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Booking;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    // Halaman pilih lab
    public function index()
    {
        $labs = Lab::orderBy('name')->get(['id', 'name', 'slug', 'description', 'image']);

        return Inertia::render('User/Booking/Index', [
            'labs' => $labs,
        ]);
    }

    public function show(Lab $lab)
{
    $bookings = Booking::where('lab_id', $lab->id)
        ->where('status', 'approved')
        ->with('user')
        ->get()
        ->map(fn($b) => [
            'id'         => $b->id,
           'date' => $b->date->format('Y-m-d'),
            'start_time' => $b->start_time,
            'end_time'   => $b->end_time,
            'purpose'    => $b->purpose,
            'type'       => $b->type,
            'user'       => ['name' => $b->user?->name],
        ]);

    return Inertia::render('User/Booking/Show', [
        'lab'      => $lab->load('admins'),
        'bookings' => $bookings,
        'services' => [], // relasi di-comment → kirim array kosong dulu
    ]);
}

    // Halaman form booking (pilih slot + isi detail)
    public function create(Request $request, Lab $lab)
    {
        $date      = $request->get('date', now()->toDateString());
        $items     = $lab->items()->active()->get(['id', 'name', 'code', 'quantity']);
        $bookedSlots = $this->bookingService->getBookedSlots($lab, $date);

        return Inertia::render('User/Booking/Create', [
            'lab'         => $lab,
            'date'        => $date,
            'labItems'    => $items,
            'bookedSlots' => $bookedSlots,
        ]);
    }

    // Submit booking
    public function store(StoreBookingRequest $request, Lab $lab)
    {
        $slot = $this->bookingService->isSlotAvailable(
            $lab,
            $request->date,
            $request->start_time,
            $request->end_time
        );

        if (!$slot) {
            return back()->withErrors([
                'start_time' => 'Slot waktu ini sudah dibooking. Silakan pilih jam lain.',
            ]);
        }

        $this->bookingService->create($lab, auth()->user(), $request->validated());

        return redirect()
            ->route('bookings.my')
            ->with('success', 'Booking berhasil diajukan! Menunggu persetujuan admin.');
    }

    // Riwayat booking milik user
    public function my(Request $request)
    {
        $bookings = $this->bookingService->getPaginatedByUser(
            auth()->user(),
            $request->only('status')
        );

        return Inertia::render('User/Booking/My', [
            'bookings' => $bookings,
            'filters'  => $request->only('status'),
        ]);
    }

    // Cancel booking
    public function cancel(Lab $lab, \App\Models\Booking $booking)
    {
        abort_if($booking->user_id !== auth()->id(), 403);
        abort_if(!$booking->isPending(), 403, 'Hanya booking pending yang bisa dibatalkan.');

        $this->bookingService->cancel($booking);

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }
}
