@props(['type'=>'resource','id'=>null,'count'=>0,'loved'=>false,'disabled'=>false,'label'=>null])
@if(!auth()->check())
<form method="GET" action="{{ route('login') }}" class="heart-form">
    <button type="submit" class="heart-button {{ $loved?'is-loved':'' }}" aria-pressed="false" aria-label="Login to love this" @disabled($disabled)>
        <span class="material-symbols-outlined" aria-hidden="true">favorite</span><span class="heart-count">{{ $count }}</span>
    </button>
</form>
@else
<form method="POST" action="{{ route('loves.toggle') }}" class="heart-form love-toggle-form" data-lovable-type="{{ $type }}" data-lovable-id="{{ $id }}">
    @csrf
    <input type="hidden" name="lovable_type" value="{{ $type }}">
    <input type="hidden" name="lovable_id" value="{{ $id }}">
    <button type="submit" class="heart-button {{ $loved?'is-loved':'' }}" aria-pressed="{{ $loved?'true':'false' }}" aria-label="{{ $label ?? ($loved?'Remove love':'Love this') }}" @disabled($disabled)>
        <span class="material-symbols-outlined" aria-hidden="true">favorite</span><span class="heart-count">{{ $count }}</span>
    </button>
</form>
@endif
