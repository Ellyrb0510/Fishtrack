<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModelConfidenceThreshold
{
    private const int SettingsId = 1;

    public function current(): ?string
    {
        if (! Schema::hasTable('model_settings')) {
            return null;
        }

        $threshold = DB::table('model_settings')->where('id', self::SettingsId)->value('confidence_threshold');

        if (! is_numeric($threshold) || (float) $threshold < 0 || (float) $threshold > 1) {
            return null;
        }

        return number_format((float) $threshold, 3, '.', '');
    }

    public function save(string $threshold): bool
    {
        if (! Schema::hasTable('model_settings')) {
            return false;
        }

        DB::table('model_settings')->upsert(
            ['id' => self::SettingsId, 'confidence_threshold' => $threshold],
            ['id'],
            ['confidence_threshold'],
        );

        return true;
    }
}
