<template>
  <div class="text-center">
    <div class="w-16 h-16 bg-[#1A8CFF] text-white rounded-2xl flex items-center justify-center text-2xl font-bold mx-auto mb-4">
      {{ number }}
    </div>
    <h3 class="text-lg font-semibold text-gray-900">{{ title }}</h3>
    <p class="text-gray-600 text-sm mt-2">{{ description }}</p>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  number: number
  title: string
  description: string
}>()
</script>