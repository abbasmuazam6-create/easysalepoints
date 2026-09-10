<template>
  <div class="stats-grid">
    <!-- Revenue -->
    <div class="stat-card">
      <div class="stat-meta-top">
        <span class="stat-label">Total Revenue</span>
        <span class="delta-badge positive">+12.4%</span>
      </div>
      <div class="stat-main">
        <div class="stat-value">Rs {{ formatNumber(props.stats?.today?.sales || 0) }}</div>
        <!-- Embedded Micro Sparkline SVG -->
        <svg class="sparkline" viewBox="0 0 100 24">
          <path d="M0 20 L20 16 L40 18 L60 8 L80 12 L100 4" fill="none" stroke="#166534" stroke-width="2" stroke-linejoin="round"/>
        </svg>
      </div>
      <div class="stat-footer">
        <span class="sub-text">vs previous 24h</span>
      </div>
    </div>

    <!-- Operating Expenses -->
    <div class="stat-card">
      <div class="stat-meta-top">
        <span class="stat-label">Operating Expenses</span>
        <span class="delta-badge negative">-4.1%</span>
      </div>
      <div class="stat-main">
        <div class="stat-value">Rs {{ formatNumber(props.stats?.today?.expenses || 0) }}</div>
        <svg class="sparkline" viewBox="0 0 100 24">
          <path d="M0 8 L20 12 L40 10 L60 18 L80 14 L100 20" fill="none" stroke="#991b1b" stroke-width="2" stroke-linejoin="round"/>
        </svg>
      </div>
      <div class="stat-footer">
        <span class="sub-text">Efficiency optimal</span>
      </div>
    </div>

    <!-- Net Cash Balance -->
    <div class="stat-card">
      <div class="stat-meta-top">
        <span class="stat-label">Net Margin</span>
        <span class="delta-badge neutral">68.2%</span>
      </div>
      <div class="stat-main">
        <div class="stat-value">Rs {{ formatNumber(props.stats?.today?.balance || 0) }}</div>
        <svg class="sparkline" viewBox="0 0 100 24">
          <path d="M0 16 L20 14 L40 12 L60 10 L80 6 L100 4" fill="none" stroke="#2563eb" stroke-width="2" stroke-linejoin="round"/>
        </svg>
      </div>
      <div class="stat-footer">
        <span class="sub-text">Inflow vs Outflow</span>
      </div>
    </div>

    <!-- Active Inventory Count -->
    <div class="stat-card">
      <div class="stat-meta-top">
        <span class="stat-label">Total SKUs</span>
        <span class="stock-pill">{{ props.stats?.today?.inStock || 0 }} in stock</span>
      </div>
      <div class="stat-main">
        <div class="stat-value">{{ formatNumber(props.stats?.today?.products || 0) }}</div>
      </div>
      <div class="stat-footer">
        <span class="sub-text">Active catalog list</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{
  stats: {
    today?: {
      sales: number;
      expenses: number;
      balance: number;
      products: number;
      inStock?: number;
    };
  };
}>();

function formatNumber(value: number) {
  if (!value) return '0';
  return value.toLocaleString();
}
</script>

<style scoped>
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.stat-card {
  background: #ffffff;
  border: 1px solid #e4e4e7;
  border-radius: 8px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  transition: border-color 0.15s ease;
}

.stat-card:hover {
  border-color: #a1a1aa;
}

.stat-meta-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.stat-label {
  font-size: 13px;
  font-weight: 500;
  color: #71717a;
}

.stat-main {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-top: 12px;
}

.stat-value {
  font-size: 24px;
  font-weight: 600;
  color: #09090b;
  letter-spacing: -0.02em;
  font-feature-settings: "tnum";
}

.sparkline {
  width: 70px;
  height: 24px;
  margin-bottom: 3px;
}

.stat-footer {
  margin-top: 8px;
}

.sub-text {
  font-size: 11px;
  color: #a1a1aa;
}

.delta-badge {
  font-size: 11px;
  font-weight: 600;
  padding: 2px 6px;
  border-radius: 4px;
}

.delta-badge.positive {
  color: #166534;
  background-color: #f0fdf4;
}

.delta-badge.negative {
  color: #991b1b;
  background-color: #fef2f2;
}

.delta-badge.neutral {
  color: #1e40af;
  background-color: #eff6ff;
}

.stock-pill {
  font-size: 11px;
  font-weight: 500;
  color: #71717a;
  background-color: #f4f4f5;
  padding: 2px 6px;
  border-radius: 4px;
}

@media (max-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 500px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
}
</style>