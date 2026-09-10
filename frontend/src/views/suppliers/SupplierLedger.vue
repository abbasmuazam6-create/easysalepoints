<template>
  <div class="p-6 space-y-6">
    <!-- Header & Balance Cards -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">
          {{ supplier?.name || 'Supplier Ledger' }}
        </h1>
        <p class="text-sm text-gray-500">
          {{ supplier?.phone || supplier?.email || 'Transaction history & running balances' }}
        </p>
      </div>

      <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-right min-w-[200px]">
        <span class="text-xs text-red-600 font-medium uppercase tracking-wider">Current Outstanding Balance</span>
        <div class="text-2xl font-bold text-red-700 mt-1">
          ${{ formatAmount(currentBalance) }}
        </div>
      </div>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden border border-gray-200">
      <div v-if="loading" class="p-8 text-center text-gray-500">
        Loading supplier ledger...
      </div>

      <div v-else-if="ledger.length === 0" class="p-8 text-center text-gray-500">
        No transaction history found for this supplier.
      </div>

      <table v-else class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50 border-b border-gray-200 text-xs text-gray-600 uppercase">
            <th class="py-3 px-4">Date</th>
            <th class="py-3 px-4">Type</th>
            <th class="py-3 px-4">Reference</th>
            <th class="py-3 px-4">Method</th>
            <th class="py-3 px-4 text-right">Debit (Purchase)</th>
            <th class="py-3 px-4 text-right">Credit (Payment)</th>
            <th class="py-3 px-4 text-right">Running Balance</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 text-sm">
          <tr v-for="item in ledger" :key="`${item.type}-${item.id}`" class="hover:bg-gray-50">
            <td class="py-3 px-4 text-gray-600">
              {{ formatDate(item.transaction_date) }}
            </td>
            <td class="py-3 px-4">
              <span 
                :class="item.type === 'purchase' ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'"
                class="px-2 py-1 rounded text-xs font-semibold capitalize"
              >
                {{ item.type }}
              </span>
            </td>
            <td class="py-3 px-4 font-mono text-xs text-gray-700">
              {{ item.reference }}
            </td>
            <td class="py-3 px-4 text-gray-500 capitalize">
              {{ item.payment_method || '-' }}
            </td>
            <td class="py-3 px-4 text-right font-medium text-amber-700">
              {{ item.type === 'purchase' ? `$${formatAmount(item.amount)}` : '-' }}
            </td>
            <td class="py-3 px-4 text-right font-medium text-green-700">
              {{ item.type === 'payment' ? `$${formatAmount(item.amount)}` : '-' }}
            </td>
            <td class="py-3 px-4 text-right font-semibold text-gray-800">
              ${{ formatAmount(item.running_balance) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { purchaseApi } from '@/api/purchaseApi';

interface LedgerItem {
  id: number;
  type: 'purchase' | 'payment';
  reference: string;
  transaction_date: string;
  amount: number;
  running_balance: number;
  payment_method: string | null;
  notes: string | null;
}

const route = useRoute();
const loading = ref(false);
const supplier = ref<any>(null);
const currentBalance = ref(0);
const ledger = ref<LedgerItem[]>([]);

async function loadLedger() {
  const supplierId = Number(route.params.id);
  if (!supplierId) return;

  loading.value = true;
  try {
    const response = await purchaseApi.getSupplierLedger(supplierId);
    if (response.data.success) {
      supplier.value = response.data.data.supplier;
      currentBalance.value = response.data.data.current_balance;
      ledger.value = response.data.data.ledger;
    }
  } catch (error) {
    console.error('Failed to load supplier ledger:', error);
  } finally {
    loading.value = false;
  }
}

function formatAmount(val: number) {
  return (val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(dateStr: string) {
  if (!dateStr) return '-';
  return new Date(dateStr).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

onMounted(() => {
  loadLedger();
});
</script>