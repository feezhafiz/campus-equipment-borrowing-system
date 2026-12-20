@props(['category'])
@php
    $icon = match (strtolower($category)) {
        'presentation' => 'projector',
        'photography', 'video' => 'camera',
        'audio' => 'speaker',
        'computing' => 'laptop',
        'accessories' => 'plug',
        default => 'box',
    };
@endphp
<span class="equipment-icon"><x-icon :name="$icon" /></span>
