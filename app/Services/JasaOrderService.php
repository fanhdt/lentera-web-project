<?php

namespace App\Services;

use App\Models\JasaOrder;
use App\Models\JasaPhoto;
use App\Models\ServiceOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JasaOrderService
{
    /**
     * Dipanggil otomatis dari PaymentService::handleWebhook setelah status = 'paid'.
     * Membuat JasaOrder dan generate QR token.
     */
    public function createFromServiceOrder(ServiceOrder $order): JasaOrder
    {
        // Ambil item pertama — asumsi 1 order = 1 sesi foto
        $item    = $order->items()->with('labService')->first();
        $service = $item?->labService;

        // select_limit bisa diambil dari session_count di LabService
        // atau hardcode per paket — sesuaikan dengan kebutuhan bisnismu
        $selectLimit = $service?->session_count ?? 10;

        return DB::transaction(function () use ($order, $selectLimit) {
            $jasa = JasaOrder::create([
                'service_order_id' => $order->id,
                'user_id'          => $order->user_id,
                'lab_id'           => $order->lab_id,
                'order_code'       => $this->generateOrderCode(),
                'status'           => 'paid',
                'total_snaps'      => 0,   // diisi setelah sesi
                'select_limit'     => $selectLimit,
                'files_delete_at'  => null, // diisi setelah completed
            ]);

            $jasa->generateQrToken();

            return $jasa;
        });
    }

    /**
     * Admin scan QR code → check-in user.
     */
    public function checkIn(string $qrToken): JasaOrder
    {
        $order = JasaOrder::where('qr_token', $qrToken)
            ->where('status', 'paid')
            ->firstOrFail();

        $order->update([
            'status'        => 'checked_in',
            'checked_in_at' => now(),
        ]);

        return $order->fresh();
    }

    /**
     * Admin mulai sesi foto.
     */
    public function startShooting(JasaOrder $order): void
    {
        abort_if($order->status !== 'checked_in', 422, 'User belum check-in.');

        $order->update([
            'status'      => 'shooting',
            'shooting_at' => now(),
        ]);
    }

    /**
     * Fotografer bulk upload foto mentah.
     * $files = array of UploadedFile
     */
    public function uploadRawPhotos(JasaOrder $order, array $files): void
    {
        abort_if(!in_array($order->status, ['shooting', 'uploading']), 422, 'Status tidak sesuai untuk upload.');

        DB::transaction(function () use ($order, $files) {
            $sortStart = $order->photos()->max('sort_order') ?? 0;

            foreach ($files as $i => $file) {
                // Simpan di folder jasa/{order_code}/raw/
                $path = $file->store("jasa/{$order->order_code}/raw", 'public');

                JasaPhoto::create([
                    'jasa_order_id' => $order->id,
                    'file_path'     => $path,
                    'status'        => 'raw',
                    'sort_order'    => $sortStart + $i + 1,
                ]);
            }

            // Update total_snaps dan ubah status ke 'selecting'
            $order->update([
                'status'      => 'selecting',
                'total_snaps' => $order->photos()->count(),
            ]);
        });
    }

    /**
     * User toggle pilih/batal pilih foto.
     */
    public function toggleSelectPhoto(JasaOrder $order, JasaPhoto $photo): array
    {
        abort_if($photo->jasa_order_id !== $order->id, 404);
        abort_if($order->status !== 'selecting', 422, 'Belum masuk fase seleksi.');

        if ($photo->is_selected) {
            // Batalkan pilihan
            $photo->update([
                'is_selected' => false,
                'status'      => 'raw',
            ]);
        } else {
            // Pilih — cek kuota dulu
            abort_if(!$order->canSelectMore(), 422,
                "Kuota pilih foto sudah penuh ({$order->select_limit} foto)."
            );

            $photo->update([
                'is_selected' => true,
                'status'      => 'selected',
            ]);
        }

        return [
            'is_selected'    => $photo->fresh()->is_selected,
            'selected_count' => $order->selectedCount(),
            'select_limit'   => $order->select_limit,
        ];
    }

    /**
     * User tambah komentar/instruksi revisi ke foto.
     */
    public function addComment(JasaPhoto $photo, int $userId, string $text): void
    {
        abort_if(!$photo->is_selected, 422, 'Hanya foto yang dipilih yang bisa dikomentari.');

        $photo->comments()->create([
            'user_id'      => $userId,
            'comment_text' => $text,
        ]);
    }

    /**
     * User selesai seleksi → kirim ke editor.
     */
    public function submitSelection(JasaOrder $order): void
    {
        abort_if($order->status !== 'selecting', 422, 'Belum fase seleksi.');
        abort_if($order->selectedCount() === 0, 422, 'Pilih minimal 1 foto dulu.');

        $order->update(['status' => 'editing']);
    }

    /**
     * Editor upload foto final hasil editing.
     */
    public function uploadFinalPhoto(JasaPhoto $photo, UploadedFile $file): void
    {
        // Hapus file final lama kalau ada
        if ($photo->final_path) {
            Storage::disk('public')->delete($photo->final_path);
        }

        $order = $photo->order;
        $path  = $file->store("jasa/{$order->order_code}/final", 'public');

        $photo->update([
            'final_path' => $path,
            'status'     => 'final',
        ]);

        // Kalau semua foto yang dipilih sudah ada final-nya → complete
        $allDone = $order->selectedPhotos()
            ->where('status', '!=', 'final')
            ->doesntExist();

        if ($allDone) {
            $this->complete($order);
        }
    }

    /**
     * Tandai order selesai dan set jadwal hapus file.
     */
    public function complete(JasaOrder $order): void
    {
        $order->update([
            'status'          => 'completed',
            'completed_at'    => now(),
            'files_delete_at' => now()->addDays(7),
        ]);
    }

    /**
     * Hapus semua file foto milik order ini dari storage.
     * Dipanggil oleh cron job.
     */
    public function deleteFiles(JasaOrder $order): void
    {
        // Hapus seluruh folder order sekaligus
        Storage::disk('public')->deleteDirectory("jasa/{$order->order_code}");

        // Null-kan semua path di database
        $order->photos()->update([
            'file_path'      => null,
            'thumbnail_path' => null,
            'final_path'     => null,
        ]);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function generateOrderCode(): string
    {
        do {
            $code = 'JO-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        } while (JasaOrder::where('order_code', $code)->exists());

        return $code;
    }
}