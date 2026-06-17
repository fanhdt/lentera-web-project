<?php

namespace App\Http\Controllers\LabAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lab;
use App\Models\User;
use App\Models\Booking;
use App\Models\ServiceOrder;
use Illuminate\Http\Request;
use Inertia\Inertia; // Wajib di-import untuk render halaman Vue

class RfidController extends Controller
{
    /**
     * Menampilkan halaman scanner RFID untuk Lab tertentu.
     */
    public function index(Lab $lab)
    {
        return Inertia::render('LabAdmin/RfidScanner', [
            'lab' => $lab
        ]);
    }

    /**
     * Memproses hasil scan RFID dan menentukan tindakan secara otomatis.
     */
    public function processScan(Request $request, Lab $lab)
    {
        // 1. Validasi input UID dari scanner
        $request->validate([
            'rfid_uid' => 'required|string'
        ]);

        // 2. Cari identitas mahasiswa berdasarkan kartu
        $user = User::where('rfid_uid', $request->rfid_uid)->first();

        // Jika kartu tidak terdaftar di database
        if (!$user) {
            return back()->withErrors(['rfid_uid' => 'Kartu RFID tidak terdaftar di sistem.']);
        }

        // 3. PRIORITAS 1: Cek transaksi ServiceOrder (Layanan + Alat) DI LAB INI
        $service = ServiceOrder::where('user_id', $user->id)
            ->where('lab_id', $lab->id) // Filter sesuai lab tempat admin berada
            ->whereIn('status', ['paid', 'active'])
            ->first();

        if ($service) {
            $mode = $service->isPaid() ? "Penyerahan Barang/Jasa" : "Pengembalian Barang";

            // Redirect ke halaman detail Order milik Lab Admin
            return redirect()->route('lab-admin.orders.show', ['lab' => $lab->id, 'order' => $service->id])
                ->with('success', "Mode {$mode} untuk {$user->name}. Silakan cek fisik barang.");
        }

        // 4. PRIORITAS 2: Cek transaksi Booking (Ruangan) DI LAB INI
        $booking = Booking::where('user_id', $user->id)
            ->where('lab_id', $lab->id) // Filter sesuai lab tempat admin berada
            ->whereIn('status', ['approved', 'active'])
            ->first();

        if ($booking) {
            $mode = $booking->isApproved() ? "Check-in Ruangan" : "Check-out Ruangan";

            // Redirect ke halaman detail Booking milik Lab Admin
            return redirect()->route('lab-admin.bookings.show', ['lab' => $lab->id, 'booking' => $booking->id])
                ->with('success', "Mode {$mode} untuk {$user->name}.");
        }

        // 5. Jika tidak ada transaksi yang aktif atau perlu diproses di Lab ini
        return back()->withErrors([
            'rfid_uid' => "Mahasiswa {$user->name} tidak memiliki antrean layanan atau jadwal di Lab ini saat ini."
        ]);
    }
}
