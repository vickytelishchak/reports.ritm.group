<?php

namespace App\Services;

use DateTime;

class CalendarService
{
    /**
     * Determine if date is weekday or weekend
     */
    public function getDayType(?DateTime $date): string
    {
        if (!$date) {
            return 'unknown';
        }

        $dayOfWeek = (int)$date->format('N'); // 1 (Monday) to 7 (Sunday)

        // Saturday (6) or Sunday (7) = weekend
        if ($dayOfWeek >= 6) {
            return 'weekend';
        }

        return 'weekday';
    }

    /**
     * Get date range for selection (last 7 days + today)
     */
    public function getDateRange(int $days = 7): array
    {
        $dates = [];
        $today = new DateTime();

        for ($i = 0; $i < $days; $i++) {
            $date = clone $today;
            $date->modify("-{$i} days");
            
            $dates[] = [
                'date' => $date->format('Y-m-d'),
                'display' => $this->formatDateDisplay($date),
                'day_type' => $this->getDayType($date),
            ];
        }

        return $dates;
    }

    /**
     * Format date for display in Telegram
     */
    private function formatDateDisplay(DateTime $date): string
    {
        $today = new DateTime();
        $yesterday = (clone $today)->modify('-1 day');

        if ($date->format('Y-m-d') === $today->format('Y-m-d')) {
            return '📅 Сьогодні (' . $date->format('d.m.Y') . ')';
        }

        if ($date->format('Y-m-d') === $yesterday->format('Y-m-d')) {
            return '📆 Вчора (' . $date->format('d.m.Y') . ')';
        }

        $dayNames = [
            1 => 'Пн',
            2 => 'Вт',
            3 => 'Ср',
            4 => 'Чт',
            5 => 'Пт',
            6 => 'Сб',
            7 => 'Нд',
        ];

        $dayNum = (int)$date->format('N');
        return $dayNames[$dayNum] . ' ' . $date->format('d.m.Y');
    }
}
