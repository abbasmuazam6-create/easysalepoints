<template>
  <div class="min-h-screen bg-white">
    <!-- Header -->
    <header class="fixed top-0 left-0 right-0 bg-white/90 backdrop-blur-md z-50 border-b border-gray-100">
      <div class="container mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-10 h-10 bg-[#1A8CFF] rounded-xl flex items-center justify-center text-white font-bold text-xl">
            E
          </div>
          <span class="text-xl font-bold text-gray-800">EasyShop</span>
        </div>
        <nav class="hidden md:flex items-center gap-6 text-sm text-gray-600">
          <a href="#features" class="hover:text-[#1A8CFF]">Features</a>
          <a href="#how-it-works" class="hover:text-[#1A8CFF]">How It Works</a>
          <a href="#use-cases" class="hover:text-[#1A8CFF]">Use Cases</a>
          <a href="#pricing" class="hover:text-[#1A8CFF]">Pricing</a>
        </nav>
        <button 
          @click="showLogin = true"
          class="px-6 py-2 bg-[#1A8CFF] text-white rounded-lg font-semibold hover:bg-[#0A6FD6] transition-colors"
        >
          Login
        </button>
      </div>
    </header>

    <!-- Main Content -->
    <main class="pt-20">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
      <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
          <div>
            <div class="flex items-center gap-2 mb-4">
              <div class="w-8 h-8 bg-[#1A8CFF] rounded-lg flex items-center justify-center text-white font-bold">
                E
              </div>
              <span class="text-lg font-bold">EasyShop</span>
            </div>
            <p class="text-gray-400 text-sm">Professional business management. Surprisingly simple.</p>
          </div>
          <div>
            <h4 class="font-semibold mb-3">Product</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#features" class="hover:text-white">Features</a></li>
              <li><a href="#pricing" class="hover:text-white">Pricing</a></li>
              <li><a href="#" class="hover:text-white">Integrations</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-semibold mb-3">Company</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-white">About</a></li>
              <li><a href="#" class="hover:text-white">Blog</a></li>
              <li><a href="#" class="hover:text-white">Careers</a></li>
            </ul>
          </div>
          <div>
            <h4 class="font-semibold mb-3">Support</h4>
            <ul class="space-y-2 text-sm text-gray-400">
              <li><a href="#" class="hover:text-white">Help Center</a></li>
              <li><a href="#" class="hover:text-white">Contact</a></li>
              <li><a href="#" class="hover:text-white">Documentation</a></li>
            </ul>
          </div>
        </div>
        <div class="border-t border-gray-800 mt-8 pt-6 text-center text-sm text-gray-500">
          &copy; 2026 EasyShop POS. All rights reserved.
        </div>
      </div>
    </footer>

    <!-- Login Modal -->
    <LoginModal :show="showLogin" @close="showLogin = false" @login-success="handleLoginSuccess" />
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import LoginModal from '@/components/auth/LoginModal.vue'

const showLogin = ref(false)
const router = useRouter()

function handleLoginSuccess() {
  showLogin.value = false
  router.push('/')
}
</script>