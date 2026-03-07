<?php
// Navigation Component for CRM System
// This file contains the consistent navigation menu used across all pages

function getCurrentPage() {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage;
}

function isActivePage($pageName) {
    return getCurrentPage() === $pageName ? 'active' : '';
}

function getTrashCount() {
    // This will be populated by JavaScript
    return '<span class="badge bg-warning text-dark ms-auto" id="navTrashCount" style="background: linear-gradient(135deg, #f6c23e 0%, #f093fb 100%) !important; color: #000 !important; font-weight: 600;">0</span>';
}
?>

<!-- Mobile Navigation -->
<nav class="navbar navbar-light bg-light d-lg-none d-md-block">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand" href="#">CRM Dashboard</a>
    </div>
</nav>

<!-- Mobile Sidebar -->
<div class="offcanvas offcanvas-start d-lg-none d-md-block" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title text-white">CRM System</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('index.php'); ?>" href="/pages/index.php">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" id="newCustomerBtnMobile">
                    <i class="fas fa-user-plus me-2"></i>New Customer
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('pipeline.php'); ?>" href="/pages/pipeline.php">
                    <i class="fas fa-filter me-2"></i>Pipeline
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('followup_board.php'); ?>" href="/pages/followup_board.php">
                    <i class="fas fa-calendar-check me-2"></i>Follow-up Board
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('export_data.php'); ?>" href="/pages/export_data.php">
                    <i class="fas fa-download me-2"></i>Export Data
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('pending_leads.php'); ?>" href="/pages/pending_leads.php">
                    <i class="fas fa-inbox me-2"></i>Lead Inbox
                    <span class="badge ms-auto" id="navPendingCount"
                          style="background:linear-gradient(135deg,#d35400,#e67e22);color:#fff;font-weight:600;">0</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo isActivePage('trash_leads.php'); ?>" href="/pages/trash_leads.php">
                    <i class="fas fa-trash me-2"></i>Trash Leads
                    <?php echo getTrashCount(); ?>
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Desktop Sidebar -->
<div class="col-auto sidebar px-0 d-none d-lg-block">
    <div class="px-3 py-4">
        <h5 class="text-center">Hand Writers Publication</h5>
        <p class="text-center small">CRM System</p>
        <div class="text-center mt-2">
            <a href="/pages/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('index.php'); ?>" href="/pages/index.php">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" id="newCustomerBtnDesktop">
                <i class="fas fa-user-plus me-2"></i>New Customer
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('pipeline.php'); ?>" href="/pages/pipeline.php">
                <i class="fas fa-filter me-2"></i>Pipeline
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('followup_board.php'); ?>" href="/pages/followup_board.php">
                <i class="fas fa-calendar-check me-2"></i>Follow-up Board
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('export_data.php'); ?>" href="/pages/export_data.php">
                <i class="fas fa-download me-2"></i>Export Data
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('pending_leads.php'); ?>" href="/pages/pending_leads.php">
                <i class="fas fa-inbox me-2"></i>Lead Inbox
                <span class="badge ms-auto" id="navPendingCount"
                      style="background:linear-gradient(135deg,#d35400,#e67e22);color:#fff;font-weight:600;">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo isActivePage('trash_leads.php'); ?>" href="/pages/trash_leads.php">
                <i class="fas fa-trash me-2"></i>Trash Leads
                <?php echo getTrashCount(); ?>
            </a>
        </li>
    </ul>
</div>
