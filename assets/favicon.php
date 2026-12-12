<?php
$role = $_GET['role'] ?? 'home';

$icons = [
    'home'    => ['H', '#198754'],
    'student' => ['S', '#0d6efd'],
    'company' => ['C', '#fd7e14'],
    'admin'   => ['A', '#dc3545']
];

[$letter, $color] = $icons[$role] ?? $icons['home'];

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
<rect width="64" height="64" rx="12" fill="' . $color . '"/>
<text x="32" y="45" font-family="Arial,sans-serif"
font-size="42" font-weight="bold" text-anchor="middle"
fill="white">' . $letter . '</text>
</svg>';
?>