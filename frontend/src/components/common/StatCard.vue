<template>
  <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
    <div class="flex items-center justify-between">
      <div>
        <p class="text-sm text-gray-500">{{ title }}</p>
        <p class="text-2xl font-bold text-gray-800">{{ value }}</p>
      </div>
      <div :class="`w-12 h-12 rounded-lg bg-${color}-100 flex items-center justify-center`">
        <i :class="`fas fa-${icon} text-${color}-500 text-xl`"></i>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  title: string
  value: string | number
  icon: string
  color: 'blue' | 'green' | 'red' | 'purple' | 'yellow'
}>()
</script>

