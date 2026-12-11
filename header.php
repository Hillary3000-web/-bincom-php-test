<?php
// Top of every page: Bootstrap and the navigation bar.
// Each page sets $page_title before including this file.
$current_page = basename($_SERVER['PHP_SELF']);

$nav_links = [
    'index.php'         => 'Home',
    'polling_unit.php'  => 'Polling Unit Result',
    'lga_result.php'    => 'LGA Total',
    'add_result.php'    => 'Add New Result',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title); ?> | Delta State 2011 Election Results</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-md navbar-dark bg-success mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Delta State 2011 Results</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto">
                <?php foreach ($nav_links as $file => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $file === $current_page ? 'active fw-semibold' : ''; ?>"
                           href="<?php echo $file; ?>"><?php echo $label; ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container pb-5">
