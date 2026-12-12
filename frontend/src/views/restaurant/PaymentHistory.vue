<template>
  <div class="mp-page mp-scroll" style="gap: 10px">
    <!-- Filters -->
    <div class="mp-card mp-card-pad mp-toolbar" style="margin: 0">
      <div class="mp-tabs">
        <button v-for="p in presets" :key="p.key" class="mp-tab" :class="{ active: preset === p.key }" @click="applyPreset(p.key)">{{ p.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <select v-model="type" class="mp-select" @change="load">
        <option value="">Everything</option>
        <option v-for="(t, k) in TYPES" :key="k" :value="k">{{ t.label }}</option>
      </select>
      <select v-model.number="userId" class="mp-select" @change="load">
        <option :value="0">All staff</option>
        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
      </select>
      <input v-model="search" class="mp-input" placeholder="Token, customer or staff" style="min-width: 180px" @keydown.enter="load" />
      <span style="flex: 1"></span>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" title="Refresh" @click="load"><i class="fa-solid fa-rotate" :class="{ 'fa-spin': loading }"></i></button>
    </div>

    <!-- Totals -->
    <div class="kp-grid">
      <div class="kp rs-green">
        <div class="kp-top"><span class="kp-l">Received at counter</span><span class="kp-ic"><i class="fa-solid fa-cash-register"></i></span></div>
        <div class="kp-v">{{ fmt(totals.received) }}</div>
        <div class="kp-s"><span>{{ totals.bills_paid || 0 }} bill(s) paid</span></div>
      </div>
      <div class="kp rs-amber">
        <div class="kp-top"><span class="kp-l">Udhaar given</span><span class="kp-ic"><i class="fa-solid fa-book"></i></span></div>
        <div class="kp-v">{{ fmt(totals.udhaar_given) }}</div>
        <div class="kp-s"><span>put on customers' khata</span></div>
      </div>
      <div class="kp rs-blue">
        <div class="kp-top"><span class="kp-l">Udhaar collected</span><span class="kp-ic"><i class="fa-solid fa-hand-holding-dollar"></i></span></div>
        <div class="kp-v">{{ fmt(totals.udhaar_collected) }}</div>
        <div class="kp-s"><span v-if="totals.undone_amount">{{ fmt(totals.undone_amount) }} undone</span><span v-else>received from khata</span></div>
      </div>
      <div class="kp rs-rose">
        <div class="kp-top"><span class="kp-l">Payments reverted</span><span class="kp-ic"><i class="fa-solid fa-rotate-left"></i></span></div>
        <div class="kp-v">{{ totals.reverted_count || 0 }}</div>
        <div class="kp-s"><span>{{ fmt(totals.reverted_amount) }} in bills</span></div>
      </div>
    </div>

    <!-- By person -->
    <div v-if="people.length" class="mp-card mp-card-pad" style="margin: 0">
      <div class="mp-card-title">By staff</div>
      <table class="rp-table">
        <thead>
          <tr><th>Staff</th><th class="r">Bills paid</th><th class="r">Received</th><th class="r">Udhaar collected</th><th class="r">Reverted</th><th class="r">Udhaar undone</th></tr>
        </thead>
        <tbody>
          <tr v-for="p in people" :key="String(p.user_id)" style="cursor: pointer" @click="userId = Number(p.user_id) || 0; load()">
            <td><b>{{ p.name }}</b></td>
            <td class="r">{{ p.bills_paid }}</td>
            <td class="r">{{ fmt(p.received) }}</td>
            <td class="r">{{ fmt(p.udhaar_collected) }}</td>
            <td class="r" :class="p.reverted ? 'rp-bad' : ''">{{ p.reverted }}</td>
            <td class="r" :class="p.undone ? 'rp-bad' : ''">{{ p.undone }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Events -->
    <div class="mp-card mp-card-pad" style="margin: 0">
      <div class="mp-card-title">History <span class="mp-muted" style="font-weight: 400">· {{ events.length }} entr{{ events.length === 1 ? 'y' : 'ies' }}, newest first</span></div>
      <div v-if="loading && !events.length" class="mp-empty">Loading…</div>
      <div v-else-if="!events.length" class="mp-empty">Nothing in this period.</div>
      <table v-else class="rp-table">
        <thead>
          <tr><th style="width: 120px">When</th><th>What</th><th>Token</th><th>Customer</th><th class="r">Amount</th><th>How</th><th>By</th><th>Note</th></tr>
        </thead>
        <tbody>
          <tr v-for="(e, i) in events" :key="i">
            <td class="mp-muted">{{ when(e.at) }}</td>
            <td><span class="ph-badge" :style="{ background: TYPES[e.type]?.bg, color: TYPES[e.type]?.fg }"><i :class="TYPES[e.type]?.icon"></i> {{ TYPES[e.type]?.label || e.type }}</span></td>
            <td><b v-if="e.token">#{{ e.token }}</b><span v-else class="mp-muted">—</span></td>
            <td>{{ e.customer || '' }}</td>
            <td class="r"><b>{{ fmt(e.amount) }}</b></td>
            <td class="mp-muted" style="font-size: 11px">{{ linesText(e) }}</td>
            <td>{{ e.by }}</td>
            <td class="mp-muted" style="font-size: 11px">{{ e.note || '' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
/** Who received, reverted, collected or undid which payment, and when. */
import '@/styles/module-pages.css';
import { ref, onMounted } from 'vue';
import api from '@/api';
import { paymentLabel, apiError } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const TYPES: Record<string, { label: string; icon: string; bg: string; fg: string }> = {
  paid: { label: 'Bill paid', icon: 'fa-solid fa-check', bg: '#dcfce7', fg: '#166534' },
  udhaar_collected: { label: 'Udhaar collected', icon: 'fa-solid fa-hand-holding-dollar', bg: '#dbeafe', fg: '#1e40af' },
  reverted: { label: 'Payment reverted', icon: 'fa-solid fa-rotate-left', bg: '#ffe4e6', fg: '#9f1239' },
  udhaar_undone: { label: 'Udhaar receipt undone', icon: 'fa-solid fa-ban', bg: '#fef3c7', fg: '#92400e' },
};

const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: 'Last 7 days' },
  { key: 'month', label: 'This month' },
];
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('today');
const from = ref(iso(new Date()));
const to = ref(iso(new Date()));
const type = ref('');
const userId = ref(0);
const search = ref('');
const loading = ref(false);
const totals = ref<any>({});
const people = ref<any[]>([]);
const users = ref<{ id: number; name: string }[]>([]);
const events = ref<any[]>([]);

const fmt = (v: any) => 'Rs ' + Math.round(Number(v || 0)).toLocaleString();
const when = (s: string) => {
  const d = new Date(String(s).replace(' ', 'T'));
  return isNaN(d.getTime()) ? s : d.toLocaleString('en-PK', { day: '2-digit', month: 'short', hour: 'numeric', minute: '2-digit' });
};
const linesText = (e: any) =>
  (e.lines || []).map((l: any) => `${paymentLabel(l.method, settings.value)} ${fmt(l.amount)}`).join(' + ');

function applyPreset(key: string) {
  preset.value = key;
  const now = new Date();
  const back = (n: number) => new Date(now.getFullYear(), now.getMonth(), now.getDate() - n);
  if (key === 'today') { from.value = iso(now); to.value = iso(now); }
  if (key === 'yesterday') { from.value = iso(back(1)); to.value = iso(back(1)); }
  if (key === 'week') { from.value = iso(back(6)); to.value = iso(now); }
  if (key === 'month') { from.value = iso(new Date(now.getFullYear(), now.getMonth(), 1)); to.value = iso(now); }
  load();
}

async function load() {
  loading.value = true;
  try {
    const res = await api.get('/restaurant/payment-history', {
      params: { from: from.value, to: to.value, type: type.value || undefined, user_id: userId.value || undefined, search: search.value.trim() || undefined },
    });
    const d = res.data?.data || {};
    totals.value = d.totals || {};
    people.value = d.people || [];
    events.value = d.events || [];
    // keep the staff list when filtering by one person
    if (!userId.value) users.value = (d.users || []).filter((u: any) => u.id);
  } catch (e) {
    showToast(apiError(e, 'Could not load the payment history'), 'error');
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  try { await loadSettings(); } catch { /* labels only */ }
  load();
});
</script>

<style scoped>
.ph-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
.rp-bad { color: #be123c; font-weight: 700; }
</style>
