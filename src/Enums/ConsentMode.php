<?php

namespace Tok3\SectionEngineAudience\Enums;

enum ConsentMode: string
{
    case ListRequired = 'list_required';
    case ListOptional = 'list_optional';
    case NoList = 'no_list';
}
