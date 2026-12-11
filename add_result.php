<?php
// Question 3: store results for ALL parties for a new polling unit.
// Step 1: choose the LGA and ward (chained combo boxes).
// Step 2: enter the new polling unit's details and every party's score, then save.
require 'db.php';
$page_title = 'Add New Result';

// After a POST the choices come from the form, otherwise from the URL.
$input = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$lga_id  = get_id($input, 'lga');
$ward_uid = get_id($input, 'ward'); // ward.uniqueid (ward_id alone is not unique)

$lgas = get_lgas($conn);
$selected_lga = ($lga_id !== null) ? find_row($lgas, 'lga_id', $lga_id) : null;

$wards = [];
$selected_ward = null;
if ($selected_lga) {
    $wards = get_wards_for_lga($conn, $lga_id);
    $selected_ward = ($ward_uid !== null) ? find_row($wards, 'uniqueid', $ward_uid) : null;
}

$parties = fetch_all_rows($conn, "SELECT partyid, partyname FROM party ORDER BY id");

$errors = [];

// Values typed into the form (kept so the user doesn't retype after an error).
$pu_number   = trim($_POST['pu_number'] ?? '');
$pu_name     = trim($_POST['pu_name'] ?? '');
$pu_desc     = trim($_POST['pu_description'] ?? '');
$entered_by  = trim($_POST['entered_by'] ?? '');
$score_input = $_POST['score'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- Validate ----
    if (!$selected_lga) {
        $errors[] = 'Please choose a valid LGA.';
    }
    if (!$selected_ward) {
        $errors[] = 'Please choose a valid ward in that LGA.';
    }
    if ($pu_number === '') {
        $errors[] = 'Polling unit number is required.';
    } elseif (strlen($pu_number) > 50) {
        $errors[] = 'Polling unit number must be 50 characters or less.';
    }
    if ($pu_name === '') {
        $errors[] = 'Polling unit name is required.';
    } elseif (strlen($pu_name) > 50) {
        $errors[] = 'Polling unit name must be 50 characters or less.';
    }
    if ($entered_by === '') {
        $errors[] = 'Please enter your name.';
    } elseif (strlen($entered_by) > 50) {
        $errors[] = 'Your name must be 50 characters or less.';
    }

    $scores = [];
    foreach ($parties as $party) {
        $code = $party['partyid'];
        $value = trim($score_input[$code] ?? '');
        if ($value === '' || !ctype_digit($value)) {
            $errors[] = "Enter a whole number (0 or more) for $code.";
        } elseif ((int) $value > 1000000) {
            $errors[] = "The score for $code looks too large.";
        } else {
            $scores[$code] = (int) $value;
        }
    }

    // The polling unit number should not already exist.
    if ($pu_number !== '') {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM polling_unit WHERE polling_unit_number = ?");
        mysqli_stmt_bind_param($stmt, 's', $pu_number);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $existing);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
        if ($existing > 0) {
            $errors[] = "A polling unit with number \"$pu_number\" already exists.";
        }
    }

    // ---- Save ----
    if (count($errors) === 0) {
        $lga_id   = (int) $selected_lga['lga_id'];
        $ward_id  = (int) $selected_ward['ward_id'];
        $ward_uid = (int) $selected_ward['uniqueid'];
        $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

        // Next polling unit number inside this ward, e.g. 1, 2, 3 ...
        $next_pu_id = fetch_all_rows($conn, "SELECT COALESCE(MAX(polling_unit_id), 0) + 1 AS next_id
                                             FROM polling_unit
                                             WHERE lga_id = $lga_id AND ward_id = $ward_id")[0]['next_id'];

        // Save the polling unit and all its results together:
        // if anything fails, nothing is saved.
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO polling_unit
                    (polling_unit_id, ward_id, lga_id, uniquewardid, polling_unit_number,
                     polling_unit_name, polling_unit_description, entered_by_user, date_entered, user_ip_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
            mysqli_stmt_bind_param($stmt, 'iiiisssss',
                $next_pu_id, $ward_id, $lga_id, $ward_uid, $pu_number, $pu_name, $pu_desc, $entered_by, $ip);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $new_pu_id = mysqli_insert_id($conn);

            $stmt = mysqli_prepare($conn, "INSERT INTO announced_pu_results
                    (polling_unit_uniqueid, party_abbreviation, party_score, entered_by_user, date_entered, user_ip_address)
                    VALUES (?, ?, ?, ?, NOW(), ?)");
            foreach ($scores as $code => $score) {
                $party_code = result_party_code($code);
                $pu_ref = (string) $new_pu_id;
                mysqli_stmt_bind_param($stmt, 'ssiss', $pu_ref, $party_code, $score, $entered_by, $ip);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            // Redirect so refreshing the page doesn't save the result twice.
            header("Location: add_result.php?saved=$new_pu_id");
            exit;
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Sorry, the result could not be saved. Please try again.';
        }
    }
}

// Details of a polling unit that was just saved (shown after the redirect).
$saved = null;
$saved_id = get_id($_GET, 'saved');
if ($saved_id !== null) {
    $rows = fetch_all_rows($conn, "SELECT uniqueid, lga_id, ward_id, polling_unit_number, polling_unit_name
                                   FROM polling_unit WHERE uniqueid = $saved_id");
    $saved = $rows[0] ?? null;
}

require 'header.php';
?>

<h1 class="h3 mb-3">Add Result for a New Polling Unit</h1>

<?php if ($saved): ?>
    <div class="alert alert-success">
        Saved! The results for <strong><?php echo e(polling_unit_label($saved)); ?></strong> have been stored.
        <a class="alert-link" href="polling_unit.php?lga=<?php echo e($saved['lga_id']); ?>&ward=<?php echo e($saved['ward_id']); ?>&pu=<?php echo e($saved['uniqueid']); ?>">View the result</a>
        or <a class="alert-link" href="add_result.php">add another</a>.
    </div>
<?php endif; ?>

<?php if (count($errors) > 0): ?>
    <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><strong>Step 1:</strong> Where is the new polling unit?</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="lga" class="form-label">Local Government Area</label>
                <select id="lga" class="form-select"
                        onchange="window.location = 'add_result.php?lga=' + this.value;">
                    <option value="">-- Choose an LGA --</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?php echo e($lga['lga_id']); ?>"
                            <?php echo ($selected_lga && $lga['lga_id'] == $lga_id) ? 'selected' : ''; ?>>
                            <?php echo e($lga['lga_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="ward" class="form-label">Ward</label>
                <select id="ward" class="form-select" <?php echo $selected_lga ? '' : 'disabled'; ?>
                        onchange="window.location = 'add_result.php?lga=<?php echo e($lga_id); ?>&ward=' + this.value;">
                    <option value="">-- Choose a ward --</option>
                    <?php foreach ($wards as $ward): ?>
                        <option value="<?php echo e($ward['uniqueid']); ?>"
                            <?php echo ($selected_ward && $ward['uniqueid'] == $ward_uid) ? 'selected' : ''; ?>>
                            <?php echo e(ward_label($ward)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php if ($selected_lga && count($wards) === 0): ?>
            <div class="alert alert-info mt-3 mb-0">No wards are recorded for <?php echo e($selected_lga['lga_name']); ?>, so a polling unit can't be added there yet.</div>
        <?php elseif (!$selected_ward): ?>
            <p class="text-muted small mt-3 mb-0">Choose an LGA and a ward to continue.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($selected_ward): ?>
    <form method="post" action="add_result.php" class="card shadow-sm" novalidate>
        <input type="hidden" name="lga" value="<?php echo e($lga_id); ?>">
        <input type="hidden" name="ward" value="<?php echo e($ward_uid); ?>">

        <div class="card-header bg-white">
            <strong>Step 2:</strong> New polling unit in
            Ward: <?php echo e(ward_label($selected_ward)); ?> &middot; LGA: <?php echo e($selected_lga['lga_name']); ?>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="pu_number" class="form-label">Polling unit number</label>
                    <input type="text" name="pu_number" id="pu_number" class="form-control" maxlength="50" required
                           placeholder="e.g. DT1708099" value="<?php echo e($pu_number); ?>">
                </div>
                <div class="col-md-8">
                    <label for="pu_name" class="form-label">Polling unit name</label>
                    <input type="text" name="pu_name" id="pu_name" class="form-control" maxlength="50" required
                           placeholder="e.g. Town Hall, Sapele" value="<?php echo e($pu_name); ?>">
                </div>
                <div class="col-md-8">
                    <label for="pu_description" class="form-label">Description <span class="text-muted">(optional)</span></label>
                    <input type="text" name="pu_description" id="pu_description" class="form-control"
                           value="<?php echo e($pu_desc); ?>">
                </div>
                <div class="col-md-4">
                    <label for="entered_by" class="form-label">Your name</label>
                    <input type="text" name="entered_by" id="entered_by" class="form-control" maxlength="50" required
                           value="<?php echo e($entered_by); ?>">
                </div>
            </div>

            <h2 class="h6">Votes for each party</h2>
            <div class="row g-3">
                <?php foreach ($parties as $party): ?>
                    <?php $code = $party['partyid']; ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <label for="score_<?php echo e($code); ?>" class="form-label"><?php echo e($party['partyname']); ?></label>
                        <input type="number" name="score[<?php echo e($code); ?>]" id="score_<?php echo e($code); ?>"
                               class="form-control" min="0" max="1000000" step="1" required
                               value="<?php echo e($score_input[$code] ?? '0'); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-footer bg-white">
            <button type="submit" class="btn btn-success">Save result</button>
        </div>
    </form>
<?php endif; ?>

<?php require 'footer.php'; ?>
