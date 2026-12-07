<template>
  <Teleport to="body">
    <div class="ra-stack">
      <TransitionGroup name="ra">
        <div v-for="a in alerts" :key="a.id" class="ra-card">
          <div class="ra-icon">🔔</div>
          <div class="ra-body">
            <div class="ra-title">Food ready · Token #{{ a.token_label }}</div>
            <div class="ra-sub">
              {{ a.table_label ? 'Table ' + a.table_label : typeLabel(a.order_type) }}
              <span v-if="a.customer_name"> · {{ a.customer_name }}</span>
              <span v-if="(a.kitchen_round || 1) > 1"> · add-on</span>
            </div>
          </div>
          <div class="ra-actions">
            <button class="ra-btn ra-btn-main" @click="served(a)">Served</button>
            <button class="ra-btn" @click="dismiss(a.id)">OK</button>
          </div>
        </div>
      </TransitionGroup>
      <button v-if="alerts.length > 1" class="ra-clear" @click="alerts = []">Dismiss all</button>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
/**
 * Polls the "food ready" feed and shows an alert with a sound for the cashier / admin,
 * on every screen. Mounted once (from the always-open dashboard tab) for restaurant shops.
 */
import { ref, onMounted, onUnmounted } from 'vue';
import { restaurantApi, ORDER_TYPE_LABELS } from '@/api/restaurant';

interface ReadyRow { id: number; token_label: string; order_type: string; table_label?: string | null; customer_name?: string | null; kitchen_round?: number }

const alerts = ref<ReadyRow[]>([]);
let since: string | undefined;
let timer: number | undefined;
let audio: AudioContext | null = null;
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;

function chime() {
  try {
    audio = audio || new (window.AudioContext || (window as any).webkitAudioContext)();
    const notes = [880, 1175, 1568];
    notes.forEach((f, i) => {
      const o = audio!.createOscillator();
      const g = audio!.createGain();
      o.type = 'sine';
      o.frequency.value = f;
      const t = audio!.currentTime + i * 0.18;
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.35, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.35);
      o.connect(g).connect(audio!.destination);
      o.start(t);
      o.stop(t + 0.4);
    });
  } catch {
    /* sound not available; the card still shows */
  }
}

async function poll() {
  if (document.visibilityState !== 'visible') return;
  try {
    const d = (await restaurantApi.getReadyFeed(since)).data.data;
    const fresh = (d.ready as ReadyRow[]).filter((r) => !alerts.value.some((a) => a.id === r.id));
    since = d.server_time;
    if (fresh.length) {
      alerts.value = [...alerts.value, ...fresh].slice(-6);
      chime();
    }
  } catch (e: any) {
    // No permission: stop asking. Offline / other errors: try again next round.
    if (e?.response?.status === 403 && timer) {
      window.clearInterval(timer);
      timer = undefined;
    }
  }
}

function dismiss(id: number) {
  alerts.value = alerts.value.filter((a) => a.id !== id);
}

async function served(a: ReadyRow) {
  dismiss(a.id);
  try {
    await restaurantApi.setKitchenStatus(a.id, 'served');
  } catch {
    /* ignore */
  }
}

// Browsers only allow sound after the first click on the page
function unlock() {
  try {
    audio = audio || new (window.AudioContext || (window as any).webkitAudioContext)();
    audio.resume();
  } catch {
    /* ignore */
  }
}

onMounted(async () => {
  window.addEventListener('pointerdown', unlock, { once: true });
  // Automatic checking is switched off to keep server load low. The bell will be driven by a push
  // message when the kitchen clicks Ready (to be added); poll() stays ready for that.
  since = new Date().toISOString();
});
// Kept for the coming push message (kitchen clicks Ready -> one check here)
defineExpose({ poll });

onUnmounted(() => {
  if (timer) window.clearInterval(timer);
  window.removeEventListener('pointerdown', unlock);
});
</script>

<style scoped>
.ra-stack { position: fixed; right: 18px; bottom: 18px; z-index: 10000; display: flex; flex-direction: column; gap: 10px; align-items: flex-end; }
.ra-card { display: flex; align-items: center; gap: 12px; width: 340px; padding: 12px 14px; border-radius: 16px; color: #fff; background: linear-gradient(135deg, #16a34a, #059669); box-shadow: 0 18px 40px rgba(5, 150, 105, .35); }
.ra-icon { font-size: 26px; animation: ring 1s ease-in-out 3; }
.ra-body { flex: 1; min-width: 0; }
.ra-title { font-weight: 800; font-size: 14px; }
.ra-sub { font-size: 12px; opacity: .9; }
.ra-actions { display: flex; flex-direction: column; gap: 4px; }
.ra-btn { border: 1px solid rgba(255, 255, 255, .5); background: transparent; color: #fff; border-radius: 8px; font-size: 11px; font-weight: 700; padding: 3px 10px; cursor: pointer; }
.ra-btn-main { background: #fff; color: #047857; border-color: #fff; }
.ra-clear { border: none; background: #1f2937; color: #fff; font-size: 11px; border-radius: 999px; padding: 4px 12px; cursor: pointer; }
.ra-enter-active, .ra-leave-active { transition: all .3s ease; }
.ra-enter-from, .ra-leave-to { opacity: 0; transform: translateX(40px); }
@keyframes ring { 0%, 100% { transform: rotate(0); } 25% { transform: rotate(-18deg); } 75% { transform: rotate(18deg); } }
</style>
