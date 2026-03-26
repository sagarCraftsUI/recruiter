<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use Tests\TestCase;

class ExportSmokeTest extends TestCase
{
    /** Use real MySQL DB so seeded data is available */
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'assessment');
        $this->app['config']->set('database.connections.mysql.username', 'root');
        $this->app['config']->set('database.connections.mysql.password', '');
        $this->app['config']->set('database.connections.mysql.host', '127.0.0.1');
        \Illuminate\Support\Facades\DB::purge('mysql');
        \Illuminate\Support\Facades\DB::reconnect('mysql');
    }

    public function test_pdf_export_returns_pdf_for_admin(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();

        if (! $admin) {
            $this->markTestSkipped('No Admin user seeded.');
        }

        $invitation = Invitation::where('status', 'completed')->first();

        if (! $invitation) {
            $this->markTestSkipped('No completed invitation found.');
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->get("/api/v1/reports/{$invitation->id}/export?format=pdf");

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/pdf',
            $response->headers->get('Content-Type', ''),
            'Content-Type should be application/pdf'
        );
        $this->assertNotEmpty($response->getContent(), 'PDF body should not be empty');
    }

    public function test_csv_export_returns_csv_for_admin(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();

        if (! $admin) {
            $this->markTestSkipped('No Admin user seeded.');
        }

        $invitation = Invitation::where('status', 'completed')->first();

        if (! $invitation) {
            $this->markTestSkipped('No completed invitation found.');
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->get("/api/v1/reports/{$invitation->id}/export?format=csv");

        $response->assertStatus(200);
        $contentType = $response->headers->get('Content-Type', '');
        $this->assertTrue(
            str_contains($contentType, 'text/csv')
            || str_contains($contentType, 'application/vnd')
            || str_contains($contentType, 'application/octet-stream'),
            "Expected CSV content-type, got: {$contentType}"
        );

        // BinaryFileResponse (Laravel Excel) — read file directly; fallback to getContent()
        $base = $response->baseResponse;
        if ($base instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            $body = file_get_contents($base->getFile()->getPathname());
        } else {
            try { $body = $response->streamedContent(); } catch (\Throwable) { $body = (string) $response->getContent(); }
        }

        $this->assertNotEmpty($body, 'CSV body should not be empty');

        // First line should be the heading row
        $lines = explode("\n", trim($body));
        $firstLine = strtolower($lines[0]);
        $this->assertStringContainsString('question', $firstLine, 'CSV should have a Question heading column');
    }

    public function test_report_json_show_returns_score_data(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))->first();

        if (! $admin) {
            $this->markTestSkipped('No Admin user seeded.');
        }

        $invitation = Invitation::where('status', 'completed')->first();

        if (! $invitation) {
            $this->markTestSkipped('No completed invitation found.');
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/reports/{$invitation->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'invitation_id',
                'status',
                'obtained_marks',
                'total_marks',
                'percentage',
                'sections',
                'questions',
            ]);
    }
}
