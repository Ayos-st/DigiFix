<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAiAnalysis;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiPriorityAnalyzerTest extends TestCase
{
    use RefreshDatabase;

    private function seedTicketContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-RAHASIA',
            'name' => 'Divisi Keuangan Rahasia',
            'is_active' => true,
        ]);

        $category = TicketCategory::create([
            'name' => 'AC & Tata Udara',
            'description' => 'Pendingin ruangan',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Ruang Server Rahasia Lt. 2',
            'building' => 'Gedung Utama Rahasia',
            'floor' => 'Lt. 2',
            'is_active' => true,
        ]);

        $pelapor = User::factory()->pelapor()->create([
            'name' => 'Siti Aminah Rahasia',
            'email' => 'siti.rahasia@digision.id',
            'division_id' => $division->id,
        ]);

        return [$pelapor, $category, $location, $division];
    }

    private function configureGemini(): void
    {
        config([
            'digifix.ai.provider' => 'gemini',
            'digifix.ai.model' => 'gemini-3.5-flash-lite',
            'digifix.ai.api_key' => 'test-gemini-key',
            'digifix.ai.timeout_seconds' => 8,
        ]);
    }

    public function test_ticket_submission_calls_gemini_with_allowed_fields_only_and_saves_ai_priority(): void
    {
        $this->configureGemini();
        [$pelapor, $category, $location] = $this->seedTicketContext();

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'priority' => 'Kritis',
                                        'rationale' => 'Kebocoran air di dekat instalasi listrik menimbulkan risiko keselamatan tinggi.',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($pelapor)->post('/tickets', [
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes deras di dekat kabel power utama.',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'impact' => 'Tinggi',
            'safety_risk' => '1',
            'asset_name' => 'Aset Rahasia AST-999',
        ]);

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('success');

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data(), JSON_UNESCAPED_UNICODE);
            $promptText = (string) data_get($request->data(), 'contents.0.parts.0.text', '');

            $hasAllowed = str_contains($promptText, 'AC Ruang Server Bocor')
                && str_contains($promptText, 'Air menetes deras di dekat kabel power utama.')
                && str_contains($promptText, 'AC & Tata Udara')
                && str_contains($promptText, 'Tinggi')
                && str_contains($promptText, '"safety_risk":true');

            $noSensitiveData = ! str_contains($body, 'Siti Aminah Rahasia')
                && ! str_contains($body, 'siti.rahasia@digision.id')
                && ! str_contains($body, 'Divisi Keuangan Rahasia')
                && ! str_contains($body, 'Ruang Server Rahasia')
                && ! str_contains($body, 'Gedung Utama Rahasia')
                && ! str_contains($body, 'Aset Rahasia AST-999');

            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && $hasAllowed
                && $noSensitiveData;
        });

        $ticket = Ticket::firstOrFail();
        $this->assertSame(Priority::Kritis, $ticket->ai_priority);
        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->status);

        $analysis = TicketAiAnalysis::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame('gemini', $analysis->provider);
        $this->assertSame('gemini-3.5-flash-lite', $analysis->model_name);
        $this->assertSame(Priority::Kritis, $analysis->recommended_priority);
        $this->assertSame('success', $analysis->processing_status);
        $this->assertNotNull($analysis->duration_ms);
        $this->assertNull($analysis->error_message);
    }

    public function test_ai_timeout_does_not_block_ticket_creation_and_records_timeout_fallback(): void
    {
        $this->configureGemini();
        [$pelapor, $category, $location] = $this->seedTicketContext();

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out after 8000 milliseconds');
        });

        $response = $this->actingAs($pelapor)->post('/tickets', [
            'title' => 'Lampu Koridor Berkedip',
            'description' => 'Satu lampu koridor berkedip.',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'impact' => 'Sedang',
            'safety_risk' => '0',
        ]);

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('success');

        $ticket = Ticket::firstOrFail();
        $this->assertNull($ticket->ai_priority);
        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->status);

        $analysis = TicketAiAnalysis::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame('timeout', $analysis->processing_status);
        $this->assertNull($analysis->recommended_priority);
        $this->assertStringContainsString('timed out', strtolower((string) $analysis->error_message));
    }

    public function test_invalid_ai_json_or_priority_or_empty_key_falls_back_gracefully(): void
    {
        $this->configureGemini();
        [$pelapor, $category, $location] = $this->seedTicketContext();

        // 1. Out-of-enum priority value
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"priority":"Darurat","rationale":"Tidak valid"}']]],
                ]],
            ], 200),
        ]);

        $this->actingAs($pelapor)->post('/tickets', [
            'title' => 'Tiket JSON Invalid Priority',
            'description' => 'Pengujian nilai prioritas di luar enum.',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'impact' => 'Rendah',
            'safety_risk' => '0',
        ])->assertRedirect(route('tickets.index'));

        $firstTicket = Ticket::where('title', 'Tiket JSON Invalid Priority')->firstOrFail();
        $this->assertNull($firstTicket->ai_priority);
        $this->assertSame('failed', $firstTicket->latestAiAnalysis->processing_status);

        // 2. Empty API key skips HTTP call and records failed
        config(['digifix.ai.api_key' => '']);
        Http::fake();

        $this->actingAs($pelapor)->post('/tickets', [
            'title' => 'Tiket Tanpa API Key',
            'description' => 'Pengujian fallback tanpa API key.',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'impact' => 'Sedang',
            'safety_risk' => '0',
        ])->assertRedirect(route('tickets.index'));

        Http::assertNothingSent();

        $secondTicket = Ticket::where('title', 'Tiket Tanpa API Key')->firstOrFail();
        $this->assertNull($secondTicket->ai_priority);
        $this->assertSame('failed', $secondTicket->latestAiAnalysis->processing_status);
        $this->assertNotNull($secondTicket->latestAiAnalysis->error_message);
    }

    public function test_markdown_wrapped_json_from_gemini_is_parsed_correctly(): void
    {
        $this->configureGemini();
        [$pelapor, $category, $location] = $this->seedTicketContext();

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => "```json\n{\"priority\":\"Tinggi\",\"rationale\":\"Mengganggu tim operasional.\"}\n```",
                    ]]],
                ]],
            ], 200),
        ]);

        $this->actingAs($pelapor)->post('/tickets', [
            'title' => 'Switch Divisi Mati',
            'description' => 'Seluruh tim tidak tersambung jaringan.',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'impact' => 'Tinggi',
            'safety_risk' => '0',
        ])->assertRedirect(route('tickets.index'));

        $ticket = Ticket::firstOrFail();
        $this->assertSame(Priority::Tinggi, $ticket->ai_priority);
        $this->assertSame('success', $ticket->latestAiAnalysis->processing_status);
    }

    public function test_synthetic_evaluation_dataset_is_valid_and_artisan_command_computes_accuracy(): void
    {
        $datasetPath = database_path('data/ai_evaluation.json');
        $this->assertFileExists($datasetPath);

        $items = json_decode((string) file_get_contents($datasetPath), true);
        $this->assertIsArray($items);
        $this->assertGreaterThanOrEqual(30, count($items));
        $this->assertLessThanOrEqual(50, count($items));

        foreach ($items as $item) {
            $this->assertArrayHasKey('title', $item);
            $this->assertArrayHasKey('description', $item);
            $this->assertArrayHasKey('category', $item);
            $this->assertArrayHasKey('impact', $item);
            $this->assertArrayHasKey('safety_risk', $item);
            $this->assertArrayHasKey('expected_priority', $item);
            $this->assertArrayNotHasKey('location', $item);
            $this->assertArrayNotHasKey('asset_name', $item);
            $this->assertArrayNotHasKey('reporter', $item);
            $this->assertNotNull(Priority::tryFromInsensitive($item['expected_priority']));
        }

        $this->configureGemini();

        // Fake responses matching the first 4 items in ai_evaluation.json (all 4 are Kritis)
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => '{"priority":"Kritis","rationale":"Sesuai pedoman prioritas kritis."}',
                    ]]],
                ]],
            ], 200),
        ]);

        $this->artisan('digifix:evaluate-ai --limit=4')
            ->expectsOutputToContain('Persentase Kesesuaian (Total)  : 100.0% (4/4)')
            ->assertSuccessful();

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data());

            return ! str_contains($body, 'expected_priority');
        });
    }
}
