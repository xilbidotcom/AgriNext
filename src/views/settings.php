<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
?>
<section class="card"><h2>Local workspace</h2><dl class="details-list"><div><dt>Edition</dt><dd>AgriNEXT <?= h(AGRINEXT_VERSION) ?></dd></div><div><dt>Base release</dt><dd><?= h(AGRINEXT_BASE_VERSION) ?> · 12/10/2026</dd></div><div><dt>Report location</dt><dd><code>var/recommendations.json</code>, outside the web document root</dd></div><div><dt>Report status</dt><dd><?= $report ? 'Loaded and validated' : 'No valid report loaded' ?></dd></div><div><dt>Connected services</dt><dd>None</dd></div><div><dt>Accounts</dt><dd>No account system in this local edition</dd></div></dl></section>
<section class="card"><h2>Analysis settings</h2><p>Set the moisture target band and optional volume calibration when running the training command. They are recorded in the report and displayed alongside the results.</p><p>The interface is read-only. Re-run the command to replace the report, then refresh this page.</p><a class="button" href="?page=help">Open the setup guide</a></section>
