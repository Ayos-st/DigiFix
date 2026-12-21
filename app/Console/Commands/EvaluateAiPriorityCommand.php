<?php

namespace App\Console\Commands;

use App\Enums\Priority;
use App\Services\TicketPriorityAnalyzer;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class EvaluateAiPriorityCommand extends Command
{
    protected $signature = 'digifix:evaluate-ai
                            {--dataset=database/data/ai_evaluation.json : Path file JSON dataset evaluasi}
                            {--limit=0 : Batas jumlah laporan yang diuji (0 untuk semua)}';

    protected $description = 'Evaluasi kesesuaian rekomendasi prioritas AI terhadap dataset sintetis berlabel acuan';

    public function handle(TicketPriorityAnalyzer $analyzer): int
    {
        $datasetOption = (string) $this->option('dataset');
        $path = is_file($datasetOption) ? $datasetOption : base_path($datasetOption);

        if (! is_file($path)) {
            $this->error("Dataset evaluasi tidak ditemukan di: {$path}");

            return self::FAILURE;
        }

        $rawJson = file_get_contents($path);
        $items = json_decode($rawJson !== false ? $rawJson : '', true);

        if (! is_array($items) || $items === []) {
            $this->error('Isi dataset evaluasi tidak valid atau kosong.');

            return self::FAILURE;
        }

        $limit = max(0, (int) $this->option('limit'));
        if ($limit > 0) {
            $items = array_slice($items, 0, $limit);
        }

        $total = count($items);
        $successCount = 0;
        $timeoutCount = 0;
        $failedCount = 0;
        $matchedCount = 0;
        $rows = [];

        $this->info("Menjalankan evaluasi AI pada {$total} laporan sintetis...");

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $expected = Priority::tryFromInsensitive((string) ($item['expected_priority'] ?? ''));

            // Strictly forward ONLY the 5 allowed fields to TicketPriorityAnalyzer.
            $result = $analyzer->analyzePayload([
                'title' => (string) ($item['title'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'category' => (string) ($item['category'] ?? ''),
                'impact' => (string) ($item['impact'] ?? ''),
                'safety_risk' => (bool) ($item['safety_risk'] ?? false),
            ]);

            $status = $result['processing_status'];
            $recommended = $result['recommended_priority'];

            if ($status === 'success') {
                $successCount++;
            } elseif ($status === 'timeout') {
                $timeoutCount++;
            } else {
                $failedCount++;
            }

            $isMatch = $status === 'success' && $expected !== null && $recommended === $expected;
            if ($isMatch) {
                $matchedCount++;
            }

            $rows[] = [
                $index + 1,
                Str::limit((string) ($item['title'] ?? '-'), 38),
                (string) ($item['category'] ?? '-'),
                $expected?->label() ?? '-',
                $recommended?->label() ?? '-',
                $status,
                $isMatch ? 'Cocok' : 'Tidak',
                $result['duration_ms'].' ms',
            ];
        }

        $this->table(
            ['#', 'Judul', 'Kategori', 'Acuan', 'Rekomendasi AI', 'Status', 'Hasil', 'Durasi'],
            $rows
        );

        $overallAccuracy = $total > 0 ? number_format(($matchedCount / $total) * 100, 1) : '0.0';
        $successAccuracy = $successCount > 0 ? number_format(($matchedCount / $successCount) * 100, 1) : '0.0';

        $this->newLine();
        $this->line("Total Laporan      : {$total}");
        $this->line("Berhasil (success) : {$successCount}");
        $this->line("Timeout            : {$timeoutCount}");
        $this->line("Gagal (failed)     : {$failedCount}");
        $this->line("Sesuai Label Acuan : {$matchedCount}");
        $this->info("Persentase Kesesuaian (Total)  : {$overallAccuracy}% ({$matchedCount}/{$total})");

        if ($successCount > 0 && $successCount < $total) {
            $this->info("Persentase Kesesuaian (Sukses) : {$successAccuracy}% ({$matchedCount}/{$successCount})");
        }

        return $successCount > 0 ? self::SUCCESS : self::FAILURE;
    }
}
