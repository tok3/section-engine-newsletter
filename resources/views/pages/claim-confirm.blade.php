<section aria-labelledby="audience-claim-confirm-title">
    <h1 id="audience-claim-confirm-title">{{ $title }}</h1>
    <p>{{ $text }}</p>
    <form method="post" action="{{ route('section-engine-audience.claim.confirm', ['claim' => $claim, 'verifier' => $verifier]) }}">
        @csrf
        <button type="submit">{{ $buttonText }}</button>
    </form>
</section>
