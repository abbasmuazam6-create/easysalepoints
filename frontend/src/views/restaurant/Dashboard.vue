<template>
  <div class="mp-page" style="overflow-y: auto">
    <!-- Header + quick actions -->
    <div class="mp-card mp-card-pad" style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px">
      <div style="flex: 1; min-width: 200px">
        <div style="font-size: 16px; font-weight: 700">{{ greeting }}, {{ userName }}</div>
        <div class="mp-muted">{{ todayLabel }} · {{ shopStore.currentShopName }}</div>
      </div>
      <button v-for="a in quickActions" :key="a.id" class="mp-btn" :class="a.primary ? 'mp-btn-primary mp-btn-lg' : 'mp-btn-light mp-btn-lg'" @click="open(a)">
        <font-awesome-icon :icon="a.icon" /> {{ a.label }}
      </button>
      <button class="mp-btn mp-btn-ghost" title="Refresh" @click="load"><font-awesome-icon icon="fa-solid fa-rotate" /></button>
    </div>

    <div v-if="loading && !d" class="mp-empty">Loading…</div>

    <template v-if="d">
      <!-- ============ OWNER / MANAGER: money ============ -->
      <template v-if="d.can_see_money && d.money">
        <div class="mp-stats">
          <div class="mp-stat mp-stat-green">
            <div class="mp-stat-label">Today's sales</div>
            <div class="mp-stat-value">{{ fmt(d.money.sales) }}</div>
            <div class="mp-stat-sub">
              <span v-if="d.money.change_pct !== null" :style="{ color: d.money.change_pct >= 0 ? '#047857' : '#dc2626' }">
                {{ d.money.change_pct >= 0 ? '▲' : '▼' }} {{ Math.abs(d.money.change_pct) }}%
              </span>
              vs yesterday ({{ fmt(d.money.yesterday_sales) }})
            </div>
          </div>
          <div class="mp-stat">
            <div class="mp-stat-label">Bills paid</div>
            <div class="mp-stat-value">{{ d.money.bills }}</div>
            <div class="mp-stat-sub">Average bill {{ fmt(d.money.average_bill) }}</div>
          </div>
          <div class="mp-stat" :class="d.money.profit >= 0 ? 'mp-stat-green' : 'mp-stat-red'">
            <div class="mp-stat-label">Profit today (estimate)</div>
            <div class="mp-stat-value">{{ fmt(d.money.profit) }}</div>
            <div class="mp-stat-sub">After food cost, expenses &amp; wastage</div>
          </div>
          <div class="mp-stat mp-stat-amber">
            <div class="mp-stat-label">Running (unpaid) orders</div>
            <div class="mp-stat-value">{{ d.running.count }}</div>
            <div class="mp-stat-sub">Worth {{ fmt(d.money.open_value) }}</div>
          </div>
          <div class="mp-stat" :class="d.money.udhaar_outstanding > 0 ? 'mp-stat-red' : ''">
            <div class="mp-stat-label">Udhaar to collect</div>
            <div class="mp-stat-value">{{ fmt(d.money.udhaar_outstanding) }}</div>
            <div class="mp-stat-sub">Restaurant bills on khata</div>
          </div>
        </div>

        <div class="mp-grid-2">
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-chart-column" /> Sales — last 7 days</div>
            <SimpleChart :labels="d.last7.map((x: any) => dayShort(x.date))" :values="d.last7.map((x: any) => x.sales)" :format="fmt" />
          </div>
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-clock" /> Today by hour</div>
            <SimpleChart type="line" :labels="hourLabels" :values="hourValues" :format="fmt" color="#d97706" />
          </div>
        </div>

        <div class="mp-grid-3">
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-fire" /> Top items today</div>
            <div v-if="!d.top_items.length" class="mp-muted">No sales yet today</div>
            <div v-for="t in d.top_items" :key="t.name" class="mp-line"><span>{{ qty(t.qty) }} × {{ t.name }}</span><b>{{ fmt(t.amount) }}</b></div>
          </div>
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-wallet" /> Money today</div>
            <div v-for="m in d.by_method" :key="m.payment_method || 'x'" class="mp-line"><span>{{ paymentLabel(m.payment_method, settings) }} <span class="mp-muted">({{ m.orders }})</span></span><b>{{ fmt(m.amount) }}</b></div>
            <div class="mp-line"><span class="mp-muted">Food cost</span><span>{{ fmt(d.money.food_cost) }}</span></div>
            <div class="mp-line"><span class="mp-muted">Expenses</span><span>{{ fmt(d.money.expenses) }}</span></div>
            <div v-if="d.money.wastage" class="mp-line"><span class="mp-muted">Wastage</span><span>{{ fmt(d.money.wastage) }}</span></div>
            <div v-if="d.money.discounts" class="mp-line"><span class="mp-muted">Discounts given</span><span>{{ fmt(d.money.discounts) }}</span></div>
          </div>
          <div class="mp-card mp-card-pad">
            <div class="mp-card-title" :style="{ color: d.low_stock.length ? '#dc2626' : '' }"><font-awesome-icon icon="fa-solid fa-triangle-exclamation" /> Low stock</div>
            <div v-if="!d.low_stock.length" class="mp-muted">All stock above alert levels</div>
            <div v-for="s in d.low_stock" :key="s.id" class="mp-line"><span>{{ s.name }}</span><span style="color: #dc2626; font-weight: 600">{{ qty(s.stock) }} {{ s.unit }}</span></div>
            <template v-if="d.staff">
              <div class="mp-card-title" style="margin-top: 12px"><font-awesome-icon icon="fa-solid fa-users" /> Staff today</div>
              <div class="mp-line"><span>Present</span><b>{{ d.staff.present }} / {{ d.staff.active }}</b></div>
              <div v-if="d.staff.absent" class="mp-line"><span>Absent</span><b style="color: #dc2626">{{ d.staff.absent }}</b></div>
              <div v-if="d.staff.leave" class="mp-line"><span>On leave</span><b>{{ d.staff.leave }}</b></div>
            </template>
          </div>
        </div>
      </template>

      <!-- ============ EVERYONE: operations ============ -->
      <div class="mp-grid-2">
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-utensils" /> Running orders ({{ d.running.count }})</div>
          <div v-if="!d.running.orders.length" class="mp-muted">No unpaid orders</div>
          <div style="display: flex; flex-wrap: wrap; gap: 6px">
            <div v-for="o in d.running.orders" :key="o.id" class="order-chip" :class="{ ready: o.kitchen_status === 'ready' }">
              <b>#{{ o.token_label }}</b>
              <span>{{ o.table_label || typeLabel(o.order_type) }}</span>
              <span v-if="d.can_see_money" class="mp-muted">{{ fmt(o.total) }}</span>
              <span class="mp-muted">{{ minutesAgo(o.created_at) }}m</span>
            </div>
          </div>
        </div>
        <div class="mp-card mp-card-pad">
          <div class="mp-card-title"><font-awesome-icon icon="fa-solid fa-fire-burner" /> Kitchen</div>
          <div class="mp-stats">
            <div class="mp-stat mp-stat-amber"><div class="mp-stat-label">Waiting</div><div class="mp-stat-value">{{ d.kitchen.pending }}</div></div>
            <div class="mp-stat mp-stat-green"><div class="mp-stat-label">Ready to serve</div><div class="mp-stat-value">{{ d.kitchen.ready }}</div></div>
            <div class="mp-stat" :class="(d.kitchen.oldest_minutes || 0) >= 20 ? 'mp-stat-red' : ''">
              <div class="mp-stat-label">Oldest waiting</div>
              <div class="mp-stat-value">{{ d.kitchen.oldest_minutes !== null ? d.kitchen.oldest_minutes + ' min' : '—' }}</div>
            </div>
          </div>
          <p v-if="!d.can_see_money" class="mp-muted" style="margin-top: 8px">Bills paid today: <b>{{ d.today_bills }}</b></p>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted, onUnmounted, markRaw } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import { money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { useAuthStore } from '@/stores/auth';
import { useShopStore } from '@/stores/shop';
import { useTabStore } from '@/stores/tabs';
import { useToastStore } from '@/stores/toast';
import SimpleChart from '@/components/charts/SimpleChart.vue';
import RestaurantPOS from '@/views/restaurant/POS.vue';
import RestaurantOrders from '@/views/restaurant/Orders.vue';
import RestaurantKitchen from '@/views/restaurant/Kitchen.vue';
import RestaurantReports from '@/views/restaurant/Reports.vue';
import InventoryStockIn from '@/views/inventory/StockIn.vue';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();
const authStore = useAuthStore();
const shopStore = useShopStore();
const tabStore = useTabStore();
const router = useRouter();

const d = ref<any | null>(null);
const loading = ref(false);
let timer: number | undefined;

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const userName = computed(() => (authStore.user?.name || '').split(' ')[0]);
const greeting = computed(() => {
  const h = new Date().getHours();
  return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
});
const todayLabel = new Date().toLocaleDateString('en-PK', { weekday: 'long', day: 'numeric', month: 'long' });
const dayShort = (iso: string) => new Date(iso + 'T00:00:00').toLocaleDateString('en-PK', { weekday: 'short', day: 'numeric' });
const minutesAgo = (s: string) => Math.max(0, Math.floor((Date.now() - new Date(s).getTime()) / 60000));

const hourRange = computed(() => {
  const keys = Object.keys(d.value?.by_hour || {}).map(Number);
  const now = new Date().getHours();
  const start = Math.min(11, ...keys);
  const end = Math.max(now, ...keys, start + 1);
  return Array.from({ length: end - start + 1 }, (_, i) => start + i);
});
const hourLabels = computed(() => hourRange.value.map((h) => `${((h + 11) % 12) + 1}${h < 12 ? 'am' : 'pm'}`));
const hourValues = computed(() => hourRange.value.map((h) => Number(d.value?.by_hour?.[h] || 0)));

const quickActions = computed(() => {
  const list: any[] = [
    { id: 'rest-pos', label: 'New order', icon: 'fa-solid fa-plus', path: '/dashboard/restaurant/pos', component: RestaurantPOS, primary: true },
    { id: 'rest-orders', label: 'Orders', tabLabel: 'Orders', icon: 'fa-solid fa-receipt', path: '/dashboard/restaurant/orders', component: RestaurantOrders },
    { id: 'rest-kitchen', label: 'Kitchen', tabLabel: 'Kitchen', icon: 'fa-solid fa-fire-burner', path: '/dashboard/restaurant/kitchen', component: RestaurantKitchen },
  ];
  if (d.value?.can_see_money) {
    list.push({ id: 'inv-stock-in', label: 'Stock-in', tabLabel: 'Stock-In', icon: 'fa-solid fa-truck-ramp-box', path: '/dashboard/inventory/stock-in', component: InventoryStockIn });
    list.push({ id: 'rest-reports', label: 'Reports', tabLabel: 'Restaurant Reports', icon: 'fa-solid fa-chart-simple', path: '/dashboard/restaurant/reports', component: RestaurantReports });
  }
  return list;
});

function open(a: any) {
  tabStore.addTab({ id: a.id, label: a.tabLabel || a.label, icon: a.icon, component: markRaw(a.component), path: a.path, props: {} });
  router.push(a.path);
}

async function load() {
  loading.value = true;
  try {
    d.value = (await api.get('/restaurant/dashboard')).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load dashboard'), 'error');
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  loadSettings().catch(() => {});
  await load();
  timer = window.setInterval(load, 60000);
});
onUnmounted(() => timer && window.clearInterval(timer));
</script>

<style scoped>
.order-chip { display: flex; flex-direction: column; padding: 6px 10px; border-radius: 8px; border: 1px solid #fde68a; background: #fffbeb; font-size: 12px; min-width: 90px; }
.order-chip.ready { border-color: #86efac; background: #f0fdf4; }
</style>
