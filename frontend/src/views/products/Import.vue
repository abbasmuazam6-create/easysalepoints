<template>
  <div class="import-page">

    <!-- =========================
         HEADER BAR
    ========================== -->
    <div class="header-bar">
      <div class="header-left">
        <i class="fa-solid fa-upload"></i>
        <div>
          <h1>Bulk Import</h1>
          <span>Add products via Excel</span>
        </div>
      </div>
      <div class="header-right">
        <button @click="downloadTemplate" class="btn-download">
          <i class="fa-solid fa-file-excel"></i>
          Template
        </button>
      </div>
    </div>

    <!-- =========================
         UPLOAD ROW
    ========================== -->
    <div class="upload-row">
      <div 
        class="drop-box"
        :class="{ 'has-file': file }"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="handleDrop; isDragging = false"
        @click="fileInput?.click()"
      >
        <input 
          type="file" 
          ref="fileInput" 
          accept=".xlsx,.xls" 
          @change="handleFileUpload" 
          class="hidden" 
        />
        
        <template v-if="!file">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <span>Drop file or <strong>browse</strong></span>
          <small>.xlsx, .xls</small>
        </template>
        
        <template v-else>
          <i class="fa-solid fa-file-excel" style="color: #059669;"></i>
          <span class="file-name">{{ file.name }}</span>
          <small>{{ formatFileSize(file.size) }}</small>
          <button @click.stop="removeFile" class="remove-file">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </template>
      </div>

      <!-- Quick stats -->
      <div v-if="previewData.length > 0" class="stats-row">
        <span class="stat total"><i class="fa-solid fa-list"></i> {{ previewData.length }} rows</span>
        <span class="stat valid"><i class="fa-solid fa-check"></i> {{ validRows }} valid</span>
        <span v-if="warningRows.length > 0" class="stat warning"><i class="fa-solid fa-triangle-exclamation"></i> {{ warningRows.length }}</span>
        <span v-if="errorRows.length > 0" class="stat error"><i class="fa-solid fa-circle-xmark"></i> {{ errorRows.length }}</span>
      </div>
    </div>

    <!-- =========================
         MAIN TABLE
    ========================== -->
    <div class="table-container">
      <!-- Empty State -->
      <div v-if="previewData.length === 0" class="empty-state">
        <i class="fa-solid fa-table"></i>
        <p>Upload a file to preview your data</p>
      </div>

      <!-- Table -->
      <template v-else>
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th class="col-status">#</th>
                <th class="col-name">Product Name</th>
                <th class="col-brand">Brand</th>
                <th class="col-vehicle">Vehicle</th>
                <th class="col-price">Price</th>
                <th class="col-stock">Stock</th>
                <th class="col-location">Location</th>
              </tr>
            </thead>
            <tbody>
              <tr 
                v-for="(row, idx) in previewData" 
                :key="idx"
                :class="{
                  'row-error': row.status === 'error',
                  'row-warning': row.status === 'warning'
                }"
              >
                <td class="col-status">
                  <span class="dot" :class="row.status">
                    {{ row.status === 'valid' ? '✓' : row.status === 'warning' ? '!' : '✗' }}
                  </span>
                </td>
                <td class="col-name">{{ row['Product Name'] || '-' }}</td>
                <td class="col-brand">{{ row.Brand || '-' }}</td>
                <td class="col-vehicle">{{ row.Vehicle || '-' }}</td>
                <td class="col-price">{{ row['Sale Price'] || '-' }}</td>
                <td class="col-stock">{{ row.Stock || '-' }}</td>
                <td class="col-location">{{ row.Location || '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Errors & Warnings -->
        <div v-if="errorRows.length > 0 || warningRows.length > 0" class="message-bar">
          <div v-if="errorRows.length > 0" class="msg error">
            <i class="fa-solid fa-circle-xmark"></i>
            <span>{{ errorRows.length }} errors</span>
            <span class="msg-detail">{{ errorRows.slice(0, 3).join('; ') }}<span v-if="errorRows.length > 3">...</span></span>
          </div>
          <div v-if="warningRows.length > 0" class="msg warning">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>{{ warningRows.length }} warnings</span>
            <span class="msg-detail">{{ warningRows.slice(0, 3).join('; ') }}<span v-if="warningRows.length > 3">...</span></span>
          </div>
        </div>

        <!-- Footer -->
        <div class="table-footer">
          <div class="footer-left">
            <span class="total-rows">
              <i class="fa-solid fa-list"></i>
              Total: <strong>{{ previewData.length }}</strong> rows
            </span>
            <span v-if="validRows > 0" class="ready">
              <i class="fa-solid fa-check-circle" style="color: #059669;"></i>
              {{ validRows }} ready to import
            </span>
          </div>
          <div class="footer-right">
            <button @click="resetImport" class="btn-clear" v-if="previewData.length > 0">
              <i class="fa-solid fa-trash-can"></i>
              Clear
            </button>
            <button 
              @click="confirmImport" 
              :disabled="validRows === 0 || submitting || errorRows.length > 0"
              class="btn-import"
            >
              <span v-if="submitting" class="spinner"></span>
              <template v-else>
                <i class="fa-solid fa-upload"></i>
                Import {{ validRows }}
              </template>
            </button>
          </div>
        </div>
      </template>
    </div>

  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useProductStore } from '@/stores/product';
import { useLocationStore } from '@/stores/location';
import { useToastStore } from '@/stores/toast';
import * as XLSX from 'xlsx';

const productStore = useProductStore();
const locationStore = useLocationStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const file = ref<File | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const previewData = ref<any[]>([]);
const validationErrors = ref<string[]>([]);
const validationWarnings = ref<string[]>([]);
const submitting = ref(false);
const isDragging = ref(false);

const validRows = computed(() => previewData.value.filter(r => r.status === 'valid').length);
const warningRows = computed(() => validationWarnings.value);
const errorRows = computed(() => validationErrors.value);

function formatFileSize(bytes: number) {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function downloadTemplate() {
  const template = [
    ['Product Name', 'Brand', 'Vehicle', 'Sale Price', 'Stock', 'Location', 'Cost Price', 'Min Stock', 'Unit'],
    ['Brake Pad', 'Toyota', 'Corolla 2015-2020', '2500', '50', 'Main Garage', '1800', '10', 'Piece'],
    ['Oil Filter', 'Honda', 'Civic 2016-2021', '1500', '20', 'Main Garage', '1000', '5', 'Piece'],
  ];
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet(template);
  XLSX.utils.book_append_sheet(wb, ws, 'Products');
  XLSX.writeFile(wb, 'import_template.xlsx');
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

function removeFile() {
  file.value = null;
  previewData.value = [];
  validationErrors.value = [];
  validationWarnings.value = [];
  if (fileInput.value) fileInput.value.value = '';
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
        showToast('File is empty', 'error');
        return;
      }

      validateAndPreview(jsonData);
    } catch (error) {
      showToast('Failed to parse file', 'error');
    }
  };
  reader.readAsArrayBuffer(file.value);
}

