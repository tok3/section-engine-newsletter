<?php

namespace Tok3\SectionEngineAudience\Services;

use Tok3\SectionEngineAudience\Data\UnsubscribeSyncInput;
use Tok3\SectionEngineAudience\Models\NewsletterList;

final class UnsubscribeSyncPreviewToken
{
    /** @param array<int, int> $candidateIds */
    public function issue(NewsletterList $list, UnsubscribeSyncInput $input, array $candidateIds): string
    {
        $scope = $this->scope($list, $input);

        return $scope.'.'.$this->candidateSignature($scope, $candidateIds);
    }

    public function matchesScope(NewsletterList $list, UnsubscribeSyncInput $input, string $token): bool
    {
        [$scope] = $this->parts($token);

        return $scope !== '' && hash_equals($this->scope($list, $input), $scope);
    }

    /** @param array<int, int> $candidateIds */
    public function matchesCandidates(string $token, array $candidateIds): bool
    {
        [$scope, $signature] = $this->parts($token);

        return $scope !== '' && $signature !== '' && hash_equals($this->candidateSignature($scope, $candidateIds), $signature);
    }

    private function scope(NewsletterList $list, UnsubscribeSyncInput $input): string
    {
        return hash_hmac('sha256', $list->getKey().'|'.$input->fingerprint(), (string) config('app.key'));
    }

    /** @param array<int, int> $candidateIds */
    private function candidateSignature(string $scope, array $candidateIds): string
    {
        sort($candidateIds, SORT_NUMERIC);

        return hash_hmac('sha256', $scope.'|'.implode(',', $candidateIds), (string) config('app.key'));
    }

    /** @return array{string, string} */
    private function parts(string $token): array
    {
        $parts = explode('.', $token, 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
