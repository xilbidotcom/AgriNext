#!/usr/bin/env python3
# Copyright 2026 Xilbi Sistemas de Informacion SL
# SPDX-License-Identifier: Apache-2.0
"""Train a local 24-hour moisture forecast from a user-supplied CSV."""

import argparse
import json
import math
import os
import sys
import tempfile
from datetime import datetime, timezone
from pathlib import Path

import numpy as np
import pandas as pd

HORIZON_HOURS = 24
MAX_INPUT_BYTES = 50 * 1024 * 1024
MAX_HOURLY_ROWS = 200_000


def load_hourly(path):
    """Normalize explicit units and timestamps; never fill missing observations."""
    path = Path(path)
    if not path.is_file() or path.stat().st_size > MAX_INPUT_BYTES:
        raise ValueError("Input must be a local CSV file of at most 50 MB.")
    frame = pd.read_csv(path)
    required = {"timestamp", "soil_moisture_pct"}
    if not required.issubset(frame.columns) or set(frame.columns) - required - {"irrigation_litres"}:
        raise ValueError("Use only timestamp, soil_moisture_pct and optional irrigation_litres columns.")
    if len(frame) < 160:
        raise ValueError("Supply at least 160 hourly observations; more may be needed when gaps exist.")
    stamps = frame.pop("timestamp")
    if not stamps.map(lambda value: isinstance(value, str)).all():
        raise ValueError("Each timestamp must be an ISO 8601 string with an explicit UTC offset.")
    if not stamps.str.match(r"^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$").all():
        raise ValueError("Each timestamp must include seconds and Z or an explicit UTC offset.")
    try:
        index = pd.to_datetime(stamps, utc=True, format="ISO8601", errors="raise")
    except (ValueError, TypeError):
        raise ValueError("Input contains invalid timestamps.") from None
    if index.duplicated().any():
        raise ValueError("Duplicate timestamps are not supported; resolve them before training.")
    for column in frame:
        try:
            frame[column] = pd.to_numeric(frame[column], errors="raise")
        except (ValueError, TypeError):
            raise ValueError("Measurement columns must contain numbers only.") from None
        if not np.isfinite(frame[column].to_numpy(dtype=float)).all():
            raise ValueError("Missing or non-finite measurements are not supported.")
    if not frame["soil_moisture_pct"].between(0, 100).all():
        raise ValueError("Soil moisture must already be on the 0–100 percentage scale.")
    if "irrigation_litres" in frame and (frame["irrigation_litres"] < 0).any():
        raise ValueError("Recorded irrigation volumes cannot be negative.")
    frame.index = pd.DatetimeIndex(index)
    frame = frame.sort_index()
    if (frame.index[-1] - frame.index[0]).total_seconds() / 3600 > MAX_HOURLY_ROWS - 1:
        raise ValueError("The input time span exceeds the supported number of hourly intervals.")
    hourly = frame[["soil_moisture_pct"]].resample("1h").mean()
    if "irrigation_litres" in frame:
        hourly["irrigation_litres"] = frame["irrigation_litres"].resample("1h").sum(min_count=1)
    if len(hourly) < 160:
        raise ValueError("Supply observations covering at least 160 hours.")
    return hourly


def build_features(hourly):
    """Retain the rolling moisture and optional irrigation features."""
    features = hourly.copy()
    for hours in (6, 12):
        features[f"moisture_ma{hours}"] = hourly["soil_moisture_pct"].rolling(hours, min_periods=hours).mean()
    if "irrigation_litres" in hourly:
        for hours in (6, 12, 24):
            features[f"irrigation_sum{hours}"] = hourly["irrigation_litres"].rolling(hours, min_periods=hours).sum()
    return features


def split_dataset(hourly):
    features = build_features(hourly)
    data = features.assign(target=hourly["soil_moisture_pct"].shift(-HORIZON_HOURS)).dropna()
    split = int(len(data) * 0.8)
    test = data.iloc[split:]
    if test.empty:
        raise ValueError("Not enough complete windows for a chronological test split.")
    # Labels at t+24 must precede the first test feature timestamp.
    train = data.loc[data.index + pd.Timedelta(hours=HORIZON_HOURS) < test.index[0]]
    if len(train) < 50 or len(test) < 10:
        raise ValueError("Need at least 50 training and 10 test rows after the 24-hour separation.")
    if train["target"].std() < 1e-6:
        raise ValueError("Training moisture must vary; constant observations cannot train this model.")
    latest = features.iloc[-1:]
    if latest.isna().any().any():
        raise ValueError("The most recent window is incomplete. Supply continuous recent observations.")
    return train, test, latest, list(features.columns)