function validateAndPreview(data: any[]) {
  const headers = Object.keys(data[0] || {});
  const required = ['Product Name', 'Brand', 'Vehicle', 'Sale Price', 'Stock', 'Location'];

  const missing = required.filter(r => !headers.includes(r));
  if (missing.length > 0) {
    showToast(`Missing: ${missing.join(', ')}`, 'error');
    return;
  }

  const locationNames = locationStore.locations.map(l => l.name.toLowerCase());

  previewData.value = [];
  validationErrors.value = [];
  validationWarnings.value = [];

  data.forEach((row, index) => {
    const rowNum = index + 2;
    const errors: string[] = [];
    const warnings: string[] = [];
    let status = 'valid';

    if (!row['Product Name']?.toString().trim()) {
      errors.push(`Row ${rowNum}: Name missing`);
      status = 'error';
    }
    if (!row['Brand']?.toString().trim()) {
      errors.push(`Row ${rowNum}: Brand missing`);
      status = 'error';
    }
    if (!row['Vehicle']?.toString().trim()) {
      errors.push(`Row ${rowNum}: Vehicle missing`);
      status = 'error';
    }
    
    const price = parseFloat(row['Sale Price']);
    if (isNaN(price) || price <= 0) {
      errors.push(`Row ${rowNum}: Invalid price`);
      status = 'error';
    }
    
    const stock = parseInt(row['Stock']);
    if (isNaN(stock) || stock < 0) {
      errors.push(`Row ${rowNum}: Invalid stock`);
      status = 'error';
    }
    
    if (!row['Location']?.toString().trim()) {
      errors.push(`Row ${rowNum}: Location missing`);
      status = 'error';
    } else if (!locationNames.includes(row['Location'].toString().toLowerCase())) {
      warnings.push(`Row ${rowNum}: New location "${row['Location']}" will be created`);
      status = 'warning';
    }

    if (row['Cost Price'] !== undefined && row['Cost Price'] !== '') {
      const cost = parseFloat(row['Cost Price']);
      if (isNaN(cost) || cost < 0) {
        warnings.push(`Row ${rowNum}: Invalid cost price`);
        status = 'warning';
      }
    }

    previewData.value.push({ ...row, status });
    
    if (status === 'error') {
      validationErrors.value.push(...errors);
    }
    if (status === 'warning' && warnings.length > 0) {
      validationWarnings.value.push(...warnings);
    }
  });

  const msg = `Loaded ${previewData.value.length} rows`;
  if (errorRows.value.length > 0) {
    showToast(`${msg}, ${errorRows.value.length} errors`, 'error');
  } else if (warningRows.value.length > 0) {
    showToast(`${msg}, ${warningRows.value.length} warnings`, 'warning');
  } else {
    showToast(`${msg}, all valid!`, 'success');
  }
}

