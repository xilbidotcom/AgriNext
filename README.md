# AgriNEXT

Copyright 2026 Xilbi Sistemas de Informacion SL

SPDX-License-Identifier: Apache-2.0

AgriNEXT supports the review of irrigation forecasts and agricultural decision-support results. This public edition provides a local PHP interface and an optional offline Python training pipeline.

**Version:** `1.3-public.1` · **Edition date:** 31 October 2026 · **Based on:** AgriNEXT 1.3, dated 12 October 2026.

## Included

- An overview, irrigation analytics, review suggestions, workspace information and help.
- A neural network that forecasts soil moisture 24 hours ahead from a user-supplied CSV.
- Chronological evaluation, explicit moisture targets and optional user-supplied irrigation calibration.
- Local styles and project logos; the interface has no external script or font dependencies.

The interface starts empty. No datasets, trained models or recorded results are bundled. Maps, digital-twin rendering, connected sensors, network monitoring, hosted weather/satellite services, account management and remote equipment control are not part of this edition. The public interface cannot operate agricultural equipment.

## Run the interface

Requires PHP 8.1 or later with its standard JSON support. From the repository directory:

```sh
php -S 127.0.0.1:8080 -t public
```

Open **http://127.0.0.1:8080**. No database, account or API key is needed. Stop the server with `Ctrl+C`.

Use `public/` as the web document root, and keep the development server bound to the local computer. This edition has no authentication and is intended for local use. Do not serve the repository root or expose the development server to the Internet.

## Run an analysis

The Python component is optional. Use Python 3.11 or 3.12 and a virtual environment:

```sh
python3 -m venv .venv
. .venv/bin/activate
python -m pip install -r ml/requirements.txt
```

Place your own CSV in `var/input.csv`. Required columns are `timestamp` and `soil_moisture_pct`; `irrigation_litres` is optional. See the [input and training guide](ml/README.md) before preparing your file.

Choose a lower and upper target percentage suitable for your own conditions. Replace the uppercase placeholders:

```sh
python ml/train_irrigation.py --input var/input.csv \
  --target-min LOWER_PERCENT --target-max UPPER_PERCENT
```

The command writes `var/recommendations.json`. Refresh the interface to see the result. Add `--litres-per-pct YOUR_VALIDATED_CALIBRATION` only if you have an independently validated conversion from moisture percentage points to litres. Without calibration, the interface shows the forecast but no volume estimate.

The `var/` directory and common data, model and secret file extensions are ignored by Git. Keep your own inputs and outputs there; ignore rules are not a substitute for checking what you commit.

## Method and limitations

The pipeline retains the rolling-feature and dense-network approach of AgriNEXT's irrigation analytics. This edition uses explicit local input columns, user-defined targets, a 24-hour separation between training labels and the test period, and no inferred irrigation-volume fallback. Results therefore need not reproduce those from other AgriNEXT editions.

Training uses only the supplied file. Forecast error measures a chronological holdout from that file, not performance at other sites or in other seasons. Target ranges and volume calibration require independent validation. Suggested actions need human review and are not scheduled, dispatched or saved as completed work.

## Project structure

| Directory | Purpose |
| --- | --- |
| `public/` | Web entry point, styles and logos |
| `src/` | Report validation, presentation and decision-review logic |
| `ml/` | Optional offline training command |
| `var/` | Your local input and output files, excluded from Git |
| `docs/` | Report specification |
| `tests/` | Tests that construct temporary inputs during execution |

## Verification

```sh
php tests/report_test.php
python -m unittest discover -s tests -p 'test_*.py'
```

Python tests require NumPy and pandas from `ml/requirements.txt`; the optional training test also requires TensorFlow. Set `AGRINEXT_TEST_TRAINING=1` to exercise a short training run. Test inputs are generated temporarily; they are not field measurements, validation datasets or performance benchmarks.

## Funding acknowledgement and disclaimer

<p>
  <img src="public/assets/eu-funding.png" alt="Co-funded by the European Union" width="279" height="62">
  &nbsp;&nbsp;
  <img src="public/assets/sns-ju.png" alt="Smart Networks and Services Joint Undertaking (SNS JU)" width="140" height="48">
  &nbsp;&nbsp;
  <img src="public/assets/6g-path.png" alt="6G-PATH" width="75" height="54">
</p>

The AgriNEXT has indirectly received funding from the Smart Networks and Services Joint Undertaking (SNS JU) under the European Union's Horizon Europe research and innovation programme, via the 6G-PATH – Open Call #1 issued and executed under the 6G-PATH project (Grant Agreement no. 101139172).

This publication reflects only the author's views. The European Commission (EC), the Smart Networks and Services Joint Undertaking (SNS JU) and the 6G-PATH consortium are not liable for any use that may be made of the information contained therein.

## Licence

Copyright 2026 Xilbi Sistemas de Informacion SL

SPDX-License-Identifier: Apache-2.0

Software and documentation are licensed under [Apache 2.0](LICENSE). See [NOTICE](NOTICE) and [BRANDING.md](BRANDING.md) for attribution and the separate treatment of logos and trademarks.
