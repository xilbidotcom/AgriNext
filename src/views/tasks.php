<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
if (!$report) { empty_state('No review suggestions yet'); return; }
?>
<p class="lead">These suggestions are calculated from the current report. They are not scheduled work orders and are not saved as completed actions.</p>
<?php foreach ($report['models'] as $index => $model): $summary = irrigation_summary($model); ?>
<section class="card"><span class="eyebrow">MODEL <?= $index + 1 ?></span><h2>Review irrigation needs</h2><p><?= h($summary['message']) ?></p>
<?php if ($summary['deficit'] !== null): ?><p>Predicted deficit relative to the target midpoint: <strong><?= h(number_label($summary['deficit'])) ?> percentage points</strong>.</p><?php endif; ?>
<?php if ($summary['litres'] !== null): ?><p>Calibrated estimate: <strong><?= h(number_label($summary['litres'])) ?> L</strong>.</p><?php endif; ?>
<a href="?page=analytics">Review the supporting analytics →</a></section>
<?php endforeach; ?>
