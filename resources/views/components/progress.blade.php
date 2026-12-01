@props(['value' => 0, 'max' => 100, 'tone' => null, 'showLabel' => false])

@php
    $percent = (float) $value;
    $width = max(0, min(100, $percent));
    $toneClass = $tone ? 'progress-'.$tone : '';
@endphp

<div {{ $attributes->merge(['class' => 'progress-line']) }}>
    <div class="progress-track" role="progressbar" aria-valuenow="{{ round($percent, 1) }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-fill {{ $toneClass }}" style="width: {{ $width }}%"></div>
    </div>
    @if($showLabel)
        <span class="progress-value">{{ number_format($percent, 1, ',', '.') }}%</span>
    @endif
</div>
