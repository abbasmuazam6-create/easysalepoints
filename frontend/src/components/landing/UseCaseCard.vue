<template>
  <div class="bg-gray-50 p-4 rounded-xl text-center hover:bg-blue-50 transition-colors">
    <span class="text-sm font-medium text-gray-700">{{ name }}</span>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  name: string
}>()
</script>