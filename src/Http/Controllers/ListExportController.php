<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tok3\SectionEngineAudience\Enums\ListExportScope;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Services\ListExport;

final class ListExportController
{
    public function __invoke(Request $request, NewsletterList $list, ListExport $export): StreamedResponse
    {
        $scope = ListExportScope::tryFrom((string) $request->query('scope', ListExportScope::Confirmed->value));
        abort_if($scope === null, 404);

        return $export->stream($list, $scope);
    }
}
