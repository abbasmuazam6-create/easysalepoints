import { ref, reactive, computed, watch } from 'vue';
import { useShopConfig } from './useShopConfig';
import { useNotification } from './useNotification';
import { useProductStore } from '@/stores/product';
import type { Product } from '@/types/models';

interface UseProductFormOptions {
  productId?: number;
  onSuccess?: (data: any) => void;
  onError?: (error: any) => void;
}

export function useProductForm(options: UseProductFormOptions = {}) {
  // ============================================================
  // DEPENDENCIES
  // ============================================================
  
  const shopConfig = useShopConfig();
  const notification = useNotification();
  const productStore = useProductStore();
  
  // ============================================================
  // STATE
  // ============================================================
  
  const isEdit = ref(!!options.productId);
  const isSubmitting = ref(false);
  const errors = ref<Record<string, string>>({});
  
  // ============================================================
  // FORM DATA
  // ============================================================
  
  const form = reactive<any>({
    // Core fields
    name: '',
    sku: '',
    category_id: null,
    brand_id: null,
    description: '',
    
    // Pricing
    cost_price: 0,
    sale_price: 0,
    wholesale_price: 0,
    dealer_price: 0,
    special_price: 0,
    
    // Stock
    current_stock: 0,
    minimum_stock: 0,
    unit: shopConfig.defaultUnit.value,
    
    // Status
    is_active: true,
    
    // Features
    barcode: '',
    tags: [] as string[],
    
    // Shop-specific meta
    shop_meta: shopConfig.getDefaultShopMeta(),
    
    // Feature-specific data
    variants: [] as any[],
    batches: [] as any[],
    serials: [] as any[],
    warranty: '',
    warranty_period: '',
    warranty_terms: '',
  });
  
  // ============================================================
  // WATCHERS
  // ============================================================
  
  // If editing, load product data
  if (options.productId) {
    watch(
      () => options.productId,
      async (id) => {
        if (id) {
          await loadProduct(id);
        }
      },
      { immediate: true }
    );
  }
  
  // ============================================================
  // METHODS
  // ============================================================
  
  /**
   * Load product data for editing
   */
  const loadProduct = async (id: number) => {
    try {
      const product = await productStore.fetchProduct(id);
      if (product) {
        // Map product data to form
        Object.assign(form, {
          ...product,
          shop_meta: product.shop_meta || shopConfig.getDefaultShopMeta(),
          variants: product.variants || [],
          batches: product.batches || [],
          serials: product.serials || [],
          tags: product.tags || [],
        });
      }
    } catch (error) {
      notification.error('Failed to load product data');
      console.error(error);
    }
  };
  
  /**
   * Reset form to default values
   */
  const resetForm = () => {
    const defaults = productStore.getDefaultProduct();
    Object.assign(form, defaults);
    errors.value = {};
  };
  
  /**
   * Validate form
   */
  const validate = (): boolean => {
    const newErrors: Record<string, string> = {};
    
    // Core validation
    if (!form.name || form.name.trim() === '') {
      newErrors.name = 'Product name is required';
    }
    
    if (!form.category_id) {
      newErrors.category_id = 'Category is required';
    }
    
    if (form.sale_price <= 0) {
      newErrors.sale_price = 'Sale price must be greater than 0';
    }
    
    if (form.current_stock < 0) {
      newErrors.current_stock = 'Stock cannot be negative';
    }
    
    // Shop-specific validation
    shopConfig.shopFields.value.forEach(field => {
      if (field.required) {
        const value = form.shop_meta[field.key];
        if (!value || value === '' || value === null || value === undefined) {
          newErrors[`shop_meta.${field.key}`] = `${field.label} is required`;
        }
      }
    });
    
    // Feature-specific validation
    if (shopConfig.hasVariants() && form.variants?.length === 0) {
      newErrors.variants = 'At least one variant is required';
    }
    
    if (shopConfig.hasBatch() && form.batches?.length === 0) {
      newErrors.batches = 'At least one batch is required';
    }
    
    if (shopConfig.hasSerial() && form.serials?.length === 0) {
      newErrors.serials = 'At least one serial number is required';
    }
    
    errors.value = newErrors;
    return Object.keys(newErrors).length === 0;
  };
  
  /**
   * Submit form
   */
  const submit = async () => {
    if (!validate()) {
      notification.error('Please fix the errors before submitting');
      return;
    }
    
    isSubmitting.value = true;
    
    try {
      // Prepare data for API
      const data = { ...form };
      
      // Clean up empty fields
      if (!data.sku) delete data.sku;
      if (!data.barcode) delete data.barcode;
      
      // Remove feature data if features are disabled
      if (!shopConfig.hasVariants()) delete data.variants;
      if (!shopConfig.hasBatch()) delete data.batches;
      if (!shopConfig.hasSerial()) delete data.serials;
      if (!shopConfig.hasWarranty()) {
        delete data.warranty;
        delete data.warranty_period;
        delete data.warranty_terms;
      }
      if (!shopConfig.hasMultiPrice()) {
        delete data.wholesale_price;
        delete data.dealer_price;
        delete data.special_price;
      }
      if (!shopConfig.hasTags()) delete data.tags;
      if (!shopConfig.hasBarcode()) delete data.barcode;
      
      let response;
      if (isEdit.value && options.productId) {
        response = await productStore.updateProduct(options.productId, data);
        notification.success('Product updated successfully!');
      } else {
        response = await productStore.createProduct(data);
        notification.success('Product created successfully!');
      }
      
      if (options.onSuccess) {
        options.onSuccess(response);
      }
      
      return response;
    } catch (error: any) {
      // Handle API validation errors
      if (error.response?.data?.errors) {
        errors.value = error.response.data.errors;
      } else {
        errors.value = {
          _form: error.response?.data?.message || 'An error occurred. Please try again.',
        };
      }
      
      notification.error(errors.value._form || 'Failed to save product');
      
      if (options.onError) {
        options.onError(error);
      }
      
      throw error;
    } finally {
      isSubmitting.value = false;
    }
  };
  
  /**
   * Add tag
   */
  const addTag = (tag: string) => {
    if (tag && !form.tags.includes(tag)) {
      form.tags.push(tag);
    }
  };
  
  /**
   * Remove tag
   */
  const removeTag = (tag: string) => {
    form.tags = form.tags.filter((t: string) => t !== tag);
  };
  
  /**
   * Add variant
   */
  const addVariant = (variant: any) => {
    form.variants.push(variant);
  };
  
  /**
   * Remove variant
   */
  const removeVariant = (index: number) => {
    form.variants.splice(index, 1);
  };
  
  /**
   * Add batch
   */
  const addBatch = (batch: any) => {
    form.batches.push(batch);
  };
  
  /**
   * Remove batch
   */
  const removeBatch = (index: number) => {
    form.batches.splice(index, 1);
  };
  
  /**
   * Add serial
   */
  const addSerial = (serial: string) => {
    if (serial && !form.serials.includes(serial)) {
      form.serials.push(serial);
    }
  };
  
  /**
   * Remove serial
   */
  const removeSerial = (index: number) => {
    form.serials.splice(index, 1);
  };
  
  /**
   * Clear form
   */
  const clear = () => {
    resetForm();
    errors.value = {};
  };

  return {
    // State
    form,
    errors,
    isEdit,
    isSubmitting,
    shopConfig,
    
    // Methods
    validate,
    submit,
    resetForm,
    clear,
    loadProduct,
    
    // Tag methods
    addTag,
    removeTag,
    
    // Variant methods
    addVariant,
    removeVariant,
    
    // Batch methods
    addBatch,
    removeBatch,
    
    // Serial methods
    addSerial,
    removeSerial,
  };
}