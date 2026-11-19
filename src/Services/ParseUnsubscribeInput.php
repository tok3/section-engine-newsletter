<?php

namespace Tok3\SectionEngineAudience\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;
use Tok3\SectionEngineAudience\Models\Contact;

final class ParseUnsubscribeInput
{
    /** @return array<int, string> */
    public function columns(string $csv): array
    {
        $csv = str_starts_with($csv, "\xEF\xBB\xBF") ? substr($csv, 3) : $csv;
        $firstLine = preg_split('/\R/u', $csv, 2)[0] ?? '';

        return array_map(
            static fn (?string $header): string => trim((string) $header),
            str_getcsv($firstLine, $this->delimiter($firstLine), '"', ''),
        );
    }

    public function handle(
        ?string $pastedAddresses,
        ?string $csv,
        ?string $emailColumn,
        UnsubscribeSyncMode $mode,
        ?CarbonImmutable $cutoff,
        string $sourceNote,
    ): UnsubscribeSyncInput {
        $hasPaste = is_string($pastedAddresses) && trim($pastedAddresses) !== '';
        $hasCsv = is_string($csv) && $csv !== '';
        $sourceNote = trim($sourceNote);

        if ($hasPaste === $hasCsv) {
            throw $this->invalid('source', __('section-engine-audience::sync.errors.source_choice'));
        }
        if ($sourceNote === '' || mb_strlen($sourceNote) > 1000) {
            throw $this->invalid('source_note', __('section-engine-audience::sync.errors.source_note'));
        }
        if ($mode === UnsubscribeSyncMode::KeepSupplied && $cutoff === null) {
            throw $this->invalid('cutoff', __('section-engine-audience::sync.errors.cutoff_required'));
        }

        [$values, $inputRows, $blankRows] = $hasCsv
            ? $this->csvValues((string) $csv, $emailColumn)
            : $this->pastedValues((string) $pastedAddresses);
        [$emails, $duplicateRows, $invalidRows] = $this->normalize($values);
        if ($mode === UnsubscribeSyncMode::KeepSupplied && $emails === []) {
            throw $this->invalid('emails', __('section-engine-audience::sync.errors.keep_requires_address'));
        }

        return new UnsubscribeSyncInput(
            emails: $emails,
            mode: $mode,
            cutoff: $mode === UnsubscribeSyncMode::KeepSupplied ? $cutoff : null,
            sourceNote: $sourceNote,
            inputRows: $inputRows,
            validAddresses: count($emails),
            duplicateRows: $duplicateRows,
            invalidRows: $invalidRows,
            blankRows: $blankRows,
        );
    }

    /** @return array{array<int, string>, int, int} */
    private function pastedValues(string $input): array
    {
        $values = [];
        $inputRows = 0;
        $blankRows = 0;
        foreach (preg_split('/\R/u', $input) ?: [] as $line) {
            if (trim($line) === '') {
                $blankRows++;

                continue;
            }
            foreach (preg_split('/[,;\s]+/u', trim($line)) ?: [] as $value) {
                if ($value === '') {
                    continue;
                }
                $values[] = $value;
                $inputRows++;
            }
        }

        return [$values, $inputRows, $blankRows];
    }

    /** @return array{array<int, string>, int, int} */
    private function csvValues(string $csv, ?string $emailColumn): array
    {
        $csv = str_starts_with($csv, "\xEF\xBB\xBF") ? substr($csv, 3) : $csv;
        $firstLine = preg_split('/\R/u', $csv, 2)[0] ?? '';
        $delimiter = $this->delimiter($firstLine);
        $this->assertValidCsvStructure($csv, $delimiter);
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw $this->invalid('csv', __('section-engine-audience::sync.errors.csv_unreadable'));
        }
        fwrite($stream, $csv);
        rewind($stream);
        fgetcsv($stream, separator: $delimiter, escape: '');
        $headers = $this->columns($csv);
        $column = is_string($emailColumn) ? array_search($emailColumn, $headers ?: [], true) : false;
        $escapedColumn = $emailColumn === 'email' ? array_search('_audience_email_formula_escaped', $headers ?: [], true) : false;
        if ($column === false) {
            fclose($stream);

            throw $this->invalid('email_column', __('section-engine-audience::sync.errors.email_column'));
        }

