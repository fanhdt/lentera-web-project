<?php

namespace App\Console\Commands;

use App\Models\JasaOrder;
use App\Services\JasaOrderService;
use Illuminate\Console\Command;

class CleanupJasaFiles extends Command
{
    protected $signature   = 'jasa:cleanup-files';
    protected $description = 'Hapus file foto jasa yang sudah melewati batas retensi 7 hari';

    public function handle(JasaOrderService $service): void
    {
        $orders = JasaOrder::query()
            ->where('status', 'completed')
            ->whereNotNull('files_delete_at')
            ->where('files_delete_at', '<', now())
            ->whereHas('photos', fn($q) => $q->whereNotNull('file_path'))
            ->get();

        if ($orders->isEmpty()) {
            $this->info('Tidak ada file yang perlu dihapus.');
            return;
        }

        foreach ($orders as $order) {
            $service->deleteFiles($order);
            $this->info("File order {$order->order_code} berhasil dihapus.");
        }

        $this->info("Total: {$orders->count()} order dibersihkan.");
    }
}