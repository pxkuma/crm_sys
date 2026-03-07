<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'CRM Dashboard'; ?> - Hand Writers Publication</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
    
    <!-- Common CSS -->
    <link rel="stylesheet" href="/css/common.css">
    
    <!-- Auto-load page-specific CSS based on page title -->
    <?php
        $pageCSSMap = [
            'Dashboard' => '/css/index.css',
            'Sales Pipeline' => '/css/pipeline.css',
            'Follow-up Board' => '/css/followup_board.css',
            'Trash Leads' => '/css/trash_leads.css',
            'Export Data' => '/css/export_data.css'
        ];
        
        $pageTitle = isset($pageTitle) ? $pageTitle : 'Dashboard';
        if (isset($pageCSSMap[$pageTitle])): ?>
            <link rel="stylesheet" href="<?php echo $pageCSSMap[$pageTitle]; ?>">
        <?php endif; ?>
    
    <!-- Additional page-specific CSS -->
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
</head>
<body>
