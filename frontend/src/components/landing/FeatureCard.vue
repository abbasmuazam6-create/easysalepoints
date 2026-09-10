<template>
  <div class="bg-white p-6 rounded-2xl border border-gray-100 hover:shadow-lg transition-shadow">
    <div class="w-14 h-14 bg-blue-50 rounded-xl flex items-center justify-center text-[#1A8CFF] text-2xl mb-4">
      <i :class="icon"></i>
    </div>
    <h3 class="text-lg font-semibold text-gray-900">{{ title }}</h3>
    <p class="text-gray-600 text-sm mt-2">{{ description }}</p>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  icon: string
  title: string
  description: string
}>()
</script>