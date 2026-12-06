<template>
  <div ref="rootEl" class="mp-page mp-scroll db">
    <!-- ============ HERO ============ -->
    <div class="hero">
      <div class="hero-text">
        <div class="hero-hello">{{ greeting }}, {{ userName }}</div>
        <div class="hero-sub">{{ todayLabel }} · {{ shopStore.currentShopName }}</div>
        <div v-if="d" class="hero-line">{{ glance }}</div>
      </div>
      <div class="hero-actions">
        <button v-for="a in quickActions" :key="a.id" class="qa" :class="{ 'qa-main': a.primary }" @click="open(a)">
          <font-awesome-icon :icon="a.icon" /><span>{{ a.label }}</span>
        </button>
        <button class="qa qa-refresh" :disabled="loading" title="Refresh" @click="load">
          <font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'fa-spin': loading }" /><span>{{ loading ? 'Refreshing…' : 'Refresh' }}</span>
        </button>
      </div>
    </div>

    <div v-if="loading && !d" class="mp-empty">Loading…</div>

    <template v-if="d">
      <!-- ============ NEEDS ATTENTION ============ -->
      <div v-if="attention.length" class="attention">
        <div v-for="(a, i) in attention" :key="i" class="att-item" :class="a.tone" @click="a.action && open(a.action)">
          <span class="att-icon">{{ a.icon }}</span><span>{{ a.text }}</span>
          <font-awesome-icon v-if="a.action" icon="fa-solid fa-chevron-right" class="att-go" />
        </div>
      </div>

      <!-- ============ OWNER / MANAGER ============ -->
      <template v-if="d.can_see_money && d.money">
        <div class="kpis">
          <div class="kpi">
            <div class="kpi-icon" style="background: #fff1e6; color: #ea580c"><font-awesome-icon icon="fa-solid fa-sack-dollar" /></div>
            <div>
              <div class="kpi-label">Sales today</div>
              <div class="kpi-value">{{ fmt(d.money.sales) }}</div>
              <div class="kpi-sub">
                <span v-if="d.money.change_pct !== null" class="trend" :class="d.money.change_pct >= 0 ? 'up' : 'down'">{{ d.money.change_pct >= 0 ? '▲' : '▼' }} {{ Math.abs(d.money.change_pct) }}%</span>
                vs yesterday
              </div>
            </div>
          </div>
          <div class="kpi">
            <div class="kpi-icon" style="background: #e8f7ee; color: #059669"><font-awesome-icon icon="fa-solid fa-chart-line" /></div>
            <div>
              <div class="kpi-label">Profit today</div>
              <div class="kpi-value" :style="{ color: d.money.profit >= 0 ? '#047857' : '#dc2626' }">{{ fmt(d.money.profit) }}</div>
              <div class="kpi-sub">after food, expenses &amp; wastage</div>
            </div>
          </div>
          <div class="kpi">
            <div class="kpi-icon" style="background: #eef2ff; color: #4f46e5"><font-awesome-icon icon="fa-solid fa-receipt" /></div>
            <div>
              <div class="kpi-label">Bills paid</div>
              <div class="kpi-value">{{ d.money.bills }}</div>
              <div class="kpi-sub">average {{ fmt(d.money.average_bill) }}</div>
            </div>
          </div>
          <div class="kpi">
            <div class="kpi-icon" style="background: #fdecef; color: #e11d48"><font-awesome-icon icon="fa-solid fa-book" /></div>
            <div>
              <div class="kpi-label">Udhaar to collect</div>
              <div class="kpi-value">{{ fmt(d.money.udhaar_outstanding) }}</div>
              <div class="kpi-sub">from restaurant bills</div>
            </div>
          </div>
        </div>

        <div class="row-2">
          <div class="panel">
            <div class="panel-title">Sales this week</div>
            <SimpleChart :labels="d.last7.map((x: any) => dayShort(x.date))" :values="d.last7.map((x: any) => x.sales)" :format="fmt" color="#059669" :height="190" />
          </div>
          <div class="panel">
            <div class="panel-title">Where today's money went</div>
            <div class="money-bar">
              <div v-for="seg in moneySegments" :key="seg.label" :style="{ width: seg.pct + '%', background: seg.color }" :title="seg.label"></div>
            </div>
            <div v-for="seg in moneySegments" :key="seg.label + 'l'" class="mp-line">
              <span><span class="dot" :style="{ background: seg.color }"></span>{{ seg.label }}</span><b>{{ fmt(seg.value) }}</b>
            </div>
          </div>
        </div>

        <div class="row-3">
          <div class="panel">
            <div class="panel-title">🔥 Best sellers today</div>
            <div v-if="!d.top_items.length" class="mp-muted">No sales yet today</div>
            <div v-for="(t, i) in d.top_items" :key="t.name" class="rank">
              <span class="rank-no">{{ i + 1 }}</span><span class="rank-name">{{ t.name }}</span>
              <span class="mp-muted">{{ qty(t.qty) }} sold</span><b>{{ fmt(t.amount) }}</b>
            </div>
          </div>
          <div class="panel">
            <div class="panel-title">💳 How customers paid</div>
            <div v-if="!d.by_method.length" class="mp-muted">No payments yet today</div>
            <div v-for="m in d.by_method" :key="m.payment_method || 'x'" class="mp-line">
              <span>{{ paymentLabel(m.payment_method, settings) }} <span class="mp-muted">({{ m.orders }})</span></span><b>{{ fmt(m.amount) }}</b>
            </div>
            <div class="panel-title" style="margin-top: 12px">🍽️ Order types</div>
            <div v-for="m in d.by_type" :key="m.order_type" class="mp-line"><span>{{ typeLabel(m.order_type) }} <span class="mp-muted">({{ m.orders }})</span></span><b>{{ fmt(m.amount) }}</b></div>
          </div>
          <div class="panel">
            <div class="panel-title">👥 Staff today</div>
            <template v-if="d.staff">
              <div class="staff-ring">
                <div class="ring" :style="{ background: `conic-gradient(#10b981 ${staffPct}%, #eef0f5 0)` }"><span>{{ d.staff.present }}/{{ d.staff.active }}</span></div>
                <div>
                  <div class="mp-line"><span>Present</span><b>{{ d.staff.present }}</b></div>
                  <div class="mp-line"><span>Absent</span><b style="color: #dc2626">{{ d.staff.absent }}</b></div>
                  <div class="mp-line"><span>On leave</span><b>{{ d.staff.leave }}</b></div>
                </div>
              </div>
            </template>
            <div v-else class="mp-muted">No staff added yet</div>
            <div class="panel-title" style="margin-top: 12px">📦 Low stock</div>
            <div v-if="!d.low_stock.length" class="mp-muted">All stock is fine</div>
            <div v-for="s in d.low_stock" :key="s.id" class="mp-line"><span>{{ s.name }}</span><b style="color: #dc2626">{{ qty(s.stock) }} {{ s.unit }}</b></div>
          </div>
        </div>
      </template>

      <!-- ============ LIVE FLOOR (by role) ============ -->
      <div class="row-2">
        <div v-if="canSeeOrders" class="panel">
          <div class="panel-title">🍛 Running orders <span class="mp-muted">({{ d.running.count }})</span></div>
          <div v-if="!d.running.orders.length" class="mp-muted">No unpaid orders right now</div>
          <div class="chips">
            <div v-for="o in d.running.orders" :key="o.id" class="order-chip" :class="{ ready: o.kitchen_status === 'ready', late: minutesAgo(o.created_at) >= 30 }">
              <b>#{{ o.token_label }}</b>
              <span>{{ o.table_label ? 'Table ' + o.table_label : typeLabel(o.order_type) }}</span>
              <span class="mp-muted">{{ o.kitchen_status === 'ready' ? 'Food ready' : minutesAgo(o.created_at) + ' min' }}</span>
            </div>
          </div>
        </div>
        <div v-if="canSeeKitchen" class="panel">
          <div class="panel-title">👨‍🍳 Kitchen right now</div>
          <div class="kitchen">
            <div class="k-box k-wait"><div class="k-num">{{ d.kitchen.pending }}</div><div>cooking</div></div>
            <div class="k-box k-ready"><div class="k-num">{{ d.kitchen.ready }}</div><div>ready to serve</div></div>
            <div class="k-box" :class="(d.kitchen.oldest_minutes || 0) >= 20 ? 'k-late' : 'k-ok'"><div class="k-num">{{ d.kitchen.oldest_minutes ?? 0 }}<small>m</small></div><div>longest wait</div></div>
          </div>
          <p v-if="!d.can_see_money" class="mp-muted" style="margin-top: 10px">Bills paid today: <b>{{ d.today_bills }}</b></p>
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
import { usePermissions, isOnScreen } from '@/composables/usePermissions';
import RestaurantPOS from '@/views/restaurant/POS.vue';
import RestaurantOrders from '@/views/restaurant/Orders.vue';
import RestaurantKitchen from '@/views/restaurant/Kitchen.vue';
import RestaurantBusinessReport from '@/views/restaurant/BusinessReport.vue';
import InventoryStockIn from '@/views/inventory/StockIn.vue';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();
const authStore = useAuthStore();
const shopStore = useShopStore();
const tabStore = useTabStore();
const router = useRouter();

