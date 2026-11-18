<?php

namespace Tok3\SectionEngineAudience\Http\Controllers;

use Symfony\Component\HttpFoundation\StreamedResponse;
use Tok3\SectionEngineAudience\Models\NewsletterList;
use Tok3\SectionEngineAudience\Services\ListExport;

final class ListExportController
{
    public function __invoke(NewsletterList $list, ListExport $export): StreamedResponse
    {
        return $export->stream($list);
    }
}
