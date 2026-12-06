<template>
  <div class="min-h-screen bg-white text-slate-900 antialiased">
    <!-- Navigation -->
    <nav class="fixed inset-x-0 top-0 z-50 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <RouterLink to="/" class="flex items-center gap-2.5" @click="menuOpen = false">
          <img src="/logo.png" :alt="SITE.name" class="h-9 w-9 rounded-xl border border-slate-200 bg-white object-contain p-1 shadow-sm" />
          <span class="text-lg font-black tracking-tight text-slate-950">EasySale<span class="text-emerald-600">Points</span></span>
        </RouterLink>

        <div class="hidden items-center gap-7 md:flex">
          <RouterLink v-for="l in links" :key="l.hash" :to="{ path: '/', hash: l.hash }" class="nav-link">{{ l.label }}</RouterLink>
        </div>

        <div class="flex items-center gap-2">
          <button
            v-if="!authStore.isAuthenticated"
            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 transition hover:bg-emerald-700"
            @click="emit('open-login')"
          >
            <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign in
          </button>
          <button
            v-else
            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-800"
            @click="router.push('/dashboard')"
          >
            Open app <i class="fa-solid fa-arrow-right text-xs"></i>
          </button>
          <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Menu" @click="menuOpen = !menuOpen">
            <i class="fa-solid" :class="menuOpen ? 'fa-xmark' : 'fa-bars'"></i>
          </button>
        </div>
      </div>
      <div v-if="menuOpen" class="border-t border-slate-100 bg-white px-4 py-3 md:hidden">
        <RouterLink
          v-for="l in links" :key="l.hash" :to="{ path: '/', hash: l.hash }"
          class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-emerald-50"
          @click="menuOpen = false"
        >{{ l.label }}</RouterLink>
      </div>
    </nav>

    <main class="pt-16">
      <slot />
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400">
      <div class="mx-auto grid max-w-7xl grid-cols-2 gap-10 px-4 py-14 sm:px-6 md:grid-cols-4 lg:px-8">
        <div class="col-span-2 md:col-span-1">
          <div class="flex items-center gap-2.5">
            <img src="/logo.png" :alt="SITE.name" class="h-9 w-9 rounded-xl bg-white/5 object-contain p-1" />
            <span class="text-lg font-black text-white">EasySale<span class="text-emerald-400">Points</span></span>
          </div>
          <p class="mt-4 max-w-xs text-sm leading-6">{{ SITE.tagline }}. Built in {{ SITE.country }} for local businesses.</p>
        </div>
        <div>
          <h4 class="footer-heading">Product</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-for="l in links" :key="l.hash"><RouterLink :to="{ path: '/', hash: l.hash }" class="footer-link">{{ l.label }}</RouterLink></li>
          </ul>
        </div>
        <div>
          <h4 class="footer-heading">Legal</h4>
          <ul class="space-y-2.5 text-sm">
            <li><RouterLink to="/privacy" class="footer-link">Privacy Policy</RouterLink></li>
            <li><RouterLink to="/terms" class="footer-link">Terms &amp; Conditions</RouterLink></li>
          </ul>
        </div>
        <div>
          <h4 class="footer-heading">Contact</h4>
          <ul class="space-y-2.5 text-sm">
            <li v-if="SITE.phone"><i class="fa-solid fa-phone mr-2 text-emerald-400"></i>{{ SITE.phone }}</li>
            <li v-if="SITE.whatsapp"><a :href="`https://wa.me/${SITE.whatsapp}`" target="_blank" rel="noopener" class="footer-link"><i class="fa-brands fa-whatsapp mr-2 text-emerald-400"></i>WhatsApp</a></li>
            <li v-if="SITE.email"><a :href="`mailto:${SITE.email}`" class="footer-link"><i class="fa-solid fa-envelope mr-2 text-emerald-400"></i>{{ SITE.email }}</a></li>
            <li v-if="SITE.address"><i class="fa-solid fa-location-dot mr-2 text-emerald-400"></i>{{ SITE.address }}</li>
            <li v-if="!SITE.phone && !SITE.whatsapp && !SITE.email"><button class="footer-link" @click="emit('open-login')">Sign in to your account</button></li>
          </ul>
        </div>
      </div>
      <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
          <span>© {{ new Date().getFullYear() }} {{ SITE.name }}. All rights reserved.</span>
          <span><RouterLink to="/privacy" class="footer-link">Privacy</RouterLink> · <RouterLink to="/terms" class="footer-link">Terms</RouterLink></span>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { SITE } from '@/config/site';

const router = useRouter();
const authStore = useAuthStore();
const emit = defineEmits<{ (e: 'open-login'): void }>();
const menuOpen = ref(false);

const links = [
  { label: 'Restaurants', hash: '#restaurant' },
  { label: 'Business types', hash: '#types' },
  { label: 'Features', hash: '#features' },
  { label: 'Mobile apps', hash: '#apps' },
  { label: 'Pricing', hash: '#pricing' },
  { label: 'FAQ', hash: '#faq' },
];
</script>

<style scoped>
.nav-link { font-size: 0.8rem; font-weight: 700; color: rgb(71 85 105); transition: color .2s; }
.nav-link:hover { color: rgb(5 150 105); }
.footer-heading { margin-bottom: 1rem; font-size: .75rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #fff; }
.footer-link { color: rgb(148 163 184); transition: color .2s; }
.footer-link:hover { color: rgb(52 211 153); }
</style>
