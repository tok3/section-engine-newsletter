<?php

namespace Tok3\SectionEngineAudience\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class MailMessage extends Component
{
    public function __construct(
        public readonly ?string $brandName = null,
        public readonly ?string $logoUrl = null,
        public readonly ?int $logoWidth = null,
        public readonly ?string $accentColor = null,
    ) {}

    public function render(): View
    {
        return view('section-engine-audience::components.mail-message');
    }
}
