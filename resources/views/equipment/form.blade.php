<x-layout :title="$equipment->exists ? 'Edit equipment' : 'Add equipment'" narrow>
    <x-slot:back><a href="{{ route('equipment.index') }}"><x-icon name="back" /> Equipment</a></x-slot>
    <section class="panel">
        <form method="post" action="{{ $equipment->exists ? route('equipment.update', $equipment) : route('equipment.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($equipment->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="span-all"><label for="name">Name</label><input id="name" name="name" maxlength="150" value="{{ old('name', $equipment->name) }}" required @error('name') aria-invalid="true" @enderror></div>
                <div>
                    <label for="category">Category</label><input id="category" name="category" maxlength="60" list="categories" value="{{ old('category', $equipment->category) }}" required @error('category') aria-invalid="true" @enderror>
                    <datalist id="categories">@foreach ($categories as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
                </div>
                <div><label for="quantity">Total units</label><input id="quantity" name="quantity" type="number" min="1" max="9999" value="{{ old('quantity', $equipment->quantity) }}" required @error('quantity') aria-invalid="true" @enderror></div>
                <div class="span-all"><label for="description">Description <span class="muted">(optional)</span></label><textarea id="description" name="description" rows="3" maxlength="500">{{ old('description', $equipment->description) }}</textarea></div>
                <div class="span-all picture-field">
                    <img id="image_preview" class="equipment-image" src="{{ $equipment->imageUrl() }}" alt="Picture preview" @if (! $equipment->image_path) hidden @endif>
                    <div>
                        <label for="image">Picture <span class="muted">(optional)</span></label>
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-preview="image_preview" aria-describedby="image_hint" @error('image') aria-invalid="true" @enderror>
                        <small id="image_hint" class="field-hint">JPG, PNG or WebP, up to 2 MB.</small>
                        @if ($equipment->image_path)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current picture</label>@endif
                    </div>
                </div>
                <div class="span-all"><input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $equipment->is_active))> Offer this equipment to students</label></div>
            </div>
            <div class="form-footer"><a class="button secondary" href="{{ route('equipment.index') }}">Cancel</a><button class="button" type="submit">{{ $equipment->exists ? 'Save changes' : 'Add equipment' }}</button></div>
        </form>
    </section>
    @if ($equipment->exists)
        <section class="panel">
            @if ($deletable)
                <form class="danger-row" method="post" action="{{ route('equipment.destroy', $equipment) }}" data-confirm="Delete {{ $equipment->name }}?" data-confirm-text="It has never been requested. This cannot be undone." data-confirm-danger>
                    @csrf
                    @method('DELETE')
                    <div><h2>Delete equipment</h2><p class="muted">Use this for items added by mistake.</p></div>
                    <button class="button danger-outline" type="submit">Delete</button>
                </form>
            @else
                <p class="muted">This equipment has borrowing history, so it cannot be deleted. To withdraw it, untick &ldquo;Offer this equipment to students&rdquo;.</p>
            @endif
        </section>
    @endif
</x-layout>
