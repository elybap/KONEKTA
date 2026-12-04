@props(['variant'=>'full','tone'=>'dark','size'=>'regular'])
<span {{ $attributes->merge(['class' => 'brand-logo brand-logo-'.$size.' brand-logo-'.$variant.' brand-logo-'.$tone]) }} aria-label="KONEKTA">
    @if($variant !== 'wordmark')
        <span class="brand-mark-frame">
            <img
                src="{{ asset('images/brand/logo-mark-1x.png') }}"
                srcset="{{ asset('images/brand/logo-mark-1x.png') }} 1x, {{ asset('images/brand/logo-mark-2x.png') }} 2x, {{ asset('images/brand/logo-mark-3x.png') }} 3x"
                alt="KONEKTA"
                width="150"
                height="109"
                decoding="async"
                class="brand-mark"
            >
        </span>
    @endif
    @if($variant !== 'mark')
        <span class="brand-wordmark" aria-label="KONEKTA">
            <span class="brand-konek {{ $tone === 'light' ? 'brand-konek-light' : 'brand-konek-dark' }}">KONEK</span><span class="brand-ta">TA</span>
        </span>
    @endif
</span>
