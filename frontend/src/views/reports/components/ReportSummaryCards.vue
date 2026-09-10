<template>
  <div class="report-summary-cards">
    <div
      v-for="(card, index) in cards"
      :key="index"
      class="summary-card"
    >
      <div class="card-content">
        <div class="card-top">
          <span class="card-label">{{ card.label }}</span>
          <span v-if="card.badge" class="card-badge">{{ card.badge }}</span>
        </div>
        
        <div class="card-main">
          <div class="card-value">{{ card.value }}</div>
          <div v-if="card.trendData" class="card-sparkline">
            <canvas :ref="el => setSparklineRef(el, index)"></canvas>
          </div>
        </div>
        
        <div class="card-bottom">
          <div v-if="card.change !== undefined" class="card-change" :class="{ positive: card.change > 0, negative: card.change < 0 }">
            {{ card.change > 0 ? '↑' : '↓' }} {{ Math.abs(card.change).toFixed(1) }}%
          </div>
          <span v-if="card.period" class="card-period">{{ card.period }}</span>
          <span v-if="card.extraInfo" class="card-extra">{{ card.extraInfo }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, nextTick, onBeforeUnmount } from 'vue';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const props = defineProps<{
  cards: Array<{
    label: string;
    value: string;
    change?: number;
    period?: string;
    extraInfo?: string;
    badge?: string;
    trendData?: number[];
  }>;
}>();

const sparklineRefs = ref<Map<number, HTMLCanvasElement>>(new Map());
const sparklineCharts = ref<Map<number, Chart>>(new Map());

const setSparklineRef = (el: any, index: number) => {
  if (el) {
    sparklineRefs.value.set(index, el);
  }
};

// ============================================================
// DRAW SPARKLINE - Ultra Minimal
// ============================================================
function drawSparkline(canvas: HTMLCanvasElement, data: number[]) {
  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  const parent = canvas.parentElement;
  if (!parent) return;

  const dpr = window.devicePixelRatio || 1;
  const rect = parent.getBoundingClientRect();
  const width = rect.width || 100;
  const height = 36;

  canvas.width = width * dpr;
  canvas.height = height * dpr;
  canvas.style.width = width + 'px';
  canvas.style.height = height + 'px';
  ctx.scale(dpr, dpr);

  const minVal = Math.min(...data);
  const maxVal = Math.max(...data);
  const range = maxVal - minVal || 1;
  const padding = 2;

  const chart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: data.map((_, i) => i),
      datasets: [{
        data: data,
        borderColor: '#111827',
        borderWidth: 1.5,
        pointRadius: 0,
        pointHoverRadius: 3,
        pointBackgroundColor: '#111827',
        fill: false,
        tension: 0.3,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      devicePixelRatio: 1,
      plugins: {
        legend: { display: false },
        tooltip: { enabled: false }
      },
      scales: {
        x: { display: false, grid: { display: false } },
        y: { 
          display: false, 
          grid: { display: false },
          min: minVal - padding,
          max: maxVal + padding
        }
      },
      animation: {
        duration: 300,
        easing: 'easeOutQuart'
      }
    }
  });

  return chart;
}

function renderSparklines() {
  nextTick(() => {
    props.cards.forEach((card, index) => {
      if (card.trendData && card.trendData.length > 1) {
        const canvas = sparklineRefs.value.get(index);
        if (canvas) {
          const existingChart = sparklineCharts.value.get(index);
          if (existingChart) {
            existingChart.destroy();
            sparklineCharts.value.delete(index);
          }

          const chart = drawSparkline(canvas, card.trendData);
          if (chart) {
            sparklineCharts.value.set(index, chart);
          }
        }
      }
    });
  });
}

watch(() => props.cards, renderSparklines, { deep: true });
onMounted(renderSparklines);

onBeforeUnmount(() => {
  sparklineCharts.value.forEach(chart => chart.destroy());
  sparklineCharts.value.clear();
});
</script>

<style scoped>
/* ============================================================
   GRID LAYOUT - Modern SaaS Style
   ============================================================ */
.report-summary-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
  margin-bottom: 24px;
}

/* ============================================================
   CARD - Clean, Minimal, No Colors
   ============================================================ */
.summary-card {
  background: #ffffff;
  border: 1px solid #eaeef2;
  border-radius: 8px;
  padding: 16px 18px;
  transition: all 0.15s ease;
  cursor: default;
  min-height: 100px;
}

.summary-card:hover {
  border-color: #cbd5e1;
  background: #fafbfc;
}

/* ============================================================
   CARD CONTENT
   ============================================================ */
.card-content {
  display: flex;
  flex-direction: column;
  height: 100%;
  gap: 8px;
}

/* ============================================================
   TOP ROW - Label & Badge
   ============================================================ */
.card-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.card-label {
  font-size: 12px;
  font-weight: 500;
  color: #64748b;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.card-badge {
  font-size: 10px;
  font-weight: 500;
  color: #64748b;
  background: #f1f5f9;
  padding: 2px 10px;
  border-radius: 12px;
  letter-spacing: 0.2px;
}

/* ============================================================
   MAIN - Value & Sparkline
   ============================================================ */
.card-main {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  flex: 1;
}

.card-value {
  font-size: 26px;
  font-weight: 600;
  color: #0f172a;
  line-height: 1.1;
  letter-spacing: -0.5px;
}

.card-sparkline {
  flex-shrink: 0;
  width: 90px;
  height: 36px;
}

.card-sparkline canvas {
  width: 100%;
  height: 100%;
}

/* ============================================================
   BOTTOM - Change & Meta Info
   ============================================================ */
.card-bottom {
  display: flex;
  align-items: center;
  gap: 12px;
  padding-top: 8px;
  border-top: 1px solid #f1f5f9;
}

.card-change {
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 2px;
}

.card-change.positive {
  color: #0f172a;
}

.card-change.negative {
  color: #0f172a;
}

.card-period {
  font-size: 11px;
  color: #94a3b8;
  font-weight: 400;
}

.card-extra {
  font-size: 11px;
  color: #94a3b8;
  font-weight: 400;
  margin-left: auto;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 640px) {
  .report-summary-cards {
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }

  .summary-card {
    padding: 12px 14px;
    min-height: 80px;
  }

  .card-value {
    font-size: 20px;
  }

  .card-sparkline {
    width: 60px;
    height: 30px;
  }

  .card-label {
    font-size: 10px;
  }

  .card-bottom {
    flex-wrap: wrap;
    gap: 4px;
  }
}

@media (max-width: 400px) {
  .report-summary-cards {
    grid-template-columns: 1fr;
  }
}
</style>