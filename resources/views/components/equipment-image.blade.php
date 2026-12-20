@props(['item'])
{{-- Nama peralatan sentiasa tertulis di sebelah, jadi alt dibiarkan kosong. --}}
@if ($item->image_path)
    <img {{ $attributes->class('equipment-image') }} src="{{ $item->imageUrl() }}" alt="" loading="lazy">
@else
    <span {{ $attributes->class('equipment-image placeholder') }}><x-equipment-icon :category="$item->category" /></span>
@endif
