<template>
  <div class="mp-list">
    <DataTable
      :data="data"
      :columns="tableColumns"
      :selectable="selectable"
      :selected-ids="selectedIds"
      :loading="loading"
      :show-total="hasTotals"
      :empty-message="emptyMessage"
      @update:selected-ids="$emit('update:selectedIds', $event)"
    >
      <template v-for="(_, name) in $slots" #[name]="scope"><slot :name="name" v-bind="scope || {}" /></template>
    </DataTable>

    <div class="lt-pager">
      <span class="lt-count">{{ countLabel }}</span>
      <span style="flex: 1"></span>
      <label class="lt-count">Rows
        <select :value="perPage" class="lt-select" @change="$emit('update:perPage', Number(($event.target as HTMLSelectElement).value))">
          <option v-for="n in [20, 50, 100, 200]" :key="n" :value="n">{{ n }}</option>
        </select>
      </label>
      <button class="lt-btn" :disabled="page <= 1" @click="$emit('page-change', page - 1)">‹</button>
      <span class="lt-count">{{ page }} / {{ totalPages }}</span>
      <button class="lt-btn" :disabled="page >= totalPages" @click="$emit('page-change', page + 1)">›</button>
    </div>
  </div>
</template>

<script setup lang="ts">
/**
 * DataTable + totals in the table's own footer row (so every figure sits under
 * its column and stays at the bottom while scrolling) + a small pager.
 * Slots are passed straight through to DataTable (#col-xxx, #actions).
 */
import { computed } from 'vue';
import DataTable from '@/components/common/DataTable.vue';

const props = withDefaults(defineProps<{
  data: any[];
  columns: Array<{ key: string; label: string; width?: string; align?: string }>;
  totals?: Record<string, string | number | null | undefined>;
  selectable?: boolean;
  selectedIds?: number[];
  loading?: boolean;
  emptyMessage?: string;
  page?: number;
  perPage?: number;
  totalPages?: number;
  totalItems?: number;
}>(), { totals: () => ({}), selectable: false, selectedIds: () => [], loading: false, emptyMessage: 'No records', page: 1, perPage: 50, totalPages: 1 });

defineEmits<{
  (e: 'update:selectedIds', v: number[]): void;
  (e: 'update:perPage', v: number): void;
  (e: 'page-change', v: number): void;
}>();

const hasTotals = computed(() => Object.values(props.totals).some((v) => v !== null && v !== undefined && v !== ''));
const tableColumns = computed(() =>
  props.columns.map((c, i) => {
    const t = props.totals[c.key];
    const total = t !== undefined && t !== null && t !== '' ? t : i === 0 && hasTotals.value ? `Total (${props.totalItems ?? props.data.length})` : undefined;
    return { ...c, total };
  })
);
const countLabel = computed(() => {
  const total = props.totalItems ?? props.data.length;
  if (!total) return 'No records';
  const start = (props.page - 1) * props.perPage + 1;
  return `Showing ${start}–${Math.min(start + props.data.length - 1, total)} of ${total}`;
});
</script>

<style scoped>
.mp-list { display: flex; flex-direction: column; min-height: 0; flex: 1; gap: 6px; }
.lt-pager { display: flex; align-items: center; gap: 8px; padding: 2px 4px; flex-shrink: 0; }
.lt-count { font-size: 11px; color: #6b7280; }
.lt-select { margin-left: 4px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 11px; padding: 1px 4px; }
.lt-btn { width: 26px; height: 24px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; cursor: pointer; font-size: 14px; line-height: 1; }
.lt-btn:disabled { opacity: .4; cursor: default; }
</style>
