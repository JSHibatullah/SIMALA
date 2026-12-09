<?php

// Shared asset URLs keep browser caches reusable across admin and customer pages.
function simala_asset(string $path): string
{
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/login.php'));
    $directory = preg_replace('~/(admin|pelanggan|proses)$~', '', $directory);
    $base = rtrim($directory, '/.');
    $file = __DIR__ . '/../assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';

    return htmlspecialchars($base . '/assets/' . $path . '?v=' . $version, ENT_QUOTES, 'UTF-8');
}
