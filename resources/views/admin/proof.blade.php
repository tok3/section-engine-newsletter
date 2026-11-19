<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('section-engine-audience::proof.title') }}</title>
    <style>
        :root { color-scheme: light dark; }
        body { max-width: 70rem; margin: 0 auto; padding: 2rem; font: 16px/1.5 system-ui, sans-serif; color: CanvasText; background: Canvas; }
        .sea-audience-proof-print { margin-block-end: 1.5rem; padding: .65rem 1rem; color: ButtonText; background: ButtonFace; border: 1px solid ButtonBorder; border-radius: .4rem; font: inherit; cursor: pointer; }
        @media print { body { max-width: none; padding: 0; } .sea-audience-proof-print { display: none; } }
    </style>
</head>
<body>
    <button class="sea-audience-proof-print" type="button" onclick="window.print()">{{ __('section-engine-audience::proof.print') }}</button>
    <main>@include('section-engine-audience::admin.proof-content')</main>
</body>
</html>
