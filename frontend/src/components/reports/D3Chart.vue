<!-- frontend/src/components/reports/D3Chart.vue -->

<template>
  <div class="d3-chart-container">
    <div class="chart-wrapper" ref="chartWrapper">
      <div class="chart-placeholder">
        <span>📊 Chart Placeholder</span>
        <p>{{ title || 'Chart' }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';

interface Props {
  type: 'line' | 'bar' | 'pie' | 'doughnut' | 'area';
  data: any;
  title?: string;
  height?: number;
}

const props = withDefaults(defineProps<Props>(), {
  title: '',
  height: 300,
});

const chartWrapper = ref<HTMLDivElement | null>(null);

// ✅ Safe D3 import with error handling
onMounted(async () => {
  try {
    const d3 = await import('d3');
    console.log('✅ D3 loaded successfully');
    // Render chart here
  } catch (error) {
    console.warn('⚠️ D3 not available, showing placeholder');
  }
});
</script>

<style scoped>
.d3-chart-container {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px;
  min-height: 200px;
}

.chart-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  min-height: 150px;
  color: #9ca3af;
}

.chart-placeholder span {
  font-size: 32px;
}

.chart-placeholder p {
  font-size: 14px;
  margin-top: 8px;
}
</style>