@props(['type'=>'resource','id'=>null,'count'=>0,'loved'=>false,'disabled'=>false,'label'=>null,'ownerId'=>null])
<form method="POST" action="{{ route('loves.toggle') }}" class="heart-form love-toggle-form" data-lovable-type="{{ $type }}" data-lovable-id="{{ $id }}" data-owner-id="{{ $ownerId ?? ($type === 'profile' ? $id : '') }}" data-authenticated="{{ auth()->check() ? 'true' : 'false' }}" data-login-url="{{ route('login') }}" data-resend-url="{{ route('verification.send') }}">
    @csrf
    <input type="hidden" name="lovable_type" value="{{ $type }}">
    <input type="hidden" name="lovable_id" value="{{ $id }}">
    <button type="submit" class="heart-button {{ $loved?'is-loved':'' }}" aria-pressed="{{ $loved?'true':'false' }}" aria-label="{{ $label ?? ($loved?'Remove love':'Love this') }}" @disabled($disabled)>
        <span class="material-symbols-outlined" aria-hidden="true">favorite</span><span class="heart-count">{{ $count }}</span>
    </button>
</form>
