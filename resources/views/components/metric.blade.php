@props(['label','value','icon','href' => null])
@if ($href)<a href="{{ $href }}" {{ $attributes->class(['panel metric-card']) }}>
@else<div {{ $attributes->class(['panel metric-card']) }}>@endif
    <span class="micro">{{ $label }}</span>
    <span class="icon-frame"><x-icon :name="$icon" /></span>
    <strong>{{ $value }}</strong>
@if ($href)</a>@else</div>@endif
