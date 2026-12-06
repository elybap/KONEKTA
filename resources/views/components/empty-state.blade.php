@props(['title'=>'Nothing here yet','message'=>'Try adjusting your search or return later.','icon'=>'search_off'])
<div {{ $attributes->merge(['class'=>'empty-state']) }}>
    <div><span class="material-symbols-outlined" style="font-size:42px;color:var(--status-lime)" aria-hidden="true">{{ $icon }}</span><h3>{{ $title }}</h3><p>{{ $message }}</p>{{ $slot }}</div>
</div>
