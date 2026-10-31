# Report format, schema version 1

Copyright 2026 Xilbi Sistemas de Informacion SL

SPDX-License-Identifier: Apache-2.0

The interface reads UTF-8 JSON from `var/recommendations.json`, outside the web document root. Reports must be no larger than 1 MB. Unknown fields, numeric strings, invalid dates and non-finite numbers are rejected. No example dataset is included.

## Top-level fields

| Field | Type | Meaning |
| --- | --- | --- |
| `schema_version` | Integer, exactly `1` | This report contract |
| `generated_at` | String | Actual report generation time in UTC, formatted `YYYY-MM-DDTHH:MM:SSZ` |
| `models` | List of 1–100 objects | Model results, shown as Model 1, Model 2 and so on |

Each model contains exactly `recommendation`, `metrics` and `training` objects.

## `recommendation`

| Field | Type / units | Meaning |
| --- | --- | --- |
| `now` | Finite number, 0–100% | Latest hourly moisture observation |
| `pred_next_24h` | Finite number, 0–100%, or `null` | Forecast moisture; `null` means a valid forecast is unavailable |
| `target_band` | Two finite numbers, percentages | User-configured lower and upper targets; `0 ≤ lower < upper ≤ 100` |
| `litres_per_pct` | Finite positive number or `null` | Independently supplied calibration in litres per moisture percentage point; `null` means absent |

Zero is a valid observation, forecast or deficit, and is never used as a missing-value marker. A missing forecast cannot produce an irrigation estimate. Missing calibration leaves the volume unavailable. Displayed deficits and volumes are calculated from the fields above; they are not stored observations or commands.

## `metrics`

| Field | Type / units | Meaning |
| --- | --- | --- |
| `mae` | Finite nonnegative number, percentage points | Mean absolute error on held-out targets |
| `rmse` | Finite nonnegative number, percentage points | Root mean squared error on held-out targets |

## `training`

| Field | Type | Meaning |
| --- | --- | --- |
| `train_rows` | Positive integer | Complete training rows after temporal separation |
| `test_rows` | Positive integer | Complete held-out rows |
| `epochs` | Positive integer | Completed training epochs |

The report intentionally contains no source path, measurement identifier, geographic metadata or free-text model messages. The public release contains no reports; all displayed results originate from files supplied to the local installation.
