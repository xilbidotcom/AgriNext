# Offline irrigation analytics

Copyright 2026 Xilbi Sistemas de Informacion SL

SPDX-License-Identifier: Apache-2.0

`train_irrigation.py` reads a local CSV and produces a report for the PHP interface. It does not retrieve measurements from devices, databases or external services. Python 3.11 or 3.12 is supported with the dependencies in `requirements.txt`.

## Input columns

| Column | Type and unit | Requirement |
| --- | --- | --- |
| `timestamp` | ISO 8601 timestamp, including seconds and `Z` or an explicit `±HH:MM` UTC offset | Required; unique after conversion to UTC |
| `soil_moisture_pct` | Finite number, percentage on a 0–100 scale | Required; explicitly convert the source units before use |
| `irrigation_litres` | Finite nonnegative number, litres delivered in the observation interval | Optional; incremental volume, not a cumulative meter reading |

No other columns are accepted. Each file represents one anonymous measurement series. The command produces one model result and does not include source filenames, account details or measurement labels in its report.

Supply at least 160 hours of observations with variation in moisture. Missing values and duplicate timestamps are rejected. The maximum file size is 50 MB and the maximum time span is 200,000 hourly intervals. A longer input may be needed when there are gaps.

## Processing and evaluation

1. Validate units, values and timezone-qualified timestamps, then sort in UTC.
2. Resample into hourly bins labelled by their start time: mean soil moisture and summed interval irrigation volume, if supplied.
3. Keep empty hours missing. Do not interpolate, forward-fill or backfill.
4. Build current moisture and trailing 6-hour and 12-hour mean features. If irrigation volumes are present, also use the hourly volume and trailing 6-hour, 12-hour and 24-hour sums.
5. Set the target to moisture 24 hours after the feature timestamp. Discard rows with incomplete feature windows or missing targets.
6. Reserve the final 20% of complete rows for testing. Exclude training rows whose target timestamps reach or cross the first test timestamp. Require at least 50 training rows and 10 test rows after this separation.
7. Standardize features using training-set means and population standard deviations. Retain constant features with a scale of one.
8. Train a dense network with 64 and 32 ReLU units and a linear output, using Adam, mean squared error, batches of 32 and 20 epochs by default. The random seed is 42; numerical results may vary by dependency version and execution environment.
9. Evaluate the held-out rows once after training. Report MAE and RMSE in moisture percentage points.
10. Forecast from the latest complete feature window. A non-finite forecast or one outside 0–100% becomes `null`; it is not clipped or replaced by an observation.

The target band is required. The interface calculates a deficit as `max(0, target midpoint - forecast)`. With an independently supplied positive calibration, estimated litres equal the deficit multiplied by litres per percentage point. No irrigation history is interpreted as proof of a calibration, and no default crop target is assumed.

## Command options

| Option | Meaning |
| --- | --- |
| `--input PATH` | Required local CSV |
| `--target-min NUMBER` | Required lower target percentage, at least zero |
| `--target-max NUMBER` | Required upper target percentage, greater than the lower value and no greater than 100 |
| `--litres-per-pct NUMBER` | Optional independently validated, finite positive conversion |
| `--epochs INTEGER` | 1–1000; default 20 |
| `--output PATH` | Local output; default `var/recommendations.json` in the repository |

The interface always reads its repository's `var/recommendations.json`. An alternative output path is useful for separate local experiments but is not loaded automatically. Reports are replaced atomically only on a successful run. A failed run leaves an existing report unchanged; check the displayed generation timestamp to avoid confusing an older report with a new run.

This command saves a report only. It does not save model weights, training histories, input copies or environmental measurements. Keep your input file and dependency versions privately if you need to repeat an analysis.
