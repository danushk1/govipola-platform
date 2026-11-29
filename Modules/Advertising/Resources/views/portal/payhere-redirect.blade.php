@extends('ad::layouts.portal')

@section('title', 'Redirecting to PayHere')

@section('content')
<div class="ads-card" style="max-width:520px; margin:32px auto; text-align:center;">
    <h1 style="margin-top:0;">Connecting to PayHere...</h1>
    <p style="color:var(--ads-muted);">Please wait while we securely redirect you to PayHere checkout.</p>
    <form method="POST" action="{{ $checkoutUrl }}" id="ads-payhere-form">
        @foreach ($params as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <button type="submit" class="ads-btn ads-btn-primary">Continue to PayHere</button>
    </form>
</div>
<script nonce="{{ $csp_nonce ?? '' }}">
    document.getElementById('ads-payhere-form').submit();
</script>
@endsection
