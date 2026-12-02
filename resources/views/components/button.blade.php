@props(['variant'=>'primary','type'=>'button','size'=>'normal','icon'=>null,'label'=>null])
<button {{ $attributes->merge(['type'=>$type,'class'=>'button button-'.$variant.($size==='small'?' button-small':'')]) }}>
    @if($icon)<span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>@endif
    <span class="button-label">{{ $label ?? $slot }}</span>
</button>
