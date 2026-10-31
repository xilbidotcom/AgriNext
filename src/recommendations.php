<?php
// Copyright 2026 Xilbi Sistemas de Informacion SL
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);

function finite_number(mixed $value): bool
{
    return (is_int($value) || is_float($value)) && is_finite((float) $value);
}

function exact_keys(array $value, array $keys): bool
{
    return count($value) === count($keys) && array_diff($keys, array_keys($value)) === [];
}

/** Validate the public report format; arbitrary metadata is never rendered. */
function valid_report(mixed $report): bool
{
    if (!is_array($report) || !exact_keys($report, ['schema_version', 'generated_at', 'models'])
        || $report['schema_version'] !== 1 || !is_string($report['generated_at'])
        || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $report['generated_at'])
        || !is_array($report['models']) || !array_is_list($report['models'])
        || count($report['models']) < 1 || count($report['models']) > 100) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $report['generated_at'], new DateTimeZone('UTC'));
    if (!$date || $date->format('Y-m-d\TH:i:s\Z') !== $report['generated_at']) {
        return false;
    }
    foreach ($report['models'] as $model) {
        if (!is_array($model) || !exact_keys($model, ['recommendation', 'metrics', 'training'])) {
            return false;
        }
        $rec = $model['recommendation'];
        if (!is_array($rec) || !exact_keys($rec, ['now', 'pred_next_24h', 'target_band', 'litres_per_pct'])
            || !finite_number($rec['now']) || $rec['now'] < 0 || $rec['now'] > 100
            || !is_array($rec['target_band']) || !array_is_list($rec['target_band'])
            || count($rec['target_band']) !== 2) {
            return false;
        }
        [$low, $high] = $rec['target_band'];
        if (!finite_number($low) || !finite_number($high) || $low < 0 || $high > 100 || $low >= $high
            || ($rec['pred_next_24h'] !== null && (!finite_number($rec['pred_next_24h']) || $rec['pred_next_24h'] < 0 || $rec['pred_next_24h'] > 100))
            || ($rec['litres_per_pct'] !== null && (!finite_number($rec['litres_per_pct']) || $rec['litres_per_pct'] <= 0))) {
            return false;
        }
        if (!is_array($model['metrics']) || !exact_keys($model['metrics'], ['mae', 'rmse'])) {
            return false;
        }
        foreach ($model['metrics'] as $metric) {
            if (!finite_number($metric) || $metric < 0) {
                return false;
            }
        }
        if (!is_array($model['training']) || !exact_keys($model['training'], ['train_rows', 'test_rows', 'epochs'])) {
            return false;
        }
        foreach ($model['training'] as $count) {
            if (!is_int($count) || $count < 1) {
                return false;
            }
        }
    }
    return true;
}

function load_report(string $path): array
{
    if (!is_file($path)) {
        return ['report' => null, 'error' => null];
    }
    if (!is_readable($path) || filesize($path) > 1048576) {
        return ['report' => null, 'error' => 'The local report cannot be read or exceeds the 1 MB limit.'];
    }
    try {
        $content = file_get_contents($path);
        $report = json_decode($content === false ? '' : $content, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        return ['report' => null, 'error' => 'The local report is not valid JSON.'];
    }
    if (!valid_report($report)) {
        return ['report' => null, 'error' => 'The local report does not match the supported format. See Help for the report specification.'];
    }
    return ['report' => $report, 'error' => null];
}

/** Convert a forecast to a review suggestion, without issuing equipment commands. */
function irrigation_summary(array $model): array
{
    $rec = $model['recommendation'];
    $prediction = $rec['pred_next_24h'];
    if ($prediction === null) {
        return ['status' => 'unavailable', 'deficit' => null, 'litres' => null, 'message' => 'No valid forecast is available. Review the input and model before making a decision.'];
    }
    $midpoint = array_sum($rec['target_band']) / 2;
    $deficit = max(0.0, $midpoint - $prediction);
    $litres = $rec['litres_per_pct'] === null ? null : $deficit * $rec['litres_per_pct'];
    if ($litres !== null && !is_finite($litres)) {
        $litres = null;
    }
    if ($deficit === 0.0) {
        return ['status' => 'review', 'deficit' => 0.0, 'litres' => $litres, 'message' => 'No deficit relative to the configured target midpoint. Review current conditions before taking action.'];
    }
    return [
        'status' => 'review', 'deficit' => $deficit, 'litres' => $litres,
        'message' => $litres === null
            ? 'A moisture deficit is predicted. Supply a validated calibration before estimating irrigation volume.'
            : 'A moisture deficit is predicted. Review the estimate and local conditions before planning irrigation.',
    ];
}
