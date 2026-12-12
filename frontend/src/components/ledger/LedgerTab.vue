<template>
  <PrintLedgerModal v-if="kind === 'customer'" :show="true" inline :customer="{ id, name }" @close="close" />
  <PrintSupplierLedgerModal v-else :show="true" inline :supplier="{ id, name }" @close="close" />
</template>

<script setup lang="ts">
/**
 * A customer's or supplier's ledger in its own tab: the usual ledger design with the
 * From / To dates, Save PDF and Print (same as the earlier Print Ledger window).
 */
import { useRouter } from 'vue-router';
import { useTabStore } from '@/stores/tabs';
import PrintLedgerModal from '@/views/customers/components/PrintLedgerModal.vue';
import PrintSupplierLedgerModal from '@/views/suppliers/components/PrintSupplierLedgerModal.vue';

const props = defineProps<{ kind: 'customer' | 'supplier'; id: number; name?: string | null; tabId?: string }>();
const router = useRouter();
const tabStore = useTabStore();

function close() {
  if (props.tabId && tabStore.isTabOpen(props.tabId)) tabStore.removeTab(props.tabId);
  else router.back();
}
</script>
