<?php



namespace App\Console\Commands;

use App\Models\ServiceOrder;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature   = 'orders:cancel-expired';
    protected $description = 'Batalkan otomatis order pending yang melewati tenggat pengambilan';

    public function handle(): void
    {
        $cancelled = ServiceOrder::query()
            ->where('status', 'pending')
            ->whereNotNull('pickup_deadline')
            ->where('pickup_deadline', '<', now())
            ->update([
                'status'    => 'cancelled',
                'lab_notes' => 'Dibatalkan otomatis karena melewati tenggat pengambilan.',
            ]);

        $this->info("$cancelled order dibatalkan otomatis.");
    }
}