function resetImport() {
  previewData.value = [];
  validationErrors.value = [];
  validationWarnings.value = [];
  file.value = null;
  if (fileInput.value) fileInput.value.value = '';
}

async function confirmImport() {
  if (validRows.value === 0) {
    showToast('No valid products to import', 'warning');
    return;
  }

  if (errorRows.value.length > 0) {
    showToast('Fix errors before importing', 'error');
    return;
  }

  submitting.value = true;
  try {
    const validData = previewData.value.filter(r => r.status === 'valid');
    await productStore.importProducts(validData);
    
    showToast(`Imported ${validRows.value} products!`, 'success');
    resetImport();
    await productStore.fetchProducts();
    
  } catch (error: any) {
    showToast(error.message || 'Import failed', 'error');
  } finally {
    submitting.value = false;
  }
}

locationStore.fetchLocations({ active_only: true });
</script>

<style scoped>
/* =========================================================
   FULL WIDTH PAGE
========================================================= */
.import-page {
  height: 100%;
  display: flex;
  flex-direction: column;
  background: #f8fafc;
  padding: 16px 20px 20px;
}

/* =========================================================
   HEADER
========================================================= */
.header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 20px;
  margin-bottom: 12px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-left i {
  font-size: 20px;
  color: #059669;
}

.header-left h1 {
  font-size: 18px;
  font-weight: 700;
  margin: 0;
  color: #0f172a;
}

.header-left span {
  font-size: 13px;
  color: #64748b;
}

.btn-download {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  color: #0f172a;
}

.btn-download:hover {
  background: #e2e8f0;
}

