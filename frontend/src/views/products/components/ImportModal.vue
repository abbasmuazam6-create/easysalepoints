<template>
  <AppModal
    v-model="isOpen"
    title="📥 Import Products"
    size="large"
    :loading="submitting"
    :confirm-text="hasPreview ? 'Confirm Import' : 'Upload'"
    @confirm="confirmImport"
    @cancel="close"
  >
    <template #body>
      <div class="import-modal">
        <!-- Step 1: Upload -->
        <div v-if="!hasPreview" class="upload-section">
          <div class="info-box">
            <p><strong>📋 Instructions:</strong></p>
            <ul>
              <li>Upload an Excel file (.xlsx, .xls) with product data</li>
              <li>Required columns: <strong>Product Name, Brand, Vehicle, Sale Price, Stock, Location</strong></li>
              <li>Optional columns: Cost Price, Min Stock, Unit</li>
              <li>Download template: <button class="link-btn" @click="downloadTemplate">📄 Download Template</button></li>
            </ul>
          </div>

          <div class="upload-area" @dragover.prevent @drop.prevent="handleDrop">
            <input
              type="file"
              ref="fileInput"
              accept=".xlsx,.xls"
              @change="handleFileUpload"
              style="display:none;"
            />
            <div class="upload-content">
              <div class="upload-icon">📄</div>
              <p>Drag & drop your file here or <button class="link-btn" @click="fileInput?.click()">browse</button></p>
              <p class="upload-hint">Supported: .xlsx, .xls</p>
            </div>
          </div>

          <div v-if="file" class="file-info">
            <span>📎 {{ file.name }}</span>
            <span class="file-size">{{ formatFileSize(file.size) }}</span>
          </div>
        </div>

        <!-- Step 2: Preview -->
        <div v-else class="preview-section">
          <div class="preview-header">
            <span>📋 Preview ({{ previewData.length }} rows)</span>
            <button class="link-btn" @click="resetImport">Change File</button>
          </div>

          <div class="preview-summary">
            <span class="badge success">✅ {{ validRows }} valid</span>
            <span class="badge warning" v-if="warningRows.length > 0">⚠️ {{ warningRows.length }} warnings</span>
            <span class="badge danger" v-if="errorRows.length > 0">❌ {{ errorRows.length }} errors</span>
          </div>

          <div class="preview-table-wrapper">
            <table class="preview-table">
              <thead>
                <tr>
                  <th style="width:60px;">Status</th>
                  <th>Product Name</th>
                  <th>Brand</th>
                  <th>Vehicle</th>
                  <th>Price</th>
                  <th>Stock</th>
                  <th>Location</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, index) in previewData" :key="index" :class="row.status">
                  <td>
                    <span v-if="row.status === 'valid'" class="status-icon success">✅</span>
                    <span v-else-if="row.status === 'warning'" class="status-icon warning">⚠️</span>
                    <span v-else class="status-icon danger">❌</span>
                  </td>
                  <td>{{ row['product name'] || '-' }}</td>
                  <td>{{ row.brand || '-' }}</td>
                  <td>{{ row.vehicle || '-' }}</td>
                  <td>{{ row['sale price'] || '-' }}</td>
                  <td>{{ row.stock || '-' }}</td>
                  <td>{{ row.location || '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="errorRows.length > 0" class="error-details">
            <p><strong>❌ Errors:</strong></p>
            <ul>
              <li v-for="(error, idx) in errorRows" :key="idx">{{ error }}</li>
            </ul>
          </div>
        </div>
      </div>
    </template>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useProductStore } from '@/stores/product';
import { useLocationStore } from '@/stores/location';
import { useNotification } from '@/composables/useNotification';
import * as XLSX from 'xlsx';

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
  (e: 'imported'): void;
}>();

const props = defineProps<{
  modelValue: boolean;
}>();

const productStore = useProductStore();
const locationStore = useLocationStore();
const { showNotification } = useNotification();

// State
const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
});

const submitting = ref(false);
const file = ref<File | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const previewData = ref<any[]>([]);
const validationErrors = ref<string[]>([]);

