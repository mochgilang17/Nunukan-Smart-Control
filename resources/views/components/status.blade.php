@props(['status' => 'planned', 'label' => null])

@php
    $labels = [
        'completed' => 'Selesai',
        'running' => 'Berjalan',
        'late' => 'Terlambat',
        'planned' => 'Direncanakan',
        'cancelled' => 'Dibatalkan',
        'excellent' => 'Excellent',
        'very_good' => 'Very Good',
        'good' => 'Good',
        'needs_improvement' => 'Needs Improvement',
        'poor' => 'Poor',
        'not_rated' => 'Belum Dinilai',
    ];
    $classes = [
        'completed' => 'status-done',
        'running' => 'status-running',
        'late' => 'status-late',
        'planned' => 'status-planned',
        'cancelled' => 'status-cancelled',
        'excellent' => 'sps-excellent',
        'very_good' => 'sps-very-good',
        'good' => 'sps-good',
        'needs_improvement' => 'sps-needs-improvement',
        'poor' => 'sps-poor',
        'not_rated' => 'sps-unrated',
    ];
    $label = $label ?: ($labels[$status] ?? ucfirst($status));
@endphp

<span class="status-badge {{ $classes[$status] ?? 'status-planned' }}">{{ $label }}</span>
