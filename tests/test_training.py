# Copyright 2026 Xilbi Sistemas de Informacion SL
# SPDX-License-Identifier: Apache-2.0
"""Temporary mathematical inputs test behavior; no retained dataset is bundled."""

import importlib.util
import json
import os
import subprocess
import tempfile
import unittest
from pathlib import Path

import numpy as np
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location("train_irrigation", ROOT / "ml" / "train_irrigation.py")
training = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(training)


class TrainingTests(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.path = Path(self.temporary.name) / "input.csv"
        self.frame = pd.DataFrame({
            "timestamp": pd.date_range("2026-01-01", periods=240, freq="h", tz="UTC").strftime("%Y-%m-%dT%H:%M:%SZ"),
            "soil_moisture_pct": 40 + 5 * np.sin(np.arange(240) / 12),
        })

    def write_input(self):
        self.frame.to_csv(self.path, index=False)
        return training.load_hourly(self.path)

    def test_chronological_split_purges_overlapping_labels(self):
        train, test, latest, _ = training.split_dataset(self.write_input())
        self.assertLess(train.index[-1] + pd.Timedelta(hours=24), test.index[0])
        self.assertGreaterEqual(len(train), 50)
        self.assertGreaterEqual(len(test), 10)
        self.assertEqual(len(latest), 1)

    def test_gap_is_preserved_instead_of_filled(self):
        missing_stamp = self.frame.loc[100, "timestamp"]
        self.frame = self.frame.drop(index=100)
        hourly = self.write_input()
        self.assertTrue(pd.isna(hourly.loc[missing_stamp, "soil_moisture_pct"]))
        features = training.build_features(hourly)
        self.assertTrue(pd.isna(features.loc[missing_stamp, "moisture_ma6"]))

    def test_gap_at_forecast_window_is_rejected(self):
        self.frame = self.frame.drop(index=238)
        with self.assertRaisesRegex(ValueError, "most recent window"):
            training.split_dataset(self.write_input())

    def test_no_irrigation_column_means_no_irrigation_features(self):
        features = training.build_features(self.write_input())
        self.assertFalse(any("irrigation" in name for name in features.columns))

    def test_subhourly_moisture_mean_and_incremental_volume_sum(self):
        self.frame["irrigation_litres"] = 2.0
        extra = self.frame.iloc[[0]].copy()
        extra["timestamp"] = "2026-01-01T00:30:00Z"
        extra["soil_moisture_pct"] = 60.0
        extra["irrigation_litres"] = 3.0
        self.frame = pd.concat([self.frame, extra], ignore_index=True)
        hourly = self.write_input()
        self.assertEqual(hourly.iloc[0]["soil_moisture_pct"], 50.0)
        self.assertEqual(hourly.iloc[0]["irrigation_litres"], 5.0)

    def test_duplicate_timestamp_rejected(self):
        self.frame.loc[1, "timestamp"] = self.frame.loc[0, "timestamp"]
        with self.assertRaisesRegex(ValueError, "Duplicate"):
            self.write_input()

    def test_unqualified_timestamp_rejected(self):
        self.frame.loc[0, "timestamp"] = "2026-01-01T00:00:00"
        with self.assertRaisesRegex(ValueError, "UTC offset"):
            self.write_input()

    def test_unexpected_columns_rejected(self):
        self.frame["unrelated_metadata"] = "not used"
        with self.assertRaisesRegex(ValueError, "Use only"):
            self.write_input()

    def test_missing_and_invalid_measurements_rejected(self):
        for value in (np.nan, np.inf, -1.0, 101.0):
            with self.subTest(value=value):
                self.frame.loc[0, "soil_moisture_pct"] = value
                with self.assertRaises(ValueError):
                    self.write_input()

    def test_constant_moisture_rejected(self):
        self.frame["soil_moisture_pct"] = 40.0
        with self.assertRaisesRegex(ValueError, "must vary"):
            training.split_dataset(self.write_input())

    def test_invalid_report_does_not_replace_existing_report(self):
        output = Path(self.temporary.name) / "report.json"
        output.write_text("original", encoding="utf-8")
        with self.assertRaises(ValueError):
            training.write_report(output, {"invalid": np.nan})
        self.assertEqual(output.read_text(), "original")
        self.assertEqual([p.name for p in output.parent.iterdir()], ["report.json"])

    @unittest.skipUnless(os.environ.get("AGRINEXT_TEST_TRAINING") == "1", "Set AGRINEXT_TEST_TRAINING=1 for optional training integration")
    def test_training_report_is_accepted_by_php(self):
        self.write_input()
        output = Path(self.temporary.name) / "report.json"
        result = training.main(["--input", str(self.path), "--target-min", "40", "--target-max", "60", "--epochs", "1", "--output", str(output)])
        self.assertEqual(result, 0)
        report = json.loads(output.read_text())
        self.assertEqual(report["schema_version"], 1)
        self.assertEqual(report["models"][0]["training"]["epochs"], 1)
        self.assertIsNone(report["models"][0]["recommendation"]["litres_per_pct"])
        check = subprocess.run([
            "php", "-r", "require $argv[1]; $r=load_report($argv[2]); exit($r['report'] === null ? 1 : 0);",
            str(ROOT / "src" / "recommendations.php"), str(output),
        ], check=False)
        self.assertEqual(check.returncode, 0)


if __name__ == "__main__":
    unittest.main()
