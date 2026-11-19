<?php

namespace Tok3\SectionEngineAudience\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Services\ParseUnsubscribeInput;
use Tok3\SectionEngineAudience\Tests\TestCase;

class UnsubscribeSyncCsvTest extends TestCase
{
    public function test_pasted_addresses_are_normalized_deduplicated_and_count_invalid_and_blank_rows(): void
    {
        $input = app(ParseUnsubscribeInput::class)->handle(
            pastedAddresses: " FIRST@Example.org \ninvalid\n\nfirst@example.org\nsecond@example.org ",
            csv: null,
            emailColumn: null,
            mode: UnsubscribeSyncMode::UnsubscribeSupplied,
            cutoff: null,
            sourceNote: 'Mailer-Abgleich Oktober',
        );

        $this->assertSame(['first@example.org', 'second@example.org'], $input->emails);
        $this->assertSame(4, $input->inputRows);
        $this->assertSame(2, $input->validAddresses);
        $this->assertSame(1, $input->duplicateRows);
        $this->assertSame(1, $input->invalidRows);
        $this->assertSame(1, $input->blankRows);
        $this->assertSame('Mailer-Abgleich Oktober', $input->sourceNote);
    }

    public function test_csv_parser_handles_utf8_bom_chosen_column_semicolon_quotes_duplicates_and_malformed_rows(): void
    {
        $csv = "\xEF\xBB\xBFName;E-Mail;Notiz\n"
            ."Eins;FIRST@Example.org;\"Grüße; Welt\"\n"
            ."Zwei;second@example.org;ok\n"
            ."Doppelt;first@example.org;ok\n"
            ."Leer;;ok\n"
            ."Kaputt;not-an-email;ok\n";

        $input = app(ParseUnsubscribeInput::class)->handle(
            pastedAddresses: null,
            csv: $csv,
            emailColumn: 'E-Mail',
            mode: UnsubscribeSyncMode::KeepSupplied,
            cutoff: CarbonImmutable::parse('2026-10-31 23:59:59'),
            sourceNote: 'CSV Oktober',
        );

        $this->assertSame(['first@example.org', 'second@example.org'], $input->emails);
        $this->assertSame(5, $input->inputRows);
        $this->assertSame(2, $input->validAddresses);
        $this->assertSame(1, $input->duplicateRows);
        $this->assertSame(1, $input->invalidRows);
        $this->assertSame(1, $input->blankRows);
        $this->assertSame('2026-10-31T23:59:59+00:00', $input->cutoff?->toIso8601String());
    }

    public function test_csv_parser_detects_comma_and_tab_delimiters(): void
    {
        $parser = app(ParseUnsubscribeInput::class);
        $comma = $parser->handle(null, "name,email\nOne,one@example.org\n", 'email', UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Comma');
        $tab = $parser->handle(null, "name\temail\nOne\ttwo@example.org\n", 'email', UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Tab');

        $this->assertSame(['one@example.org'], $comma->emails);
        $this->assertSame(['two@example.org'], $tab->emails);
    }

    public function test_csv_columns_are_exposed_for_the_admin_column_choice(): void
    {
        $columns = app(ParseUnsubscribeInput::class)->columns("\xEF\xBB\xBFName;E-Mail;Notiz\nOne;one@example.org;ok\n");

        $this->assertSame(['Name', 'E-Mail', 'Notiz'], $columns);
    }

    public function test_parser_rejects_unterminated_quoted_records_instead_of_losing_following_keep_addresses(): void
    {
        $csv = "email,note\nkeep@example.org,\"unterminated\nsecond@example.org,ok\nthird@example.org,ok\n";

        try {
            app(ParseUnsubscribeInput::class)->handle(
                null,
                $csv,
                'email',
                UnsubscribeSyncMode::KeepSupplied,
                CarbonImmutable::parse('2026-10-31T23:59:59Z'),
                'Broken CSV',
            );
            $this->fail('Structurally malformed CSV must stop reconciliation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('csv', $exception->errors());
            $this->assertSame(
                [__('section-engine-audience::sync.errors.csv_unterminated')],
                $exception->errors()['csv'],
            );
        }
    }

    public function test_parser_service_validation_messages_are_translated(): void
    {
        app()->setLocale('de');
        $parser = app(ParseUnsubscribeInput::class);
        $cases = [
            ['source', 'source_choice', fn () => $parser->handle(null, null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Quelle')],
            ['source_note', 'source_note', fn () => $parser->handle('one@example.org', null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, '')],
            ['cutoff', 'cutoff_required', fn () => $parser->handle('one@example.org', null, null, UnsubscribeSyncMode::KeepSupplied, null, 'Quelle')],
            ['email_column', 'email_column', fn () => $parser->handle(null, "email\none@example.org\n", 'missing', UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Quelle')],
        ];

        foreach ($cases as [$field, $translation, $invalid]) {
            try {
                $invalid();
                $this->fail('Invalid reconciliation input must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    [__('section-engine-audience::sync.errors.'.$translation)],
                    $exception->errors()[$field] ?? null,
                );
            }
        }
    }

    public function test_parser_uses_the_same_rfc_email_rules_as_public_signup(): void
    {
        $input = app(ParseUnsubscribeInput::class)->handle(
            "müller@example.org\nada@bücher.example",
            null,
            null,
            UnsubscribeSyncMode::UnsubscribeSupplied,
            null,
            'Internationalized addresses',
        );

        $this->assertSame(['müller@example.org', 'ada@bücher.example'], $input->emails);
        $this->assertSame(0, $input->invalidRows);
    }

    public function test_csv_parser_preserves_valid_quoted_multiline_fields(): void
    {
        $input = app(ParseUnsubscribeInput::class)->handle(
            null,
            "email,note\none@example.org,\"line one\nline two\"\ntwo@example.org,ok\n",
            'email',
            UnsubscribeSyncMode::UnsubscribeSupplied,
            null,
            'Multiline CSV',
        );

        $this->assertSame(['one@example.org', 'two@example.org'], $input->emails);
    }

    public function test_parser_rejects_ambiguous_sources_missing_columns_and_keep_mode_without_cutoff(): void
    {
        $parser = app(ParseUnsubscribeInput::class);

        foreach ([
            fn () => $parser->handle('one@example.org', "email\ntwo@example.org\n", 'email', UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Both'),
            fn () => $parser->handle(null, "name,email\nOne,one@example.org\n", 'missing', UnsubscribeSyncMode::UnsubscribeSupplied, null, 'Column'),
            fn () => $parser->handle('one@example.org', null, null, UnsubscribeSyncMode::KeepSupplied, null, 'Cutoff'),
            fn () => $parser->handle('one@example.org', null, null, UnsubscribeSyncMode::UnsubscribeSupplied, null, ''),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid reconciliation input must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_keep_supplied_mode_rejects_input_without_a_valid_address(): void
    {
        try {
            app(ParseUnsubscribeInput::class)->handle(
                pastedAddresses: "not-an-email\nstill-invalid",
                csv: null,
                emailColumn: null,
                mode: UnsubscribeSyncMode::KeepSupplied,
                cutoff: CarbonImmutable::parse('2026-11-01T00:00:00Z'),
                sourceNote: 'Empty keep list',
            );
            $this->fail('Keep-supplied mode must never execute without one valid address.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                ['Keep-supplied mode requires at least one valid email address.'],
                $exception->errors()['emails'] ?? [],
            );
        }
    }
}
