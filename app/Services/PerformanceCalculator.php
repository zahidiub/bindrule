<?php

namespace App\Services;

use App\Models\KpiDefinition;

final class PerformanceCalculator
{
    /**
     * @param  array<string, float|int|string>  $scores
     * @return array{total: string, rating: string, weights: array<string, string>}
     */
    public function score(array $scores): array
    {
        $weights = KpiDefinition::query()
            ->whereNull('role_id')
            ->pluck('weight', 'category');

        $defaults = [
            'productivity' => '40.00',
            'quality' => '25.00',
            'timeliness' => '15.00',
            'client_service' => '10.00',
            'conduct' => '10.00',
        ];

        $total = '0.00';
        $used = [];
        foreach ($defaults as $category => $fallback) {
            $weight = (string) ($weights[$category] ?? $fallback);
            $score = (string) ($scores[$category] ?? 0);
            $used[$category] = $weight;
            $total = bcadd($total, bcdiv(bcmul($score, $weight, 4), '100', 4), 4);
        }

        $total = bcadd($total, '0', 2);

        $rating = match (true) {
            bccomp($total, '95', 2) >= 0 => 'Outstanding',
            bccomp($total, '85', 2) >= 0 => 'Excellent',
            bccomp($total, '75', 2) >= 0 => 'Good',
            bccomp($total, '60', 2) >= 0 => 'Needs Improvement',
            default => 'Unsatisfactory',
        };

        return ['total' => $total, 'rating' => $rating, 'weights' => $used];
    }
}
