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
            ['name' => "Alex's Damsel", 'model_class_name' => 'Alexanders Damsel', 'is_unclassified' => false, 'description' => 'A small damselfish species commonly found in coral reef environments.'],
            ['name' => 'Blue-barred Parrotfish', 'model_class_name' => 'Blue-barred parrotfish', 'is_unclassified' => false, 'description' => 'A parrotfish species with blue bars, commonly found on tropical coral reefs.'],
            ['name' => 'Bluespot Damselfish', 'model_class_name' => 'Bluespot Damselfish', 'is_unclassified' => false, 'description' => 'Damselfish characterized by distinctive blue spots on its body, typically inhabiting shallow reef areas.'],
            ['name' => 'Globehead Parrotfish', 'model_class_name' => 'Globehead Parrotfish', 'is_unclassified' => false, 'description' => 'A parrotfish species with a rounded head profile, important for coral reef health through grazing.'],
            ['name' => 'Mottled Spinefoot', 'model_class_name' => 'Mottled Spinefoot', 'is_unclassified' => false, 'description' => 'Rabbitfish species with mottled coloration and venomous spines, commonly found in tropical waters.'],
            ['name' => 'Peacock Grouper', 'model_class_name' => 'Peacock Grouper', 'is_unclassified' => false, 'description' => 'A colorful grouper species with peacock-like patterns, inhabiting coral reefs and rocky areas.'],
            ['name' => 'Spiny Chromis', 'model_class_name' => 'Spiny Chromis', 'is_unclassified' => false, 'description' => 'Small damselfish species known for its spiny dorsal fins, typically found in reef habitats.'],
            ['name' => 'Staghorn Damselfish', 'model_class_name' => 'Staghorn Damselfish', 'is_unclassified' => false, 'description' => 'Damselfish species often associated with staghorn coral formations in reef ecosystems.'],
            ['name' => 'Striped Eel Catfish', 'model_class_name' => 'Striped eel Catfish', 'is_unclassified' => false, 'description' => 'Catfish species with eel-like body and distinctive striping, found in sandy or muddy bottom habitats.'],
            ['name' => 'White-spine Surgeonfish', 'model_class_name' => 'White-spine Surgeonfish', 'is_unclassified' => false, 'description' => 'Surgeonfish characterized by white spine-like projections, grazing on algae in coral reef environments.'],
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
