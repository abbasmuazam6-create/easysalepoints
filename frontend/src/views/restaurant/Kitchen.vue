<template>
  <div ref="rootEl" class="p-4 space-y-4 bg-gray-900 min-h-[calc(100vh-7rem)]">
    <div v-if="flowOff" class="rounded-lg bg-amber-100 text-amber-900 px-4 py-3 text-sm">
      <i class="fa-solid fa-circle-info mr-1"></i> The kitchen flow is <b>off</b> (Settings → Kitchen flow). Orders are printed on the KOT and saved as served, so nothing waits here.
    </div>
    <div class="flex items-center justify-between text-white">
      <div>
        <h2 class="text-xl font-bold"><i class="fa-solid fa-fire-burner mr-2 text-orange-400"></i>Kitchen orders</h2>
        <p class="text-xs text-gray-400">Press Refresh to see new orders · {{ pending.length }} waiting · {{ ready.length }} ready</p>
      </div>
      <div class="flex gap-2">
        <button class="px-3 py-2 rounded-lg text-sm" :class="showReady ? 'bg-white text-gray-900' : 'bg-gray-700 text-gray-200'" @click="showReady = !showReady">
          {{ showReady ? 'Hide ready' : 'Show ready' }}
        </button>
        <select v-if="stations.length" v-model="station" class="px-3 py-2 rounded-lg bg-gray-700 text-gray-100 text-sm" @change="load">
          <option value="">All stations</option>
          <option value="main">{{ settings?.main_kitchen_name || 'Kitchen' }}</option>
          <option v-for="st in stations" :key="st.key" :value="st.key">{{ st.name }}</option>
        </select>
        <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold" :disabled="loading" @click="load"><i class="fa-solid fa-rotate" :class="{ 'fa-spin': loading }"></i> Refresh</button>
      </div>
    </div>

    <div v-if="!visible.length" class="text-center text-gray-400 py-20">
      <i class="fa-solid fa-mug-hot text-4xl mb-3 block"></i>No orders waiting
    </div>

    <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
      <div
        v-for="o in visible"
        :key="o.id"
        class="rounded-xl overflow-hidden bg-white flex flex-col"
        :class="o.kitchen_status === 'ready' ? 'ring-4 ring-green-500' : ageMinutes(o) >= 20 ? 'ring-4 ring-red-500' : ''"
      >
        <div class="px-4 py-2 flex items-center justify-between" :class="o.kitchen_status === 'ready' ? 'bg-green-600 text-white' : 'bg-orange-500 text-white'">
          <span class="text-2xl font-black">#{{ tokenFor(o) }}
            <span v-if="(o.kitchen_round || 1) > 1" class="ml-1 align-middle text-xs font-bold bg-white text-orange-600 rounded px-1.5 py-0.5">ADD-ON</span>
          </span>
          <span class="text-right text-xs">
            <div class="font-semibold">{{ typeLabel(o.order_type) }}{{ o.table_label ? ' · ' + o.table_label : '' }}</div>
            <div>{{ ageMinutes(o) }} min ago</div>
          </span>
        </div>
        <div class="p-4 flex-1 space-y-1">
          <template v-for="it in itemsFor(o)" :key="it.id">
            <div v-if="newQty(it) > 0" class="text-base rounded px-1" :class="(o.kitchen_round || 1) > 1 ? 'bg-yellow-100' : ''">
              <span class="font-black mr-2">{{ qty(newQty(it)) }}×</span>
              <span class="font-semibold">{{ it.name }}</span>
              <span v-if="(o.kitchen_round || 1) > 1" class="ml-1 text-[10px] font-bold text-white bg-orange-500 rounded px-1">NEW</span>
              <span v-if="it.name_ur" class="text-gray-500 text-sm ml-1" dir="rtl">{{ it.name_ur }}</span>
              <span v-if="it.amount_entered" class="ml-1 px-1.5 rounded bg-amber-100 text-amber-800 text-xs font-bold">{{ settingsCurrency }} {{ Number(it.amount_entered).toLocaleString() }} worth</span>
              <div v-if="it.notes" class="text-sm text-red-600 italic ml-6">* {{ it.notes }}</div>
            </div>
            <div v-if="doneQty(it) > 0" class="text-sm text-gray-400 line-through px-1">
              <span class="mr-2">{{ qty(doneQty(it)) }}×</span>{{ it.name }} <span class="no-underline">✓ done</span>
            </div>
          </template>
          <div v-if="o.notes" class="mt-2 text-sm bg-yellow-50 border border-yellow-200 rounded p-2">{{ o.notes }}</div>
        </div>
        <div class="p-3 border-t border-gray-100">
          <button
            v-if="o.kitchen_status === 'pending'"
            class="w-full py-3 rounded-lg bg-green-600 text-white font-bold text-lg hover:bg-green-700"
            @click="setStatus(o, 'ready')"
          ><i class="fa-solid fa-bell mr-2"></i>Food Ready</button>
          <button
            v-else
            class="w-full py-3 rounded-lg bg-gray-800 text-white font-bold hover:bg-gray-900"
            @click="setStatus(o, 'served')"
          ><i class="fa-solid fa-check-double mr-2"></i>Served / Picked up</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { restaurantApi, apiError, ORDER_TYPE_LABELS, type RestaurantOrder } from '@/api/restaurant';
