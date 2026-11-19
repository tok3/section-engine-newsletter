<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Filament\Forms\Components\Toggle;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Tok3\SectionEngineAudience\Enums\DeliveryType;
use Tok3\SectionEngineAudience\Filament\Resources\Offers\Pages\EditOffer;
use Tok3\SectionEngineAudience\Models\Claim;
use Tok3\SectionEngineAudience\Models\Contact;
use Tok3\SectionEngineAudience\Models\Offer;
use Tok3\SectionEngineAudience\Models\OfferMappingAudit;
use Tok3\SectionEngineAudience\SectionEngineAudienceServiceProvider;
use Tok3\SectionEngineAudience\Services\ExternalMappingConfiguration;
use Tok3\SectionEngineAudience\Services\ExternalUrlBuilder;
use Tok3\SectionEngineAudience\Tests\AdminTestCase;
use Tok3\SectionEngineAudience\Tests\Fixtures\Admin;

class PersonalDataGateTest extends AdminTestCase
{
    public function test_email_mapping_requires_both_config_flag_and_gate(): void
    {
        $service = app(ExternalMappingConfiguration::class);
        Gate::define('audience.map-personal-data', fn (): bool => true);

        config(['audience.allow_personal_data_in_urls' => false]);
        $this->assertFalse($service->emailMappingAvailable());
        $this->assertEditorValidationFails($service);

        config(['audience.allow_personal_data_in_urls' => true]);
        Gate::define('audience.map-personal-data', fn (): bool => false);
        $this->assertFalse($service->emailMappingAvailable());
        $this->assertEditorValidationFails($service);

        Gate::define('audience.map-personal-data', fn (): bool => true);
        $this->assertTrue($service->emailMappingAvailable());
        $this->assertSame('email', $service->validateForEditor($this->emailConfig(true))['mappings'][0]['source']);
    }

    public function test_default_gate_allows_authenticated_backend_user_only_and_respects_host_override(): void
    {
        config(['audience.allow_personal_data_in_urls' => true]);
        $this->assertTrue(Gate::allows('audience.map-personal-data'));

        auth()->logout();
        $this->assertFalse(Gate::allows('audience.map-personal-data'));

        $this->actingAs($this->admin());
        Gate::define('audience.map-personal-data', fn (): bool => false);
        $provider = new class(app()) extends SectionEngineAudienceServiceProvider
        {
            public function registerPersonalDataGate(): void
            {
                $this->configurePersonalDataGate();
            }
        };
        $provider->registerPersonalDataGate();
        $this->assertFalse(Gate::allows('audience.map-personal-data'));
    }

    public function test_email_mapping_warning_is_persistent_and_acknowledgement_is_required(): void
    {
        config(['audience.allow_personal_data_in_urls' => true]);
        Gate::define('audience.map-personal-data', fn (): bool => true);
        $form = [
            'title' => 'External offer',
            'key' => 'external-offer',
            'consent_mode' => 'no_list',
            'delivery_type' => 'external_redirect',
            'delivery_config' => [
                'external_url' => 'https://vendor.example/resource',
                'mode' => 'parameterized',
                'mappings' => [['parameter' => 'email', 'source' => 'email']],
                'personal_data_acknowledged' => false,
            ],
            'access_lifetime_days' => 7,
        ];
        $offer = Offer::factory()->withoutList()->create([
            'key' => 'external-offer',
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => ['url' => 'https://vendor.example/resource', 'mode' => 'anonymous'],
        ]);

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->fillForm($form)
            ->assertSchemaComponentVisible('personal-data-warning')
            ->assertFormFieldExists('delivery_config.personal_data_acknowledged', fn (Toggle $field): bool => filled($field->getHelperTextId()))
            ->assertSee(__('section-engine-audience::offers.personal_data_warning'))
            ->call('save')
            ->assertHasFormErrors(['delivery_config.personal_data_acknowledged']);

        $form['delivery_config']['personal_data_acknowledged'] = true;
        Livewire::test(EditOffer::class, ['record' => $offer->id])->fillForm($form)->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('section_engine_audience_offers', ['key' => 'external-offer']);
        $this->assertDatabaseHas('section_engine_audience_offer_mapping_audits', ['actor_identifier' => '1']);
    }

