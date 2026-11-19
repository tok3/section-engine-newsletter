<?php

namespace Tok3\SectionEngineAudience\Services;

use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tok3\SectionEngine\Support\SectionEngineAccess;
use Tok3\SectionEngineAudience\Data\ListMembership;
use Tok3\SectionEngineAudience\Enums\ListExportScope;
use Tok3\SectionEngineAudience\Models\NewsletterList;

final readonly class ListExport
{
    public function __construct(
        private ListAudience $audience,
        private SectionEngineAccess $access,
    ) {}

    public function stream(NewsletterList $list, ListExportScope $scope = ListExportScope::Confirmed): StreamedResponse
    {
        abort_unless($this->access->allows(), 403);
        $key = Str::slug($list->key, '-');
        $filename = 'audience-list-'.($key !== '' ? $key : 'export').'-'.$scope->value.'.csv';

        return response()->streamDownload(function () use ($list, $scope): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'email', '_audience_email_formula_escaped', 'status', 'requested_at', 'confirmed_at', 'unsubscribed_at', 'source_tag',
                'source_page_id', 'source_url', 'locale', 'contact_reference',
                'subscription_reference', 'proof_references', 'unsubscribe_url',
            ], ',', '"', '');

            $memberships = $scope === ListExportScope::Confirmed
                ? $this->audience->confirmed($list)
                : $this->audience->all($list);
            foreach ($memberships as $membership) {
                fputcsv($stream, $this->row($membership), ',', '"', '');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<int, string> */
    private function row(ListMembership $membership): array
    {
        [$email, $emailEscaped] = $this->safeEmail($membership->email);

        return [
            $email,
            $emailEscaped ? '1' : '0',
            ...array_map($this->safe(...), [
                $membership->status->value,
                $membership->requestedAt->toIso8601String(),
                $membership->confirmedAt?->toIso8601String() ?? '',
                $membership->unsubscribedAt?->toIso8601String() ?? '',
                $membership->sourceTag ?? '',
                $membership->sourcePageId === null ? '' : (string) $membership->sourcePageId,
                $membership->sourceUrl ?? '',
                $membership->locale,
                $membership->contactReference,
                $membership->subscriptionReference,
                implode(';', $membership->proofReferences),
                $membership->unsubscribeUrl,
            ]),
        ];
    }

    /** @return array{string, bool} */
    private function safeEmail(string $email): array
    {
        return preg_match('/^[=+\-@]/u', $email) === 1
            ? ["'".$email, true]
            : [$email, false];
    }

    private function safe(string $value): string
    {
        $candidate = ltrim($value, " \t\r\n");

        return $candidate !== '' && preg_match('/^[=+\-@]/u', $candidate) === 1
            ? "'".$value
            : $value;
    }
}
