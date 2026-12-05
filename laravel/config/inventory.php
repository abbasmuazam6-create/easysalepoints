<?php

/*
|--------------------------------------------------------------------------
| Inventory presets per shop type
|--------------------------------------------------------------------------
| The Inventory module is general. To use it for a NEW shop type, add an
| entry here with the shop type's slug (no code changes needed), and show
| the Inventory menu for that type in the frontend (INVENTORY_MENU).
| Every value is only a starting suggestion; shops can type their own.
*/

return [
    'default' => [
        'groups' => ['General', 'Packaging'],
        'units' => ['pcs', 'kg', 'g', 'litre', 'ml', 'pack', 'box', 'dozen'],
        'wastage_reasons' => ['Damaged', 'Expired', 'Lost', 'Other'],
        'starter_items' => [],
    ],

    'restaurant' => [
        'groups' => ['Meat', 'Chicken', 'Fish', 'Rice & Flour', 'Oil & Ghee', 'Spices', 'Vegetables', 'Dairy', 'Drinks', 'Packaging', 'Gas & Fuel'],
        'units' => ['kg', 'g', 'litre', 'ml', 'pcs', 'dozen', 'pack', 'bottle', 'crate', 'cylinder'],
        'wastage_reasons' => ['Spoiled', 'Burnt', 'Expired', 'Dropped', 'Returned by customer', 'Staff meal', 'Other'],
        'starter_items' => [
            // [name, group, unit, minimum stock]
            ['Chicken (boneless)', 'Chicken', 'kg', 5],
            ['Chicken (with bone)', 'Chicken', 'kg', 10],
            ['Mutton', 'Meat', 'kg', 5],
            ['Beef mince (qeema)', 'Meat', 'kg', 5],
            ['Fish (fresh)', 'Fish', 'kg', 5],
            ['Basmati rice', 'Rice & Flour', 'kg', 20],
            ['Atta (flour)', 'Rice & Flour', 'kg', 20],
            ['Cooking oil', 'Oil & Ghee', 'litre', 10],
            ['Ghee', 'Oil & Ghee', 'kg', 2],
            ['Yogurt (dahi)', 'Dairy', 'kg', 3],
            ['Milk (doodh)', 'Dairy', 'litre', 5],
            ['Tomatoes', 'Vegetables', 'kg', 5],
            ['Onions', 'Vegetables', 'kg', 10],
            ['Green chillies', 'Vegetables', 'kg', 1],
            ['Ginger & garlic paste', 'Spices', 'kg', 1],
            ['Red chilli powder', 'Spices', 'kg', 1],
            ['Salt', 'Spices', 'kg', 2],
            ['Karahi masala', 'Spices', 'kg', 1],
            ['Soft drinks 500ml', 'Drinks', 'bottle', 24],
            ['Takeaway boxes', 'Packaging', 'pcs', 100],
            ['Shopping bags', 'Packaging', 'pcs', 100],
        ],
    ],
];
