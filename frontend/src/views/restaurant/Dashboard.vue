<template>
  <div class="mp-page mp-scroll db">
    <!-- ============ HERO ============ -->
    <div class="hero">
      <div class="hero-text">
        <div class="hero-hello">{{ greeting }}, {{ userName }} 👋</div>
        <div class="hero-sub">{{ todayLabel }} · {{ shopStore.currentShopName }}</div>
        <div v-if="d" class="hero-line">{{ glance }}</div>
      </div>
      <div class="hero-actions">
        <button v-for="a in quickActions" :key="a.id" class="qa" :class="{ 'qa-main': a.primary }" @click="open(a)">
          <font-awesome-icon :icon="a.icon" /><span>{{ a.label }}</span>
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
            <SimpleChart :labels="d.last7.map((x: any) => dayShort(x.date))" :values="d.last7.map((x: any) => x.sales)" :format="fmt" color="#f97316" :height="200" />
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

      <!-- ============ EVERYONE: live floor ============ -->
      <div class="row-2">
        <div class="panel">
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
        <div class="panel">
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
  if (x.kitchen.ready) list.push({ icon: '🔔', text: `${x.kitchen.ready} order(s) ready — serve them now`, tone: 'good', action: quickActions.value[0] });
  const late = (x.running.orders || []).filter((o: any) => minutesAgo(o.created_at) >= 30).length;
  if (late) list.push({ icon: '⏰', text: `${late} order(s) waiting over 30 minutes`, tone: 'warn', action: quickActions.value[1] });
  if (x.low_stock?.length) list.push({ icon: '📦', text: `${x.low_stock.length} stock item(s) running low — buy soon`, tone: 'warn', action: quickActions.value.find((q: any) => q.id === 'inv-stock-in') });
  if (x.money?.udhaar_outstanding > 0) list.push({ icon: '📒', text: `${fmt(x.money.udhaar_outstanding)} udhaar to collect`, tone: 'info', action: quickActions.value[1] });
  return list;
});
const moneySegments = computed(() => {
  const m = d.value?.money;
  if (!m) return [];
  const segs = [
    { label: 'Food cost', value: Number(m.food_cost), color: '#f59e0b' },
    { label: 'Expenses', value: Number(m.expenses), color: '#6366f1' },
    { label: 'Wastage', value: Number(m.wastage), color: '#ef4444' },
    { label: 'Profit', value: Math.max(0, Number(m.profit)), color: '#10b981' },
  ].filter((x) => x.value > 0);
  const total = segs.reduce((t, x) => t + x.value, 0) || 1;
  return segs.map((x) => ({ ...x, pct: Math.round((x.value / total) * 100) }));
});
const staffPct = computed(() => (d.value?.staff?.active ? Math.round((d.value.staff.present / d.value.staff.active) * 100) : 0));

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
.db { gap: 14px; padding-bottom: 16px; }
.hero { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; padding: 20px 22px; border-radius: 20px; color: #fff;
  background: radial-gradient(circle at 85% 20%, rgba(255,255,255,.18), transparent 40%), linear-gradient(135deg, #f97316 0%, #e11d48 60%, #9333ea 100%);
  box-shadow: 0 14px 34px rgba(225, 29, 72, .25); }
.hero-text { flex: 1; min-width: 240px; }
.hero-hello { font-size: 22px; font-weight: 800; }
.hero-sub { font-size: 12px; opacity: .85; margin-top: 2px; }
.hero-line { margin-top: 10px; font-size: 14px; font-weight: 600; background: rgba(255,255,255,.16); display: inline-block; padding: 6px 12px; border-radius: 10px; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.qa { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 76px; padding: 10px 12px; border-radius: 14px; border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.14); color: #fff; font-size: 11.5px; font-weight: 700; cursor: pointer; transition: transform .15s, background .15s; }
.qa svg { font-size: 18px; }
.qa:hover { transform: translateY(-2px); background: rgba(255,255,255,.24); }
.qa-main { background: #fff; color: #e11d48; border-color: #fff; }
.qa-main:hover { background: #fff; }
.attention { display: flex; flex-wrap: wrap; gap: 8px; }
.att-item { display: flex; align-items: center; gap: 8px; padding: 9px 14px; border-radius: 12px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid; }
.att-item.good { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
.att-item.warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.att-item.info { background: #eef2ff; border-color: #c7d2fe; color: #3730a3; }
.att-icon { font-size: 16px; }
.att-go { font-size: 10px; opacity: .6; }
.kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
.kpi { display: flex; gap: 12px; align-items: center; background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 16px; box-shadow: 0 8px 24px rgba(20,20,40,.04); }
.kpi-icon { width: 46px; height: 46px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
.kpi-label { font-size: 12px; color: #6b6a80; font-weight: 600; }
.kpi-value { font-size: 24px; font-weight: 800; color: #1c1b29; line-height: 1.2; }
.kpi-sub { font-size: 11px; color: #9a99ad; }
.trend { font-weight: 800; padding: 1px 6px; border-radius: 6px; margin-right: 2px; }
.trend.up { color: #047857; background: #d1fae5; }
.trend.down { color: #b91c1c; background: #fee2e2; }
.row-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 12px; }
.row-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; }
.panel { background: #fff; border: 1px solid #ececf3; border-radius: 18px; padding: 16px; box-shadow: 0 8px 24px rgba(20,20,40,.04); }
.panel-title { font-size: 14px; font-weight: 800; color: #1c1b29; margin-bottom: 10px; }
.money-bar { display: flex; height: 14px; border-radius: 999px; overflow: hidden; background: #f1f1f6; margin-bottom: 10px; }
.dot { display: inline-block; width: 9px; height: 9px; border-radius: 999px; margin-right: 6px; }
.rank { display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f3f3f8; font-size: 13px; }
.rank-no { width: 22px; height: 22px; border-radius: 8px; background: #fff1e6; color: #ea580c; font-weight: 800; font-size: 11px; display: flex; align-items: center; justify-content: center; }
.rank-name { flex: 1; font-weight: 600; }
.staff-ring { display: flex; align-items: center; gap: 14px; }
.staff-ring > div:last-child { flex: 1; }
.ring { width: 78px; height: 78px; border-radius: 999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.ring span { width: 58px; height: 58px; border-radius: 999px; background: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 15px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.order-chip { display: flex; flex-direction: column; padding: 8px 12px; border-radius: 12px; border: 1px solid #fde68a; background: #fffbeb; font-size: 12px; min-width: 96px; }
.order-chip b { font-size: 15px; }
.order-chip.ready { border-color: #86efac; background: #f0fdf4; }
.order-chip.late { border-color: #fca5a5; background: #fef2f2; }
.kitchen { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.k-box { border-radius: 16px; padding: 14px; text-align: center; font-size: 12px; font-weight: 600; }
.k-num { font-size: 30px; font-weight: 900; line-height: 1.1; }
.k-num small { font-size: 14px; }
.k-wait { background: #fff7ed; color: #9a3412; }
.k-ready { background: #ecfdf5; color: #065f46; }
.k-ok { background: #f4f5fa; color: #3f3d56; }
.k-late { background: #fef2f2; color: #b91c1c; }
</style>
