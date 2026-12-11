<?php
// Question 2: summed total result of ALL the polling units in one LGA.
// The total is worked out by adding up announced_pu_results.
// The announced_lga_results table is NOT used.
require 'db.php';
$page_title = 'LGA Total';

$lga_id = get_id($_GET, 'lga');

$lgas = get_lgas($conn);
$selected_lga = ($lga_id !== null) ? find_row($lgas, 'lga_id', $lga_id) : null;

$totals = [];
$grand_total = 0;
$units_in_lga = 0;
$units_counted = 0;

if ($selected_lga) {
    $lga_id = (int) $selected_lga['lga_id'];

    // Add up each party's score across every polling unit in this LGA.
    $totals = fetch_all_rows($conn, "SELECT r.party_abbreviation, SUM(r.party_score) AS total_score
                                     FROM announced_pu_results r
                                     JOIN polling_unit p ON p.uniqueid = r.polling_unit_uniqueid
                                     WHERE p.lga_id = $lga_id
                                     GROUP BY r.party_abbreviation
                                     ORDER BY total_score DESC");
    foreach ($totals as $row) {
        $grand_total += $row['total_score'];
    }

    $units_in_lga = fetch_all_rows($conn, "SELECT COUNT(*) AS n FROM polling_unit WHERE lga_id = $lga_id")[0]['n'];
    $units_counted = $selected_lga['units_with_results'];
}

require 'header.php';
?>

<h1 class="h3 mb-3">LGA Total Result</h1>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="lga_result.php" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label for="lga" class="form-label">Local Government Area</label>
                <select name="lga" id="lga" class="form-select" onchange="this.form.submit();">
                    <option value="">-- Choose an LGA --</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?php echo e($lga['lga_id']); ?>"
                            <?php echo ($selected_lga && $lga['lga_id'] == $lga_id) ? 'selected' : ''; ?>>
                            <?php echo e($lga['lga_name']); ?>
                            <?php echo $lga['units_with_results'] > 0 ? '(' . $lga['units_with_results'] . ' polling units with results)' : '(no results)'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100">Show total</button>
            </div>
        </form>
        <p class="text-muted small mt-3 mb-0">
            Totals are calculated by adding up the results of every polling unit in the LGA.
        </p>
    </div>
</div>

<?php if ($lga_id !== null && !$selected_lga): ?>
    <div class="alert alert-warning">That LGA was not found. Please choose one from the list.</div>
<?php elseif ($selected_lga): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0"><?php echo e($selected_lga['lga_name']); ?> LGA</h2>
            <small class="text-muted">
                Sum of <?php echo e($units_counted); ?> polling unit(s) with results,
                out of <?php echo e($units_in_lga); ?> polling unit(s) in this LGA
            </small>
        </div>
        <div class="card-body">
            <?php if (count($totals) === 0): ?>
                <div class="alert alert-info mb-0">
                    No polling unit results have been entered for <?php echo e($selected_lga['lga_name']); ?> yet,
                    so there is nothing to add up. Try an LGA marked with results in the list.
                </div>
            <?php else: ?>
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Party</th>
                            <th class="text-end">Total votes</th>
                            <th style="width: 40%;">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($totals as $i => $row): ?>
                            <?php $percent = $grand_total > 0 ? round($row['total_score'] / $grand_total * 100, 1) : 0; ?>
                            <tr class="<?php echo $i === 0 ? 'table-success' : ''; ?>">
                                <td><?php echo e($row['party_abbreviation']); ?><?php echo $i === 0 ? ' <span class="badge bg-success">Leading</span>' : ''; ?></td>
                                <td class="text-end"><?php echo number_format($row['total_score']); ?></td>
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
                            <td class="text-end"><?php echo number_format($grand_total); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require 'footer.php'; ?>
