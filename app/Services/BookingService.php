<?php
// app/Services/BookingService.php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BookingService
{
    // Cek apakah slot waktu tersedia
    public function isSlotAvailable(Lab $lab, string $date, string $startTime, string $endTime, ?int $excludeBookingId = null): bool
    {
        $query = Booking::where('lab_id', $lab->id)
            ->where('date', $date)
            ->where('status', '!=', 'rejected')
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startTime, $endTime) {
                $q->whereBetween('start_time', [$startTime, $endTime])
                  ->orWhereBetween('end_time', [$startTime, $endTime])
                  ->orWhere(function ($q2) use ($startTime, $endTime) {
                      $q2->where('start_time', '<=', $startTime)
                         ->where('end_time', '>=', $endTime);
                  });
            });

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->count() === 0;
    }

    // Ambil slot yang sudah terisi di tanggal tertentu
    public function getBookedSlots(Lab $lab, string $date): array
    {
        return Booking::where('lab_id', $lab->id)
            ->where('date', $date)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->get(['start_time', 'end_time', 'status'])
            ->toArray();
    }

    // Generate kode booking unik
    public function generateCode(): string
    {
        $date   = now()->format('Ymd');
        $latest = Booking::whereDate('created_at', today())
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $latest ? (intval(substr($latest->code, -4)) + 1) : 1;

        return 'BK-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    // Buat booking baru
    public function create(Lab $lab, User $user, array $data): Booking
    {
        return DB::transaction(function () use ($lab, $user, $data) {
            $booking = Booking::create([
                'code'       => $this->generateCode(),
                'lab_id'     => $lab->id,
                'user_id'    => $user->id,
                'date'       => $data['date'],
                'start_time' => $data['start_time'],
                'end_time'   => $data['end_time'],
                'type'       => $data['type'],
                'status'     => 'pending',
                'purpose'    => $data['purpose'],
                'notes'      => $data['notes'] ?? null,
                'total_price' => $data['total_price'] ?? 0,
            ]);

            // Simpan item booking
            // Room selalu ada
            $booking->items()->create([
                'type'     => 'room',
                'quantity' => 1,
                'price'    => $data['room_price'] ?? 0,
            ]);

            // Alat tambahan (opsional)
            if (!empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $booking->items()->create([
                        'type'        => 'item',
                        'lab_item_id' => $item['lab_item_id'],
                        'quantity'    => $item['quantity'] ?? 1,
                        'price'       => $item['price'] ?? 0,
                    ]);
                }
            }

            return $booking;
        });
    }

    // Approve booking
    public function approve(Booking $booking, User $reviewer): void
    {
        $booking->update([
            'status'      => 'approved',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
    }

    // Reject booking
    public function reject(Booking $booking, User $reviewer, string $reason): void
    {
        $booking->update([
            'status'        => 'rejected',
            'reviewed_by'   => $reviewer->id,
            'reviewed_at'   => now(),
            'reject_reason' => $reason,
        ]);
    }

    // Cancel booking (oleh user)
    public function cancel(Booking $booking): void
    {
        $booking->update(['status' => 'cancelled']);
    }

    // List booking milik user
    public function getPaginatedByUser(User $user, array $filters = [])
    {
        $query = Booking::with(['lab', 'items.labItem'])
            ->where('user_id', $user->id)
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->paginate(10)->withQueryString();
    }

    // List booking untuk lab admin
    public function getPaginatedByLab(Lab $lab, array $filters = [])
    {
        $query = Booking::with(['user', 'items.labItem'])
            ->where('lab_id', $lab->id)
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date'])) {
            $query->where('date', $filters['date']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->paginate(10)->withQueryString();
    }
}
