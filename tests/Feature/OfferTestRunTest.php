<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Mail\ConfirmOfferTestRunMail;
use Tok3\SectionEngineAudience\Mail\DeliverOfferTestRunMail;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\OfferTestRun;
use Tok3\SectionEngineAudience\Services\StartOfferTestRun;
use Tok3\SectionEngineAudience\Support\OfferTestToken;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;

class OfferTestRunTest extends AdminTestCase
{
    public function test_editor_starts_a_real_test_flow_for_the_authenticated_user_without_audience_records(): void
    {
        Mail::fake();
        app()->setLocale('de');
        $offer = Offer::factory()->withoutList()->draft()->create(['title' => 'Testangebot']);

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->callFormComponentAction('test-actions', 'send_test_run')
            ->assertHasNoFormComponentActionErrors();

        $run = OfferTestRun::query()->sole();
        $this->assertSame('admin@example.org', $run->recipient);
        $this->assertNotSame('', $run->confirmation_token_hash);
        $this->assertNull($run->access_token_hash);
        Mail::assertSent(ConfirmOfferTestRunMail::class, function (ConfirmOfferTestRunMail $mail): bool {
            $mail->assertTo('admin@example.org');

            return str_contains($mail->render(), '[Testlauf]')
                && str_contains($mail->render(), 'Testangebot');
        });
        $this->assertNoProductionAudienceRecords();
    }

    public function test_confirmation_get_is_safe_and_post_sends_delivery_mail_with_repeatable_private_file_access(): void
    {
        Mail::fake();
        Storage::fake('private');
        config([
            'audience.private_disk' => 'private',
            'filesystems.disks.private' => ['driver' => 'local', 'root' => storage_path('audience-test-runs')],
        ]);
        Storage::disk('private')->put('offers/test.pdf', "%PDF-1.7\nvalid test bytes\n%%EOF");
        $offer = Offer::factory()->withoutList()->draft()->create([
            'title' => 'Privater Test',
            'delivery_config' => ['disk' => 'private', 'path' => 'offers/test.pdf'],
        ]);
        $started = app(StartOfferTestRun::class)->handle($offer, auth()->user(), 'de');

        $show = $this->get(route('section-engine-audience.test-run.confirm.show', [
            'testRun' => $started->run,
            'verifier' => $started->verifier,
        ]));
        $show->assertOk()->assertSee('Testlauf')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertNull($started->run->fresh()->confirmed_at);
        $this->assertNull($started->run->fresh()->access_token_hash);

        $post = $this->post(route('section-engine-audience.test-run.confirm', [
            'testRun' => $started->run,
            'verifier' => $started->verifier,
        ]));
        $post->assertOk()->assertSee('Testlauf bestätigt');

        $run = $started->run->fresh();
        $this->assertNotNull($run->confirmed_at);
        $this->assertNotNull($run->access_token_hash);
        $token = null;
        Mail::assertSent(DeliverOfferTestRunMail::class, function (DeliverOfferTestRunMail $mail) use (&$token): bool {
            $mail->assertTo('admin@example.org');
            $token = $mail->token;

            return str_contains($mail->render(), '[Testlauf]');
        });
        $this->assertIsString($token);
        $this->assertNotSame($token, $run->access_token_hash);
        $this->assertTrue(OfferTestToken::matchesAccess($token, $run->access_token_hash));

        $access = $this->get(route('section-engine-audience.test-run.access', ['token' => $token]));
        $access->assertOk()->assertSee('Privater Test')->assertSee('http-equiv="refresh"', false);
        $download = $this->get(route('section-engine-audience.test-run.download', ['token' => $token]));
        $download->assertOk();
        $this->assertSame("%PDF-1.7\nvalid test bytes\n%%EOF", $download->streamedContent());
        $this->get(route('section-engine-audience.test-run.access', ['token' => $token]))->assertOk();
        $this->assertNoProductionAudienceRecords();
    }