        $values = [];
        $inputRows = 0;
        $blankRows = 0;
        while (($row = fgetcsv($stream, separator: $delimiter, escape: '')) !== false) {
            $hasAnyValue = collect($row)->contains(fn ($value): bool => is_string($value) && trim($value) !== '');
            if (! $hasAnyValue) {
                $blankRows++;

                continue;
            }
            $inputRows++;
            $value = $row[$column] ?? null;
            if (! is_string($value) || trim($value) === '') {
                $blankRows++;

                continue;
            }
            if ($escapedColumn !== false && ($row[$escapedColumn] ?? null) === '1') {
                if (! str_starts_with($value, "'") || preg_match('/^[=+\-@]/u', substr($value, 1)) !== 1) {
                    fclose($stream);

                    throw $this->invalid('csv', __('section-engine-audience::sync.errors.csv_escape_marker'));
                }
                $value = substr($value, 1);
            }
            $values[] = $value;
        }
        fclose($stream);

        return [$values, $inputRows, $blankRows];
    }

    private function delimiter(string $header): string
    {
        $candidates = [',', ';', "\t"];
        $best = ',';
        $fields = 0;
        foreach ($candidates as $candidate) {
            $count = count(str_getcsv($header, $candidate, '"', ''));
            if ($count > $fields) {
                $best = $candidate;
                $fields = $count;
            }
        }

        return $best;
    }

    private function assertValidCsvStructure(string $csv, string $delimiter): void
    {
        $inQuotes = false;
        $atFieldStart = true;
        $afterQuote = false;
        $length = strlen($csv);

        for ($index = 0; $index < $length; $index++) {
            $character = $csv[$index];
            if ($inQuotes) {
                if ($character !== '"') {
                    continue;
                }
                if (($csv[$index + 1] ?? null) === '"') {
                    $index++;

                    continue;
                }
                $inQuotes = false;
                $afterQuote = true;

                continue;
            }

            if ($afterQuote) {
                if ($character === $delimiter) {
                    $afterQuote = false;
                    $atFieldStart = true;

                    continue;
                }
                if ($character === "\r" || $character === "\n") {
                    $afterQuote = false;
                    $atFieldStart = true;

                    continue;
                }
                if ($character === ' ' || ($character === "\t" && $delimiter !== "\t")) {
                    continue;
                }

                throw $this->invalid('csv', __('section-engine-audience::sync.errors.csv_malformed'));
            }

            if ($atFieldStart && $character === '"') {
                $inQuotes = true;
                $atFieldStart = false;

                continue;
            }
            if ($character === $delimiter || $character === "\r" || $character === "\n") {
                $atFieldStart = true;

                continue;
            }
            if ($character === '"') {
                throw $this->invalid('csv', __('section-engine-audience::sync.errors.csv_malformed'));
            }
            $atFieldStart = false;
        }

        if ($inQuotes) {
            throw $this->invalid('csv', __('section-engine-audience::sync.errors.csv_unterminated'));
        }
    }

    /** @param array<int, string> $values
     * @return array{array<int, string>, int, int}
     */
    private function normalize(array $values): array
    {
        $emails = [];
        $seen = [];
        $duplicateRows = 0;
        $invalidRows = 0;
        foreach ($values as $value) {
            $email = Contact::normalizeEmail($value);
            if (Validator::make(['email' => $email], ['email' => ['required', 'string', 'max:254', 'email:rfc']])->fails()) {
                $invalidRows++;

                continue;
            }
            if (isset($seen[$email])) {
                $duplicateRows++;

                continue;
            }
            $seen[$email] = true;
            $emails[] = $email;
        }

        return [$emails, $duplicateRows, $invalidRows];
    }

    private function invalid(string $field, string $message): ValidationException
    {
        return ValidationException::withMessages([$field => $message]);
    }
}
