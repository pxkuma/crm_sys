<?php
session_start();
require_once __DIR__ . '/../config/config.php';
$pageTitle = "Lead Inbox";
?>
<?php include __DIR__ . '/../components/header.php'; ?>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../components/navigation.php'; ?>

        <div id="content-wrapper" class="p-4">

            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-inbox me-2" style="color:#d35400"></i>Lead Inbox
                    </h1>
                    <p class="mb-0 text-muted">Form submissions from the landing page waiting for review</p>
                </div>
                <button class="btn btn-outline-secondary btn-sm" onclick="loadLeads(currentFilter)">
                    <i class="fas fa-sync-alt me-1"></i>Refresh
                </button>
            </div>

            <!-- Filter Tabs -->
            <ul class="nav nav-tabs mb-4" id="filterTabs">
                <li class="nav-item">
                    <a class="nav-link active" href="#" data-filter="pending" onclick="switchFilter('pending',this)">
                        <i class="fas fa-clock me-1 text-warning"></i>Pending
                        <span class="badge bg-warning text-dark ms-1" id="pendingTabCount">0</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" data-filter="approved" onclick="switchFilter('approved',this)">
                        <i class="fas fa-check-circle me-1 text-success"></i>Approved
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" data-filter="dismissed" onclick="switchFilter('dismissed',this)">
                        <i class="fas fa-times-circle me-1 text-secondary"></i>Dismissed
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" data-filter="all" onclick="switchFilter('all',this)">
                        <i class="fas fa-list me-1"></i>All
                    </a>
                </li>
            </ul>

            <!-- Leads Table -->
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div id="leadsLoading" class="text-center py-5 text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-3"></i><br>Loading leads…
                    </div>
                    <div id="leadsEmpty" class="text-center py-5 text-muted" style="display:none">
                        <i class="fas fa-inbox fa-3x mb-3 d-block" style="opacity:.3"></i>
                        No leads in this category.
                    </div>
                    <div class="table-responsive" id="leadsTableWrapper" style="display:none">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>WhatsApp</th>
                                    <th>Subject</th>
                                    <th>Indexing</th>
                                    <th>Message</th>
                                    <th>Submitted</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="leadsTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div><!-- /content-wrapper -->
    </div>
</div>

