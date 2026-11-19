<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta name="robots" content="{{ $seo['robots'] }}">
    <title>{{ $seo['title'] }}</title>
    {!! $page->custom_head_code !!}
</head>
<body data-test-theme-layout>
    <main>{!! $content !!}</main>
</body>
</html>