const d = ref<any | null>(null);
const rootEl = ref<HTMLElement | null>(null);
const { can, canAny } = usePermissions();
const canSeeOrders = computed(() => canAny(['restaurant-pos.view', 'restaurant-orders.view']));
const canSeeKitchen = computed(() => canAny(['restaurant-kitchen.view', 'restaurant-pos.view']));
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

const glance = computed(() => {
  const x = d.value;
  if (!x) return '';
  const parts: string[] = [];
  if (x.can_see_money && x.money) parts.push(`${x.money.bills} bills paid, ${fmt(x.money.sales)} sales so far`);
  else parts.push(`${x.today_bills} bills paid so far`);
  parts.push(x.running.count ? `${x.running.count} order(s) running` : 'no orders waiting');
  if (x.kitchen.ready) parts.push(`${x.kitchen.ready} ready to serve`);
  return parts.join(' · ') + '.';
});
const attention = computed(() => {
  const x = d.value;
  if (!x) return [];
  const list: Array<{ icon: string; text: string; tone: string; action?: any }> = [];
  const qa = (id: string) => quickActions.value.find((q: any) => q.id === id);
  if (x.kitchen.ready) list.push({ icon: '🔔', text: `${x.kitchen.ready} order(s) ready — serve them now`, tone: 'good', action: qa('rest-pos') });
  const late = (x.running.orders || []).filter((o: any) => minutesAgo(o.created_at) >= 30).length;
  if (late) list.push({ icon: '⏰', text: `${late} order(s) waiting over 30 minutes`, tone: 'warn', action: qa('rest-orders') });
  if (x.low_stock?.length) list.push({ icon: '📦', text: `${x.low_stock.length} stock item(s) running low — buy soon`, tone: 'warn', action: qa('inv-stock-in') });
  if (x.money?.udhaar_outstanding > 0) list.push({ icon: '📒', text: `${fmt(x.money.udhaar_outstanding)} udhaar to collect`, tone: 'info', action: qa('rest-orders') });
  return list;
});
const moneySegments = computed(() => {
  const m = d.value?.money;
  if (!m) return [];
  const segs = [
    { label: 'Food cost', value: Number(m.food_cost), color: '#f59e0b' },
    { label: 'Expenses', value: Number(m.expenses), color: '#60a5fa' },
    { label: 'Wastage', value: Number(m.wastage), color: '#ef4444' },
    { label: 'Profit', value: Math.max(0, Number(m.profit)), color: '#10b981' },
  ].filter((x) => x.value > 0);
  const total = segs.reduce((t, x) => t + x.value, 0) || 1;
  return segs.map((x) => ({ ...x, pct: Math.round((x.value / total) * 100) }));
});
const staffPct = computed(() => (d.value?.staff?.active ? Math.round((d.value.staff.present / d.value.staff.active) * 100) : 0));

