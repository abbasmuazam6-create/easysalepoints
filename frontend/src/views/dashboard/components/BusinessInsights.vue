<template>
  <div class="insights-grid">
    <div class="insight-card" v-for="insight in insights" :key="insight.id">
      <div class="insight-symbol" :class="insight.type">{{ insight.symbol }}</div>
      <div>
        <strong>{{ insight.title }}</strong>
        <p>{{ insight.description }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  stats: {
    today: { sales: number; expenses: number; profit: number; products: number; in_stock: number };
    monthly: { sales: number; expenses: number; profit: number; expense_percentage: number };
  };
}>();

const insights = computed(() => {
  const today = props.stats.today;
  const monthly = props.stats.monthly;

  const insightsList = [];

  // Sales performance
  if (today.sales > 0) {
    insightsList.push({
      id: 1,
      symbol: '↑',
      type: 'positive',
      title: 'Sales are active today',
      description: 'Rs ' + Math.round(today.sales).toLocaleString() + ' in sales recorded today.',
    });
  }

  // Profit performance
  if (today.profit > 0 && monthly.sales > 0) {
    const margin = Math.round((today.profit / today.sales) * 100);
    insightsList.push({
      id: 2,
      symbol: '↗',
      type: 'positive',
      title: 'Healthy profit margin',
      description: margin + '% profit margin on today\'s sales.',
    });
  }

  // Expense alert
  if (monthly.expense_percentage > 60) {
    insightsList.push({
      id: 3,
      symbol: '!',
      type: 'warning',
      title: 'Expenses are high',
      description: monthly.expense_percentage + '% of revenue spent on expenses this month.',
    });
  }

  // Stock alert
  if (today.in_stock < today.products * 0.3) {
    insightsList.push({
      id: 4,
      symbol: '□',
      type: 'warning',
      title: 'Low stock levels',
      description: 'Only ' + today.in_stock + ' products in stock out of ' + today.products + '.',
    });
  }

  // Positive stock
  if (today.in_stock > today.products * 0.7) {
    insightsList.push({
      id: 5,
      symbol: '✓',
      type: 'positive',
      title: 'Stock levels are healthy',
      description: today.in_stock + ' products available in inventory.',
    });
  }

  if (insightsList.length === 0) {
    insightsList.push({
      id: 0,
      symbol: '•',
      type: 'neutral',
      title: 'No significant insights',
      description: 'All metrics are within normal range.',
    });
  }

  return insightsList.slice(0, 4);
});
</script>

<style scoped>
.insights-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
}

.insight-card {
  display: flex;
  gap: 8px;
  padding: 10px 12px;
  border-right: 1px solid #f1f5f9;
}

.insight-card:last-child {
  border-right: none;
}

.insight-symbol {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  font-weight: 700;
  font-size: 11px;
}

.insight-symbol.positive {
  background: #ecfdf5;
  color: #059669;
}

.insight-symbol.warning {
  background: #fffbeb;
  color: #b45309;
}

.insight-symbol.neutral {
  background: #f1f5f9;
  color: #64748b;
}

.insight-card strong {
  display: block;
  font-size: 9px;
  color: #0f172a;
}

.insight-card p {
  margin: 2px 0 0;
  font-size: 8px;
  color: #94a3b8;
  line-height: 1.4;
}

@media (max-width: 768px) {
  .insights-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .insight-card {
    border-right: none;
    border-bottom: 1px solid #f1f5f9;
  }
}
</style>