<template>
  <div class="progress-dashboard">
    <div class="report-header">
      <h2>🎯 Progress Dashboard</h2>
      <p>Feed & Fodder Shop</p>
    </div>

    <ReportFilterBar
      :show-shop-filter="false"
      :show-category-filter="false"
      initial-date-range="30days"
      @filter-change="applyFilters"
      @reset="resetFilters"
    />

    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <span>Loading progress data...</span>
    </div>

    <template v-else>
      <div class="kpi-grid">
        <div class="kpi-card" :class="progressData?.daysToSellInventoryStatus">
          <div class="kpi-icon">📦</div>
          <div class="kpi-content">
            <div class="kpi-label">Days to Sell Inventory</div>
            <div class="kpi-value">{{ progressData?.daysToSellInventory || 0 }} <span class="kpi-target">/ {{ progressData?.daysToSellInventoryTarget || 10 }} days</span></div>
            <div class="kpi-status">{{ progressData?.daysToSellInventory <= progressData?.daysToSellInventoryTarget ? '✅ On Track' : '⚠️ Needs Attention' }}</div>
          </div>
        </div>

        <div class="kpi-card" :class="progressData?.daysToGetPaidStatus">
          <div class="kpi-icon">💰</div>
          <div class="kpi-content">
            <div class="kpi-label">Days to Get Paid</div>
            <div class="kpi-value">{{ progressData?.daysToGetPaid || 0 }} <span class="kpi-target">/ {{ progressData?.daysToGetPaidTarget || 30 }} days</span></div>
            <div class="kpi-status">{{ progressData?.daysToGetPaid <= progressData?.daysToGetPaidTarget ? '✅ On Track' : '⚠️ Needs Attention' }}</div>
          </div>
        </div>

        <div class="kpi-card" :class="progressData?.activeCustomersStatus">
          <div class="kpi-icon">👥</div>
          <div class="kpi-content">
            <div class="kpi-label">Active Customers (30 days)</div>
            <div class="kpi-value">{{ progressData?.activeCustomers || 0 }}</div>
            <div class="kpi-status">{{ progressData?.activeCustomersChange >= 0 ? '📈 Growing' : '📉 Declining' }} ({{ progressData?.activeCustomersChange || 0 }}%)</div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useShopStore } from '@/stores/shop';
import { useReportStore } from '@/stores/report';
import ReportFilterBar from '../components/ReportFilterBar.vue';

const shopStore = useShopStore();
const reportStore = useReportStore();

const loading = computed(() => reportStore.loading);
const progressData = computed(() => reportStore.progressData);

async function fetchData() {
  const shopId = shopStore.currentShopId;
  if (!shopId) return;
  const f = reportStore.cashflowFilters;
  await reportStore.fetchProgressDashboard({ shop_id: shopId, from_date: f.fromDate, to_date: f.toDate, shop_type: 'feed-fodder' });
}

function applyFilters(f: any) {
  reportStore.updateCashflowFilters({ fromDate: f.fromDate, toDate: f.toDate, shopType: f.shopType || 'feed-fodder' });
  fetchData();
}

function resetFilters() { reportStore.resetCashflowFilters(); fetchData(); }

onMounted(() => { fetchData(); });
</script>

<style scoped>
.progress-dashboard { padding: 16px; }
.report-header { margin-bottom: 16px; }
.report-header h2 { font-size: 20px; margin: 0 0 4px 0; color: #1f2937; }
.report-header p { font-size: 14px; color: #6b7280; margin: 0; }
.kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 16px; }
.kpi-card { background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 16px; transition: all 0.2s; }
.kpi-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.kpi-card.good { border-left: 4px solid #059669; }
.kpi-card.warning { border-left: 4px solid #f59e0b; }
.kpi-icon { font-size: 32px; flex-shrink: 0; }
.kpi-content { flex: 1; }
.kpi-label { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; }
.kpi-value { font-size: 28px; font-weight: 700; color: #1f2937; margin: 4px 0; }
.kpi-target { font-size: 14px; font-weight: 400; color: #6b7280; }
.kpi-status { font-size: 13px; color: #4b5563; }
.loading-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; color: #6b7280; }
.spinner { width: 40px; height: 40px; border: 3px solid #e5e7eb; border-top-color: #059669; border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 12px; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 768px) { .kpi-grid { grid-template-columns: 1fr; } }
</style>