<!-- ── Approve Confirmation Modal ─────────────────────────────────────────── -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#d35400,#e67e22);color:#fff">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add Lead to CRM</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">Review the information below before adding this lead as a CRM customer.</p>
                <div class="row g-3" id="approveModalDetails"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success" id="approveConfirmBtn" onclick="confirmApprove()">
                    <i class="fas fa-check me-1"></i>Add to CRM
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── Dismiss Confirmation Modal ────────────────────────────────────────── -->
<div class="modal fade" id="dismissModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Dismiss Lead</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to dismiss this lead?
                It will be kept in the database as <strong>dismissed</strong> for reference.
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" id="dismissConfirmBtn" onclick="confirmDismiss()">
                    <i class="fas fa-times me-1"></i>Dismiss
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    #content-wrapper { flex: 1; }
    .badge-indexing { background: #f0f4ff; color: #3a5bd9; border: 1px solid #c8d5f9; border-radius: 12px; padding: 3px 10px; font-size: .78rem; }
    .table td, .table th { vertical-align: middle; }
    .msg-cell { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .detail-label { font-weight: 600; color: #555; font-size: .8rem; text-transform: uppercase; letter-spacing: .05em; }
    .detail-value { font-size: .95rem; }
</style>

<script>
let currentFilter = 'pending';
let pendingLeadId  = null;   // for approve / dismiss

/* ── Load leads ─────────────────────────────────────────────────────────── */
async function loadLeads(filter) {
    currentFilter = filter;
    document.getElementById('leadsLoading').style.display = 'block';
    document.getElementById('leadsEmpty').style.display   = 'none';
    document.getElementById('leadsTableWrapper').style.display = 'none';

    try {
        const res  = await fetch(`/api/get_pending_leads_inbox.php?status=${filter}`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message);

        // Update pending badge in tab
        document.getElementById('pendingTabCount').textContent = data.pending_count;
        // Update nav badge
        const navBadge = document.getElementById('navPendingCount');
        if (navBadge) navBadge.textContent = data.pending_count;

        renderTable(data.leads);
    } catch (e) {
        console.error(e);
        alert('Failed to load leads: ' + e.message);
    } finally {
        document.getElementById('leadsLoading').style.display = 'none';
    }
}

/* ── Render table ───────────────────────────────────────────────────────── */
function renderTable(leads) {
    const tbody = document.getElementById('leadsTableBody');
    tbody.innerHTML = '';

    if (!leads || leads.length === 0) {
        document.getElementById('leadsEmpty').style.display = 'block';
        return;
    }

    document.getElementById('leadsTableWrapper').style.display = 'block';

    leads.forEach((l, i) => {
        const statusBadge = {
            pending:   '<span class="badge bg-warning text-dark">Pending</span>',
            approved:  '<span class="badge bg-success">Approved</span>',
            dismissed: '<span class="badge bg-secondary">Dismissed</span>',
        }[l.status] || l.status;

        const approvedLink = l.customer_id
            ? `<a href="/pages/index.php" class="text-success small"><i class="fas fa-external-link-alt me-1"></i>${l.customer_id}</a>`
            : '';

        const actions = l.status === 'pending'
            ? `<button class="btn btn-sm btn-success me-1" onclick="openApproveModal(${JSON.stringify(l)})">
                   <i class="fas fa-user-plus me-1"></i>Add to CRM
               </button>
               <button class="btn btn-sm btn-outline-danger" onclick="openDismissModal(${l.id})">
                   <i class="fas fa-times"></i>
               </button>`
            : (approvedLink || '<span class="text-muted small">—</span>');

        const date = new Date(l.submitted_at).toLocaleString('en-IN', {
            day:'2-digit', month:'short', year:'numeric',
            hour:'2-digit', minute:'2-digit'
        });

        const indexingPill = l.indexing
            ? `<span class="badge-indexing">${escHtml(l.indexing)}</span>`
            : '<span class="text-muted">—</span>';

        tbody.insertAdjacentHTML('beforeend', `
            <tr id="lead-row-${l.id}">
                <td class="text-muted small">${i + 1}</td>
                <td><strong>${escHtml(l.name)}</strong></td>
                <td>${l.email ? escHtml(l.email) : '<span class="text-muted">—</span>'}</td>
                <td>${escHtml(l.whatsapp)}</td>
                <td>${l.subject ? escHtml(l.subject) : '<span class="text-muted">—</span>'}</td>
                <td>${indexingPill}</td>
                <td class="msg-cell" title="${escHtml(l.message ?? '')}">
                    ${l.message ? escHtml(l.message) : '<span class="text-muted">—</span>'}
                </td>
                <td class="text-muted small">${date}</td>
                <td>${statusBadge}</td>
                <td class="text-center">${actions}</td>
            </tr>
        `);
    });
}

/* ── Approve modal ───────────────────────────────────────────────────────── */
function openApproveModal(lead) {
    pendingLeadId = lead.id;
    const fields = [
        ['Name',       lead.name],
        ['Email',      lead.email      || '—'],
        ['WhatsApp',   lead.whatsapp],
        ['Subject',    lead.subject    || '—'],
        ['Indexing',   lead.indexing   || '—'],
        ['Message',    lead.message    || '—'],
        ['Submitted',  new Date(lead.submitted_at).toLocaleString()],
    ];

    const html = fields.map(([label, val]) => `
        <div class="col-md-6">
            <div class="p-3 rounded bg-light">
                <div class="detail-label">${label}</div>
                <div class="detail-value">${escHtml(String(val))}</div>
            </div>
        </div>`).join('');

    document.getElementById('approveModalDetails').innerHTML = html;
    document.getElementById('approveConfirmBtn').disabled    = false;
    new bootstrap.Modal(document.getElementById('approveModal')).show();
}

async function confirmApprove() {
    if (!pendingLeadId) return;
    document.getElementById('approveConfirmBtn').disabled = true;
    document.getElementById('approveConfirmBtn').innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding…';

    const fd = new FormData();
    fd.append('id', pendingLeadId);

    try {
        const res  = await fetch('/api/approve_pending_lead.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('approveModal')).hide();
            showToast('success', data.message);
            removeRow(pendingLeadId);
            refreshNavBadge();
        } else {
            alert('Error: ' + data.message);
            document.getElementById('approveConfirmBtn').disabled = false;
            document.getElementById('approveConfirmBtn').innerHTML = '<i class="fas fa-check me-1"></i>Add to CRM';
        }
    } catch (e) {
        alert('Request failed: ' + e.message);
        document.getElementById('approveConfirmBtn').disabled = false;
        document.getElementById('approveConfirmBtn').innerHTML = '<i class="fas fa-check me-1"></i>Add to CRM';
    }
}

/* ── Dismiss modal ───────────────────────────────────────────────────────── */
function openDismissModal(id) {
    pendingLeadId = id;
    document.getElementById('dismissConfirmBtn').disabled = false;
    new bootstrap.Modal(document.getElementById('dismissModal')).show();
}

async function confirmDismiss() {
    if (!pendingLeadId) return;
    document.getElementById('dismissConfirmBtn').disabled = true;

    const fd = new FormData();
    fd.append('id', pendingLeadId);

    try {
        const res  = await fetch('/api/dismiss_pending_lead.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('dismissModal')).hide();
            showToast('info', 'Lead dismissed.');
            removeRow(pendingLeadId);
            refreshNavBadge();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (e) {
        alert('Request failed: ' + e.message);
    } finally {
        document.getElementById('dismissConfirmBtn').disabled = false;
    }
}

/* ── Helpers ─────────────────────────────────────────────────────────────── */
function switchFilter(filter, el) {
    document.querySelectorAll('#filterTabs .nav-link').forEach(a => a.classList.remove('active'));
    el.classList.add('active');
    loadLeads(filter);
    return false;
}

function removeRow(id) {
    const row = document.getElementById('lead-row-' + id);
    if (row) row.remove();
    // If table is now empty, show empty state
    if (!document.querySelector('#leadsTableBody tr')) {
        document.getElementById('leadsTableWrapper').style.display = 'none';
        document.getElementById('leadsEmpty').style.display = 'block';
    }
}

async function refreshNavBadge() {
    try {
        const res  = await fetch('/api/get_pending_leads_count.php');
        const data = await res.json();
        const badge = document.getElementById('navPendingCount');
        if (badge) badge.textContent = data.count;
        document.getElementById('pendingTabCount').textContent = data.count;
    } catch(_) {}
}

function showToast(type, message) {
    const colors = { success: '#198754', info: '#6c757d', danger: '#dc3545' };
    const el = Object.assign(document.createElement('div'), {
        className: 'position-fixed bottom-0 end-0 p-3',
        style: 'z-index:9999',
        innerHTML: `
            <div class="toast show align-items-center text-white border-0"
                 style="background:${colors[type]||colors.info}">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto"
                            onclick="this.closest('.position-fixed').remove()"></button>
                </div>
            </div>`
    });
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 4000);
}

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

// Initial load
document.addEventListener('DOMContentLoaded', () => loadLeads('pending'));
</script>

<?php include __DIR__ . '/../components/footer.php'; ?>
