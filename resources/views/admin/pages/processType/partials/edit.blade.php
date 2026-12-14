{{--
    Edit panel for a Process Type detail page. Super admins get an Edit
    button that swaps the read-only details (marked data-process-readonly)
    for this form. Fields come from App\Support\ProcessTypeRecords.
--}}
@php
    use App\Support\ProcessTypeRecords;

    $editService = ProcessTypeRecords::keyFor($items);
    $editConfig = $editService ? ProcessTypeRecords::get($editService) : null;
    $editAdmin = auth()->guard('admin')->user();
    $canEdit = $editConfig && $editAdmin && $editAdmin->isSuperAdmin();
    $lastEdited = \App\Http\Controllers\Admin\AdminProcessTypeController::lastEditedLabel($items);
    $openEdit = $canEdit && ($errors->any() || session()->hasOldInput());
    $processStatus = ProcessTypeRecords::statusFor($items);
    $paymentStatus = ProcessTypeRecords::paymentStatusFor($items);
    $canViewOrders = $editAdmin && $editAdmin->hasPermission('view-orders');
@endphp

@if (session('success'))
    <div class="alert alert-success mb-3">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger mb-3">
        <div class="fw-bold mb-1">Please correct the following:</div>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="text-muted">Status:</span>
    <span class="badge {{ $processStatus['badge'] }} {{ $processStatus['key'] === 'none' ? '' : 'text-white' }}">{{ $processStatus['label'] }}</span>
    @if (isset($processStatus['history_id']) && $canViewOrders)
        <a href="{{ route('admin.orders.show', $processStatus['history_id']) }}" class="small">Manage in Order Management</a>
    @elseif ($processStatus['key'] === 'none')
        <span class="text-muted small">This request hasn't entered processing yet.</span>
    @endif
    <span class="text-muted ms-2">Payment:</span>
    <span class="badge {{ $paymentStatus['badge'] }}">{{ $paymentStatus['label'] }}</span>
    @if ($lastEdited)
        <span class="text-muted small">· {{ $lastEdited }}</span>
    @endif
    @if ($canEdit)
        <button type="button" class="btn btn-primary ms-auto {{ $openEdit ? 'd-none' : '' }}" data-process-edit-open>Edit</button>
    @endif
</div>

@if ($canEdit)
    <div class="card mb-3 {{ $openEdit ? '' : 'd-none' }}" data-process-edit-form>
        <div class="card-header">
            <h3 class="card-title">Edit {{ $editConfig['label'] }} — {{ $items->process_id }}</h3>
        </div>
        <form method="POST" action="{{ route('admin.processtype.update', ['service' => $editService, 'id' => encrypt($items->id)]) }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Process ID, customer email, process type, date created, amount and payment status can't be changed.
                </p>
                <div class="row">
                    @foreach ($editConfig['fields'] as $column => $field)
                        @php
                            $current = old($column, ProcessTypeRecords::value($items, $column, $field));
                            $options = match ($field[1]) {
                                'gender' => ProcessTypeRecords::GENDERS,
                                'marital' => ProcessTypeRecords::MARITAL_STATUSES,
                                default => null,
                            };
                            if ($options !== null && $current && !in_array($current, $options, true)) {
                                $options[] = $current;
                            }
                        @endphp
                        <div class="mb-3 {{ $field[1] === 'textarea' ? 'col-md-6' : 'col-md-3' }}">
                            <label class="form-label" for="edit-{{ $column }}">{{ $field[0] }}</label>
                            @if ($options !== null)
                                <select name="{{ $column }}" id="edit-{{ $column }}" class="form-select @error($column) is-invalid @enderror">
                                    <option value="">— Select —</option>
                                    @foreach ($options as $option)
                                        <option value="{{ $option }}" @selected($current === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field[1] === 'textarea')
                                <textarea name="{{ $column }}" id="edit-{{ $column }}" rows="2" class="form-control @error($column) is-invalid @enderror">{{ $current }}</textarea>
                            @else
                                <input type="{{ $field[1] === 'email' ? 'email' : ($field[1] === 'date' ? 'date' : 'text') }}"
                                    name="{{ $column }}" id="edit-{{ $column }}" value="{{ $current }}"
                                    class="form-control @error($column) is-invalid @enderror" autocomplete="off" />
                            @endif
                            @error($column)
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>

                @if (!empty($editConfig['files']))
                    <h4 class="mt-2">Documents</h4>
                    <p class="text-muted small">Choose a file only to replace a document; anything left empty keeps the current file. JPG, PNG, PDF or Word, up to 5 MB.</p>
                    <div class="row">
                        @foreach ($editConfig['files'] as $column => $label)
                            @php $hasFile = (bool) ProcessTypeRecords::storedPath($items, $editConfig, $column); @endphp
                            <div class="mb-3 col-md-4">
                                <label class="form-label" for="edit-file-{{ $column }}">
                                    Replace {{ $label }}
                                    <span class="text-muted small">({{ $hasFile ? 'file on record' : 'none uploaded' }})</span>
                                </label>
                                <input type="file" name="file_{{ $column }}" id="edit-file-{{ $column }}"
                                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
                                    class="form-control @error('file_' . $column) is-invalid @enderror" />
                                @error('file_' . $column)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="card-footer d-flex gap-2 justify-content-end">
                <a href="{{ url()->current() }}" class="btn btn-outline-secondary" data-process-edit-cancel>Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('[data-process-edit-form]');
            const openBtn = document.querySelector('[data-process-edit-open]');
            const readonly = document.querySelector('[data-process-readonly]');

            function setEditing(on) {
                form.classList.toggle('d-none', !on);
                if (openBtn) openBtn.classList.toggle('d-none', on);
                if (readonly) readonly.classList.toggle('d-none', on);
            }

            if (openBtn) {
                openBtn.addEventListener('click', function () {
                    setEditing(true);
                    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
            setEditing(@json($openEdit));
        });
    </script>
@endif
