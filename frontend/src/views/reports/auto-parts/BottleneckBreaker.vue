<template>
  <div class="bottleneck-breaker">
    <div class="report-header">
      <h2>🔍 Bottleneck Breaker</h2>
      <p>Auto Parts Shop - 4 Quadrant Matrix</p>
    </div>

    <ReportFilterBar
      :show-shop-filter="false"
      :show-category-filter="true"
      :categories="categories"
      initial-date-range="30days"
      @filter-change="applyFilters"
      @reset="resetFilters"
    />

    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <span>Loading bottleneck analysis...</span>
    </div>

    <template v-else>
      <div class="matrix-grid">
        <div class="matrix-card golden">
          <h4>⭐ GOLDEN</h4>
          <p>High Volume + High Margin</p>
          <p class="action">Action: Protect, maintain pricing</p>
          <div class="items-list">
            <span v-for="item in goldenItems" :key="item.product_id" class="item-tag">{{ item.product_name }}</span>
            <span v-if="goldenItems.length === 0" class="empty-text">No items</span>
          </div>
        </div>

        <div class="matrix-card leakage">
          <h4>⚡ LEAKAGE</h4>
          <p>High Volume + Low Margin</p>
          <p class="action">Action: Raise prices OR cut supplier costs</p>
          <div class="items-list">
            <span v-for="item in leakageItems" :key="item.product_id" class="item-tag">{{ item.product_name }}</span>
            <span v-if="leakageItems.length === 0" class="empty-text">No items</span>
          </div>
        </div>

        <div class="matrix-card hidden-gem">
          <h4>🌱 HIDDEN GEM</h4>
          <p>Low Volume + High Margin</p>
          <p class="action">Action: Push marketing, increase visibility</p>
          <div class="items-list">
            <span v-for="item in hiddenGemItems" :key="item.product_id" class="item-tag">{{ item.product_name }}</span>
            <span v-if="hiddenGemItems.length === 0" class="empty-text">No items</span>
          </div>
        </div>

        <div class="matrix-card zombie">
          <h4>💀 ZOMBIE</h4>
          <p>Low Volume + Low Margin</p>
          <p class="action">Action: Kill product OR clearance sale</p>
          <div class="items-list">
            <span v-for="item in zombieItems" :key="item.product_id" class="item-tag">{{ item.product_name }}</span>
            <span v-if="zombieItems.length === 0" class="empty-text">No items</span>
          </div>
        </div>
      </div>

      <ReportTable
        :data="tableData"
        :columns="tableColumns"
        title="Product Quadrant Analysis"
        :per-page="20"
      />

      <ReportExport
        :report-data="tableData"
        :report-title="'Bottleneck_Breaker'"
        @export-pdf="exportPDF"
        @export-excel="exportExcel"
        @print="printReport"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useReportStore } from '@/stores/report';
import ReportFilterBar from '../components/ReportFilterBar.vue';
import ReportTable from '../components/ReportTable.vue';
import ReportExport from '../components/ReportExport.vue';
import api from '@/api';

const shopStore = useShopStore();
const reportStore = useReportStore();

const categories = ref([]);
const loading = computed(() => reportStore.loading);
const bottleneckData = computed(() => reportStore.bottleneckData);

const goldenItems = computed(() => bottleneckData.value.filter(i => i.quadrant === 'GOLDEN'));
const leakageItems = computed(() => bottleneckData.value.filter(i => i.quadrant === 'LEAKAGE'));
const hiddenGemItems = computed(() => bottleneckData.value.filter(i => i.quadrant === 'HIDDEN_GEM'));
const zombieItems = computed(() => bottleneckData.value.filter(i => i.quadrant === 'ZOMBIE'));

const tableColumns = [
  { key: 'product_name', label: 'Product' },
  { key: 'category_name', label: 'Category' },
  { key: 'total_volume', label: 'Volume', align: 'right' },
  { key: 'avg_margin', label: 'Margin (Rs)', align: 'right', format: (v: any) => Math.round(v).toLocaleString() },
  { key: 'quadrant', label: 'Quadrant' },
  { key: 'action', label: 'Recommended Action' },
];

const tableData = computed(() => bottleneckData.value || []);

function formatNumber(v: any): string {
  const n = Number(v);
  return isNaN(n) || n === 0 ? '0' : Math.round(n).toLocaleString();
}

async function fetchData() {
  const shopId = shopStore.currentShopId;
  if (!shopId) return;
  const f = reportStore.cashflowFilters;
  await reportStore.fetchBottleneckBreaker({ shop_id: shopId, from_date: f.fromDate, to_date: f.toDate, shop_type: 'auto-parts', category_id: f.categoryId || undefined });
}

async function loadCategories() {
  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) return;
    const r = await api.get('/categories', { params: { shop_id: shopId, shop_type: 'auto-parts', active_only: true } });
    if (r.data.success) categories.value = r.data.data || [];
  } catch (e) { console.error(e); }
}

function applyFilters(f: any) {
  reportStore.updateCashflowFilters({ fromDate: f.fromDate, toDate: f.toDate, shopType: f.shopType || 'auto-parts', categoryId: f.category || null });
  fetchData();
}

function resetFilters() { reportStore.resetCashflowFilters(); fetchData(); }
function exportPDF() {}
function exportExcel() {}
function printReport() { window.print(); }

onMounted(() => { loadCategories(); fetchData(); });
</script>

<style scoped>
.bottleneck-breaker { padding: 16px; }
.report-header { margin-bottom: 16px; }
.report-header h2 { font-size: 20px; margin: 0 0 4px 0; color: #1f2937; }
.report-header p { font-size: 14px; color: #6b7280; margin: 0; }
.matrix-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 16px 0; }
.matrix-card { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; }
.matrix-card h4 { margin: 0 0 4px 0; font-size: 16px; }
.matrix-card p { margin: 2px 0; font-size: 13px; color: #4b5563; }
.matrix-card .action { font-size: 12px; color: #6b7280; font-style: italic; }
.matrix-card.golden { border-left: 4px solid #059669; }
.matrix-card.leakage { border-left: 4px solid #f59e0b; }
.matrix-card.hidden-gem { border-left: 4px solid #3b82f6; }
.matrix-card.zombie { border-left: 4px solid #ef4444; }
.items-list { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.item-tag { background: #f3f4f6; padding: 2px 10px; border-radius: 12px; font-size: 11px; color: #1f2937; }
.empty-text { font-size: 12px; color: #9ca3af; font-style: italic; }
.loading-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: #6b7280; }
.spinner { width: 40px; height: 40px; border: 3px solid #e5e7eb; border-top-color: #059669; border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 12px; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 768px) { .matrix-grid { grid-template-columns: 1fr; } }
</style>