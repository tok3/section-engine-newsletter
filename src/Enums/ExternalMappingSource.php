<?php

namespace Tok3\SectionEngineAudience\Enums;

enum ExternalMappingSource: string
{
    case Fixed = 'fixed';
    case ContactReference = 'contact_reference';
    case OfferKey = 'offer_key';
    case ListKey = 'list_key';
    case SourceTag = 'source_tag';
    case ClaimReference = 'claim_reference';
    case Email = 'email';
}