// Computed
const hasPreview = computed(() => previewData.value.length > 0);

const validRows = computed(() => previewData.value.filter((r) => r.status === 'valid').length);
const warningRows = computed(() => previewData.value.filter((r) => r.status === 'warning'));
const errorRows = computed(() => validationErrors.value);

// Methods
function formatFileSize(bytes: number) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function handleFileUpload(event: Event) {
  const input = event.target as HTMLInputElement;
  if (input.files && input.files[0]) {
    file.value = input.files[0];
    processFile();
  }
}

function handleDrop(event: DragEvent) {
  const files = event.dataTransfer?.files;
  if (files && files[0]) {
    file.value = files[0];
    processFile();
  }
}

function downloadTemplate() {
  const template = [
    ['Product Name', 'Brand', 'Vehicle', 'Sale Price', 'Stock', 'Location', 'Cost Price', 'Min Stock', 'Unit'],
    ['Example Part', 'Example Brand', 'Corolla 2015-2020', '100', '10', 'Main Garage', '80', '5', 'Piece'],
  ];
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet(template);
  XLSX.utils.book_append_sheet(wb, ws, 'Products');
  XLSX.writeFile(wb, 'auto_parts_import_template.xlsx');
}

function processFile() {
  if (!file.value) return;

  const reader = new FileReader();
  reader.onload = (e) => {
    try {
      const data = new Uint8Array(e.target?.result as ArrayBuffer);
      const workbook = XLSX.read(data, { type: 'array' });
      const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
      const jsonData = XLSX.utils.sheet_to_json(firstSheet);

      if (!jsonData || jsonData.length === 0) {
        showNotification('File is empty', 'error');
        return;
      }

      validateAndPreview(jsonData);
    } catch (error) {
      showNotification('Failed to read file: ' + (error as Error).message, 'error');
    }
  };
  reader.readAsArrayBuffer(file.value);
}

function validateAndPreview(data: any[]) {
  const headers = Object.keys(data[0]).map((h) => h.toLowerCase().trim());
  const required = ['product name', 'brand', 'vehicle', 'sale price', 'stock', 'location'];

  const missing = required.filter((r) => !headers.includes(r));
  if (missing.length > 0) {
    showNotification(`Missing required columns: ${missing.join(', ')}`, 'error');
    return;
  }

  const locationNames = locationStore.locations.map((l) => l.name.toLowerCase());

  previewData.value = [];
  validationErrors.value = [];

  data.forEach((row, index) => {
    const rowNum = index + 2;
    const errors: string[] = [];

    const productName = row['product name']?.trim();
    const brand = row['brand']?.trim();
    const vehicle = row['vehicle']?.trim();
    const salePrice = parseFloat(row['sale price']);
    const stock = parseInt(row['stock']);
    const location = row['location']?.trim();

    let status = 'valid';

    if (!productName) {
      errors.push(`Row ${rowNum}: Product Name is required`);
      status = 'error';
    }
    if (!brand) {
      errors.push(`Row ${rowNum}: Brand is required`);
      status = 'error';
    }
    if (!vehicle) {
      errors.push(`Row ${rowNum}: Vehicle is required`);
      status = 'error';
    }
    if (isNaN(salePrice) || salePrice <= 0) {
      errors.push(`Row ${rowNum}: Sale Price must be a positive number`);
      status = 'error';
    }
    if (isNaN(stock) || stock < 0) {
      errors.push(`Row ${rowNum}: Stock must be a positive number`);
      status = 'error';
    }
    if (!location) {
      errors.push(`Row ${rowNum}: Location is required`);
      status = 'error';
    } else if (!locationNames.includes(location.toLowerCase())) {
      errors.push(`Row ${rowNum}: Location "${location}" not found. Please create it in Settings first.`);
      status = 'error';
    }

    if (status === 'valid') {
      previewData.value.push({
        ...row,
        status,
      });
    } else {
      previewData.value.push({
        ...row,
        status,
      });
      validationErrors.value.push(...errors);
    }
  });

  if (previewData.value.length > 0) {
    showNotification(`${previewData.value.length} rows loaded. ${validRows.value} valid.`, 'info');
  }
}

