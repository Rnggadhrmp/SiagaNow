<?php

namespace App\Services;

final class ResidentGuides
{
    public function all(): array
    {
        $guide = json_decode(file_get_contents(resource_path('content/preparedness.json')), true, flags: JSON_THROW_ON_ERROR);
        $material = app(ResidentTraining::class)->read()['preparedness'] ?? null;
        if ($material) {
            // Keep checklist state personal. Only the wording comes from the shared material.
            $bag = array_column($material['bag'], 'item');
            $guide['topics']['tas']['sections'][0]['items'] = array_slice($bag, 0, 3);
            $guide['topics']['tas']['sections'][1]['items'] = array_slice($bag, 3);
            $guide['topics']['siaga']['sections'][0]['items'][1] = 'Siapkan tas siaga berisi '
                .mb_strtolower(implode(', ', $bag)).'.';
            $guide['topics']['siaga']['sections'][3]['items'] = array_column($material['checklist'], 'label');
            foreach (['risiko', 'banjir', 'longsor', 'cuaca', 'keluarga', 'evakuasi'] as $index => $key) {
                $guide['topics'][$key]['summary'] = $material['sections'][$index]['body'];
            }
        }

        return $guide;
    }

    public function __invoke(): array
    {
        return $this->all();
    }
}