import { useToastStore } from '@/stores/toast';
import { useRestaurant } from '@/composables/useRestaurant';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();
const flowOff = computed(() => settings.value?.kitchen_flow === false);
const orders = ref<RestaurantOrder[]>([]);
const rootEl = ref<HTMLElement | null>(null);
const showReady = ref(true);
const now = ref(Date.now());
let clock: number | undefined;

const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const settingsCurrency = 'Rs';
const doneQty = (it: any) => Math.min(Number(it.done_quantity || 0), Number(it.quantity));
const newQty = (it: any) => Math.round((Number(it.quantity) - doneQty(it)) * 1000) / 1000;
const ageMinutes = (o: RestaurantOrder) => Math.max(0, Math.floor((now.value - new Date(o.created_at).getTime()) / 60000));

const pending = computed(() => orders.value.filter((o) => o.kitchen_status === 'pending'));
const ready = computed(() => orders.value.filter((o) => o.kitchen_status === 'ready'));
const visible = computed(() => (showReady.value ? [...pending.value, ...ready.value] : pending.value));

// Kitchen stations: filter to one station; its items and its own token
const station = ref('');
const stations = computed(() => (settings.value?.kitchen_stations || []).filter((s) => s.active));
const itemsFor = (o: RestaurantOrder) => (!station.value ? o.items : o.items.filter((it) => (station.value === 'main' ? !it.station : it.station === station.value)));
const tokenFor = (o: RestaurantOrder) => (station.value && station.value !== 'main' ? o.station_tokens?.[station.value] || o.token_label : o.token_label);

const loading = ref(false);
async function load() {
  loading.value = true;
  try {
    const res = await restaurantApi.getKitchenOrders({ kitchen_status: 'pending,ready', status: 'open,paid', all_dates: 1, sort: 'asc', station: station.value || undefined });
    orders.value = res.data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load kitchen orders'), 'error');
  } finally {
    loading.value = false;
  }
}

async function setStatus(o: RestaurantOrder, status: 'ready' | 'served') {
  try {
    await restaurantApi.setKitchenStatus(o.id, status);
    if (status === 'served') orders.value = orders.value.filter((x) => x.id !== o.id);
    else o.kitchen_status = 'ready';
    showToast(status === 'ready' ? `Token #${o.token_label} is ready` : `Token #${o.token_label} served`, 'success');
    load(); // pick up any new orders at the same time
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

onMounted(() => {
  loadSettings().catch(() => {});
  load();
  // No auto refresh (server load): the kitchen presses Refresh; the list also reloads after each status change
  clock = window.setInterval(() => (now.value = Date.now()), 30000);
});
onUnmounted(() => {
  if (clock) window.clearInterval(clock);
});
</script>
