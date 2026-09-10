// ============================================================
// SHOP TYPE CONFIGURATIONS
// ============================================================

export interface ShopField {
  key: string;
  label: string;
  type: 'text' | 'number' | 'select' | 'textarea' | 'date';
  required?: boolean;
  step?: number;
  prefix?: string;
  suffix?: string;
  options?: Array<{ value: any; label: string }>;
  placeholder?: string;
  helper?: string;
  colSpan?: 1 | 2;
}

export interface ShopTypeConfig {
  id: string;
  label: string;
  icon: string;
  description?: string;
  
  features: {
    barcode: boolean;
    variants: boolean;
    batch: boolean;
    expiry: boolean;
    serial: boolean;
    warranty: boolean;
    multi_price: boolean;
    tags: boolean;
    decimal_stock: boolean;
    part_number: boolean;  // For auto parts
    compatibility: boolean; // For auto parts
  };
  
  fields: {
    sectionTitle: string;
    sectionIcon?: string;
    fields: ShopField[];
  };
  
  units: string[];
  variantAttributes?: string[];
  serialType?: 'serial' | 'imei';
  tableColumns: string[]; // Which columns to show in list
  filterOptions?: Record<string, any>; // Shop-specific filter options
}

// ============================================================
// SHOP TYPE DEFINITIONS
// ============================================================

