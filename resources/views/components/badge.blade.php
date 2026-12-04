@props(['tone' => 'neutral'])
<span {{ $attributes->class(['badge', $tone]) }}>{{ $slot }}</span>
