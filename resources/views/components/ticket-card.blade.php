@props(['tab','tone'=>''])
<article {{ $attributes->merge(['class'=>'ticket '.$tone]) }}>
    <span class="spine-tab">{{ $tab }}</span>
    {{ $slot }}
</article>