def train_model(train, test, latest, features, epochs):
    # Imported only for training; input validation and feature checks need no ML runtime.
    os.environ.setdefault("TF_CPP_MIN_LOG_LEVEL", "2")
    os.environ.setdefault("CUDA_VISIBLE_DEVICES", "-1")
    try:
        import tensorflow as tf
        from tensorflow import keras
    except ImportError:
        raise RuntimeError("Install ml/requirements.txt in a virtual environment before training.") from None

    keras.utils.set_random_seed(42)
    mean = train[features].mean().to_numpy(dtype=np.float64)
    scale = train[features].std(ddof=0).to_numpy(dtype=np.float64)
    scale[scale < 1e-12] = 1.0

    def normalized(frame):
        return ((frame[features].to_numpy(dtype=np.float64) - mean) / scale).astype(np.float32)

    x_train, x_test, x_latest = normalized(train), normalized(test), normalized(latest)
    y_train = train["target"].to_numpy(dtype=np.float32)
    y_test = test["target"].to_numpy(dtype=np.float64)
    if not all(np.isfinite(array).all() for array in (x_train, x_test, x_latest)):
        raise ValueError("Feature values exceed the supported numerical range.")
    model = keras.Sequential([
        keras.layers.Input(shape=(len(features),)),
        keras.layers.Dense(64, activation="relu"),
        keras.layers.Dense(32, activation="relu"),
        keras.layers.Dense(1, activation="linear"),
    ])
    model.compile(optimizer="adam", loss="mse")
    # The test set is evaluated only after training; no test-driven early stopping.
    options = tf.data.Options()
    options.threading.private_threadpool_size = 1
    dataset = tf.data.Dataset.from_tensor_slices((x_train, y_train))
    dataset = dataset.shuffle(len(train), seed=42).batch(32).with_options(options)
    model.fit(dataset, epochs=epochs, verbose=0, shuffle=False)
    predicted = model(x_test, training=False).numpy().reshape(-1).astype(np.float64)
    forecast = float(model(x_latest, training=False).numpy()[0, 0])
    if not np.isfinite(predicted).all():
        raise RuntimeError("Training did not produce finite evaluation results.")
    errors = predicted - y_test
    metrics = {"mae": float(np.mean(np.abs(errors))), "rmse": float(np.sqrt(np.mean(errors ** 2)))}
    if not all(math.isfinite(value) for value in metrics.values()):
        raise RuntimeError("Training did not produce finite error metrics.")
    return forecast if math.isfinite(forecast) and 0 <= forecast <= 100 else None, metrics


def write_report(path, report):
    """Replace the local report atomically, retaining no intermediate report on failure."""
    path = Path(path)
    path.parent.mkdir(parents=True, exist_ok=True)
    temporary = None
    try:
        with tempfile.NamedTemporaryFile(mode="w", encoding="utf-8", dir=path.parent, delete=False) as handle:
            temporary = Path(handle.name)
            json.dump(report, handle, indent=2, allow_nan=False)
            handle.write("\n")
        temporary.replace(path)
    finally:
        if temporary is not None and temporary.exists():
            temporary.unlink()


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--input", type=Path, required=True, help="Your local CSV file")
    parser.add_argument("--target-min", type=float, required=True, help="Lower target moisture percentage")
    parser.add_argument("--target-max", type=float, required=True, help="Upper target moisture percentage")
    parser.add_argument("--litres-per-pct", type=float, help="Independently validated litres per moisture percentage point")
    parser.add_argument("--epochs", type=int, default=20)
    parser.add_argument("--output", type=Path, default=Path(__file__).resolve().parents[1] / "var" / "recommendations.json")
    args = parser.parse_args(argv)
    if not 0 <= args.target_min < args.target_max <= 100:
        parser.error("Choose finite target percentages with 0 <= minimum < maximum <= 100.")
    if args.litres_per_pct is not None and (not math.isfinite(args.litres_per_pct) or args.litres_per_pct <= 0):
        parser.error("Calibration must be a finite positive number.")
    if not 1 <= args.epochs <= 1000:
        parser.error("Epochs must be between 1 and 1000.")
    if args.output.resolve() == args.input.resolve():
        parser.error("Output must be different from the input file.")
    try:
        hourly = load_hourly(args.input)
        train, test, latest, features = split_dataset(hourly)
        forecast, metrics = train_model(train, test, latest, features, args.epochs)
        report = {
            "schema_version": 1,
            "generated_at": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ"),
            "models": [{
                "recommendation": {
                    "now": float(hourly["soil_moisture_pct"].iloc[-1]),
                    "pred_next_24h": forecast,
                    "target_band": [args.target_min, args.target_max],
                    "litres_per_pct": args.litres_per_pct,
                },
                "metrics": metrics,
                "training": {"train_rows": len(train), "test_rows": len(test), "epochs": args.epochs},
            }],
        }
        write_report(args.output, report)
    except (ValueError, RuntimeError, OSError, pd.errors.ParserError):
        # Avoid echoing raw input contents or local file paths in console diagnostics.
        print("Analysis failed. Check the input requirements, installed dependencies and output permissions. The existing report was not replaced.", file=sys.stderr)
        return 1
    print("Analysis complete. Refresh the local interface to review the report.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