/* =========================================================
   UPLOAD ROW
========================================================= */
.upload-row {
  display: flex;
  gap: 12px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.drop-box {
  flex: 1;
  min-width: 200px;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 20px;
  background: white;
  border: 2px dashed #e2e8f0;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s;
  position: relative;
}

.drop-box:hover:not(.has-file) {
  border-color: #059669;
  background: #f0fdf4;
}

.drop-box.has-file {
  border-color: #059669;
  border-style: solid;
  background: #f0fdf4;
}

.drop-box i {
  font-size: 22px;
  color: #94a3b8;
}

.drop-box span {
  font-size: 14px;
  color: #475569;
}

.drop-box strong {
  color: #059669;
}

.drop-box small {
  font-size: 12px;
  color: #94a3b8;
}

.drop-box .file-name {
  font-weight: 600;
  color: #0f172a;
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.remove-file {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 50%;
  width: 28px;
  height: 28px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
  transition: all 0.2s;
}

.remove-file:hover {
  background: #fef2f2;
  color: #dc2626;
  border-color: #fecaca;
}

/* Stats */
.stats-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.stat {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  font-weight: 600;
  padding: 6px 14px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.stat.total { color: #0f172a; }
.stat.valid { color: #059669; }
.stat.warning { color: #d97706; }
.stat.error { color: #dc2626; }

/* =========================================================
   TABLE CONTAINER
========================================================= */
.table-container {
  flex: 1;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  min-height: 300px;
}

/* Empty State */
.empty-state {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #94a3b8;
}

.empty-state i {
  font-size: 48px;
  margin-bottom: 12px;
  color: #cbd5e1;
}

.empty-state p {
  font-size: 14px;
  margin: 0;
}

/* Table */
.table-scroll {
  flex: 1;
  overflow: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

thead {
  background: #f8fafc;
  border-bottom: 2px solid #e2e8f0;
  position: sticky;
  top: 0;
  z-index: 5;
}

th {
  padding: 10px 14px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

td {
  padding: 9px 14px;
  border-bottom: 1px solid #f1f5f9;
  color: #1e293b;
}

tbody tr:hover {
  background: #f8fafc;
}

tbody tr.row-error {
  background: #fef2f2;
}

tbody tr.row-warning {
  background: #fffbeb;
}

/* Columns */
.col-status { width: 50px; text-align: center; }
.col-name { min-width: 140px; }
.col-brand { min-width: 90px; }
.col-vehicle { min-width: 110px; }
.col-price { min-width: 70px; }
.col-stock { min-width: 60px; text-align: center; }
.col-location { min-width: 100px; }

/* Status dot */
.dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  font-size: 11px;
  font-weight: 700;
}

.dot.valid {
  background: #ecfdf5;
  color: #059669;
}

.dot.warning {
  background: #fffbeb;
  color: #d97706;
}

.dot.error {
  background: #fef2f2;
  color: #dc2626;
}

/* =========================================================
   MESSAGE BAR
========================================================= */
.message-bar {
  padding: 8px 16px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  background: #fafbfc;
}

.msg {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 600;
}

.msg.error { color: #dc2626; }
.msg.warning { color: #d97706; }

.msg .msg-detail {
  font-weight: 400;
  color: #64748b;
  max-width: 400px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* =========================================================
   TABLE FOOTER
========================================================= */
.table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 16px;
  border-top: 1px solid #e2e8f0;
  background: white;
  flex-wrap: wrap;
  gap: 8px;
}

.footer-left {
  display: flex;
  align-items: center;
  gap: 16px;
  font-size: 13px;
}

.total-rows {
  color: #64748b;
}

.total-rows strong {
  color: #0f172a;
}

.ready {
  color: #059669;
  font-weight: 600;
}

.footer-right {
  display: flex;
  gap: 8px;
}

.btn-clear {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-clear:hover {
  background: #fef2f2;
  border-color: #fecaca;
  color: #dc2626;
}

.btn-import {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 20px;
  background: #059669;
  border: none;
  border-radius: 8px;
  color: white;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-import:hover:not(:disabled) {
  background: #047857;
}

.btn-import:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.spinner {
  width: 18px;
  height: 18px;
  border: 2.5px solid rgba(255,255,255,0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* =========================================================
   RESPONSIVE
========================================================= */
@media (max-width: 768px) {
  .import-page {
    padding: 10px 12px 12px;
  }

  .header-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
  }

  .upload-row {
    flex-direction: column;
  }

  .drop-box {
    padding: 10px 16px;
  }

  .stats-row {
    justify-content: flex-start;
  }

  .table-footer {
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
  }

  .footer-left {
    justify-content: center;
  }

  .footer-right {
    justify-content: center;
  }

  .col-brand, .col-vehicle, .col-location {
    display: none;
  }

  .msg .msg-detail {
    max-width: 150px;
  }
}
</style>