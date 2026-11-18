<?php

namespace Tok3\SectionEngineAudience\Contracts;

use Symfony\Component\HttpFoundation\Response;
use Tok3\SectionEngineAudience\Models\AccessGrant;

interface DeliveryDriver
{
    public function response(AccessGrant $grant): Response;
}
