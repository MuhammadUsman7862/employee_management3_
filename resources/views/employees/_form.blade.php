<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">First name</label>
        <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $employee->first_name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Last name</label>
        <input type="text" name="last_name" class="form-control" value="{{ old('last_name', $employee->last_name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Date of birth</label>
        <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $employee->date_of_birth?->format('Y-m-d')) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Hire date</label>
        <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Salary</label>
        <input type="number" step="0.01" min="0" name="salary" class="form-control" value="{{ old('salary', $employee->salary) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Department</label>
        <select name="department_id" class="form-select" required>
            <option value="">Select department</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected(old('department_id', $employee->department_id) == $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Designation</label>
        <select name="designation_id" class="form-select" required>
            <option value="">Select designation</option>
            @foreach ($designations as $designation)
                <option value="{{ $designation->id }}" @selected(old('designation_id', $employee->designation_id) == $designation->id)>{{ $designation->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Employment status</label>
        <select name="employment_status" class="form-select">
            @foreach (\App\Models\Employee::EMPLOYMENT_STATUSES as $status)
                <option value="{{ $status }}" @selected(old('employment_status', $employee->employment_status ?? 'active') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Address</label>
        <textarea name="address" rows="2" class="form-control">{{ old('address', $employee->address) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                   @checked(old('is_active', $employee->exists ? $employee->is_active : true))>
            <label for="is_active" class="form-check-label">Account enabled</label>
        </div>
    </div>
</div>
