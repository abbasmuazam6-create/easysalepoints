<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ShopType;
use App\Models\FieldDefinition;

class FieldDefinitionsSeeder extends Seeder
{
    public function run()
    {
        // Get shop types
        $autoParts = ShopType::where('slug', 'auto-parts')->first();
        $feedFodder = ShopType::where('slug', 'feed-fodder')->first();

        if (!$autoParts && !$feedFodder) {
            $this->command->warn('⚠️ Shop types not found. Please run shop type seeder first.');
            return;
        }

        // ============================================
        // AUTO PARTS FIELD DEFINITIONS
        // ============================================
        if ($autoParts) {
            $autoPartsFields = [
                // Vehicle Compatibility
                [
                    'field_key' => 'vehicle_compatibility',
                    'field_label' => 'Vehicle Compatibility',
                    'field_type' => 'json',
                    'field_group' => 'Vehicle Information',
                    'is_required' => false,
                    'is_visible' => true,
                    'is_searchable' => true,
                    'options' => null,
                    'validation_rules' => ['nullable', 'array'],
                    'sort_order' => 1,
                ],
            ];

            foreach ($autoPartsFields as $field) {
                FieldDefinition::updateOrCreate(
                    [
                        'shop_type_id' => $autoParts->id,
                        'field_key' => $field['field_key'],
                    ],
                    array_merge($field, ['shop_type_id' => $autoParts->id])
                );
            }

            $this->command->info('✅ ' . count($autoPartsFields) . ' auto parts field definitions seeded!');
        }

        // ============================================
        // FEED & FODDER FIELD DEFINITIONS
        // ============================================
        if ($feedFodder) {
            $feedFodderFields = [
                // Feed Type
                [
                    'field_key' => 'feed_type_id',
                    'field_label' => 'Feed Type',
                    'field_type' => 'select',
                    'field_group' => 'Feed Information',
                    'is_required' => true,
                    'is_visible' => true,
                    'is_searchable' => true,
                    'options' => null, // Will be populated from feed_types table
                    'validation_rules' => ['required', 'exists:feed_types,id'],
                    'sort_order' => 1,
                ],
                // Storage Location
                [
                    'field_key' => 'storage_location',
                    'field_label' => 'Storage Location',
                    'field_type' => 'text',
                    'field_group' => 'Feed Information',
                    'is_required' => false,
                    'is_visible' => true,
                    'is_searchable' => false,
                    'options' => null,
                    'validation_rules' => ['nullable', 'string', 'max:255'],
                    'sort_order' => 2,
                ],
            ];

            foreach ($feedFodderFields as $field) {
                FieldDefinition::updateOrCreate(
                    [
                        'shop_type_id' => $feedFodder->id,
                        'field_key' => $field['field_key'],
                    ],
                    array_merge($field, ['shop_type_id' => $feedFodder->id])
                );
            }

            $this->command->info('✅ ' . count($feedFodderFields) . ' feed & fodder field definitions seeded!');
        }

        $this->command->info('🎉 Field definitions seeding completed!');
    }
}