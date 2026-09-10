<template>
  <div class="kpi-grid">
    <div class="kpi-card" v-for="card in visibleCards" :key="card.key">
      <div class="kpi-top">
        <div class="kpi-icon" :style="{ background: card.iconBg }">
          <span>{{ card.icon }}</span>
        </div>
        <span class="kpi-trend" :class="card.trendClass">{{ card.trend }}</span>
      </div>
      <div class="kpi-label">{{ card.label }}</div>
      <div class="kpi-value">{{ card.value }}</div>
      <div class="kpi-footer">
        <span>{{ card.footerLabel }}</span>
        <strong>{{ card.footerValue }}</strong>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  stats: {
    today: {
      sales: number;
      expenses: number;
      profit: number;
      products: number;
      in_stock: number;
    };
    monthly: {
      sales: number;
      expenses: number;
      profit: number;
      expense_percentage: number;
      customer_dues: number;
      customer_count: number;
      supplier_dues: number;
      supplier_count: number;
    };
  };
  role: string;
}>();

// Shows the exact full amount formatted with commas (e.g., Rs 125,450)
const formatCurrencyFull = (value: number) => {
  return 'Rs ' + Math.round(value).toLocaleString();
};

// Calculates percentage shares safely to avoid NaN errors
const calculatePercentage = (numerator: number, denominator: number): string => {
  if (!denominator || denominator === 0) return '0%';
  return Math.round((numerator / denominator) * 100) + '%';
};

const visibleCards = computed(() => {
  const role = props.role;
  const isAdmin = ['super_admin', 'executive', 'shop_admin'].includes(role);
  const isManager = role === 'manager';

  // Real comparison calculations
  const salesToExpenseRatio = calculatePercentage(props.stats.today.expenses, props.stats.today.sales);
  const stockRate = calculatePercentage(props.stats.today.in_stock, props.stats.today.products);
  
  const allCards = [
    {
      key: 'sales',
      icon: '₹',
      iconBg: '#ecfdf5',
      label: 'Today Sales',
      value: formatCurrencyFull(props.stats.today.sales),
      // Displays how much today contributes to the full month's cumulative performance
      trend: `${calculatePercentage(props.stats.today.sales, props.stats.monthly.sales)} of Mo.`,
      trendClass: 'neutral',
      footerLabel: 'This Month',
      footerValue: formatCurrencyFull(props.stats.monthly.sales),
      show: true
    },
    {
      key: 'expenses',
      icon: '↓',
      iconBg: '#fef2f2',
      label: 'Today Expenses',
      value: formatCurrencyFull(props.stats.today.expenses),
      // Expresses daily overhead as an exact cut against daily income
      trend: `${salesToExpenseRatio} of Sales`,
      trendClass: props.stats.today.expenses > props.stats.today.sales ? 'negative' : 'warning',
      footerLabel: 'Budget Used',
      footerValue: props.stats.monthly.expense_percentage + '%',
      show: isAdmin || isManager
    },
        {
      key: 'profit',
      icon: '↗',
      iconBg: '#ecfdf5',
      label: 'Today Cash',
      value: formatCurrencyFull(props.stats.today.profit),
      // Shows exact today's conversion profit margin
      trend: `${calculatePercentage(props.stats.today.profit, props.stats.today.sales)} Margin`,
      trendClass: props.stats.today.profit >= 0 ? 'positive' : 'negative',
      footerLabel: 'Mo. Margin',
      footerValue: calculatePercentage(props.stats.monthly.profit, props.stats.monthly.sales),
      show: isAdmin || isManager
    },

    {
      key: 'receivables',
      icon: '◷',
      iconBg: '#fffbeb',
      label: 'Receivables',
      value: formatCurrencyFull(props.stats.monthly.customer_dues),
      trend: `${props.stats.monthly.customer_count} Customers`,
      trendClass: 'warning',
      footerLabel: 'Avg Due',
      footerValue: props.stats.monthly.customer_count > 0 
        ? formatCurrencyFull(props.stats.monthly.customer_dues / props.stats.monthly.customer_count) 
        : 'Rs 0',
      show: isAdmin || isManager
    },
    {
      key: 'payables',
      icon: '→',
      iconBg: '#eff6ff',
      label: 'Payables',
      value: formatCurrencyFull(props.stats.monthly.supplier_dues),
      trend: `${props.stats.monthly.supplier_count} Suppliers`,
      trendClass: 'neutral',
      footerLabel: 'Avg Due',
      footerValue: props.stats.monthly.supplier_count > 0 
        ? formatCurrencyFull(props.stats.monthly.supplier_dues / props.stats.monthly.supplier_count) 
        : 'Rs 0',
      show: isAdmin || isManager
    },
    {
      key: 'stock',
      icon: '□',
      iconBg: '#f0fdf4',
      label: 'In Stock',
      value: props.stats.today.in_stock.toLocaleString(),
      // Actual ratio of active active stock lines versus overall catalog
      trend: `${stockRate} Available`,
      trendClass: parseInt(stockRate) > 50 ? 'positive' : 'warning',
      footerLabel: 'Total Products',
      footerValue: props.stats.today.products.toLocaleString(),
      show: isAdmin || isManager
    }
  ];

  return allCards.filter(card => card.show);
});
</script>

<style scoped>
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 10px;
}
.kpi-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 14px;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.kpi-card:hover {
  border-color: #cbd5e1;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}
.kpi-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}
.kpi-icon {
  width: 26px;
  height: 26px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
}
.kpi-trend {
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 8px;
  font-weight: 700;
}
.kpi-trend.positive {
  color: #15803d;
  background: #ecfdf5;
}
.kpi-trend.negative {
  color: #b91c1c;
  background: #fef2f2;
}
.kpi-trend.warning {
  color: #b45309;
  background: #fffbeb;
}
.kpi-trend.neutral {
  color: #64748b;
  background: #f1f5f9;
}
.kpi-label {
  color: #64748b;
  font-size: 9px;
  font-weight: 600;
  margin-bottom: 3px;
}
.kpi-value {
  font-size: 15px; /* Adjusted slightly down from 16px to prevent raw number breaks */
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.02em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.kpi-footer {
  margin-top: 6px;
  padding-top: 6px;
  border-top: 1px solid #f1f5f9;
  display: flex;
  justify-content: space-between;
  color: #94a3b8;
  font-size: 8px;
}
.kpi-footer strong {
  color: #334155;
  font-weight: 700;
}
@media (max-width: 1280px) {
  .kpi-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}
@media (max-width: 600px) {
  .kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