const quickActions = computed(() => {
  // Each button only for users whose role allows that screen
  const all: any[] = [
    { id: 'rest-pos', perm: 'restaurant-pos.view', label: 'New order', tabLabel: 'POS', icon: 'fa-solid fa-plus', path: '/dashboard/restaurant/pos', component: RestaurantPOS, primary: true },
    { id: 'rest-orders', perm: 'restaurant-orders.view', label: 'Orders', tabLabel: 'Orders', icon: 'fa-solid fa-receipt', path: '/dashboard/restaurant/orders', component: RestaurantOrders },
    { id: 'rest-kitchen', perm: 'restaurant-kitchen.view', label: 'Kitchen', tabLabel: 'Kitchen', icon: 'fa-solid fa-fire-burner', path: '/dashboard/restaurant/kitchen', component: RestaurantKitchen },
    { id: 'inv-stock-in', perm: 'inventory-stock-in.create', label: 'Stock-in', tabLabel: 'Purchases', icon: 'fa-solid fa-truck-ramp-box', path: '/dashboard/inventory/stock-in', component: InventoryStockIn },
    { id: 'rest-business', perm: 'restaurant-reports.view', label: 'Business report', tabLabel: 'Business Report', icon: 'fa-solid fa-briefcase', path: '/dashboard/restaurant/business-report', component: RestaurantBusinessReport },
  ];
  return all.filter((a) => can(a.perm));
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
  timer = window.setInterval(() => isOnScreen(rootEl.value) && load(), 60000);
});
onUnmounted(() => timer && window.clearInterval(timer));
</script>

