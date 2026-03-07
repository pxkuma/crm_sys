<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Set page title
$pageTitle = "Sales Pipeline";
?>

<?php include __DIR__ . '/../components/header.php'; ?>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../components/navigation.php'; ?>

            <div id="content-wrapper" class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0 text-gray-800">Sales Pipeline</h1>
                        <p class="mb-0 text-muted">Overview of all lead statuses and their distribution</p>
                    </div>
                    <div>
                        <a href="/pages/index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-tachometer-alt me-1"></i> Main Dashboard
                        </a>
                    </div>
                </div>

                <div class="pipeline-container" id="pipelineContainer">
                    <!-- Pipeline tiles will be loaded here -->
                    <div class="text-center text-muted">
                        <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                        <p>Loading pipeline data...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', async function() {
        // Load trash stats for navigation
        async function loadTrashStats() {
            try {
                const response = await fetch('/api/get_trash_stats.php');
                const result = await response.json();
                
                if (result.success) {
                    const trashCount = result.stats.total_trashed || 0;
                    
                    // Update navigation menu trash count
                    const navTrashCount = document.getElementById('navTrashCount');
                    if (navTrashCount) {
                        navTrashCount.textContent = trashCount;
                    }
                }
            } catch (error) {
                console.error('Failed to load trash stats:', error);
            }
        }
        
        // Load trash stats on page load
        setTimeout(loadTrashStats, 100);
        
        // Refresh trash count every 30 seconds
        setInterval(loadTrashStats, 30000);
        
        // Original pipeline functionality
        const pipelineContainer = document.getElementById('pipelineContainer');
        
        const pipelineStages = [
            { id: 'New Lead', title: 'New Lead', description: 'Fresh leads that need initial contact' },
            { id: 'Qualified', title: 'Qualified', description: 'Leads that have shown interest' },
            { id: 'Hot Lead', title: 'Hot Lead', description: 'High-priority leads ready to convert' },
            { id: 'Warm Lead', title: 'Warm Lead', description: 'Leads with moderate interest' },
            { id: 'Cold Lead', title: 'Cold Lead', description: 'Leads with low interest or inactive' },
            { id: 'Converted', title: 'Converted', description: 'Successfully converted customers' },
            { id: 'Lost', title: 'Lost', description: 'Leads that did not convert' }
        ];

        // Get color for each stage
        function getStageColor(stageId) {
            const colors = {
                'New Lead': '#4e73df',
                'Qualified': '#1cc88a',
                'Hot Lead': '#e74a3b',
                'Warm Lead': '#f39c12',
                'Cold Lead': '#6c757d',
                'Converted': '#28a745',
                'Lost': '#dc3545'
            };
            return colors[stageId] || '#4e73df';
        }

        // Fetch pipeline counts and render tiles
        async function fetchAndRenderTiles() {
            try {
                const response = await fetch('/api/get_pipeline_counts.php');
                const result = await response.json();

                if (result.success) {
                    pipelineContainer.innerHTML = '';
                    
                    // Calculate total for progress bar
                    const total = Object.values(result.counts).reduce((sum, count) => sum + count, 0);
                    
                    pipelineStages.forEach(stage => {
                        const count = result.counts[stage.id] || 0;
                        const percentage = total > 0 ? (count / total) * 100 : 0;
                        
                        // Get color for this stage
                        const stageColor = getStageColor(stage.id);
                        
                        const tile = document.createElement('div');
                        tile.className = `pipeline-tile tile-${stage.id.toLowerCase().replace(' ', '-')}`;
                        tile.dataset.status = stage.id;
                        tile.innerHTML = `
                            <div class="pipeline-tile-header">
                                <h3 class="pipeline-tile-title">${stage.title}</h3>
                            </div>
                            <div class="circular-progress">
                                <svg>
                                    <circle class="circular-progress-bg" cx="40" cy="40" r="32"></circle>
                                    <circle class="circular-progress-bar" cx="40" cy="40" r="32" 
                                            style="stroke: ${stageColor}; stroke-dasharray: ${(percentage / 100) * 201} 201;"></circle>
                                </svg>
                                <div class="circular-progress-text">${count}/${total}</div>
                            </div>
                            <p class="pipeline-tile-description">${stage.description}</p>
                        `;
                        
                        // Add click handler
                        tile.addEventListener('click', function() {
                            window.location.href = `pipeline_detail.php?status=${encodeURIComponent(stage.id)}`;
                        });
                        
                        pipelineContainer.appendChild(tile);
                    });
                } else {
                    pipelineContainer.innerHTML = '<div class="alert alert-danger">Could not load pipeline data.</div>';
                }
            } catch (error) {
                console.error("Failed to load pipeline data:", error);
                pipelineContainer.innerHTML = '<div class="alert alert-danger">Could not load pipeline data.</div>';
            }
        }

        await fetchAndRenderTiles();
    });
    </script>

    <style>
        .pipeline-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            padding: 1rem 0;
        }
        .pipeline-tile {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .pipeline-tile:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.25);
            border-color: #4e73df;
        }
        .pipeline-tile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .pipeline-tile-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #5a5c69;
            margin: 0;
        }
        .pipeline-tile-count {
            font-size: 1.5rem;
            font-weight: bold;
            color: #4e73df;
        }
        .circular-progress {
            position: relative;
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
        }
        .circular-progress svg {
            width: 100%;
            height: 100%;
            transform: rotate(-90deg);
        }
        .circular-progress-bg {
            fill: none;
            stroke: #e3e6f0;
            stroke-width: 8;
        }
        .circular-progress-bar {
            fill: none;
            stroke-width: 8;
            stroke-linecap: round;
            transition: stroke-dasharray 0.5s ease;
        }
        .circular-progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 0.875rem;
            font-weight: bold;
            color: #5a5c69;
        }
        .pipeline-tile-description {
            color: #858796;
            font-size: 0.875rem;
            margin: 0;
        }
        .status-colors {
            --new-lead: #4e73df;
            --qualified: #1cc88a;
            --hot-lead: #e74a3b;
            --warm-lead: #f39c12;
            --cold-lead: #6c757d;
            --converted: #28a745;
            --lost: #dc3545;
        }
        .tile-new-lead { border-left: 4px solid var(--new-lead); }
        .tile-qualified { border-left: 4px solid var(--qualified); }
        .tile-hot-lead { border-left: 4px solid var(--hot-lead); }
        .tile-warm-lead { border-left: 4px solid var(--warm-lead); }
        .tile-cold-lead { border-left: 4px solid var(--cold-lead); }
        .tile-converted { border-left: 4px solid var(--converted); }
        .tile-lost { border-left: 4px solid var(--lost); }
    </style>
</body>
</html>