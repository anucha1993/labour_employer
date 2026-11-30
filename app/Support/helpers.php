<?php

use Carbon\Carbon;

if (! function_exists('is_blank_date')) {
    function is_blank_date($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        $value = (string) $value;

        return $value === '0000-00-00' || str_starts_with($value, '0000-00-00') || str_starts_with($value, '1899-12-30');
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($value, string $format = 'd/m/Y', string $empty = '-'): string
    {
        if (is_blank_date($value)) {
            return $empty;
        }
        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable $e) {
            return $empty;
        }
    }
}

if (! function_exists('fmt_datetime')) {
    function fmt_datetime($value, string $empty = '-'): string
    {
        return fmt_date($value, 'd/m/Y H:i', $empty);
    }
}

if (! function_exists('days_left_text')) {
    /** The API already computed days_left; this only words it. */
    function days_left_text(?int $days): string
    {
        if ($days === null) {
            return '-';
        }
        if ($days < 0) {
            return 'หมดอายุแล้ว ' . abs($days) . ' วัน';
        }
        if ($days === 0) {
            return 'หมดอายุวันนี้';
        }

        return 'เหลือ ' . $days . ' วัน';
    }
}

if (! function_exists('level_icon')) {
    function level_icon(?string $level): string
    {
        return ['expired' => 'mdi-alert-circle', 'critical' => 'mdi-clock-alert', 'warning' => 'mdi-clock-alert', 'ok' => 'mdi-check-circle'][$level ?? 'none'] ?? 'mdi-calendar';
    }
}

if (! function_exists('status_color')) {
    function status_color(?string $job): string
    {
        return ['job' => 'success', 'resign' => 'secondary', 'escape' => 'danger'][$job ?? ''] ?? 'secondary';
    }
}
