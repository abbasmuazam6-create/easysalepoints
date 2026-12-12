<template>
  <LedgerView kind="supplier" :id="Number(route.params.id)" />
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router';
import LedgerView from '@/components/ledger/LedgerView.vue';
const route = useRoute();
</script>