    public function test_internal_and_external_test_access_use_current_target_and_only_synthetic_mapping_values(): void
    {
        Mail::fake();
        $internal = Offer::factory()->withoutList()->draft()->create([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/wissen/video'],
        ]);
        $internalToken = $this->confirmedAccessToken($internal);
        $this->get(route('section-engine-audience.test-run.access', ['token' => $internalToken]))
            ->assertRedirect('/wissen/video');

        $external = Offer::factory()->draft()->create([
            'key' => 'synthetic-test',
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/watch',
                'mode' => 'parameterized',
                'mappings' => [
                    ['parameter' => 'email', 'source' => 'email'],
                    ['parameter' => 'claim', 'source' => 'claim_reference'],
                ],
                'personal_data_acknowledged' => true,
            ],
        ]);
        $externalToken = $this->confirmedAccessToken($external);
        $response = $this->get(route('section-engine-audience.test-run.access', ['token' => $externalToken]));
        $response->assertRedirectContains('https://vendor.example/watch');
        $response->assertRedirectContains('email=synthetic%40example.test');
        $response->assertRedirectContains('claim=claim_test_01HZX4YJ9Q');
        $response->assertDontSee('admin%40example.org');
        $this->assertNoProductionAudienceRecords();
    }

    public function test_invalid_and_expired_test_tokens_are_rejected_and_only_hashes_are_stored(): void
    {
        Mail::fake();
        $offer = Offer::factory()->withoutList()->draft()->create();
        $started = app(StartOfferTestRun::class)->handle($offer, auth()->user(), 'en');

        $this->assertNotSame($started->verifier, $started->run->confirmation_token_hash);
        $this->get(route('section-engine-audience.test-run.confirm.show', ['testRun' => $started->run, 'verifier' => 'wrong']))->assertNotFound();
        $started->run->forceFill(['confirmation_expires_at' => now()->subMinute()])->save();
        $this->post(route('section-engine-audience.test-run.confirm', ['testRun' => $started->run, 'verifier' => $started->verifier]))->assertGone();
        Mail::assertNotSent(DeliverOfferTestRunMail::class);
    }

    public function test_configured_queue_connection_queues_the_test_confirmation_mail(): void
    {
        Mail::fake();
        config(['audience.queue' => 'sync']);
        $offer = Offer::factory()->withoutList()->draft()->create();

        app(StartOfferTestRun::class)->handle($offer, auth()->user(), 'en');

        Mail::assertQueued(ConfirmOfferTestRunMail::class, fn (ConfirmOfferTestRunMail $mail): bool => $mail->connection === 'sync');
        Mail::assertNotSent(ConfirmOfferTestRunMail::class);
    }

    public function test_test_run_mail_links_always_use_the_configured_public_app_url(): void
    {
        config(['app.url' => 'https://public.example']);
        $request = Request::create('https://backend-host.example/admin');
        app()->instance('request', $request);
        URL::setRequest($request);
        $offer = Offer::factory()->withoutList()->draft()->create();
        $started = app(StartOfferTestRun::class)->handle($offer, auth()->user(), 'de');

        $confirmation = new ConfirmOfferTestRunMail($started->run->id, $started->verifier);
        $delivery = new DeliverOfferTestRunMail($started->run->id, 'access-token');

        $this->assertStringContainsString(
            'https://public.example/audience/test-run/'.$started->run->id.'/',
            $confirmation->render(),
        );
        $this->assertStringContainsString(
            'https://public.example/audience/test-access/access-token',
            $delivery->render(),
        );
        $this->assertStringNotContainsString('backend-host.example', $confirmation->render());
        $this->assertStringNotContainsString('backend-host.example', $delivery->render());
    }

    private function confirmedAccessToken(Offer $offer): string
    {
        $started = app(StartOfferTestRun::class)->handle($offer, auth()->user(), 'en');
        $this->post(route('section-engine-audience.test-run.confirm', [
            'testRun' => $started->run,
            'verifier' => $started->verifier,
        ]))->assertOk();
        $token = null;
        Mail::assertSent(DeliverOfferTestRunMail::class, function (DeliverOfferTestRunMail $mail) use ($started, &$token): bool {
            if ($mail->testRunId !== $started->run->id) {
                return false;
            }
            $token = $mail->token;

            return true;
        });
        $this->assertIsString($token);

        return $token;
    }

    private function assertNoProductionAudienceRecords(): void
    {
        foreach (['contacts', 'subscriptions', 'claims', 'access_grants', 'deliveries'] as $table) {
            $this->assertSame(0, DB::table('section_engine_audience_'.$table)->count(), $table.' must stay empty');
        }
    }
}