export const SHOP_TYPES: Record<string, ShopTypeConfig> = {

  // ============================================================
  // 1. GENERAL RETAIL (Simplest)
  // ============================================================
  retail: {
    id: 'retail',
    label: 'General Retail',
    icon: 'fa-solid fa-store',
    description: 'Simple product management for general retail stores',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: false,
      warranty: false,
      multi_price: false,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Product Details',
      sectionIcon: 'fa-solid fa-box',
      fields: [],
    },
    
    units: ['Piece', 'Box', 'Pack', 'Dozen', 'Set'],
    tableColumns: ['name', 'sku', 'category', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 2. PHARMACY (Batch + Expiry)
  // ============================================================
  pharmacy: {
    id: 'pharmacy',
    label: 'Pharmacy',
    icon: 'fa-solid fa-prescription-bottle',
    description: 'Medicine management with batch and expiry tracking',
    
    features: {
      barcode: true,
      variants: false,
      batch: true,
      expiry: true,
      serial: false,
      warranty: false,
      multi_price: false,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Pharmacy Details',
      sectionIcon: 'fa-solid fa-pills',
      fields: [
        { 
          key: 'generic_name', 
          label: 'Generic Name', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., Paracetamol',
          colSpan: 1
        },
        { 
          key: 'manufacturer', 
          label: 'Manufacturer', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., GSK',
          colSpan: 1
        },
        { 
          key: 'strength', 
          label: 'Strength', 
          type: 'text',
          placeholder: 'e.g., 500mg',
          colSpan: 1
        },
        { 
          key: 'dosage_form', 
          label: 'Dosage Form', 
          type: 'select',
          options: [
            { value: 'tablet', label: 'Tablet' },
            { value: 'capsule', label: 'Capsule' },
            { value: 'syrup', label: 'Syrup' },
            { value: 'injection', label: 'Injection' },
            { value: 'cream', label: 'Cream' },
            { value: 'drops', label: 'Drops' },
            { value: 'ointment', label: 'Ointment' },
          ],
          colSpan: 1
        },
        { 
          key: 'pack_size', 
          label: 'Pack Size', 
          type: 'text',
          placeholder: 'e.g., 10 tablets per strip',
          colSpan: 2
        },
      ],
    },
    
    units: ['Tablet', 'Capsule', 'Bottle', 'Vial', 'Tube', 'Box', 'Strip'],
    tableColumns: ['name', 'sku', 'category', 'sale_price', 'stock', 'batch', 'expiry', 'status'],
  },

  // ============================================================
  // 3. MOBILE PHONES (Serial + Variants + Warranty)
  // ============================================================
  mobile: {
    id: 'mobile',
    label: 'Mobile Phones',
    icon: 'fa-solid fa-mobile-screen-button',
    description: 'Mobile phone management with IMEI tracking and variants',
    
    features: {
      barcode: true,
      variants: true,
      batch: false,
      expiry: false,
      serial: true,
      warranty: true,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Mobile Specifications',
      sectionIcon: 'fa-solid fa-microchip',
      fields: [
        { 
          key: 'model', 
          label: 'Model', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., Galaxy A55',
          colSpan: 1
        },
        { 
          key: 'storage', 
          label: 'Storage', 
          type: 'select',
          options: [
            { value: '64GB', label: '64GB' },
            { value: '128GB', label: '128GB' },
            { value: '256GB', label: '256GB' },
            { value: '512GB', label: '512GB' },
            { value: '1TB', label: '1TB' },
          ],
          colSpan: 1
        },
        { 
          key: 'ram', 
          label: 'RAM', 
          type: 'select',
          options: [
            { value: '4GB', label: '4GB' },
            { value: '6GB', label: '6GB' },
            { value: '8GB', label: '8GB' },
            { value: '12GB', label: '12GB' },
            { value: '16GB', label: '16GB' },
          ],
          colSpan: 1
        },
        { 
          key: 'color', 
          label: 'Color', 
          type: 'select',
          options: [
            { value: 'black', label: 'Black' },
            { value: 'white', label: 'White' },
            { value: 'silver', label: 'Silver' },
            { value: 'gold', label: 'Gold' },
            { value: 'blue', label: 'Blue' },
            { value: 'green', label: 'Green' },
            { value: 'red', label: 'Red' },
          ],
          colSpan: 1
        },
        { 
          key: 'condition', 
          label: 'Condition', 
          type: 'select',
          options: [
            { value: 'new', label: 'New' },
            { value: 'used', label: 'Used' },
            { value: 'refurbished', label: 'Refurbished' },
          ],
          colSpan: 1
        },
        { 
          key: 'network', 
          label: 'Network', 
          type: 'select',
          options: [
            { value: 'unlocked', label: 'Unlocked' },
            { value: 'locked', label: 'Locked' },
            { value: 'dual_sim', label: 'Dual SIM' },
          ],
          colSpan: 1
        },
      ],
    },
    
    units: ['Piece'],
    variantAttributes: ['Storage', 'RAM', 'Color'],
    serialType: 'imei',
    tableColumns: ['name', 'sku', 'model', 'storage', 'ram', 'color', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 4. AUTO SPARE PARTS (Part Number + Compatibility)
  // ============================================================
  auto_parts: {
    id: 'auto_parts',
    label: 'Auto Spare Parts',
    icon: 'fa-solid fa-car',
    description: 'Auto parts management with part numbers and vehicle compatibility',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: false,
      warranty: false,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: true,   // 🔥 Auto Parts specific
      compatibility: true, // 🔥 Auto Parts specific
    },
    
    fields: {
      sectionTitle: 'Auto Part Details',
      sectionIcon: 'fa-solid fa-gear',
      fields: [
        { 
          key: 'part_number', 
          label: 'Part Number', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., BP-00125',
          helper: 'Official manufacturer part number',
          colSpan: 1
        },
        { 
          key: 'manufacturer', 
          label: 'Manufacturer', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., Bosch, Denso',
          colSpan: 1
        },
        { 
          key: 'vehicle_make', 
          label: 'Vehicle Make', 
          type: 'text',
          placeholder: 'e.g., Toyota, Honda, BMW',
          colSpan: 1
        },
        { 
          key: 'vehicle_model', 
          label: 'Vehicle Model', 
          type: 'text',
          placeholder: 'e.g., Corolla, Civic, 3 Series',
          colSpan: 1
        },
        { 
          key: 'year_range', 
          label: 'Year Range', 
          type: 'text',
          placeholder: 'e.g., 2015-2020',
          helper: 'e.g., 2015-2020, 2018+',
          colSpan: 1
        },
        { 
          key: 'engine', 
          label: 'Engine', 
          type: 'text',
          placeholder: 'e.g., 1.8L, 2.0L Turbo',
          colSpan: 1
        },
        { 
          key: 'compatibility', 
          label: 'Compatibility Notes', 
          type: 'textarea',
          placeholder: 'List compatible vehicles, models, and any special notes',
          helper: 'e.g., Compatible with Toyota Corolla 2015-2020, 1.8L engine',
          colSpan: 2
        },
        { 
          key: 'material', 
          label: 'Material', 
          type: 'text',
          placeholder: 'e.g., Steel, Aluminum, Rubber',
          colSpan: 1
        },
        { 
          key: 'weight', 
          label: 'Weight (kg)', 
          type: 'number',
          step: 0.01,
          suffix: 'kg',
          colSpan: 1
        },
        { 
          key: 'oem_number', 
          label: 'OEM Number', 
          type: 'text',
          placeholder: 'e.g., 12345-67890',
          helper: 'Original Equipment Manufacturer number',
          colSpan: 1
        },
        { 
          key: 'cross_reference', 
          label: 'Cross Reference Numbers', 
          type: 'textarea',
          placeholder: 'e.g., BP-00125, 12345-67890, OEM-98765',
          helper: 'Alternative part numbers that are compatible',
          colSpan: 2
        },
        { 
          key: 'supplier', 
          label: 'Preferred Supplier', 
          type: 'text',
          placeholder: 'e.g., ABC Auto Parts',
          colSpan: 1
        },
        { 
          key: 'lead_time', 
          label: 'Lead Time (days)', 
          type: 'number',
          placeholder: 'e.g., 5',
          helper: 'Days to receive from supplier',
          colSpan: 1
        },
      ],
    },
    
    units: ['Piece', 'Set', 'Box', 'Pack'],
    tableColumns: ['name', 'part_number', 'sku', 'vehicle_make', 'vehicle_model', 'sale_price', 'stock', 'status'],
    filterOptions: {
      vehicle_make: [], // Will be populated from data
      vehicle_model: [],
      manufacturer: [],
    },
  },

  // ============================================================
  // 5. FEED & FODDER (Decimal Stock)
  // ============================================================
  feed_fodder: {
    id: 'feed_fodder',
    label: 'Feed & Fodder',
    icon: 'fa-solid fa-seedling',
    description: 'Feed and fodder management with decimal stock support',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: false,
      warranty: false,
      multi_price: true,
      tags: true,
      decimal_stock: true, // 🔥 KEY FEATURE
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Feed Details',
      sectionIcon: 'fa-solid fa-tractor',
      fields: [
        { 
          key: 'feed_type', 
          label: 'Feed Type', 
          type: 'select',
          required: true,
          options: [
            { value: 'silage', label: 'Silage' },
            { value: 'hay', label: 'Hay' },
            { value: 'straw', label: 'Straw' },
            { value: 'cattle_feed', label: 'Cattle Feed' },
            { value: 'poultry_feed', label: 'Poultry Feed' },
            { value: 'sheep_goat_feed', label: 'Sheep/Goat Feed' },
            { value: 'mineral_feed', label: 'Mineral Feed' },
            { value: 'feed_mixture', label: 'Feed Mixture' },
            { value: 'other', label: 'Other' },
          ],
          colSpan: 1
        },
        { 
          key: 'grade', 
          label: 'Quality/Grade', 
          type: 'select',
          options: [
            { value: 'premium', label: 'Premium' },
            { value: 'standard', label: 'Standard' },
            { value: 'economy', label: 'Economy' },
            { value: 'organic', label: 'Organic' },
          ],
          colSpan: 1
        },
        { 
          key: 'source', 
          label: 'Source', 
          type: 'text',
          placeholder: 'e.g., Local Farm, Imported',
          colSpan: 1
        },
        { 
          key: 'storage_location', 
          label: 'Storage Location', 
          type: 'text',
          placeholder: 'e.g., Warehouse A, Section 3',
          colSpan: 1
        },
        { 
          key: 'production_date', 
          label: 'Production Date', 
          type: 'date',
          colSpan: 1
        },
        { 
          key: 'moisture_content', 
          label: 'Moisture Content (%)', 
          type: 'number',
          step: 0.1,
          suffix: '%',
          placeholder: 'e.g., 15.5',
          colSpan: 1
        },
        { 
          key: 'nutritional_value', 
          label: 'Nutritional Value', 
          type: 'textarea',
          placeholder: 'e.g., Protein 18%, Fiber 25%, Energy 2.5 Mcal/kg',
          colSpan: 2
        },
      ],
    },
    
    units: ['Ton', 'Kg', 'Gram', 'Maund', 'Bag', 'Bale', 'Liter'],
    tableColumns: ['name', 'sku', 'feed_type', 'unit', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 6. GROCERY (Simple with Expiry)
  // ============================================================
  grocery: {
    id: 'grocery',
    label: 'Grocery',
    icon: 'fa-solid fa-cart-shopping',
    description: 'Grocery management with batch and expiry tracking',
    
    features: {
      barcode: true,
      variants: false,
      batch: true,
      expiry: true,
      serial: false,
      warranty: false,
      multi_price: false,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Grocery Details',
      sectionIcon: 'fa-solid fa-basket-shopping',
      fields: [
        { 
          key: 'pack_size', 
          label: 'Pack Size', 
          type: 'text',
          placeholder: 'e.g., 500g, 1kg, 5L',
          colSpan: 1
        },
        { 
          key: 'brand', 
          label: 'Brand', 
          type: 'text',
          placeholder: 'e.g., Nestlé, Unilever',
          colSpan: 1
        },
        { 
          key: 'ingredients', 
          label: 'Ingredients', 
          type: 'textarea',
          placeholder: 'List ingredients...',
          colSpan: 2
        },
        { 
          key: 'nutrition_facts', 
          label: 'Nutrition Facts', 
          type: 'textarea',
          placeholder: 'e.g., Calories 200, Protein 5g',
          colSpan: 2
        },
      ],
    },
    
    units: ['Kg', 'Gram', 'Liter', 'Piece', 'Pack', 'Box', 'Carton', 'Bottle'],
    tableColumns: ['name', 'sku', 'category', 'pack_size', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 7. ELECTRONICS (Serial + Warranty)
  // ============================================================
  electronics: {
    id: 'electronics',
    label: 'Electronics',
    icon: 'fa-solid fa-plug',
    description: 'Electronics management with serial tracking and warranty',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: true,
      warranty: true,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Electronics Specifications',
      sectionIcon: 'fa-solid fa-microchip',
      fields: [
        { 
          key: 'model', 
          label: 'Model', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., 65" Smart TV',
          colSpan: 1
        },
        { 
          key: 'brand', 
          label: 'Brand', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., Sony, LG, Samsung',
          colSpan: 1
        },
        { 
          key: 'specifications', 
          label: 'Specifications', 
          type: 'textarea',
          placeholder: 'List key specifications',
          colSpan: 2
        },
        { 
          key: 'voltage', 
          label: 'Voltage', 
          type: 'text',
          placeholder: 'e.g., 220-240V',
          colSpan: 1
        },
        { 
          key: 'power', 
          label: 'Power (Watts)', 
          type: 'number',
          suffix: 'W',
          placeholder: 'e.g., 150',
          colSpan: 1
        },
        { 
          key: 'color', 
          label: 'Color', 
          type: 'text',
          placeholder: 'e.g., Black, White',
          colSpan: 1
        },
        { 
          key: 'dimensions', 
          label: 'Dimensions', 
          type: 'text',
          placeholder: 'e.g., 120cm x 70cm x 10cm',
          colSpan: 1
        },
        { 
          key: 'installation_required', 
          label: 'Installation Required', 
          type: 'select',
          options: [
            { value: 'yes', label: 'Yes' },
            { value: 'no', label: 'No' },
          ],
          colSpan: 1
        },
      ],
    },
    
    units: ['Piece'],
    serialType: 'serial',
    tableColumns: ['name', 'sku', 'model', 'brand', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 8. CLOTHING (Variants)
  // ============================================================
  clothing: {
    id: 'clothing',
    label: 'Clothing',
    icon: 'fa-solid fa-tshirt',
    description: 'Clothing management with size and color variants',
    
    features: {
      barcode: true,
      variants: true,
      batch: false,
      expiry: false,
      serial: false,
      warranty: false,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Clothing Details',
      sectionIcon: 'fa-solid fa-scissors',
      fields: [
        { 
          key: 'material', 
          label: 'Material', 
          type: 'text',
          placeholder: 'e.g., 100% Cotton, Polyester Blend',
          colSpan: 1
        },
        { 
          key: 'season', 
          label: 'Season', 
          type: 'select',
          options: [
            { value: 'summer', label: 'Summer' },
            { value: 'winter', label: 'Winter' },
            { value: 'spring', label: 'Spring' },
            { value: 'autumn', label: 'Autumn' },
            { value: 'all_season', label: 'All Season' },
          ],
          colSpan: 1
        },
        { 
          key: 'gender', 
          label: 'Target Gender', 
          type: 'select',
          options: [
            { value: 'men', label: 'Men' },
            { value: 'women', label: 'Women' },
            { value: 'unisex', label: 'Unisex' },
            { value: 'kids', label: 'Kids' },
            { value: 'baby', label: 'Baby' },
          ],
          colSpan: 1
        },
        { 
          key: 'pattern', 
          label: 'Pattern', 
          type: 'text',
          placeholder: 'e.g., Striped, Checkered, Plain',
          colSpan: 1
        },
        { 
          key: 'care_instructions', 
          label: 'Care Instructions', 
          type: 'textarea',
          placeholder: 'e.g., Machine wash cold, Do not bleach, Iron medium',
          colSpan: 2
        },
      ],
    },
    
    units: ['Piece', 'Pair', 'Set'],
    variantAttributes: ['Size', 'Color'],
    tableColumns: ['name', 'sku', 'category', 'sale_price', 'stock', 'variants_count', 'status'],
  },

  // ============================================================
  // 9. COSMETICS
  // ============================================================
  cosmetics: {
    id: 'cosmetics',
    label: 'Cosmetics',
    icon: 'fa-solid fa-wand-magic-sparkles',
    description: 'Cosmetics management with shade and batch tracking',
    
    features: {
      barcode: true,
      variants: true,
      batch: true,
      expiry: true,
      serial: false,
      warranty: false,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Cosmetics Details',
      sectionIcon: 'fa-solid fa-spray-can-sparkles',
      fields: [
        { 
          key: 'brand', 
          label: 'Brand', 
          type: 'text', 
          required: true,
          placeholder: 'e.g., L\'Oréal, MAC',
          colSpan: 1
        },
        { 
          key: 'shade', 
          label: 'Shade / Color', 
          type: 'text',
          placeholder: 'e.g., Ruby Red, Nude Beige',
          colSpan: 1
        },
        { 
          key: 'volume', 
          label: 'Volume / Size', 
          type: 'text',
          placeholder: 'e.g., 50ml, 30g',
          colSpan: 1
        },
        { 
          key: 'skin_type', 
          label: 'Skin/Hair Type', 
          type: 'select',
          options: [
            { value: 'all', label: 'All Skin Types' },
            { value: 'normal', label: 'Normal' },
            { value: 'dry', label: 'Dry' },
            { value: 'oily', label: 'Oily' },
            { value: 'combination', label: 'Combination' },
            { value: 'sensitive', label: 'Sensitive' },
          ],
          colSpan: 1
        },
        { 
          key: 'ingredients', 
          label: 'Ingredients', 
          type: 'textarea',
          placeholder: 'List key ingredients...',
          colSpan: 2
        },
      ],
    },
    
    units: ['Piece', 'Box', 'Set', 'Tube', 'Bottle', 'Jar'],
    variantAttributes: ['Shade', 'Size'],
    tableColumns: ['name', 'sku', 'brand', 'shade', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 10. HARDWARE
  // ============================================================
  hardware: {
    id: 'hardware',
    label: 'Hardware',
    icon: 'fa-solid fa-hammer',
    description: 'Hardware management with material and size tracking',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: false,
      warranty: false,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: true,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Hardware Details',
      sectionIcon: 'fa-solid fa-wrench',
      fields: [
        { 
          key: 'part_number', 
          label: 'Part Number', 
          type: 'text',
          placeholder: 'e.g., HW-00125',
          colSpan: 1
        },
        { 
          key: 'material', 
          label: 'Material', 
          type: 'select',
          options: [
            { value: 'steel', label: 'Steel' },
            { value: 'stainless_steel', label: 'Stainless Steel' },
            { value: 'aluminum', label: 'Aluminum' },
            { value: 'brass', label: 'Brass' },
            { value: 'copper', label: 'Copper' },
            { value: 'iron', label: 'Iron' },
            { value: 'plastic', label: 'Plastic' },
            { value: 'rubber', label: 'Rubber' },
            { value: 'wood', label: 'Wood' },
          ],
          colSpan: 1
        },
        { 
          key: 'size', 
          label: 'Size', 
          type: 'text',
          placeholder: 'e.g., 10mm, M8x1.25',
          colSpan: 1
        },
        { 
          key: 'color', 
          label: 'Color', 
          type: 'text',
          placeholder: 'e.g., Silver, Black',
          colSpan: 1
        },
        { 
          key: 'weight_per_unit', 
          label: 'Weight per Unit', 
          type: 'number',
          step: 0.01,
          suffix: 'kg',
          placeholder: 'e.g., 0.5',
          colSpan: 1
        },
        { 
          key: 'specifications', 
          label: 'Specifications', 
          type: 'textarea',
          placeholder: 'e.g., Tensile strength, temperature rating',
          colSpan: 2
        },
      ],
    },
    
    units: ['Piece', 'Kg', 'Box', 'Pack', 'Roll', 'Meter'],
    tableColumns: ['name', 'part_number', 'sku', 'material', 'sale_price', 'stock', 'status'],
  },

  // ============================================================
  // 11. FURNITURE
  // ============================================================
  furniture: {
    id: 'furniture',
    label: 'Furniture',
    icon: 'fa-solid fa-couch',
    description: 'Furniture management with dimensions and assembly tracking',
    
    features: {
      barcode: true,
      variants: false,
      batch: false,
      expiry: false,
      serial: false,
      warranty: true,
      multi_price: true,
      tags: true,
      decimal_stock: false,
      part_number: false,
      compatibility: false,
    },
    
    fields: {
      sectionTitle: 'Furniture Details',
      sectionIcon: 'fa-solid fa-chair',
      fields: [
        { 
          key: 'material', 
          label: 'Material', 
          type: 'select',
          options: [
            { value: 'wood', label: 'Wood' },
            { value: 'metal', label: 'Metal' },
            { value: 'plastic', label: 'Plastic' },
            { value: 'glass', label: 'Glass' },
            { value: 'leather', label: 'Leather' },
            { value: 'fabric', label: 'Fabric' },
            { value: 'marble', label: 'Marble' },
          ],
          colSpan: 1
        },
        { 
          key: 'color', 
          label: 'Color', 
          type: 'text',
          placeholder: 'e.g., Walnut, Black, White',
          colSpan: 1
        },
        { 
          key: 'width', 
          label: 'Width (cm)', 
          type: 'number',
          step: 0.1,
          suffix: 'cm',
          colSpan: 1
        },
        { 
          key: 'height', 
          label: 'Height (cm)', 
          type: 'number',
          step: 0.1,
          suffix: 'cm',
          colSpan: 1
        },
        { 
          key: 'depth', 
          label: 'Depth (cm)', 
          type: 'number',
          step: 0.1,
          suffix: 'cm',
          colSpan: 1
        },
        { 
          key: 'weight', 
          label: 'Weight (kg)', 
          type: 'number',
          step: 0.5,
          suffix: 'kg',
          colSpan: 1
        },
        { 
          key: 'assembly_required', 
          label: 'Assembly Required', 
          type: 'select',
          options: [
            { value: 'yes', label: 'Yes' },
            { value: 'no', label: 'No' },
          ],
          colSpan: 1
        },
        { 
          key: 'delivery_required', 
          label: 'Delivery Required', 
          type: 'select',
          options: [
            { value: 'yes', label: 'Yes' },
            { value: 'no', label: 'No' },
          ],
          colSpan: 1
        },
        { 
          key: 'finish', 
          label: 'Finish', 
          type: 'text',
          placeholder: 'e.g., Matte, Glossy, Distressed',
          colSpan: 1
        },
      ],
    },
    
    units: ['Piece', 'Set'],
    tableColumns: ['name', 'sku', 'category', 'material', 'sale_price', 'stock', 'status'],
  },
};