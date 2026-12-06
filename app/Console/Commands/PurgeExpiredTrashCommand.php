<?php

namespace App\Console\Commands;

use App\Enums\ModerationStatus;
use App\Models\Archive;
use App\Services\ArchiveService;
use App\Services\StorageQuotaService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class PurgeExpiredTrashCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'arsip:purge-trash';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus permanen arsip di Sampah yang telah melewati masa retensi.';

    /**
     * Execute the console command.
     */
    public function handle(ArchiveService $archiveService, StorageQuotaService $quotaService): int
    {
        $retentionDays = $quotaService->getTrashRetentionDays();
        $cutoff = now()->subDays($retentionDays);
        $purgedCount = 0;

        Archive::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->where('moderation_status', '!=', ModerationStatus::UnderReview->value)
            ->chunkById(100, function (Collection $archives) use ($archiveService, &$purgedCount): void {
                foreach ($archives as $archive) {
                    $archiveService->permanentDelete($archive, null);
                    $purgedCount++;
                }
            });

        $this->info("Selesai: {$purgedCount} arsip kedaluwarsa (> {$retentionDays} hari) telah dihapus permanen dari Sampah.");

        return self::SUCCESS;
    }
}