function resetImport() {
  previewData.value = [];
  validationErrors.value = [];
  file.value = null;
  if (fileInput.value) fileInput.value = '';
}

async function confirmImport() {
  if (!hasPreview.value) {
    showNotification('Please upload a file first', 'warning');
    return;
  }

  if (validRows.value === 0) {
    showNotification('No valid rows to import', 'warning');
    return;
  }

  submitting.value = true;
  try {
    const validData = previewData.value.filter((r) => r.status === 'valid');
    const formData = new FormData();
    const blob = new Blob([JSON.stringify(validData)], { type: 'application/json' });
    formData.append('data', blob);

    // Call import API
    await productStore.importProducts(formData);
    emit('imported');
    close();
  } catch (error: any) {
    showNotification(error.message || 'Failed to import products', 'error');
  } finally {
    submitting.value = false;
  }
}

function close() {
  isOpen.value = false;
  resetImport();
}

// Watch
watch(() => props.modelValue, (val) => {
  if (val) {
    locationStore.fetchLocations();
  }
});
</script>

<style scoped>
.import-modal {
  padding: 4px 0;
}

.info-box {
  background: #eff6ff;
  border: 1px solid #93c5fd;
  border-radius: 6px;
  padding: 12px 16px;
  margin-bottom: 16px;
  font-size: 13px;
  color: #1e40af;
}

.info-box ul {
  margin: 8px 0 0 0;
  padding-left: 20px;
}

.info-box li {
  margin-bottom: 4px;
}

.upload-area {
  border: 2px dashed #d1d5db;
  border-radius: 8px;
  padding: 40px;
  text-align: center;
  cursor: pointer;
  transition: all 0.2s;
}

.upload-area:hover {
  border-color: #059669;
  background: #f0fdf4;
}

.upload-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.upload-icon {
  font-size: 48px;
}

.upload-hint {
  font-size: 12px;
  color: #9ca3af;
}

.file-info {
  display: flex;
  justify-content: space-between;
  padding: 10px 14px;
  background: #f9fafb;
  border-radius: 6px;
  margin-top: 12px;
  font-size: 13px;
}

.file-size {
  color: #6b7280;
}

.link-btn {
  background: none;
  border: none;
  color: #059669;
  cursor: pointer;
  text-decoration: underline;
  font-size: 13px;
}

.link-btn:hover {
  color: #047857;
}

.preview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  font-weight: 500;
}

.preview-summary {
  display: flex;
  gap: 8px;
  margin-bottom: 12px;
}

.badge {
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 500;
}

.badge.success {
  background: #d1fae5;
  color: #065f46;
}

.badge.warning {
  background: #fef3c7;
  color: #92400e;
}

.badge.danger {
  background: #fee2e2;
  color: #991b1b;
}

.preview-table-wrapper {
  max-height: 300px;
  overflow: auto;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
}

.preview-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.preview-table th {
  padding: 8px 12px;
  background: #f9fafb;
  color: #4b5563;
  font-weight: 500;
  font-size: 11px;
  text-transform: uppercase;
  border-bottom: 1px solid #e5e7eb;
  position: sticky;
  top: 0;
  z-index: 1;
}

.preview-table td {
  padding: 6px 12px;
  border-bottom: 1px solid #f3f4f6;
}

.preview-table tr.error td {
  background: #fef2f2;
}

.preview-table tr.warning td {
  background: #fffbeb;
}

.status-icon {
  font-size: 16px;
}

.error-details {
  margin-top: 12px;
  padding: 12px 16px;
  background: #fef2f2;
  border: 1px solid #fca5a5;
  border-radius: 6px;
  font-size: 13px;
  color: #991b1b;
}

.error-details ul {
  margin: 8px 0 0 0;
  padding-left: 20px;
}

.error-details li {
  margin-bottom: 4px;
}
</style>