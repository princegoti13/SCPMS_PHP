<?php
$name = trim((string)($_GET['n'] ?? 'U'));
$size = max(32, min(512, (int)($_GET['s'] ?? 128)));

$parts = preg_split('/\s+/', $name) ?: ['U'];
$ini   = strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
if ($ini === '') $ini = 'U';

$colors = [
    'H' => '#198754', // Home - Green
    'S' => '#1443fd', // Student - Blue
    'C' => '#e614fd', // Company - Orange
    'A' => '#dc3545'  // Admin - Red
];

$color = $colors[strtoupper(mb_substr($name, 0, 1))] ?? '#4f46e5';

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 128 128">'
    . '<rect width="128" height="128" rx="26" fill="' . $color . '"/>'
    . '<text x="50%" y="50%" dy=".36em" text-anchor="middle" fill="#fff" '
    . 'font-family="Segoe UI,Arial,sans-serif" font-size="52" font-weight="700">'
    . htmlspecialchars($ini, ENT_QUOTES) . '</text></svg>';