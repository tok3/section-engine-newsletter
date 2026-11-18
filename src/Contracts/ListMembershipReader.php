<?php

namespace Tok3\SectionEngineAudience\Contracts;

use Carbon\CarbonImmutable;
use Tok3\SectionEngineAudience\Data\ListMembership;
use Tok3\SectionEngineAudience\Models\NewsletterList;

interface ListMembershipReader
{
    /** @return iterable<ListMembership> */
    public function confirmed(NewsletterList $list, ?CarbonImmutable $confirmedBefore = null): iterable;
}
