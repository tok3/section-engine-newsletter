<?php

namespace Tok3\SectionEngineAudience\Enums;

enum ClaimStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Fulfilled = 'fulfilled';
    case Failed = 'failed';
    case Expired = 'expired';
}
