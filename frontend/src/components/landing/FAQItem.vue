<template>
  <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <button 
      @click="open = !open"
      class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition-colors"
    >
      <span class="font-medium text-gray-900">{{ question }}</span>
      <i :class="open ? 'fa-solid fa-chevron-up' : 'fa-solid fa-chevron-down'" class="text-gray-400"></i>
    </button>
    <div v-if="open" class="px-6 pb-4 text-gray-600 text-sm">
      {{ answer }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

defineProps<{
  question: string
  answer: string
}>()

const open = ref(false)
</script>