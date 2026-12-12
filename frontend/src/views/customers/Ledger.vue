<template>
  <LedgerTab kind="customer" :id="Number(route.params.id)" />
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router';
import LedgerTab from '@/components/ledger/LedgerTab.vue';
const route = useRoute();
</script>
