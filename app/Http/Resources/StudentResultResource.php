<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        // If resource already an array (from service), normalize it
        $data = is_array($this->resource) ? $this->resource : [
            'student_id' => $this->id,
            'term' => null,
            'subjects' => [],
        ];

        // Normalize subject-level fields
        if (!empty($data['subjects']) && is_array($data['subjects'])) {
            $data['subjects'] = array_map(function ($s) {
                // Format percentage or weighted_percentage to strings with %
                if (isset($s['percentage'])) {
                    $s['percentage'] = $this->formatPercent($s['percentage']);
                }

                if (isset($s['weighted_percentage'])) {
                    $s['weighted_percentage'] = $this->formatPercent($s['weighted_percentage']);
                }

                // Ensure totals are numbers
                if (isset($s['total'])) {
                    $s['total'] = (float) $s['total'];
                }

                if (isset($s['credit_unit'])) {
                    $s['credit_unit'] = (int) $s['credit_unit'];
                }

                if (isset($s['grade_point'])) {
                    $s['grade_point'] = is_numeric($s['grade_point']) ? (float) $s['grade_point'] : $s['grade_point'];
                }

                return $s;
            }, $data['subjects']);
        }

        // Top-level normalizations
        if (isset($data['average_percentage'])) {
            $data['average_percentage'] = $this->formatPercent($data['average_percentage']);
        }

        if (isset($data['gpa'])) {
            $data['gpa'] = round((float) $data['gpa'], 2);
        }

        return $data;
    }

    protected function formatPercent($val): string
    {
        $num = round((float) $val, 2);
        // remove trailing .00
        if (floor($num) == $num) {
            return (string) intval($num) . '%';
        }
        return rtrim(sprintf('%.2f', $num), '0') . '%';
    }
}
