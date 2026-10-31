<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';

$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    ++$checks;
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

// Transient values exercise decision boundaries; they are not field results.
$model = [
    'recommendation' => ['now' => 40.0, 'pred_next_24h' => 35.0, 'target_band' => [40.0, 60.0], 'litres_per_pct' => null],
    'metrics' => ['mae' => 1.0, 'rmse' => 2.0],
    'training' => ['train_rows' => 100, 'test_rows' => 20, 'epochs' => 1],
];
$report = ['schema_version' => 1, 'generated_at' => gmdate('Y-m-d\TH:i:s\Z'), 'models' => [$model]];
check(valid_report($report), 'A report with finite values should be accepted.');
$summary = irrigation_summary($model);
check($summary['deficit'] === 15.0 && $summary['litres'] === null, 'Missing calibration must not invent a volume.');
$model['recommendation']['litres_per_pct'] = 10.0;
check(irrigation_summary($model)['litres'] === 150.0, 'Validated calibration should scale the predicted deficit.');
$model['recommendation']['pred_next_24h'] = null;
check(irrigation_summary($model)['litres'] === null, 'A missing prediction must not fall back to the observed value.');
$model['recommendation']['pred_next_24h'] = 60.0;
check(irrigation_summary($model)['litres'] === 0.0, 'A forecast above the midpoint should give no deficit.');
$model['recommendation']['pred_next_24h'] = 0.0;
check(irrigation_summary($model)['deficit'] === 50.0, 'Zero is a valid forecast, not a missing value.');
check(number_label(100.0) === '100' && number_label(10.0, 0) === '10', 'Formatting must preserve integer zeroes.');
check(h('<script>') === '&lt;script&gt;', 'HTML content should be escaped.');
foreach (['label' => '<script>alert(1)</script>', 'extra' => 'unexpected'] as $key => $value) {
    $invalid = $report;
    $invalid['models'][0][$key] = $value;
    check(!valid_report($invalid), 'Unrecognized metadata should be rejected.');
}
foreach ([NAN, INF, -1.0, 101.0, '40'] as $invalidValue) {
    $invalid = $report;
    $invalid['models'][0]['recommendation']['now'] = $invalidValue;
    check(!valid_report($invalid), 'Invalid moisture values should be rejected.');
}
foreach (['2026-02-31T12:00:00Z', 'invalid', '2026-10-31T24:00:00Z'] as $date) {
    $invalid = $report;
    $invalid['generated_at'] = $date;
    check(!valid_report($invalid), 'Invalid calendar dates should be rejected.');
}
$temporary = tempnam(sys_get_temp_dir(), 'agrinext-test-');
try {
    file_put_contents($temporary, json_encode($report, JSON_THROW_ON_ERROR));
    check(load_report($temporary)['report'] !== null, 'A valid local file should load.');
    file_put_contents($temporary, '{');
    check(load_report($temporary)['error'] !== null, 'Malformed JSON should produce a controlled error.');
    file_put_contents($temporary, str_repeat(' ', 1048577));
    check(load_report($temporary)['error'] !== null, 'Oversized reports should not load.');
} finally {
    unlink($temporary);
}
check(load_report($temporary)['error'] === null, 'An absent file should be an empty workspace, not a failure.');
echo "$checks report checks passed.\n";
