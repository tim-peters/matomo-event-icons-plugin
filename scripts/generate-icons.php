<?php

/**
 * Generates static SVG files in icons/material/ from icons/material-paths.json.
 *
 * Icons are served as static files directly by the web server instead of being
 * routed through the Matomo PHP controller (one full PHP bootstrap per icon).
 * Run this script whenever material-paths.json changes, e.g. after adding
 * custom icons.
 *
 * Usage:
 *   php scripts/generate-icons.php           write/update the SVG files
 *   php scripts/generate-icons.php --prune   also remove SVG files that have
 *                                            no counterpart in the JSON
 *
 * The generated files are wrapped in a 24x24 viewBox SVG, which matches the
 * markup previously produced by Controller::icon(), so rendering stays
 * identical.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script can only be run from the command line.\n");
    exit(1);
}

$pluginDir = dirname(__DIR__);
$jsonFile = $pluginDir . '/icons/material-paths.json';
$outputDir = $pluginDir . '/icons/material';

if (!is_file($jsonFile)) {
    fwrite(STDERR, "Error: {$jsonFile} not found.\n");
    exit(1);
}

$paths = json_decode((string)file_get_contents($jsonFile), true);
if (!is_array($paths)) {
    fwrite(STDERR, "Error: {$jsonFile} does not contain a valid JSON object.\n");
    exit(1);
}

if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true)) {
    fwrite(STDERR, "Error: unable to create directory {$outputDir}.\n");
    exit(1);
}

$prune = isset($argv[1]) && $argv[1] === '--prune';

$created = 0;
$updated = 0;
$pruned = 0;
$skipped = 0;

foreach ($paths as $name => $pathData) {
    $name = (string)$name;

    if (!preg_match('/^[a-z0-9_\-]+$/', $name)) {
        fwrite(STDERR, "Skipping invalid icon name: {$name}\n");
        $skipped++;
        continue;
    }

    $content = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">'
        . trim((string)$pathData) . '</svg>';

    $file = $outputDir . '/' . $name . '.svg';

    if (is_file($file) && (string)file_get_contents($file) === $content) {
        continue;
    }

    $existed = is_file($file);

    if (file_put_contents($file, $content) === false) {
        fwrite(STDERR, "Error: unable to write {$file}\n");
        exit(1);
    }

    if ($existed) {
        $updated++;
    } else {
        $created++;
    }
}

if ($prune) {
    $existing = glob($outputDir . '/*.svg');
    if (is_array($existing)) {
        foreach ($existing as $file) {
            $name = basename($file, '.svg');
            if (!array_key_exists($name, $paths) && unlink($file)) {
                $pruned++;
            }
        }
    }
}

printf(
    "Done: %d created, %d updated, %d pruned, %d skipped, %d total icons.\n",
    $created,
    $updated,
    $pruned,
    $skipped,
    count($paths)
);
