<?php

namespace Tok3\SectionEngineAudience\Support;

final class PublicAppUrl
{
    /** @param array<string, mixed> $parameters */
    public function route(string $name, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($name, $parameters, absolute: false);
    }
}
