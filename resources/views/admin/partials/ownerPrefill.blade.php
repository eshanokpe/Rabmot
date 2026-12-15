{{--
    Fills an Add Vehicle form from what is on record for the owner chosen in select#owneremail:
    their account and their vehicles under any service. Include it inside the form, after the owner
    fields, with ['for' => 'renewal'|'registration'|'ownership'].
    Documents on file are shown next to their file inputs and reused on save when left empty.
    The owner email dropdown is made searchable (Tom Select, bundled with the Tabler theme).
--}}
<div class="col-12 d-none" id="copyVehicleRow">
    <div class="alert alert-info mb-0">
        <label for="copy_from" class="form-label mb-1"><b>This owner already has vehicles on record.</b> Copy details and documents from:</label>
        <select name="copy_from" id="copy_from" class="form-select"></select>
        <small class="text-muted d-block mt-1">The fields below are filled from the chosen vehicle. Check them and change anything that is different. Documents on file are reused unless you upload a new one.</small>
    </div>
</div>
<div class="col-12 d-none" id="ownerLookupStatus"></div>

<script src="{{ asset('/assets/dist/libs/tom-select/dist/js/tom-select.complete.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ownerSelect = document.getElementById('owneremail');
    const form = ownerSelect && ownerSelect.form;
    if (!form) return;

    // Type to search the owners by email or name. Tom Select keeps the original select's value and fires its
    // change event, so the lookup below and the form submit work as before.
    if (window.TomSelect) {
        new TomSelect(ownerSelect, {
            create: false,
            maxOptions: null,
            allowEmptyOption: false,
            placeholder: 'Type an owner\'s email or name…',
            sortField: { field: 'text', direction: 'asc' },
        });
    }
    const copyRow = document.getElementById('copyVehicleRow');
    const copySelect = document.getElementById('copy_from');
    const status = document.getElementById('ownerLookupStatus');
    const lookupUrl = @json(route('admin.vehicle.ownerDetails', ['for' => $for]));
    const documentInputs = @json(\App\Support\OwnerVehicleRecords::documentInputs($for));
    let data = null;

    const blank = v => v === null || v === undefined || String(v).trim() === '';

    function setValue(name, value) {
        value = blank(value) ? '' : String(value).trim();
        form.querySelectorAll('[name="' + name + '"]').forEach(function (el) {
            if (el.type === 'file') return;
            if (el.tagName === 'SELECT') {
                const match = Array.from(el.options).find(o => o.value.trim().toLowerCase() === value.toLowerCase());
                if (match) { el.value = match.value; } else { el.selectedIndex = 0; }
            } else {
                el.value = value;
            }
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    function showStatus(text, cls) {
        status.className = 'col-12' + (text ? '' : ' d-none');
        status.innerHTML = text ? '<div class="alert alert-' + cls + ' mb-0 py-2">' + text + '</div>' : '';
    }

    // A note under each file input saying a document is already on file.
    const notes = {};
    documentInputs.forEach(function (name) {
        const input = form.querySelector('input[type="file"][name="' + name + '"]');
        if (!input) return;
        const note = document.createElement('small');
        note.className = 'text-muted d-block on-file';
        input.insertAdjacentElement('afterend', note);
        notes[name] = { note: note, input: input, required: input.required };
    });
    function showDocuments(docs) {
        Object.entries(notes).forEach(function ([name, n]) {
            const url = docs && docs[name];
            n.note.innerHTML = '';
            if (url) {
                const link = document.createElement('a');
                link.href = '#';
                link.textContent = 'preview';
                link.dataset.bsToggle = 'modal';
                link.dataset.bsTarget = '#documentPreviewModal';
                link.dataset.previewUrl = url;
                link.dataset.previewTitle = 'Document on file';
                n.note.append('On file: ', link, '. Leave empty to reuse it.');
            }
            n.input.required = n.required && !url;
        });
    }

    function applyVehicle(key) {
        const owner = data ? data.owner : { fields: {}, documents: {} };
        const vehicle = data && (data.vehicles || []).find(v => v.key === key);
        // Vehicle fields: from the chosen vehicle, else blank; owner details fill any gap.
        const names = new Set(Object.keys(vehicle ? vehicle.fields : (data && data.vehicles[0] ? data.vehicles[0].fields : {})));
        names.forEach(function (name) {
            const value = vehicle ? vehicle.fields[name] : '';
            setValue(name, blank(value) ? owner.fields[name] : value);
        });
        showDocuments(vehicle ? vehicle.documents : owner.documents);
    }

    ownerSelect.addEventListener('change', function () {
        const email = ownerSelect.value;
        data = null;
        copyRow.classList.add('d-none');
        copySelect.innerHTML = '';
        showDocuments({});
        if (!email) return;
        showStatus('Loading owner details…', 'secondary');

        fetch(lookupUrl + '&email=' + encodeURIComponent(email), { headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : Promise.reject(r))
            .then(function (result) {
                if (ownerSelect.value !== email) return;
                data = result;
                Object.entries(data.owner.fields).forEach(([name, value]) => setValue(name, value));
                const vehicles = data.vehicles || [];

                if (vehicles.length) {
                    copySelect.innerHTML = '';
                    vehicles.forEach(function (v) { copySelect.add(new Option(v.label, v.key)); });
                    copySelect.add(new Option('New vehicle (start blank)', ''));
                    copySelect.value = vehicles[0].key;
                    copyRow.classList.remove('d-none');
                    applyVehicle(vehicles[0].key);
                    showStatus('', '');
                } else {
                    showDocuments(data.owner.documents);
                    showStatus('Owner details filled in. This owner has no vehicles on record yet, so enter the vehicle details below.', 'info');
                }
            })
            .catch(() => showStatus('Could not load this owner\'s details. Please fill the form in manually.', 'warning'));
    });

    copySelect.addEventListener('change', () => applyVehicle(copySelect.value));
});
</script>
