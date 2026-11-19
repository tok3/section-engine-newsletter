<?php

namespace Tok3\SectionEngineAudience\Data;

use Carbon\CarbonImmutable;
use JsonException;
use Tok3\SectionEngineAudience\Enums\UnsubscribeSyncMode;

final readonly class UnsubscribeSyncInput
{
    /** @param array<int, string> $emails */
    public function __construct(
        public array $emails,
        public UnsubscribeSyncMode $mode,
        public ?CarbonImmutable $cutoff,
        public string $sourceNote,
        public int $inputRows,
        public int $validAddresses,
        public int $duplicateRows,
        public int $invalidRows,
        public int $blankRows,
        public ?string $previewToken = null,
        public bool $highImpactConfirmed = false,
    ) {}

    public function fingerprint(): string
    {
        $emails = $this->emails;
        sort($emails, SORT_STRING);

        try {
            $payload = json_encode([
                'emails' => $emails,
                'mode' => $this->mode->value,
                'cutoff' => $this->cutoff?->utc()->toIso8601String(),
                'source_note' => $this->sourceNote,
                'input_rows' => $this->inputRows,
                'valid_addresses' => $this->validAddresses,
                'duplicate_rows' => $this->duplicateRows,
                'invalid_rows' => $this->invalidRows,
                'blank_rows' => $this->blankRows,
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $payload = '';
        }

        return hash('sha256', $payload);
    }

    public function withPreviewToken(string $token, bool $highImpactConfirmed = false): self
    {
        return new self(
            emails: $this->emails,
            mode: $this->mode,
            cutoff: $this->cutoff,
            sourceNote: $this->sourceNote,
            inputRows: $this->inputRows,
            validAddresses: $this->validAddresses,
            duplicateRows: $this->duplicateRows,
            invalidRows: $this->invalidRows,
            blankRows: $this->blankRows,
            previewToken: $token,
            highImpactConfirmed: $highImpactConfirmed,
        );
    }
}
