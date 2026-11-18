<?php

namespace Tok3\SectionEngineAudience\Enums;

enum DeliveryType: string
{
    case PrivateFile = 'private_file';
    case InternalRedirect = 'internal_redirect';
    case ExternalRedirect = 'external_redirect';
}
