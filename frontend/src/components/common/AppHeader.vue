<template>
  <header class="bg-white border-b border-gray-200/60 px-5 py-2 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <button 
        @click="uiStore.toggleSidebar" 
        class="p-1.5 rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors"
      >
        <i class="fas fa-bars text-sm"></i>
      </button>
      <div>
        <h1 class="text-sm font-semibold text-gray-800">{{ currentRoute }}</h1>
      </div>
    </div>
    
    <div class="flex items-center gap-2">
      <button class="p-1.5 rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors relative">
        <i class="fas fa-bell text-sm"></i>
        <span class="absolute top-1 right-1 w-1.5 h-1.5 bg-red-500 rounded-full"></span>
      </button>
      
      <div class="h-5 w-px bg-gray-200"></div>
      
      <div class="flex items-center gap-1.5">
        <div class="w-7 h-7 rounded-full bg-[#10B981]/10 flex items-center justify-center text-[#10B981] font-semibold text-xs">
          {{ authStore.user?.name?.charAt(0) || 'U' }}
        </div>
        <span class="text-xs text-gray-600">{{ authStore.user?.name }}</span>
        <button 
          @click="handleLogout" 
          class="p-1.5 rounded-md text-gray-400 hover:bg-gray-100 hover:text-red-500 transition-colors"
        >
          <i class="fas fa-sign-out-alt text-xs"></i>
        </button>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const uiStore = useUiStore()

const currentRoute = computed(() => route.name?.toString() || 'Dashboard')

async function handleLogout() {
  await authStore.logout()
  router.push('/')
}
</script>

