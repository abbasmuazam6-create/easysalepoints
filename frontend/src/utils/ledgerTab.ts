/**
 * Open a customer's or supplier's ledger as a tab inside the app (one tab per person).
 * The tab shows the detailed ledger (dates, balances, entries); its Print button opens the
 * usual printed ledger (PDF) in a new browser tab.
 */
import { markRaw } from 'vue';
import type { Router } from 'vue-router';
import { useTabStore } from '@/stores/tabs';
import LedgerView from '@/components/ledger/LedgerView.vue';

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
      component: markRaw(LedgerView),
      path,
      props: { kind, id: party.id, tabId: id },
    });
  }
  router.push(path);
}
