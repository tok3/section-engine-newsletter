<section aria-labelledby="audience-claim-result-title">
    <h1 id="audience-claim-result-title">{{ $title }}</h1>
    <p>{{ $message }}</p>
    @if($accessUrl)
        <p><a href="{{ $accessUrl }}">{{ $buttonText }}</a></p>
    @endif
</section>
