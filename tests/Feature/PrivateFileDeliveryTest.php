<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tok3\SectionEngineAudience\Actions\Claims\FulfilClaim;
use Tok3\SectionEngineAudience\Enums\ClaimStatus;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Tests\TestCase;

class PrivateFileDeliveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => [
                'driver' => 'local',
                'root' => storage_path('framework/testing/disks/private'),
            ],
        ]);
    }

    public function test_private_file_is_streamed_with_safe_headers_and_never_exposes_a_stable_url(): void
    {
        Queue::fake();
        Storage::disk('private')->put('offers/check.pdf', '%PDF-private-body');
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update(['delivery_config' => ['disk' => 'private', 'path' => 'offers/check.pdf']]);
        $this->assertSame('private', config('audience.private_disk'));
        $this->assertIsArray(config('filesystems.disks.private'));
        $this->assertArrayNotHasKey('url', config('filesystems.disks.private'));
        $this->assertNotSame('public', config('filesystems.disks.private.visibility'));
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        $landing = $this->get((string) $issued->url())
            ->assertOk()
            ->assertSee('data-test-theme-layout', false)
            ->assertSee((string) $issued->url().'/download', false);
        $response = $this->get((string) $issued->url().'/download')->assertOk();

        $this->assertSame('%PDF-private-body', $response->streamedContent());
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('check.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('noindex, nofollow', $landing->headers->get('X-Robots-Tag'));
        $this->assertNull(config('filesystems.disks.private.url'));
    }

    public function test_public_or_url_backed_disk_is_rejected_at_access_time_even_if_database_was_tampered(): void
    {
        Queue::fake();
        Storage::disk('private')->put('offers/check.pdf', 'private');
        $claim = Claim::factory()->create(['status' => ClaimStatus::Confirmed]);
        $claim->offer->update(['delivery_config' => ['disk' => 'private', 'path' => 'offers/check.pdf']]);
        $issued = app(FulfilClaim::class)->handle($claim->fresh());

        config(['filesystems.disks.private.visibility' => 'public']);

        $this->get((string) $issued->url())->assertNotFound();
    }
}
