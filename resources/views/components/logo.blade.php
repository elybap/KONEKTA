@props(['variant'=>'full','tone'=>'dark','size'=>'regular'])
@php
    $wordmark = $tone === 'light' ? 'logo-wordmark-light.svg' : 'logo-wordmark-dark.svg';
@endphp
<span {{ $attributes->merge(['class' => 'brand-logo brand-logo-'.$size.' brand-logo-'.$variant.' brand-logo-'.$tone]) }} aria-label="KONEKTA">
    @if($variant !== 'wordmark')
        <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" class="brand-mark">
    @endif
    @if($variant !== 'mark')
        <img src="{{ asset('images/brand/'.$wordmark) }}" alt="KONEKTA" class="brand-wordmark">
    @else
        <span class="sr-only">KONEKTA</span>
    @endif
</span>
