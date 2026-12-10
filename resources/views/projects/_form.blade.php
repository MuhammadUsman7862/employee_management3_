<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $project->name) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select" required>
            @foreach (\App\Models\Project::STATUSES as $status)
                <option value="{{ $status }}" @selected(old('status', $project->status ?? 'planned') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Start date</label>
        <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">End date</label>
        <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}">
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control">{{ old('description', $project->description) }}</textarea>
    </div>
</div>
