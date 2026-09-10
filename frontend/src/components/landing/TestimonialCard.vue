<template>
  <div class="bg-gray-50 p-6 rounded-2xl">
    <div class="flex items-center gap-1 text-[#1A8CFF] mb-3">
      <i v-for="i in 5" :key="i" class="fa-solid fa-star text-sm"></i>
    </div>
    <p class="text-gray-700 text-sm italic">"{{ quote }}"</p>
    <div class="mt-4">
      <p class="font-semibold text-gray-900">{{ name }}</p>
      <p class="text-sm text-gray-500">{{ business }}</p>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  name: string
  business: string
  quote: string
}>()
</script>