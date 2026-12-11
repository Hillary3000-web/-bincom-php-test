<?php
require 'db.php';
$page_title = 'Home';

// A few numbers for the home page.
$total_units = fetch_all_rows($conn, "SELECT COUNT(*) AS n FROM polling_unit WHERE lga_id <> 0")[0]['n'];
$units_with_results = fetch_all_rows($conn, "SELECT COUNT(DISTINCT polling_unit_uniqueid) AS n FROM announced_pu_results")[0]['n'];
$total_lgas = fetch_all_rows($conn, "SELECT COUNT(*) AS n FROM lga WHERE state_id = " . DELTA_STATE_ID)[0]['n'];

require 'header.php';
?>

<div class="p-4 mb-4 bg-white rounded shadow-sm">
    <h1 class="h3">2011 Election Results &ndash; Delta State</h1>
    <p class="text-muted mb-0">
        <?php echo e($total_lgas); ?> LGAs &middot;
        <?php echo e($total_units); ?> polling units &middot;
        <?php echo e($units_with_results); ?> polling units with results entered
    </p>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h5 card-title">1. Polling Unit Result</h2>
                <p class="card-text">Choose an LGA, ward and polling unit to see the score of every party.</p>
            </div>
            <div class="card-footer bg-white border-0">
                <a href="polling_unit.php" class="btn btn-success">View a polling unit</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h5 card-title">2. LGA Total</h2>
                <p class="card-text">Choose an LGA to see each party's total, added up from all its polling units.</p>
            </div>
            <div class="card-footer bg-white border-0">
                <a href="lga_result.php" class="btn btn-success">View an LGA total</a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h5 card-title">3. Add New Result</h2>
                <p class="card-text">Create a new polling unit and save the score of every party for it.</p>
            </div>
            <div class="card-footer bg-white border-0">
                <a href="add_result.php" class="btn btn-success">Add a result</a>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>
