<?php

namespace Tok3\SectionEngineAudience\Enums;

enum ExternalRedirectMode: string
{
    case Anonymous = 'anonymous';
    case Parameterized = 'parameterized';
}
