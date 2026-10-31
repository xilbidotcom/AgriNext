<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
?>
<section class="hero"><div><span class="eyebrow">FROM MEASUREMENTS TO DECISIONS</span><h2>A workspace for irrigation insights.</h2><p>Explore forecasts, review model quality and turn analytical results into decisions for human review.</p></div><div class="hero-mark" aria-hidden="true">A<span>+</span></div></section>
<div class="grid three">
    <section class="card stat"><span class="eyebrow">REPORT</span><strong><?= $report ? 'Available' : 'Not loaded' ?></strong><p><?= $report ? 'Generated ' . h($report['generated_at']) : 'Add your own offline analysis.' ?></p></section>
    <section class="card stat"><span class="eyebrow">MODELS IN REPORT</span><strong><?= $report ? count($report['models']) : '—' ?></strong><p><?= $report ? 'Results from your local run.' : 'No results are bundled.' ?></p></section>
    <section class="card stat"><span class="eyebrow">DECISION MODE</span><strong>Human review</strong><p>Suggestions do not operate equipment.</p></section>
</div>
<?php if (!$report): empty_state(); else: ?>
<section class="card"><h2>Your report is ready to review</h2><p>Start with the model error and configured target band, then review the forecast and any estimated irrigation volume.</p><a class="button" href="?page=analytics">Open irrigation analytics</a></section>
<?php endif; ?>
<div class="grid two"><section class="card"><h2>Work with your own files</h2><p>The optional training command reads a local CSV. The interface reads its local JSON report. No API credentials are required.</p><a href="?page=help">How to run an analysis →</a></section><section class="card"><h2>A focused public edition</h2><p>This edition contains the dashboard, offline irrigation analytics and review suggestions. Maps, connected devices and hosted services are outside its scope.</p><a href="?page=settings">View workspace details →</a></section></div>
