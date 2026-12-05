import { ref, computed, watch, type Ref } from 'vue';

/**
 * Client-side paging + selection for lists that load all rows at once
 * (restaurant / staff / inventory lists). Works with DataTable,
 * ActionBar and StickyTotalRow so these pages look like the rest of the app.
 */
export function useClientTable<T extends { id: number }>(rows: Ref<T[]>, defaultPerPage = 50) {
  const perPage = ref(defaultPerPage);
  const page = ref(1);
  const selectedIds = ref<number[]>([]);

  const totalPages = computed(() => Math.max(1, Math.ceil(rows.value.length / perPage.value)));
  const pageRows = computed(() => rows.value.slice((page.value - 1) * perPage.value, page.value * perPage.value));
  const allSelected = computed(() => pageRows.value.length > 0 && pageRows.value.every((r) => selectedIds.value.includes(r.id)));
  const selectedRows = computed(() => rows.value.filter((r) => selectedIds.value.includes(r.id)));

  function toggleAll(checked: boolean) {
    selectedIds.value = checked ? pageRows.value.map((r) => r.id) : [];
  }
  function setPerPage(n: number) {
    perPage.value = n;
    page.value = 1;
  }
  function goToPage(p: number) {
    page.value = Math.min(Math.max(1, p), totalPages.value);
  }
  function sum(key: keyof T | ((r: T) => number), list: T[] = rows.value): number {
    const get = typeof key === 'function' ? key : (r: T) => Number((r as any)[key]) || 0;
    return Math.round(list.reduce((s, r) => s + get(r), 0) * 100) / 100;
  }

  // Keep selection and page valid when the data changes
  watch(rows, (list) => {
    const ids = new Set(list.map((r) => r.id));
    selectedIds.value = selectedIds.value.filter((id) => ids.has(id));
    if (page.value > totalPages.value) page.value = totalPages.value;
  });

  return { perPage, page, totalPages, pageRows, selectedIds, selectedRows, allSelected, toggleAll, setPerPage, goToPage, sum };
}
