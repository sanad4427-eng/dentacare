<div class="grid-2">
    <div>
        <label for="name">Service name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $service->name) }}" required>
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="price">Price (LYD)</label>
        <input type="number" step="0.01" min="0" id="price" name="price" value="{{ old('price', $service->price) }}" required>
        @error('price') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>
<input type="hidden" name="is_active" value="0">
<label style="font-weight:normal">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))> Active (can be booked)
</label>

<div style="margin-top:20px">
    <button type="submit" class="btn">Save</button>
    <a href="{{ route('admin.services.index') }}" class="btn secondary">Cancel</a>
</div>
