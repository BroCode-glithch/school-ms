<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ClassResultResource extends JsonResource
{
    public function toArray($request): array
    {
        $data = is_array($this->resource) ? $this->resource : [
            'class_id' => $this->id,
            'term' => null,
            'results' => [],
        ];

        // Normalize each student result
        if (!empty($data['results']) && is_array($data['results'])) {
            $data['results'] = array_map(function ($r) {
                if (isset($r['average_percentage'])) {
                    $r['average_percentage'] = $this->formatPercent($r['average_percentage']);
                }

                if (isset($r['subjects']) && is_array($r['subjects'])) {
                    $r['subjects'] = array_map(function ($s) {
                        if (isset($s['percentage'])) {
                            $s['percentage'] = $this->formatPercent($s['percentage']);
                        }

                        if (isset($s['weighted_percentage'])) {
                            $s['weighted_percentage'] = $this->formatPercent($s['weighted_percentage']);
                        }

                        if (isset($s['credit_unit'])) {
                            $s['credit_unit'] = (int) $s['credit_unit'];
                        }

                        return $s;
                    }, $r['subjects']);
                }

                if (isset($r['gpa'])) {
                    $r['gpa'] = round((float) $r['gpa'], 2);
                }

                return $r;
            }, $data['results']);
        }

        return $data;
    }

    protected function formatPercent($val): string
    {
        $num = round((float) $val, 2);
        if (floor($num) == $num) {
            return (string) intval($num) . '%';
        }
        return rtrim(sprintf('%.2f', $num), '0') . '%';
    }
}
