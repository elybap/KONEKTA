@props(['tab','tone'=>''])
<article {{ $attributes->merge(['class'=>'ticket '.$tone]) }}>
    <span class="spine-tab" aria-hidden="true"></span>
    <span class="category-chip">{{ $tab }}</span>
    {{ $slot }}
</article>
