@props(['tab','tone'=>''])
<article {{ $attributes->merge(['class'=>'ticket '.$tone]) }}>
    <span class="category-chip">{{ $tab }}</span>
    {{ $slot }}
</article>
