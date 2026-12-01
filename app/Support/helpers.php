<?php

use Carbon\Carbon;

if (! function_exists('id_date')) {
    function id_date($value, bool $long = false): string
    {
        if (! $value) {
            return '-';
        }

        $date = $value instanceof Carbon ? $value : Carbon::parse($value);

        return $date->locale('id')->translatedFormat($long ? 'j F Y' : 'd M Y');
    }
}

if (! function_exists('id_datetime')) {
    function id_datetime($value): string
    {
        if (! $value) {
            return '-';
        }

        return Carbon::parse($value)->locale('id')->translatedFormat('d M Y, H:i').' WITA';
    }
}

if (! function_exists('number_id')) {
    function number_id($value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }
}

if (! function_exists('percent_id')) {
    function percent_id($value, int $decimals = 1): string
    {
        return number_format((float) $value, $decimals, ',', '.').'%';
    }
}

if (! function_exists('survey_status_class')) {
    function survey_status_class(string $status): string
    {
        return match ($status) {
            'completed' => 'status-done',
            'running' => 'status-running',
            'late' => 'status-late',
            'cancelled' => 'status-cancelled',
            default => 'status-planned',
        };
    }
}

if (! function_exists('sps_status_class')) {
    function sps_status_class(string $status): string
    {
        return match ($status) {
            'excellent' => 'sps-excellent',
            'very_good' => 'sps-very-good',
            'good' => 'sps-good',
            'needs_improvement' => 'sps-needs-improvement',
            'poor' => 'sps-poor',
            default => 'sps-unrated',
        };
    }
}
