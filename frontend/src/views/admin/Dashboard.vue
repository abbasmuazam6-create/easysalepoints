<template>
  <div class="mp-page mp-scroll admin-dash">
    <!-- Header -->
    <div class="mp-card mp-card-pad head">
      <div style="flex: 1; min-width: 220px">
        <div class="title">Admin Dashboard</div>
        <div class="mp-muted">Welcome back, {{ authStore.user?.name || 'Admin' }} · {{ todayLabel }}</div>
      </div>
      <button v-for="a in quickActions" :key="a.path" class="mp-btn mp-btn-light" @click="router.push(a.path)">
        <font-awesome-icon :icon="a.icon" /> {{ a.label }}
      </button>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" title="Refresh" @click="load">
        <font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'fa-spin': loading }" />
      </button>
    </div>

    <!-- Numbers -->
    <div class="mp-stats">
      <div class="mp-stat"><div class="mp-stat-label">Shops</div><div class="mp-stat-value">{{ s.total_shops || 0 }}</div><div class="mp-stat-sub">{{ s.active_shops || 0 }} active</div></div>
      <div class="mp-stat"><div class="mp-stat-label">Users</div><div class="mp-stat-value">{{ s.total_users || 0 }}</div><div class="mp-stat-sub">across all shops</div></div>
      <div class="mp-stat mp-stat-green"><div class="mp-stat-label">Sales today (all shops)</div><div class="mp-stat-value">{{ money(s.today?.sales) }}</div><div class="mp-stat-sub">{{ s.today?.bills || 0 }} bills</div></div>
      <div class="mp-stat"><div class="mp-stat-label">Shops selling today</div><div class="mp-stat-value">{{ s.today?.shops_selling || 0 }} / {{ s.active_shops || 0 }}</div><div class="mp-stat-sub">{{ s.total_shop_types || 0 }} shop types</div></div>
    </div>

    <!-- Needs attention -->
    <div v-if="(s.attention || []).length" class="attention">
      <div v-for="(a, i) in s.attention" :key="i" class="att" :class="a.tone">{{ a.text }}</div>
    </div>

    <!-- Shops at a glance -->
    <div class="mp-card mp-card-pad">
      <div class="mp-card-title" style="justify-content: space-between">
        <span><font-awesome-icon icon="fa-solid fa-store" /> Shops at a glance</span>
        <input v-model="search" class="mp-input" placeholder="Search shop or type…" style="width: 220px" />
      </div>
      <div class="mp-grow" style="min-height: 0">
        <ListTable :data="shops" :columns="columns" :loading="loading" :totals="totals" :per-page="1000" empty-message="No shops yet">
          <template #col-name="{ item }">
            <a href="#" class="shop-link" @click.prevent="router.push(`/admin/shops/${item.id}`)">{{ item.name }}</a>
          </template>
          <template #col-type="{ item }"><span class="mp-badge mp-badge-gray">{{ item.type || '—' }}</span></template>
          <template #col-users="{ item }">
            <span :class="{ 'mp-badge mp-badge-red': !item.users }">{{ item.active_users }} / {{ item.users }}</span>
          </template>
          <template #col-sales_today="{ item }"><b>{{ item.bills_today ? money(item.sales_today) : '—' }}</b> <span v-if="item.bills_today" class="mp-muted">({{ item.bills_today }})</span></template>
          <template #col-last_activity="{ item }"><span :class="{ 'mp-muted': !item.last_activity }">{{ ago(item.last_activity) }}</span></template>
          <template #col-is_active="{ item }"><span class="mp-badge" :class="item.is_active ? 'mp-badge-green' : 'mp-badge-gray'">{{ item.is_active ? 'Active' : 'Off' }}</span></template>
          <template #actions="{ item }">
            <button class="mp-act mp-act-edit" @click="router.push(`/admin/shops/${item.id}`)">Open</button>
          </template>
        </ListTable>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import ListTable from '@/components/lists/ListTable.vue';
import { adminApi } from '@/api/admin';
import { money } from '@/api/restaurant';

const router = useRouter();
const authStore = useAuthStore();

const quickActions = [
  { label: 'Shops', icon: 'fa-solid fa-store', path: '/admin/shops' },
  { label: 'Users', icon: 'fa-solid fa-users', path: '/admin/users' },
  { label: 'Roles', icon: 'fa-solid fa-user-shield', path: '/admin/roles' },
  { label: 'Shop types', icon: 'fa-solid fa-tags', path: '/admin/shop-types' },
];
const columns = [
  { key: 'name', label: 'Shop' },
  { key: 'type', label: 'Type' },
  { key: 'users', label: 'Users (active / all)', align: 'center' },
  { key: 'sales_today', label: 'Sales today', align: 'right' },
  { key: 'last_activity', label: 'Last sale' },
  { key: 'is_active', label: 'Status' },
];

const loading = ref(false);
const s = ref<any>({});
const search = ref('');
const todayLabel = new Date().toLocaleDateString('en-PK', { weekday: 'long', day: 'numeric', month: 'long' });

const shops = computed<any[]>(() => {
  const q = search.value.trim().toLowerCase();
  return (s.value.shops_overview || []).filter((x: any) => !q || x.name.toLowerCase().includes(q) || (x.type || '').toLowerCase().includes(q));
});
const totals = computed(() => ({
  sales_today: money(shops.value.reduce((t, x) => t + Number(x.sales_today || 0), 0)),
  users: String(shops.value.reduce((t, x) => t + Number(x.users || 0), 0)),
}));

function ago(iso?: string | null) {
  if (!iso) return 'No sales yet';
  const mins = Math.floor((Date.now() - new Date(iso.replace(' ', 'T')).getTime()) / 60000);
  if (mins < 60) return `${Math.max(1, mins)} min ago`;
  if (mins < 1440) return `${Math.floor(mins / 60)} h ago`;
  return `${Math.floor(mins / 1440)} day(s) ago`;
}

async function load() {
  if (loading.value) return;
  loading.value = true;
  try {
    s.value = (await adminApi.getDashboard()).data.data || {};
  } catch (e) {
    console.error('Failed to load dashboard:', e);
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>

<style scoped>
.admin-dash { gap: 10px; padding: 2px; }
.head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.title { font-size: 18px; font-weight: 800; color: #111827; }
.attention { display: flex; flex-direction: column; gap: 6px; }
.att { padding: 8px 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600; border: 1px solid; }
.att.warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
.att.info { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
.att.muted { background: #f9fafb; border-color: #e5e7eb; color: #4b5563; }
.shop-link { color: #047857; font-weight: 700; text-decoration: none; }
.shop-link:hover { text-decoration: underline; }
</style>