    public function test_mapping_changes_are_append_only_audited_without_generated_personal_urls(): void
    {
        config(['audience.allow_personal_data_in_urls' => true]);
        Gate::define('audience.map-personal-data', fn (): bool => true);
        $offer = Offer::factory()->withoutList()->create([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => $this->emailConfig(true),
        ]);
        $offer->update(['delivery_config' => [
            'url' => 'https://vendor.example/resource',
            'mode' => 'parameterized',
            'mappings' => [['parameter' => 'reference', 'source' => 'contact_reference']],
            'personal_data_acknowledged' => false,
        ]]);

        $offer->update([
            'delivery_type' => DeliveryType::InternalRedirect,
            'delivery_config' => ['url' => '/finished'],
        ]);

        $audits = OfferMappingAudit::query()->orderBy('id')->get();
        $this->assertCount(3, $audits);
        $this->assertNull($audits[0]->before_mapping);
        $this->assertSame([
            'mode' => 'parameterized',
            'mappings' => [['parameter' => 'email', 'source' => 'email']],
            'personal_data_acknowledged' => true,
        ], $audits[0]->after_mapping);
        $this->assertSame($audits[0]->after_mapping, $audits[1]->before_mapping);
        $this->assertSame([
            'mode' => 'parameterized',
            'mappings' => [['parameter' => 'reference', 'source' => 'contact_reference']],
            'personal_data_acknowledged' => false,
        ], $audits[1]->after_mapping);
        $this->assertSame($audits[1]->after_mapping, $audits[2]->before_mapping);
        $this->assertNull($audits[2]->after_mapping);

        foreach ($audits as $audit) {
            $encoded = json_encode($audit->toArray(), JSON_THROW_ON_ERROR);
            $this->assertStringNotContainsString('real.person@example.org', $encoded);
            $this->assertStringNotContainsString('https://vendor.example/resource?email=', $encoded);
        }

        $this->expectException(LogicException::class);
        OfferMappingAudit::query()->firstOrFail()->update(['actor_identifier' => 'changed']);
    }

    public function test_offer_mapping_audits_survive_attempted_parent_force_deletion(): void
    {
        $offer = Offer::factory()->withoutList()->create([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => [
                'url' => 'https://vendor.example/resource',
                'mode' => 'anonymous',
            ],
        ]);

        try {
            $offer->forceDelete();
            $this->fail('Offers with mapping audits must not be force deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('section_engine_audience_offers', ['id' => $offer->id]);
            $this->assertDatabaseHas('section_engine_audience_offer_mapping_audits', ['offer_id' => $offer->id]);
        }
    }

    public function test_anonymous_mode_hides_email_warning_even_when_repeater_state_is_retained(): void
    {
        config(['audience.allow_personal_data_in_urls' => true]);
        Gate::define('audience.map-personal-data', fn (): bool => true);

        $offer = Offer::factory()->withoutList()->create([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => ['url' => 'https://vendor.example/resource', 'mode' => 'anonymous'],
        ]);

        Livewire::test(EditOffer::class, ['record' => $offer->id])
            ->fillForm([
                'delivery_type' => DeliveryType::ExternalRedirect->value,
                'delivery_config' => [
                    'external_url' => 'https://vendor.example/resource',
                    'mode' => 'anonymous',
                    'mappings' => [['parameter' => 'email', 'source' => 'email']],
                    'personal_data_acknowledged' => false,
                ],
            ])
            ->assertSchemaComponentHidden('personal-data-warning')
            ->assertFormFieldHidden('delivery_config.personal_data_acknowledged');
    }

    public function test_runtime_email_mapping_requires_flag_and_acknowledgement(): void
    {
        $contact = Contact::factory()->create(['email' => 'real.person@example.org']);
        $offer = Offer::factory()->withoutList()->create([
            'delivery_type' => DeliveryType::ExternalRedirect,
            'delivery_config' => $this->emailConfig(true),
        ]);
        $claim = Claim::factory()->create(['contact_id' => $contact->id, 'offer_id' => $offer->id]);

        config(['audience.allow_personal_data_in_urls' => true]);
        $this->assertSame(
            'https://vendor.example/resource?email=real.person%40example.org',
            app(ExternalUrlBuilder::class)->build($offer, $claim),
        );

        config(['audience.allow_personal_data_in_urls' => false]);
        $this->expectException(ValidationException::class);
        app(ExternalUrlBuilder::class)->build($offer, $claim);
    }

    public function test_package_defines_no_roles_or_policy_classes(): void
    {
        $root = dirname(__DIR__, 2).'/src';

        $this->assertDirectoryDoesNotExist($root.'/Policies');
        $this->assertSame([], glob($root.'/**/*Role*.php') ?: []);
        $this->assertSame([], glob($root.'/**/*Policy*.php') ?: []);
    }

    /** @return array<string, mixed> */
    private function emailConfig(bool $acknowledged): array
    {
        return [
            'url' => 'https://vendor.example/resource',
            'mode' => 'parameterized',
            'mappings' => [['parameter' => 'email', 'source' => 'email']],
            'personal_data_acknowledged' => $acknowledged,
        ];
    }

    private function assertEditorValidationFails(ExternalMappingConfiguration $service): void
    {
        try {
            $service->validateForEditor($this->emailConfig(true));
            $this->fail('Email mapping must be rejected without both controls.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('delivery_config.mappings', $exception->errors());
        }
    }

    private function admin(): Admin
    {
        $admin = new Admin;
        $admin->forceFill(['id' => 1, 'email' => 'admin@example.org']);

        return $admin;
    }
}
