@php
    $isEdit = isset($maintenanceLog) && $maintenanceLog;
    $selectedLocations = old('location_ids', $isEdit ? $maintenanceLog->jobLocations->pluck('maintenance_location_id')->all() : []);
    $selectedLocations = array_map('intval', (array) $selectedLocations);
    $locationStatuses = $isEdit
        ? $maintenanceLog->jobLocations->mapWithKeys(fn ($item) => [$item->maintenance_location_id => $item->status])->all()
        : [];
    $locationNotes = $isEdit
        ? $maintenanceLog->jobLocations->mapWithKeys(fn ($item) => [$item->maintenance_location_id => $item->notes])->all()
        : [];
    $locationCompletedDates = $isEdit
        ? $maintenanceLog->jobLocations->mapWithKeys(fn ($item) => [$item->maintenance_location_id => $item->completed_date?->format('Y-m-d')])->all()
        : [];
    $currentBranch = old('branch', $isEdit ? $maintenanceLog->branch : 'primary');
@endphp

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Branch <span class="text-danger">*</span></label>
                    <select name="branch" id="jobBranch" class="form-select" required>
                        @foreach ($branches as $key => $label)
                            <option value="{{ $key }}" @selected($currentBranch === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department <span class="text-danger">*</span></label>
                    <select name="department" class="form-select" required>
                        <option value="">-- Select Department --</option>
                        @foreach (\Modules\Maintenance\Models\MaintenanceLog::DEPARTMENTS as $key => $label)
                            <option value="{{ $key }}" @selected(old('department', $isEdit ? $maintenanceLog->department : '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Urgency <span class="text-danger">*</span></label>
                    <select name="urgency" class="form-select @error('urgency') is-invalid @enderror" required>
                        <option value="">-- Select Urgency --</option>
                        @foreach ($urgencies as $key => $label)
                            <option value="{{ $key }}" @selected(old('urgency', $isEdit ? $maintenanceLog->urgency : '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('urgency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $isEdit ? $maintenanceLog->status : 'new') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="alert alert-light border small mb-3">
                @foreach ($urgencies as $key => $label)
                    <div><strong>{{ $label }}:</strong> {{ $urgencyDefinitions[$key] ?? '' }}</div>
                @endforeach
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Assigned to</label>
                    <select name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
                        <option value="">Unassigned</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) old('assigned_to', $isEdit ? $maintenanceLog->assigned_to : '') === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                    @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Critical jobs cannot be saved unassigned.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Expected completion date</label>
                    <input type="date" name="expected_completion_date" class="form-control @error('expected_completion_date') is-invalid @enderror"
                        value="{{ old('expected_completion_date', $isEdit ? $maintenanceLog->expected_completion_date?->format('Y-m-d') : '') }}">
                    @error('expected_completion_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Required for Urgent jobs; optional for Critical/Normal until prioritised.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Reported date &amp; time <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="complaint_datetime" class="form-control" required
                        value="{{ old('complaint_datetime', $isEdit && $maintenanceLog->complaint_datetime ? $maintenanceLog->complaint_datetime->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Pending maintenance job / complaint <span class="text-danger">*</span></label>
                <textarea name="nature_of_complaint" class="form-control" rows="3" required>{{ old('nature_of_complaint', $isEdit ? $maintenanceLog->nature_of_complaint : '') }}</textarea>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Lodged by <span class="text-danger">*</span></label>
                    <input type="text" name="lodged_by" class="form-control" value="{{ old('lodged_by', $isEdit ? $maintenanceLog->lodged_by : Auth::user()->name) }}" required maxlength="100">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Received by</label>
                    <input type="text" name="received_by" class="form-control" value="{{ old('received_by', $isEdit ? $maintenanceLog->received_by : Auth::user()->name) }}" maxlength="100">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Completed date</label>
                    <input type="date" name="completion_date" class="form-control" value="{{ old('completion_date', $isEdit ? $maintenanceLog->completion_date?->format('Y-m-d') : '') }}">
                </div>
            </div>

            <div class="card border mb-3">
                <div class="card-header bg-light fw-semibold d-flex justify-content-between align-items-center">
                    <span>Locations <span class="text-danger">*</span></span>
                    <a href="{{ route('maintenance.locations.index') }}" class="small">Manage locations</a>
                </div>
                <div class="card-body p-0">
                    @if ($locations->isEmpty())
                        <p class="text-muted p-3 mb-0">No locations configured. Add locations first.</p>
                    @else
                        <div class="table-responsive" style="max-height: 320px;">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:36px;"></th>
                                        <th>Location</th>
                                        <th style="width:190px;">Location status</th>
                                        <th style="width:150px;">Completed date</th>
                                        <th>Location note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($locations as $location)
                                        @php
                                            $checked = in_array($location->id, $selectedLocations, true) || (string) old('location_id_'.$location->id) === (string) $location->id;
                                            $locStatus = old('location_statuses.'.$location->id, $locationStatuses[$location->id] ?? 'new');
                                            $locCompleted = old('location_completed_dates.'.$location->id, $locationCompletedDates[$location->id] ?? '');
                                            $locNote = old('location_notes.'.$location->id, $locationNotes[$location->id] ?? '');
                                        @endphp
                                        <tr data-branch="{{ $location->branch }}" class="location-row">
                                            <td>
                                                <input type="checkbox" class="form-check-input location-check" name="location_ids[]" value="{{ $location->id }}" @checked($checked)>
                                            </td>
                                            <td>
                                                <strong>{{ $location->name }}</strong>
                                                <small class="text-muted d-block">{{ $location->branch === 'primary' ? $branches[$location->branch] : ($branches[$location->branch] ?? $location->branch) }} &middot; {{ $location->type ? ucfirst(str_replace('_', ' ', $location->type)) : 'Location' }}</small>
                                            </td>
                                            <td>
                                                <select name="location_statuses[{{ $location->id }}]" class="form-select form-select-sm">
                                                    @foreach ($statuses as $key => $label)
                                                        <option value="{{ $key }}" @selected($locStatus === $key)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td><input type="date" name="location_completed_dates[{{ $location->id }}]" class="form-control form-control-sm" value="{{ $locCompleted }}"></td>
                                            <td><input type="text" name="location_notes[{{ $location->id }}]" class="form-control form-control-sm" value="{{ $locNote }}" maxlength="2000" placeholder="Optional location note"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Vendor</label>
                    <input type="text" name="vendor" class="form-control" value="{{ old('vendor', $isEdit ? $maintenanceLog->vendor : '') }}" maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Quotation reference</label>
                    <input type="text" name="quotation_reference" class="form-control" value="{{ old('quotation_reference', $isEdit ? $maintenanceLog->quotation_reference : '') }}" maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Affects room availability</label>
                    <div class="form-check form-switch mt-2">
                        <input type="hidden" name="affects_room_availability" value="0">
                        <input class="form-check-input" type="checkbox" name="affects_room_availability" value="1" id="affectsRoom"
                            @checked(old('affects_room_availability', $isEdit ? $maintenanceLog->affects_room_availability : false))>
                        <label class="form-check-label" for="affectsRoom">Flag this job for front-desk room warning</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Room / unit (if availability affected)</label>
                    <select name="room_unit_id" class="form-select">
                        <option value="">-- None --</option>
                        @foreach ($roomUnits as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('room_unit_id', $isEdit ? $maintenanceLog->room_unit_id : '') === (string) $unit->id)>
                                {{ $unit->room_number }} - {{ $unit->roomType?->name ?? 'Room' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Estimated cost (NGN)</label>
                    <input type="number" step="0.01" min="0" name="estimated_cost" class="form-control" value="{{ old('estimated_cost', $isEdit ? $maintenanceLog->estimated_cost : '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Quoted cost (NGN)</label>
                    <input type="number" step="0.01" min="0" name="quoted_cost" class="form-control" value="{{ old('quoted_cost', $isEdit ? $maintenanceLog->quoted_cost : '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Approved cost (NGN)</label>
                    <input type="number" step="0.01" min="0" name="approved_cost" class="form-control" value="{{ old('approved_cost', $isEdit ? $maintenanceLog->approved_cost : '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Actual cost (NGN)</label>
                    <input type="number" step="0.01" min="0" name="actual_cost" class="form-control" value="{{ old('actual_cost', $isEdit ? $maintenanceLog->actual_cost : '') }}">
                </div>
            </div>

            @if ($isEdit)
                <div class="mb-3">
                    <label class="form-label">Reason for urgency change <span class="text-muted small">(required if urgency changed)</span></label>
                    <input type="text" name="urgency_reason" class="form-control @error('urgency_reason') is-invalid @enderror" value="{{ old('urgency_reason') }}" maxlength="1000">
                    @error('urgency_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <input type="hidden" name="prioritisation_reason" value="{{ old('prioritisation_reason', old('urgency_reason')) }}">
                </div>
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">Before photos</label>
                    <input type="file" name="attachments_before[]" class="form-control" multiple accept="image/*">
                </div>
                <div class="col-md-3">
                    <label class="form-label">After photos</label>
                    <input type="file" name="attachments_after[]" class="form-control" multiple accept="image/*">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Documents</label>
                    <input type="file" name="attachments_documents[]" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,image/*">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Quotation attachment</label>
                    <input type="file" name="attachments_quotation[]" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,image/*">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Legacy single photo</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    @if ($isEdit && $maintenanceLog->image_url)
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="remove_image" value="1" id="removeImage">
                            <label class="form-check-label small text-danger" for="removeImage">Remove current photo</label>
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-lg px-4" style="background-color: var(--luxury-gold); color: #fff;">
                    <i class="fas fa-save me-1"></i> {{ $submitLabel }}
                </button>
                <a href="{{ $isEdit ? route('maintenance.show', $maintenanceLog->id) : route('maintenance.index') }}" class="btn btn-lg btn-outline-secondary px-4">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var branch = document.getElementById('jobBranch');
    function filterLocations() {
        var value = branch ? branch.value : '';
        document.querySelectorAll('.location-row').forEach(function (row) {
            var show = !value || row.dataset.branch === value;
            row.style.display = show ? '' : 'none';
            if (!show) {
                var checkbox = row.querySelector('.location-check');
                if (checkbox) checkbox.checked = false;
            }
        });
    }
    if (branch) {
        branch.addEventListener('change', filterLocations);
        filterLocations();
    }
});
</script>
