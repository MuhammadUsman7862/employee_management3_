<div class="mb-3">
    <label class="form-label">Title</label>
    <input type="text" name="title" class="form-control" value="{{ old('title', $designation->title) }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Level (1 to 10)</label>
    <input type="number" name="level" min="1" max="10" class="form-control" value="{{ old('level', $designation->level ?? 1) }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Description</label>
    <textarea name="description" rows="3" class="form-control">{{ old('description', $designation->description) }}</textarea>
</div>
