<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
if (!$report) { empty_state(); return; }
?>
<p class="lead">Forecasts and evaluation results from your local analysis. Moisture is expressed as a percentage; forecast error is in percentage points.</p>
<?php foreach ($report['models'] as $index => $model): $rec = $model['recommendation']; $summary = irrigation_summary($model); ?>
<section class="card model">
    <div class="section-heading"><h2>Model <?= $index + 1 ?></h2><span class="pill light">24-hour horizon</span></div>
    <dl class="metrics">
        <div><dt>Latest moisture</dt><dd><?= h(number_label($rec['now'])) ?>%</dd></div>
        <div><dt>Forecast moisture</dt><dd><?= $rec['pred_next_24h'] === null ? 'Not available' : h(number_label($rec['pred_next_24h'])) . '%' ?></dd></div>
        <div><dt>Configured target band</dt><dd><?= h(number_label($rec['target_band'][0])) ?>–<?= h(number_label($rec['target_band'][1])) ?>%</dd></div>
        <div><dt>Estimated volume</dt><dd><?= $summary['litres'] === null ? 'Not available' : h(number_label($summary['litres'])) . ' L' ?></dd></div>
    </dl>
    <p class="notice"><?= h($summary['message']) ?></p>
    <details><summary>Model evaluation and calibration</summary>
        <dl class="details-list">
            <div><dt>Mean absolute error (MAE)</dt><dd><?= h(number_label($model['metrics']['mae'])) ?> percentage points</dd></div>
            <div><dt>Root mean squared error (RMSE)</dt><dd><?= h(number_label($model['metrics']['rmse'])) ?> percentage points</dd></div>
            <div><dt>Training / test rows</dt><dd><?= $model['training']['train_rows'] ?> / <?= $model['training']['test_rows'] ?></dd></div>
            <div><dt>Training epochs</dt><dd><?= $model['training']['epochs'] ?></dd></div>
            <div><dt>Supplied calibration</dt><dd><?= $rec['litres_per_pct'] === null ? 'None supplied' : h(number_label($rec['litres_per_pct'])) . ' L per percentage point' ?></dd></div>
        </dl><p>Errors describe the held-out portion of this input file. They do not establish performance in other conditions.</p>
    </details>
</section>
<?php endforeach; ?>
