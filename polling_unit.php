<?php
// Question 1: show the result for any individual polling unit.
require 'db.php';
$page_title = 'Polling Unit Result';

$lga_id  = get_id($_GET, 'lga');
$ward_id = get_id($_GET, 'ward');
$pu_id   = get_id($_GET, 'pu');

// Chained combo boxes: LGA -> Ward -> Polling Unit.
// Each list is only loaded once the box above it has a valid choice.
$lgas = get_lgas($conn);
$selected_lga = ($lga_id !== null) ? find_row($lgas, 'lga_id', $lga_id) : null;

$wards = [];
$selected_ward = null;
if ($selected_lga) {
    $wards = get_wards_with_polling_units($conn, $lga_id);
    $selected_ward = ($ward_id !== null) ? find_row($wards, 'ward_id', $ward_id) : null;
}

$polling_units = [];
$selected_pu = null;
if ($selected_ward) {
    $polling_units = get_polling_units($conn, $lga_id, $ward_id);
    $selected_pu = ($pu_id !== null) ? find_row($polling_units, 'uniqueid', $pu_id) : null;
}

// The result: one row per party for the chosen polling unit.
$results = [];
$total_votes = 0;
if ($selected_pu) {
    $pu_id = (int) $selected_pu['uniqueid'];
    $results = fetch_all_rows($conn, "SELECT party_abbreviation, party_score, entered_by_user, date_entered
                                      FROM announced_pu_results
                                      WHERE polling_unit_uniqueid = '$pu_id'
                                      ORDER BY party_score DESC");
    foreach ($results as $row) {
        $total_votes += $row['party_score'];
    }
}

// Shortcut list: every polling unit that has results (most have none).
$units_with_results = fetch_all_rows($conn, "SELECT DISTINCT p.uniqueid, p.lga_id, p.ward_id,
                                                    p.polling_unit_number, p.polling_unit_name, l.lga_name
                                             FROM polling_unit p
                                             JOIN announced_pu_results r ON r.polling_unit_uniqueid = p.uniqueid
                                             JOIN lga l ON l.lga_id = p.lga_id
                                             ORDER BY l.lga_name, p.polling_unit_number");

require 'header.php';
?>

<h1 class="h3 mb-3">Polling Unit Result</h1>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <p class="text-muted small">Choose an LGA, then a ward, then a polling unit. Each list fills in after you choose the one before it.</p>

        <form method="get" action="polling_unit.php" class="row g-3">
            <div class="col-md-4">
                <label for="lga" class="form-label">Local Government Area</label>
                <select name="lga" id="lga" class="form-select"
                        onchange="window.location = 'polling_unit.php?lga=' + this.value;">
                    <option value="">-- Choose an LGA --</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?php echo e($lga['lga_id']); ?>"
                            <?php echo ($selected_lga && $lga['lga_id'] == $lga_id) ? 'selected' : ''; ?>>
                            <?php echo e($lga['lga_name']); ?>
                            <?php echo $lga['units_with_results'] > 0 ? '(' . $lga['units_with_results'] . ' with results)' : '(no results)'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="ward" class="form-label">Ward</label>
                <select name="ward" id="ward" class="form-select" <?php echo $selected_lga ? '' : 'disabled'; ?>
                        onchange="window.location = 'polling_unit.php?lga=<?php echo e($lga_id); ?>&ward=' + this.value;">
                    <option value="">-- Choose a ward --</option>
                    <?php foreach ($wards as $ward): ?>
                        <option value="<?php echo e($ward['ward_id']); ?>"
                            <?php echo ($selected_ward && $ward['ward_id'] == $ward_id) ? 'selected' : ''; ?>>
                            <?php echo e(ward_label($ward)); ?>
                            <?php echo $ward['units_with_results'] > 0 ? '(has results)' : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="pu" class="form-label">Polling Unit</label>
                <select name="pu" id="pu" class="form-select" <?php echo $selected_ward ? '' : 'disabled'; ?>
                        onchange="window.location = 'polling_unit.php?lga=<?php echo e($lga_id); ?>&ward=<?php echo e($ward_id); ?>&pu=' + this.value;">
                    <option value="">-- Choose a polling unit --</option>
                    <?php foreach ($polling_units as $pu): ?>
                        <option value="<?php echo e($pu['uniqueid']); ?>"
                            <?php echo ($selected_pu && $pu['uniqueid'] == $pu_id) ? 'selected' : ''; ?>>
                            <?php echo e(polling_unit_label($pu)); ?>
                            <?php echo $pu['result_count'] > 0 ? '' : '(no results)'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <noscript>
                <div class="col-12"><button type="submit" class="btn btn-success">Show</button></div>
            </noscript>
        </form>

        <?php if ($lga_id !== null && !$selected_lga): ?>
            <div class="alert alert-warning mt-3 mb-0">That LGA was not found. Please choose one from the list.</div>
        <?php elseif ($selected_lga && count($wards) === 0): ?>
            <div class="alert alert-info mt-3 mb-0">No polling units are recorded for <?php echo e($selected_lga['lga_name']); ?> yet.</div>
        <?php elseif ($selected_ward && count($polling_units) === 0): ?>
            <div class="alert alert-info mt-3 mb-0">No polling units are recorded for this ward.</div>
        <?php endif; ?>
    </div>
</div>

<?php if ($selected_pu): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0"><?php echo e(polling_unit_label($selected_pu)); ?></h2>
            <small class="text-muted">
                Ward: <?php echo e(ward_label($selected_ward)); ?> &middot; LGA: <?php echo e($selected_lga['lga_name']); ?>
            </small>
        </div>
        <div class="card-body">
            <?php if (count($results) === 0): ?>
                <div class="alert alert-info mb-0">
                    No results have been entered for this polling unit yet.
                    You can <a href="add_result.php">add a result for a new polling unit</a>,
                    or pick one from the list below that has results.
                </div>
            <?php else: ?>
                <table class="table table-striped align-middle mb-2">
                    <thead>
                        <tr>
                            <th>Party</th>
                            <th class="text-end">Votes</th>
                            <th style="width: 40%;">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $i => $row): ?>
                            <?php $percent = $total_votes > 0 ? round($row['party_score'] / $total_votes * 100, 1) : 0; ?>
                            <tr class="<?php echo $i === 0 ? 'table-success' : ''; ?>">
                                <td><?php echo e($row['party_abbreviation']); ?><?php echo $i === 0 ? ' <span class="badge bg-success">Highest</span>' : ''; ?></td>
                                <td class="text-end"><?php echo number_format($row['party_score']); ?></td>
                                <td>
                                    <div class="progress" role="progressbar" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar bg-success" style="width: <?php echo $percent; ?>%"><?php echo $percent; ?>%</div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td class="text-end"><?php echo number_format($total_votes); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <p class="text-muted small mb-0">
                    Entered by <?php echo e($results[0]['entered_by_user']); ?> on <?php echo e($results[0]['date_entered']); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h2 class="h6 mb-0">Polling units that have results (<?php echo count($units_with_results); ?>)</h2>
    </div>
    <div class="list-group list-group-flush">
        <?php foreach ($units_with_results as $pu): ?>
            <a class="list-group-item list-group-item-action <?php echo ($selected_pu && $pu['uniqueid'] == $pu_id) ? 'active' : ''; ?>"
               href="polling_unit.php?lga=<?php echo e($pu['lga_id']); ?>&ward=<?php echo e($pu['ward_id']); ?>&pu=<?php echo e($pu['uniqueid']); ?>">
                <?php echo e(polling_unit_label($pu)); ?>
                <small class="<?php echo ($selected_pu && $pu['uniqueid'] == $pu_id) ? '' : 'text-muted'; ?>">&middot; <?php echo e($pu['lga_name']); ?></small>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php require 'footer.php'; ?>
