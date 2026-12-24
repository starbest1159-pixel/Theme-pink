@props(['tone' => 'mute'])
<span {{ $attributes->merge(['class' => 'chip chip-'.$tone]) }}>{{ $slot }}</span>
