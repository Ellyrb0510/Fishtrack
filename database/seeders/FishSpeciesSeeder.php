<?php

namespace Database\Seeders;

use App\Models\FishSpecies;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FishSpeciesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $species = [
            ['name' => 'Spiny Chromis', 'model_class_name' => 'Spiny Chromis', 'is_unclassified' => false],
            ['name' => 'Peacock Grouper', 'model_class_name' => 'Peacock Grouper', 'is_unclassified' => false],
            ['name' => 'Mottled Spinefoot', 'model_class_name' => 'Mottled Spinefoot', 'is_unclassified' => false],
            ['name' => 'Staghorn Damselfish', 'model_class_name' => 'Staghorn Damselfish', 'is_unclassified' => false],
            ['name' => 'Striped Eel Catfish', 'model_class_name' => 'Striped Eel Catfish', 'is_unclassified' => false],
            ['name' => "Alex's Damsel", 'model_class_name' => 'Alexanders damsel', 'is_unclassified' => false],
            ['name' => 'Unclassified Fish', 'model_class_name' => 'Unclassified Fish', 'is_unclassified' => true],
        ];

        foreach ($species as $speciesDetails) {
            $speciesDetails['slug'] = Str::slug($speciesDetails['name']);

            FishSpecies::query()->updateOrCreate(
                ['slug' => $speciesDetails['slug']],
                $speciesDetails,
            );
        }
    }
}
