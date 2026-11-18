<?php

namespace Tok3\SectionEngineAudience\Enums;

enum UnsubscribeSyncMode: string
{
    case UnsubscribeSupplied = 'unsubscribe_supplied';
    case KeepSupplied = 'keep_supplied';
}
