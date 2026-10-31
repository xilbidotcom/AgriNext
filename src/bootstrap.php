<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

require_once __DIR__ . '/release.php';
require_once __DIR__ . '/funding.php';
require_once __DIR__ . '/recommendations.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function number_label(int|float|null $value, int $decimals = 2): string
{
    if ($value === null || !is_finite((float) $value)) {
        return 'Not available';
    }
    $formatted = number_format($value, $decimals, '.', ',');
    return $decimals > 0 ? rtrim(rtrim($formatted, '0'), '.') : $formatted;
}

function empty_state(string $title = 'No analytics report yet'): void
{
    echo '<section class="card empty"><span class="eyebrow">YOUR LOCAL WORKSPACE</span><h2>' . h($title) . '</h2>';
    echo '<p>This edition includes no datasets or trained models. Run the offline analysis with your own input file to display results here.</p>';
    echo '<a class="button" href="?page=help">Read the setup guide</a></section>';
}
