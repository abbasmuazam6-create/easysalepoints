<template>
  <div :class="[
    'bg-white rounded-2xl p-8 border transition-all',
    popular ? 'border-[#1A8CFF] shadow-xl shadow-blue-100 relative' : 'border-gray-200'
  ]">
    <div v-if="popular" class="absolute -top-3 left-1/2 -translate-x-1/2 bg-[#1A8CFF] text-white text-xs font-semibold px-4 py-1 rounded-full">
      Most Popular
    </div>
    <h3 class="text-xl font-semibold text-gray-900">{{ name }}</h3>
    <div class="mt-4">
      <span class="text-4xl font-bold text-gray-900">{{ price }}</span>
      <span class="text-gray-500 text-sm">/month</span>
    </div>
    <ul class="mt-6 space-y-3">
      <li v-for="feature in features" :key="feature" class="flex items-center gap-2 text-gray-600 text-sm">
        <i class="fa-solid fa-check text-[#1A8CFF]"></i>
        {{ feature }}
      </li>
    </ul>
    <button 
      @click="showLogin = true"
      :class="[
        'w-full mt-8 py-3 rounded-xl font-semibold transition-colors',
        popular ? 'bg-[#1A8CFF] text-white hover:bg-[#0A6FD6]' : 'border border-gray-300 text-gray-700 hover:bg-gray-50'
      ]"
    >
      Get Started
    </button>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

defineProps<{
  name: string
  price: string
  features: string[]
  popular?: boolean
}>()

const showLogin = ref(false)
</script>