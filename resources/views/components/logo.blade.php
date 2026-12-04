@props(['variant'=>'full','tone'=>'dark','size'=>'regular'])
<span {{ $attributes->merge(['class' => 'brand-logo brand-logo-'.$size.' brand-logo-'.$variant.' brand-logo-'.$tone]) }} aria-label="KONEKTA">
    @if($variant !== 'wordmark')
        @if($size === 'small')
            <img src="{{ asset('images/brand/logo-mark-simple.svg') }}" alt="" class="brand-mark brand-mark-simple">
        @else
            <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" class="brand-mark">
        @endif
    @endif
    @if($variant !== 'mark')
        <span class="brand-wordmark" aria-label="KONEKTA">
            <span class="brand-konek {{ $tone === 'light' ? 'brand-konek-light' : 'brand-konek-dark' }}">KONEK</span><span class="brand-ta">TA</span>
        </span>
    @else
        <span class="sr-only">KONEKTA</span>
    @endif
</span>
