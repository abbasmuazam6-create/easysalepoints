import api from './index';

export interface FieldDefinition {
  id: number;
  shop_type_id: number;
  field_key: string;
  field_label: string;
  field_type: 'text' | 'number' | 'select' | 'multiselect' | 'date' | 'datetime' | 'json' | 'boolean' | 'textarea';
  field_group: string | null;
  is_required: boolean;
  is_visible: boolean;
  is_searchable: boolean;
  options: string[] | null;
  validation_rules: Record<string, any> | null;
  sort_order: number;
  shop_type?: {
    id: number;
    name: string;
    slug: string;
  };
  created_at: string;
  updated_at: string;
}

export const fieldDefinitionApi = {
  // Get all field definitions
  getFieldDefinitions(params?: { shop_type_id?: number; field_group?: string; visible_only?: boolean }) {
    return api.get<{ success: boolean; data: FieldDefinition[] }>('/field-definitions', { params });
  },

  // Get grouped field definitions
  getGroupedFieldDefinitions(params?: { shop_type_id?: number }) {
    return api.get<{ success: boolean; data: { group: string; fields: FieldDefinition[] }[] }>(
      '/field-definitions/grouped',
      { params }
    );
  },

  // Get a single field definition
  getFieldDefinition(id: number) {
    return api.get<{ success: boolean; data: FieldDefinition }>(`/field-definitions/${id}`);
  },

  // Create a field definition (Super Admin only)
  createFieldDefinition(data: Partial<FieldDefinition>) {
    return api.post<{ success: boolean; message: string; data: FieldDefinition }>('/field-definitions', data);
  },

  // Update a field definition (Super Admin only)
  updateFieldDefinition(id: number, data: Partial<FieldDefinition>) {
    return api.put<{ success: boolean; message: string; data: FieldDefinition }>(`/field-definitions/${id}`, data);
  },

  // Delete a field definition (Super Admin only)
  deleteFieldDefinition(id: number) {
    return api.delete<{ success: boolean; message: string }>(`/field-definitions/${id}`);
  },
};