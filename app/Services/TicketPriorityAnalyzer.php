<?php

namespace App\Services;

use App\Enums\Priority;
use App\Models\Ticket;
use App\Models\TicketAiAnalysis;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TicketPriorityAnalyzer
{
    private const GEMINI_ENDPOINT_TEMPLATE = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function analyzeTicket(Ticket $ticket): TicketAiAnalysis
    {
        $ticket->loadMissing('category');

        $result = $this->analyzePayload([
            'title' => (string) $ticket->title,
            'description' => (string) $ticket->description,
            'category' => (string) ($ticket->category?->name ?? 'Lainnya'),
            'impact' => (string) $ticket->impact,
            'safety_risk' => (bool) $ticket->safety_risk,
        ]);

        $analysis = TicketAiAnalysis::create([
            'ticket_id' => $ticket->id,
            'provider' => $result['provider'],
            'model_name' => $result['model_name'],
            'recommended_priority' => $result['recommended_priority'],
            'rationale' => $result['rationale'],
            'processing_status' => $result['processing_status'],
            'duration_ms' => $result['duration_ms'],
            'error_message' => $result['error_message'],
            'created_at' => now(),
        ]);

        if ($result['processing_status'] === 'success' && $result['recommended_priority'] instanceof Priority) {
            $ticket->update([
                'ai_priority' => $result['recommended_priority'],
            ]);
        }

        return $analysis;
    }

    /**
     * @param  array{title?: mixed, description?: mixed, category?: mixed, impact?: mixed, safety_risk?: mixed}  $input
     * @return array{
     *     provider: ?string,
     *     model_name: ?string,
     *     recommended_priority: ?Priority,
     *     rationale: ?string,
     *     processing_status: string,
     *     duration_ms: int,
     *     error_message: ?string
     * }
     */
    public function analyzePayload(array $input): array
    {
        $startedAtNs = hrtime(true);
        $sanitized = $this->sanitizeInput($input);

        $provider = strtolower(trim((string) config('digifix.ai.provider', '')));
        $model = trim((string) config('digifix.ai.model', ''));
        $apiKey = trim((string) config('digifix.ai.api_key', ''));
        $timeoutSeconds = max(1, (int) (config('digifix.ai.timeout_seconds') ?: 8));

        if ($provider === '' || $model === '' || $apiKey === '') {
            return $this->failureResult(
                provider: $provider !== '' ? $provider : null,
                model: $model !== '' ? $model : null,
                status: 'failed',
                startedAtNs: $startedAtNs,
                errorMessage: 'Konfigurasi AI (AI_PROVIDER, AI_MODEL, atau AI_API_KEY) belum lengkap.',
            );
        }

        if ($provider !== 'gemini') {
            return $this->failureResult(
                provider: $provider,
                model: $model,
                status: 'failed',
                startedAtNs: $startedAtNs,
                errorMessage: "Provider AI '{$provider}' tidak didukung.",
            );
        }

        try {
            $endpoint = sprintf(self::GEMINI_ENDPOINT_TEMPLATE, rawurlencode($model));

            $response = Http::timeout($timeoutSeconds)
                ->connectTimeout(min($timeoutSeconds, 5))
                ->acceptJson()
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, $this->buildGeminiRequestBody($sanitized));

            if (! $response->successful()) {
                $statusCode = $response->status();
                $apiError = data_get($response->json(), 'error.message');
                $status = in_array($statusCode, [408, 504], true) ? 'timeout' : 'failed';
                $message = $apiError
                    ? "HTTP {$statusCode}: {$apiError}"
                    : "HTTP {$statusCode} dari provider AI.";

                return $this->failureResult($provider, $model, $status, $startedAtNs, $message);
            }

            $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');
            $parsed = $this->parseAndValidateResponse($rawText);

            if ($parsed === null) {
                return $this->failureResult(
                    provider: $provider,
                    model: $model,
                    status: 'failed',
                    startedAtNs: $startedAtNs,
                    errorMessage: 'Respons JSON AI tidak valid atau nilai prioritas di luar ketentuan.',
                );
            }

            return [
                'provider' => $provider,
                'model_name' => $model,
                'recommended_priority' => $parsed['priority'],
                'rationale' => $parsed['rationale'],
                'processing_status' => 'success',
                'duration_ms' => $this->elapsedMs($startedAtNs),
                'error_message' => null,
            ];
        } catch (ConnectionException $exception) {
            $message = $exception->getMessage();
            $lower = strtolower($message);
            $isTimeout = str_contains($lower, 'timed out')
                || str_contains($lower, 'timeout')
                || str_contains($lower, 'curl error 28');

            return $this->failureResult(
                provider: $provider,
                model: $model,
                status: $isTimeout ? 'timeout' : 'failed',
                startedAtNs: $startedAtNs,
                errorMessage: $message,
            );
        } catch (Throwable $exception) {
            return $this->failureResult(
                provider: $provider,
                model: $model,
                status: 'failed',
                startedAtNs: $startedAtNs,
                errorMessage: $exception->getMessage(),
            );
        }
    }

    /**
     * Strictly whitelist only non-sensitive ticket fields allowed to leave the application.
     *
     * @param  array<string, mixed>  $input
     * @return array{title: string, description: string, category: string, impact: string, safety_risk: bool}
     */
    public function sanitizeInput(array $input): array
    {
        return [
            'title' => trim((string) ($input['title'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'category' => trim((string) ($input['category'] ?? '')),
            'impact' => trim((string) ($input['impact'] ?? '')),
            'safety_risk' => (bool) ($input['safety_risk'] ?? false),
        ];
    }

    /**
     * @param  array{title: string, description: string, category: string, impact: string, safety_risk: bool}  $sanitized
     * @return array<string, mixed>
     */
    private function buildGeminiRequestBody(array $sanitized): array
    {
        $systemPrompt = implode("\n", [
            'Anda adalah asisten klasifikasi prioritas tiket pemeliharaan fasilitas kantor PT Digital Decision Indonesia (DigiFix).',
            'Tugas Anda adalah menentukan satu rekomendasi prioritas dari 4 nilai: Kritis, Tinggi, Sedang, atau Rendah beserta alasan singkat dalam Bahasa Indonesia.',
            '',
            'Pedoman klasifikasi prioritas:',
            '- Kritis: Terdapat risiko keselamatan (mis. korsleting, percikan/bau terbakar, air dekat instalasi listrik/server, kebocoran gas/plafon rawan jatuh, akses darurat terganggu) DAN/ATAU layanan inti/operasional utama perusahaan lumpuh total (server/jaringan inti mati, panel listrik utama padam, AC ruang server mati/bocor mengancam perangkat inti).',
            '- Tinggi: Gangguan besar yang menghambat produktivitas tim, ruangan utama, atau fasilitas penting tanpa risiko keselamatan langsung (mis. switch/Wi-Fi satu divisi putus, AC ruang kerja utama atau ruang rapat besar mati saat operasional, saluran air meluap parah tanpa bahaya listrik, printer utama divisi mati total).',
            '- Sedang: Mengganggu sebagian aktivitas kerja namun masih terdapat solusi sementara atau alternatif (mis. satu lampu koridor berkedip, engsel pintu longgar tapi masih bisa ditutup, kabel HDMI ruang rapat rusak saat ada ruang/kabel lain, keran menetes ringan).',
            '- Rendah: Masalah minor, tidak mendesak, atau bersifat kosmetik/estetika tanpa menghambat pekerjaan (mis. cat dinding terkelupas, stiker ruangan pudar, noda ringan, bunyi decit ringan).',
            '',
            'Balas HANYA dalam format JSON valid dengan kunci "priority" dan "rationale".',
        ]);

        $userPayloadJson = json_encode([
            'title' => $sanitized['title'],
            'description' => $sanitized['description'],
            'category' => $sanitized['category'],
            'impact' => $sanitized['impact'],
            'safety_risk' => $sanitized['safety_risk'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => "Klasifikasikan laporan berikut:\n{$userPayloadJson}"],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'priority' => [
                            'type' => 'STRING',
                            'enum' => ['Kritis', 'Tinggi', 'Sedang', 'Rendah'],
                        ],
                        'rationale' => [
                            'type' => 'STRING',
                        ],
                    ],
                    'required' => ['priority', 'rationale'],
                ],
            ],
        ];
    }

    /**
     * @return array{priority: Priority, rationale: string}|null
     */
    private function parseAndValidateResponse(mixed $rawText): ?array
    {
        if (! is_string($rawText) || trim($rawText) === '') {
            return null;
        }

        $clean = trim($rawText);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean, $matches) === 1) {
            $clean = trim($matches[1]);
        }

        $decoded = json_decode($clean, true);

        if (! is_array($decoded)) {
            return null;
        }

        $priorityValue = $decoded['priority'] ?? null;
        $rationaleValue = $decoded['rationale'] ?? null;

        if (! is_string($priorityValue) || ! is_string($rationaleValue)) {
            return null;
        }

        $priority = Priority::tryFromInsensitive($priorityValue);
        $rationale = trim($rationaleValue);

        if ($priority === null || $rationale === '') {
            return null;
        }

        return [
            'priority' => $priority,
            'rationale' => $rationale,
        ];
    }

    /**
     * @return array{
     *     provider: ?string,
     *     model_name: ?string,
     *     recommended_priority: null,
     *     rationale: null,
     *     processing_status: string,
     *     duration_ms: int,
     *     error_message: string
     * }
     */
    private function failureResult(
        ?string $provider,
        ?string $model,
        string $status,
        int $startedAtNs,
        string $errorMessage,
    ): array {
        return [
            'provider' => $provider,
            'model_name' => $model,
            'recommended_priority' => null,
            'rationale' => null,
            'processing_status' => $status,
            'duration_ms' => $this->elapsedMs($startedAtNs),
            'error_message' => Str::limit(trim($errorMessage) ?: 'Terjadi kesalahan saat memanggil layanan AI.', 1000),
        ];
    }

    private function elapsedMs(int $startedAtNs): int
    {
        return max(0, (int) round((hrtime(true) - $startedAtNs) / 1_000_000));
    }
}
