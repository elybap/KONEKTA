@props(['user', 'size' => 54])
<div {{ $attributes->merge(['class' => 'student-avatar']) }} style="width:{{ (int) $size }}px;height:{{ (int) $size }}px">
    @if($user->profile_picture && Storage::disk('public')->exists($user->profile_picture))
        <img src="{{ Storage::disk('public')->url($user->profile_picture) }}" alt="{{ $user->name }}" loading="lazy">
    @else
        <span>{{ $user->initials() }}</span>
    @endif
</div>
