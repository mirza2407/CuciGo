@props(['title','description' => null])
<div {{ $attributes->class(['page-heading']) }}>
    <div>
        <h1>{{ $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="actions">{{ $slot }}</div>@endif
</div>
