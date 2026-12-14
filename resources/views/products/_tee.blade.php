@php
    $palette = [
        'red' => ['#D3262B', '#F4EFE0'],
        'green' => ['#1E8A4A', '#F4EFE0'],
        'indigo' => ['#2F2E85', '#F4EFE0'],
        'orange' => ['#F29A1F', '#1B1B1B'],
        'yellow' => ['#F7C531', '#1B1B1B'],
        'silver' => ['#B8B9BE', '#1B1B1B'],
    ];
    $colors = $palette[$tone ?? 'silver'] ?? $palette['silver'];
@endphp

<svg class="tee {{ $class ?? '' }}" viewBox="0 0 240 220" aria-hidden="true" focusable="false">
    <ellipse cx="120" cy="206" rx="70" ry="8" fill="#1B1B1B" opacity="0.18"/>
    <path d="M84 28 L66 36 L30 64 L52 100 L72 88 L72 196 Q72 202 78 202 L162 202 Q168 202 168 196 L168 88 L188 100 L210 64 L174 36 L156 28 Q148 44 120 44 Q92 44 84 28 Z"
          fill="{{ $colors[0] }}" stroke="#1B1B1B" stroke-width="4" stroke-linejoin="round"/>
    <path d="M84 28 Q120 54 156 28" fill="none" stroke="#1B1B1B" stroke-width="4"/>
    <text x="120" y="130" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="26" font-weight="800" letter-spacing="2" fill="{{ $colors[1] }}">TOKO</text>
    <text x="120" y="158" text-anchor="middle" font-family="Barlow Condensed, Arial Narrow, sans-serif"
          font-size="26" font-weight="800" letter-spacing="2" fill="{{ $colors[1] }}">BAJU</text>
</svg>
