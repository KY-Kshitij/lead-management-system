<?= $this->extend('layout') ?>

<?= $this->section('content') ?>
<div class="row mb-3">
    <div class="col-md-12">
        <h2 class="mb-3">Leads</h2>
        <div class="card p-3">
            <form id="filterForm" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="status" placeholder="Status (pending/approved/rejected)">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="enquiry_for" placeholder="Enquiry For">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="agent_name" placeholder="Agent Name">
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control" name="date_from" placeholder="From Date">
                </div>
                <div class="col-md-3">
                     <input type="date" class="form-control" name="date_to" placeholder="To Date">
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100" onclick="loadLeads()">Filter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover" id="leadsTable">
        <thead>
            <tr>
                <th>Lead ID</th>
                <th>Customer</th>
                <th>Mobile</th>
                <th>Enquiry</th>
                <th>Status</th>
                <th>Agent</th>
                <th>Updated</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <!-- Data loaded here -->
        </tbody>
    </table>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Update Lead</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="editForm">
            <input type="hidden" id="editId">
            <div class="mb-3">
                <label>Customer Name</label>
                <input type="text" class="form-control" id="editCustomer" name="customer_name">
            </div>
            <div class="mb-3">
                <label>Mobile</label>
                <input type="text" class="form-control" id="editMobile" name="mobile_number">
            </div>
            <div class="mb-3">
                <label>Status</label>
                <select class="form-select" id="editStatus" name="status" onchange="toggleRejection()">
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="mb-3 d-none" id="rejectionDiv">
                <label>Rejection Reason</label>
                <textarea class="form-control" id="editReason" name="rejection_reason"></textarea>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" onclick="updateLead()">Save changes</button>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    loadLeads();
});

function loadLeads() {
    const filters = $('#filterForm').serialize();
    $.get('/leads?' + filters, function(data) {
        const tbody = $('#leadsTable tbody');
        tbody.empty();
        data.forEach(lead => {
            const row = `<tr>
                <td>${lead.leadId}</td>
                <td>${lead.customer_name}</td>
                <td>${lead.mobile_number}</td>
                <td>${lead.enquiry_for}</td>
                <td><span class="badge bg-${getStatusClass(lead.status)}">${lead.status}</span></td>
                <td>${lead.agent_name || '-'}</td>
                <td>${lead.updated_date}</td>
                <td>
                    <button class="btn btn-sm btn-info text-white" onclick='openEdit(${JSON.stringify(lead)})'>Edit</button>
                </td>
            </tr>`;
            tbody.append(row);
        });
    });
}

function getStatusClass(status) {
    if(status === 'approved') return 'success';
    if(status === 'rejected') return 'danger';
    return 'warning';
}

function openEdit(lead) {
    $('#editId').val(lead.id);
    $('#editCustomer').val(lead.customer_name);
    $('#editMobile').val(lead.mobile_number);
    $('#editStatus').val(lead.status);
    $('#editReason').val(lead.rejection_reason);
    toggleRejection();
    new bootstrap.Modal('#editModal').show();
}

function toggleRejection() {
    if ($('#editStatus').val() === 'rejected') {
        $('#rejectionDiv').removeClass('d-none');
    } else {
        $('#rejectionDiv').addClass('d-none');
    }
}

function updateLead() {
    const id = $('#editId').val();
    const data = {
        customer_name: $('#editCustomer').val(),
        mobile_number: $('#editMobile').val(),
        status: $('#editStatus').val(),
        rejection_reason: $('#editReason').val()
    };
    
    $.ajax({
        url: '/leads/' + id,
        type: 'PUT',
        data: JSON.stringify(data),
        contentType: 'application/json',
        success: function(resp) {
            bootstrap.Modal.getInstance('#editModal').hide();
            loadLeads();
            alert('Updated successfully');
        },
        error: function(err) {
            alert('Error: ' + (err.responseJSON.messages.error || JSON.stringify(err.responseJSON.messages)));
        }
    });
}
</script>
<?= $this->endSection() ?>