<style scoped>
/* Original app look: emerald accent, white cards, compact */
.db { gap: 8px; padding-bottom: 12px; }
.hero { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 8px; background: #fff; border: 1px solid #e5e7eb; border-left: 4px solid #059669; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
.hero-text { flex: 1; min-width: 220px; }
.hero-hello { font-size: 16px; font-weight: 700; color: #111827; }
.hero-sub { font-size: 11px; color: #6b7280; margin-top: 1px; }
.hero-line { margin-top: 6px; font-size: 12px; font-weight: 600; color: #065f46; background: #ecfdf5; display: inline-block; padding: 3px 10px; border-radius: 6px; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.qa { display: flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 6px; border: 1px solid #bbf7d0; background: #f0fdf4; color: #065f46; font-size: 12px; font-weight: 600; cursor: pointer; }
.qa:hover { background: #dcfce7; }
.qa-main { background: #059669; color: #fff; border-color: #059669; }
.qa-main:hover { background: #047857; }
.qa-refresh { background: #fff; border-color: #d1d5db; color: #374151; }
.qa-refresh:hover { background: #f9fafb; }
.qa:disabled { opacity: .6; cursor: default; }
.attention { display: flex; flex-wrap: wrap; gap: 6px; }
.att-item { display: flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; border: 1px solid; }
.att-item.good { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.att-item.warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.att-item.info { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
.att-icon { font-size: 14px; }
.att-go { font-size: 9px; opacity: .6; }
.kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px; }
.kpi { display: flex; gap: 10px; align-items: center; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 12px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
.kpi-icon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; background: #ecfdf5 !important; color: #059669 !important; }
.kpi-label { font-size: 11px; color: #6b7280; font-weight: 500; }
.kpi-value { font-size: 20px; font-weight: 800; color: #111827; line-height: 1.25; }
.kpi-sub { font-size: 10px; color: #9ca3af; }
.trend { font-weight: 700; padding: 0 5px; border-radius: 4px; margin-right: 2px; }
.trend.up { color: #047857; background: #d1fae5; }
.trend.down { color: #b91c1c; background: #fee2e2; }
.row-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 8px; }
.row-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 8px; }
.panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
.panel-title { font-size: 13px; font-weight: 600; color: #111827; margin-bottom: 8px; }
.money-bar { display: flex; height: 10px; border-radius: 999px; overflow: hidden; background: #f3f4f6; margin-bottom: 8px; }
.dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; margin-right: 6px; }
.rank { display: flex; align-items: center; gap: 8px; padding: 5px 0; border-bottom: 1px solid #f3f4f6; font-size: 12px; }
.rank-no { width: 20px; height: 20px; border-radius: 4px; background: #ecfdf5; color: #059669; font-weight: 700; font-size: 10px; display: flex; align-items: center; justify-content: center; }
.rank-name { flex: 1; font-weight: 600; }
.staff-ring { display: flex; align-items: center; gap: 12px; }
.staff-ring > div:last-child { flex: 1; }
.ring { width: 64px; height: 64px; border-radius: 999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ring span { width: 48px; height: 48px; border-radius: 999px; background: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; }
.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.order-chip { display: flex; flex-direction: column; padding: 6px 10px; border-radius: 6px; border: 1px solid #fde68a; background: #fffbeb; font-size: 11px; min-width: 90px; }
.order-chip b { font-size: 13px; }
.order-chip.ready { border-color: #86efac; background: #f0fdf4; }
.order-chip.late { border-color: #fca5a5; background: #fef2f2; }
.kitchen { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.k-box { border-radius: 8px; padding: 10px; text-align: center; font-size: 11px; font-weight: 600; border: 1px solid #e5e7eb; }
.k-num { font-size: 24px; font-weight: 800; line-height: 1.1; }
.k-num small { font-size: 12px; }
.k-wait { background: #fffbeb; color: #92400e; }
.k-ready { background: #ecfdf5; color: #065f46; }
.k-ok { background: #f9fafb; color: #374151; }
.k-late { background: #fef2f2; color: #b91c1c; }
</style>
