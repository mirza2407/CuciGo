@props(['size' => 31])
<span {{ $attributes->class(['brand']) }}>
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" aria-hidden="true" fill="none">
        <rect x="1" y="1" width="30" height="30" rx="9" fill="#546751" stroke="#f3f1e5" stroke-width="1"/>
        <path d="M22.6 10.6a8.2 8.2 0 1 0 0 10.8" stroke="#f3f1e5" stroke-width="3.1" stroke-linecap="round"/>
        <path d="M16.2 12.6c2.9 1.3 4.1 3.8 3.4 6.8-3.2.3-5.6-1.7-6-4.9.9-1.1 1.7-1.7 2.6-1.9z" fill="#9fad96"/>
    </svg>
    <span>CuciGo</span>
</span>
