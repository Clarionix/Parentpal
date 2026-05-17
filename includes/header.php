<?php
// ParentPal - Common HTML Head
function renderHead($title = 'ParentPal', $extraCss = []) {
    $base = '/ParentPal%20Maternal%20System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ParentPal - Maternal & Newborn Health Management System">
    <title><?= htmlspecialchars($title) ?> | ParentPal</title>
    <link rel="icon" type="image/png" href="<?= $base ?>/Picture/DELACRUZ_PARENTPAL%20(1).png">
    <!-- Main CSS -->
    <link rel="stylesheet" href="<?= $base ?>/assets/css/main.css">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= $base . '/' . $css ?>">
    <?php endforeach; ?>
</head>
<body>
<?php
}

function renderFooterScripts($extraJs = []) {
    $base = '/ParentPal%20Maternal%20System';
?>
    <script src="<?= $base ?>/assets/js/main.js"></script>
    <?php foreach ($extraJs as $js): ?>
    <script src="<?= $base . '/' . $js ?>"></script>
    <?php endforeach; ?>
</body>
</html>
<?php
}
