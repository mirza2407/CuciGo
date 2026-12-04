@props(['title'])
<div {{ $attributes->class(['empty']) }}>
    <x-icon name="inbox" />
    <p class="mt-1 font-bold">{{ $title }}</p>
    @if ($slot->isNotEmpty())<div class="mt-2">{{ $slot }}</div>@endif
</div>
