@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null])

<div class="empty-state">
    <div class="empty-icon"><x-icon :name="$icon" :size="22" /></div>
    <p class="empty-title">{{ $title }}</p>
    @if($text)
        <p class="empty-text">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
