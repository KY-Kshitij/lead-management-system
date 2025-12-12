<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4">Import Leads <small class="text-muted fs-6">Supports CSV only (Demo)</small></h2>
        
        <!-- Step 1: Upload -->
        <div class="card p-4" id="step1">
            <h4>Step 1: Upload File</h4>
            <div class="mb-3">
                <input type="file" class="form-control" id="fileInput" accept=".csv">
            </div>
            <button class="btn btn-primary" onclick="uploadFile()">Upload & Analyze</button>
        </div>

        <!-- Step 2: Mapping -->
        <div class="card p-4 d-none" id="step2">
            <h4>Step 2: Map Columns</h4>
            <p>Map the file columns to the system fields.</p>
            <div id="mappingContainer"></div>
            <button class="btn btn-secondary" onclick="resetSteps()">Cancel</button>
            <button class="btn btn-primary" onclick="loadPreview()">Next: Preview</button>
        </div>

        <!-- Step 3: Preview -->
        <div class="card p-4 d-none" id="step3">
            <h4>Step 3: Preview Data</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="previewTable">
                    <thead></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="alert alert-info" id="previewSummary"></div>
            <button class="btn btn-secondary" onclick="$('#step3').addClass('d-none'); $('#step2').removeClass('d-none');">Back</button>
            <button class="btn btn-success" onclick="processFinal()">Confirm & Import</button>
        </div>

        <!-- Step 4: Result -->
        <div class="card p-4 d-none" id="step4">
            <h4>Import Complete</h4>
            <div id="resultStats"></div>
            <a href="/leads-view" class="btn btn-primary mt-3">View Leads</a>
            <button class="btn btn-secondary mt-3" onclick="resetSteps()">Import Another</button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let fileToken = '';
let fileColumns = [];
let systemFields = [];
let mapping = {}; // system_field -> file_header

function resetSteps() {
    $('#step1').removeClass('d-none');
    $('#step2, #step3, #step4').addClass('d-none');
    $('#fileInput').val('');
}

function uploadFile() {
    const file = $('#fileInput')[0].files[0];
    if(!file) return alert('Select a file');

    const fd = new FormData();
    fd.append('file', file);

    $.ajax({
        url: '/import/upload',
        type: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(resp) {
            fileToken = resp.file_token;
            fileColumns = resp.file_columns;
            systemFields = resp.system_fields;
            renderMapping();
            $('#step1').addClass('d-none');
            $('#step2').removeClass('d-none');
        },
        error: function(err) {
            alert('Upload failed: ' + (err.responseJSON.messages.error || 'Unknown error'));
        }
    });
}

function renderMapping() {
    const container = $('#mappingContainer');
    container.empty();
    
    // Create dropdown options
    let options = '<option value="">-- Ignore --</option>';
    fileColumns.forEach(col => {
        options += `<option value="${col}">${col}</option>`;
    });

    systemFields.forEach(field => {
        container.append(`
            <div class="row mb-2 align-items-center">
                <div class="col-md-4 text-end fw-bold">${field}</div>
                <div class="col-md-6">
                    <select class="form-select mapping-select" data-field="${field}">
                        ${options}
                    </select>
                </div>
            </div>
        `);
    });

    // Auto-match if possible (simple case-insensitive match)
    $('.mapping-select').each(function() {
        const field = $(this).data('field').toLowerCase();
        $(this).find('option').each(function() {
            const col = $(this).val().toLowerCase();
            // Fuzzy match logic: 
            // e.g. mobile_number matches "MobNo", "Phone"
            // customer_name matches "FullName", "Name"
            if (col === field || 
                (field === 'customer_name' && (col.includes('name') || col.includes('full'))) ||
                (field === 'mobile_number' && (col.includes('mob') || col.includes('phone'))) ||
                (field === 'enquiry_for' && (col.includes('enquiry') || col.includes('product') || col.includes('looking'))) ||
                (field === 'agent_name' && col.includes('agent')) 
               ) {
                $(this).val($(this).find(`option[value="${$(this).val()}"]`).val()); // select it
                $(this).prop('selected', true); // naive
            }
        });
    });
}

function loadPreview() {
    mapping = {};
    $('.mapping-select').each(function() {
        const field = $(this).data('field');
        const col = $(this).val();
        if (col) {
            mapping[field] = col;
        }
    });

    // Mandatory check? No, backend handles it.
    
    $.ajax({
        url: '/import/preview',
        type: 'POST',
        data: JSON.stringify({ file_token: fileToken, mapping: mapping }),
        contentType: 'application/json',
        success: function(resp) {
            renderPreview(resp.rows);
            $('#step2').addClass('d-none');
            $('#step3').removeClass('d-none');
        },
        error: function(err) {
            alert('Preview failed');
        }
    });
}

function renderPreview(rows) {
    const thead = $('#previewTable thead');
    const tbody = $('#previewTable tbody');
    thead.empty();
    tbody.empty();

    if (rows.length === 0) return;

    // Headers (System Fields)
    let headers = '<tr>';
    Object.keys(mapping).forEach(f => headers += `<th>${f}</th>`);
    headers += '<th>Valid?</th></tr>';
    thead.append(headers);

    rows.forEach(row => {
        let tr = '<tr>';
        Object.keys(mapping).forEach(f => {
            tr += `<td>${row[f] || ''}</td>`;
        });
        
        const valid = row._validation.status;
        const color = valid === 'valid' ? 'text-success' : 'text-danger';
        const msg = valid === 'valid' ? 'OK' : row._validation.errors.join(', ');
        
        tr += `<td class="${color}">${msg}</td></tr>`;
        tbody.append(tr);
    });
}

function processFinal() {
    $.ajax({
        url: '/import/process',
        type: 'POST',
        data: JSON.stringify({ file_token: fileToken, mapping: mapping }),
        contentType: 'application/json',
        success: function(resp) {
            $('#resultStats').html(`
                <div class="alert alert-success">Imported: ${resp.inserted}</div>
                <div class="alert alert-warning">Updated: ${resp.updated}</div>
                <div class="alert alert-danger">Errors: ${resp.errors}</div>
            `);
            $('#step3').addClass('d-none');
            $('#step4').removeClass('d-none');
        },
        error: function(err) {
            alert('Import failed');
        }
    });
}
</script>
<?= $this->endSection() ?>
