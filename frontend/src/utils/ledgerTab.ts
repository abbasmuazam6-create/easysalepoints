/**
 * Open a customer's or supplier's ledger as a tab inside the app (one tab per person).
 * The tab has the From / To dates, the running balance and the Print / PDF button.
 */
import { markRaw } from 'vue';
import type { Router } from 'vue-router';
import { useTabStore } from '@/stores/tabs';
import LedgerTab from '@/components/ledger/LedgerTab.vue';

export function openLedgerTab(router: Router, kind: 'customer' | 'supplier', party: { id: number; name?: string | null }): void {
  const tabStore = useTabStore();
  const id = `ledger-${kind}-${party.id}`;
  const path = kind === 'customer' ? `/dashboard/customers/${party.id}/ledger` : `/dashboard/suppliers/${party.id}/ledger`;
  if (tabStore.isTabOpen(id)) {
    tabStore.setActiveTab(id);
  } else {
    tabStore.addTab({
      id,
      label: `Ledger · ${party.name || (kind === 'customer' ? 'Customer' : 'Supplier')}`,
      icon: 'fa-solid fa-book',
      component: markRaw(LedgerTab),
      path,
      props: { kind, id: party.id, name: party.name || null, tabId: id },
    });
  }
  router.push(path);
}
