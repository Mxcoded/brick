@php
    $editing = isset($nearbyPlace);
    $branches = \Modules\Website\Models\NearbyPlace::BRANCHES;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="branch" class="form-label">Branch</label>
        <select class="form-select @error('branch') is-invalid @enderror" id="branch" name="branch" required>
            @foreach ($branches as $value => $label)
                <option value="{{ $value }}" {{ old('branch', $nearbyPlace->branch ?? 'primary') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('branch')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label for="name" class="form-label">Place name</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
            value="{{ old('name', $nearbyPlace->name ?? '') }}" required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label for="distance" class="form-label">Distance</label>
        <input type="text" class="form-control @error('distance') is-invalid @enderror" id="distance" name="distance"
            value="{{ old('distance', $nearbyPlace->distance ?? '') }}" placeholder="e.g. 1.2">
        @error('distance')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label for="unit" class="form-label">Unit</label>
        <input type="text" class="form-control @error('unit') is-invalid @enderror" id="unit" name="unit"
            value="{{ old('unit', $nearbyPlace->unit ?? '') }}" placeholder="e.g. km or minutes">
        @error('unit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label for="sort_order" class="form-label">Sort order</label>
        <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror" id="sort_order"
            name="sort_order" value="{{ old('sort_order', $nearbyPlace->sort_order ?? 0) }}">
        @error('sort_order')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <label for="map_url" class="form-label">Map URL (optional)</label>
        <input type="url" class="form-control @error('map_url') is-invalid @enderror" id="map_url" name="map_url"
            value="{{ old('map_url', $nearbyPlace->map_url ?? '') }}" placeholder="https://maps.example.com/...">
        @error('map_url')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add nearby place' }}</button>
    <a href="{{ route('website.admin.nearby-places.index') }}" class="btn btn-secondary">Cancel</a>
</div>
