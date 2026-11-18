<?php

namespace Tok3\SectionEngineAudience\Enums;

enum DeliveryStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
