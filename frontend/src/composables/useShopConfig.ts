import { computed, ref, type ComputedRef, type Ref } from 'vue';
import { SHOP_TYPES, type ShopTypeConfig, type ShopField } from '@/config/shop-types';
import { useAuthStore } from '@/stores/auth';

export function useShopConfig() {
  const authStore = useAuthStore();
  
  // Get current shop type slug from authenticated user
  const shopTypeSlug = computed(() => {
    return authStore.user?.shop?.shop_type?.slug || 'retail';
  });
  
  // Get full shop type configuration
  const shopConfig = computed<ShopTypeConfig>(() => {
    return SHOP_TYPES[shopTypeSlug.value] || SHOP_TYPES.retail;
  });
  
  // ============================================================
  // FEATURE CHECKS
  // ============================================================
  
  /**
   * Check if a specific feature is enabled for the current shop
   */
  const hasFeature = (feature: keyof ShopTypeConfig['features']): boolean => {
    return shopConfig.value?.features?.[feature] || false;
  };
  
  /**
   * Check if multiple features are ALL enabled
   */
  const hasAllFeatures = (features: (keyof ShopTypeConfig['features'])[]): boolean => {
    return features.every(f => hasFeature(f));
  };
  
  /**
   * Check if ANY of the features are enabled
   */
  const hasAnyFeature = (features: (keyof ShopTypeConfig['features'])[]): boolean => {
    return features.some(f => hasFeature(f));
  };
  
  // Convenience feature methods
  const hasBarcode = () => hasFeature('barcode');
  const hasVariants = () => hasFeature('variants');
  const hasBatch = () => hasFeature('batch');
  const hasExpiry = () => hasFeature('expiry');
  const hasSerial = () => hasFeature('serial');
  const hasWarranty = () => hasFeature('warranty');
  const hasMultiPrice = () => hasFeature('multi_price');
  const hasTags = () => hasFeature('tags');
  const hasDecimalStock = () => hasFeature('decimal_stock');
  const hasPartNumber = () => hasFeature('part_number');
  const hasCompatibility = () => hasFeature('compatibility');
  
  // ============================================================
  // FIELD ACCESSORS
  // ============================================================
  
  /**
   * Get shop-specific fields for the current shop type
   */
  const shopFields = computed<ShopField[]>(() => {
    return shopConfig.value?.fields?.fields || [];
  });
  
  /**
   * Get the section title for shop-specific fields
   */
  const shopFieldsTitle = computed<string>(() => {
    return shopConfig.value?.fields?.sectionTitle || 'Product Details';
  });
  
  /**
   * Get the section icon for shop-specific fields
   */
  const shopFieldsIcon = computed<string>(() => {
    return shopConfig.value?.fields?.sectionIcon || 'fa-solid fa-box';
  });
  
  /**
   * Get a specific field configuration by key
   */
  const getField = (key: string): ShopField | undefined => {
    return shopFields.value.find(f => f.key === key);
  };
  
  /**
   * Get all required fields
   */
  const getRequiredFields = computed<ShopField[]>(() => {
    return shopFields.value.filter(f => f.required);
  });
  
  /**
   * Get fields grouped by type
   */
  const getFieldsByType = (type: ShopField['type']) => {
    return shopFields.value.filter(f => f.type === type);
  };
  
  // ============================================================
  // UNIT ACCESSORS
  // ============================================================
  
  /**
   * Get available units for the current shop
   */
  const availableUnits = computed<string[]>(() => {
    return shopConfig.value?.units || ['Piece'];
  });
  
  /**
   * Get default unit (first one)
   */
  const defaultUnit = computed<string>(() => {
    return availableUnits.value[0] || 'Piece';
  });
  
  // ============================================================
  // TABLE CONFIGURATION
  // ============================================================
  
  /**
   * Get table columns to display for the current shop
   */
  const tableColumns = computed<string[]>(() => {
    return shopConfig.value?.tableColumns || ['name', 'sku', 'category', 'sale_price', 'stock', 'status'];
  });
  
  /**
   * Get all possible table columns with labels
   */
  const allTableColumns = computed(() => {
    const columnLabels: Record<string, string> = {
      name: 'Product Name',
      sku: 'SKU',
      category: 'Category',
      brand: 'Brand',
      sale_price: 'Sale Price',
      cost_price: 'Cost Price',
      stock: 'Stock',
      unit: 'Unit',
      status: 'Status',
      barcode: 'Barcode',
      // Pharmacy specific
      generic_name: 'Generic Name',
      manufacturer: 'Manufacturer',
      batch: 'Batch',
      expiry: 'Expiry',
      // Mobile specific
      model: 'Model',
      storage: 'Storage',
      ram: 'RAM',
      color: 'Color',
      // Auto Parts specific
      part_number: 'Part Number',
      vehicle_make: 'Vehicle Make',
      vehicle_model: 'Vehicle Model',
      // Feed & Fodder specific
      feed_type: 'Feed Type',
      // Clothing specific
      variants_count: 'Variants',
      // General
      created_at: 'Created Date',
      updated_at: 'Updated Date',
    };
    
    return columnLabels;
  });
  
  /**
   * Get column label for a specific column key
   */
  const getColumnLabel = (key: string): string => {
    return allTableColumns.value[key] || key;
  };
  
  // ============================================================
  // STOCK CONFIGURATION
  // ============================================================
  
  /**
   * Stock step (1 for integer, 0.001 for decimal support)
   */
  const stockStep = computed<number>(() => {
    return hasDecimalStock() ? 0.001 : 1;
  });
  
  /**
   * Stock precision (number of decimal places)
   */
  const stockPrecision = computed<number>(() => {
    return hasDecimalStock() ? 3 : 0;
  });
  
  /**
   * Stock input mode (integer or decimal)
   */
  const stockInputMode = computed<'integer' | 'decimal'>(() => {
    return hasDecimalStock() ? 'decimal' : 'integer';
  });
  
  // ============================================================
  // VARIANT CONFIGURATION
  // ============================================================
  
  /**
   * Get variant attributes for the current shop (if enabled)
   */
  const variantAttributes = computed<string[]>(() => {
    return hasVariants() ? (shopConfig.value?.variantAttributes || []) : [];
  });
  
  /**
   * Get serial type (serial or imei)
   */
  const serialType = computed<'serial' | 'imei' | null>(() => {
    return hasSerial() ? (shopConfig.value?.serialType || 'serial') : null;
  });
  
  // ============================================================
  // FILTER CONFIGURATION
  // ============================================================
  
  /**
   * Get filter options for a specific filter key
   */
  const getFilterOptions = (filterKey: string): any[] => {
    return shopConfig.value?.filterOptions?.[filterKey] || [];
  };
  
  /**
   * Get all available filter keys for the current shop
   */
  const availableFilterKeys = computed<string[]>(() => {
    const keys: string[] = [];
    const config = shopConfig.value;
    
    if (config?.filterOptions) {
      Object.keys(config.filterOptions).forEach(key => {
        keys.push(key);
      });
    }
    
    return keys;
  });
  
  // ============================================================
  // SHOP INFORMATION
  // ============================================================
  
  /**
   * Get shop type ID
   */
  const shopTypeId = computed<string>(() => {
    return shopConfig.value?.id || 'retail';
  });
  
  /**
   * Get shop type label
   */
  const shopTypeLabel = computed<string>(() => {
    return shopConfig.value?.label || 'General Retail';
  });
  
  /**
   * Get shop type icon
   */
  const shopTypeIcon = computed<string>(() => {
    return shopConfig.value?.icon || 'fa-solid fa-store';
  });
  
  /**
   * Get shop type description
   */
  const shopTypeDescription = computed<string>(() => {
    return shopConfig.value?.description || '';
  });
  
  // ============================================================
  // DEFAULT PRODUCT VALUES
  // ============================================================
  
  /**
   * Get default shop-specific field values
   */
  const getDefaultShopMeta = (): Record<string, any> => {
    const defaults: Record<string, any> = {};
    
    shopFields.value.forEach(field => {
      if (field.type === 'number') {
        defaults[field.key] = 0;
      } else if (field.type === 'select' && field.options?.length) {
        defaults[field.key] = field.options[0].value;
      } else if (field.type === 'date') {
        defaults[field.key] = '';
      } else {
        defaults[field.key] = '';
      }
    });
    
    return defaults;
  };
  
  // ============================================================
  // VALIDATION HELPERS
  // ============================================================
  
  /**
   * Get validation rules for shop-specific fields
   */
  const getValidationRules = () => {
    const rules: Record<string, any> = {};
    
    shopFields.value.forEach(field => {
      if (field.required) {
        rules[`shop_meta.${field.key}`] = { required: true };
      }
    });
    
    return rules;
  };
  
  /**
   * Check if the shop type is a specific type
   */
  const isShopType = (type: string): boolean => {
    return shopTypeSlug.value === type;
  };
  
  /**
   * Check if the shop type is one of the given types
   */
  const isShopTypeIn = (types: string[]): boolean => {
    return types.includes(shopTypeSlug.value);
  };
  
  // ============================================================
  // EXPORT
  // ============================================================
  
  return {
    // Core
    shopTypeSlug,
    shopConfig,
    shopTypeId,
    shopTypeLabel,
    shopTypeIcon,
    shopTypeDescription,
    
    // Feature checks
    hasFeature,
    hasAllFeatures,
    hasAnyFeature,
    hasBarcode,
    hasVariants,
    hasBatch,
    hasExpiry,
    hasSerial,
    hasWarranty,
    hasMultiPrice,
    hasTags,
    hasDecimalStock,
    hasPartNumber,
    hasCompatibility,
    
    // Fields
    shopFields,
    shopFieldsTitle,
    shopFieldsIcon,
    getField,
    getRequiredFields,
    getFieldsByType,
    getDefaultShopMeta,
    getValidationRules,
    
    // Units
    availableUnits,
    defaultUnit,
    
    // Stock
    stockStep,
    stockPrecision,
    stockInputMode,
    
    // Table
    tableColumns,
    allTableColumns,
    getColumnLabel,
    
    // Variants
    variantAttributes,
    serialType,
    
    // Filters
    getFilterOptions,
    availableFilterKeys,
    
    // Shop type checks
    isShopType,
    isShopTypeIn,
  };
}