<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Check if database is connected
try {
    $pdo->query("SELECT 1");
} catch (PDOException $e) {
    die("Database connection failed. Please check your configuration.");
}

// Set page title - REQUIRED! Used for auto-loading CSS
$pageTitle = "[Page Name Here]";
?>
<?php include __DIR__ . '/../components/header.php'; ?>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../components/navigation.php'; ?>

            <div id="content-wrapper" class="p-4">
                <!-- Your HTML content here -->
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    
    <!-- Load your page-specific JavaScript HERE -->
    <script src="/js/[page-name].js"></script>
    
    <?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
