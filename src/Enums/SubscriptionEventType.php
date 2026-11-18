<?php

namespace Tok3\SectionEngineAudience\Enums;

enum SubscriptionEventType: string
{
    case Requested = 'requested';
    case ConfirmationSent = 'confirmation_sent';
    case Confirmed = 'confirmed';
    case Unsubscribed = 'unsubscribed';
    case UnsubscribedViaSync = 'unsubscribed_via_sync';
    case ResubscribeRequested = 'resubscribe_requested';
    case AdminAction = 'admin_action';
}
