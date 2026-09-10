<template>
  <div class="min-h-screen bg-white text-slate-900">
    <!-- =========================================================
         NAVIGATION
    ========================================================== -->
    <nav
      class="fixed top-0 left-0 right-0 z-50 border-b border-slate-200/70 bg-white/90 backdrop-blur-xl"
    >
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-[64px]">

          <!-- Logo -->
          <RouterLink
            to="/"
            class="flex items-center gap-2.5 group shrink-0"
          >
            <div
              class="flex h-9 w-9 items-center justify-center rounded-xl bg-white border border-slate-200 shadow-sm transition-all duration-300 group-hover:border-emerald-200 group-hover:shadow-md"
            >
              <img
                src="/logo.png"
                alt="EasySalePoints"
                class="h-7 w-7 object-contain"
              />
            </div>

            <div class="flex items-center gap-2">
              <span
                class="text-lg sm:text-xl font-black tracking-tight text-slate-950"
              >
                EasySale<span class="text-emerald-600">Points</span>
              </span>

              <span
                class="hidden sm:inline-flex items-center rounded-full border border-emerald-100 bg-emerald-50 px-2 py-0.5 text-[9px] font-black uppercase tracking-wider text-emerald-600"
              >
                POS
              </span>
            </div>
          </RouterLink>

          <!-- Navigation Links -->
          <div class="hidden md:flex items-center gap-8">
            <a
              href="#features"
              class="nav-link"
            >
              Features
            </a>

            <a
              href="#how-it-works"
              class="nav-link"
            >
              How It Works
            </a>


            <a
              href="#faq"
              class="nav-link"
            >
              FAQ
            </a>
          </div>

          <!-- Authentication -->
          <div class="flex items-center">
            <!-- SIGN IN ONLY -->
            <button
              v-if="!authStore.isAuthenticated"
              @click="openLogin"
              class="group inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-slate-700 shadow-sm transition-all duration-300 hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700 hover:shadow-md"
            >
              <i
                class="fa-solid fa-arrow-right-to-bracket text-emerald-600 transition-transform duration-300 group-hover:translate-x-0.5"
              ></i>

              Sign In
            </button>

            <!-- DASHBOARD -->
            <button
              v-if="authStore.isAuthenticated"
              @click="goToDashboard"
              class="group inline-flex items-center gap-2 rounded-xl bg-slate-950 px-4 sm:px-5 py-2 text-xs sm:text-sm font-bold text-white shadow-lg shadow-slate-900/10 transition-all duration-300 hover:-translate-y-0.5 hover:bg-slate-800 hover:shadow-xl"
            >
              Dashboard

              <i
                class="fa-solid fa-arrow-right text-[10px] transition-transform duration-300 group-hover:translate-x-0.5"
              ></i>
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- =========================================================
         MAIN CONTENT
    ========================================================== -->
    <main class="pt-[64px]">
      <slot />
    </main>

    <!-- =========================================================
         FOOTER
    ========================================================== -->
    <footer class="relative overflow-hidden bg-slate-950 text-white">

      <!-- Subtle background -->
      <div class="absolute inset-0 pointer-events-none">
        <div
          class="absolute -top-40 -right-40 h-[400px] w-[400px] rounded-full bg-emerald-500/10 blur-[100px]"
        ></div>

        <div
          class="absolute -bottom-40 -left-40 h-[400px] w-[400px] rounded-full bg-sky-500/10 blur-[100px]"
        ></div>
      </div>

      <div
        class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14"
      >
        <!-- Footer Main -->
        <div
          class="grid grid-cols-2 md:grid-cols-4 gap-10 lg:gap-16"
        >

          <!-- Brand -->
          <div class="col-span-2 md:col-span-1">
            <RouterLink
              to="/"
              class="inline-flex items-center gap-2.5 group"
            >
              <div
                class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/5 border border-white/10"
              >
                <img
                  src="/logo.png"
                  alt="EasySalePoints"
                  class="h-7 w-7 object-contain"
                />
              </div>

              <span class="text-lg font-black tracking-tight">
                EasySale<span class="text-emerald-400">Points</span>
              </span>
            </RouterLink>

            <p
              class="mt-5 max-w-xs text-sm leading-6 text-slate-400"
            >
              A modern business management and POS platform designed to help
              businesses sell, manage, and grow smarter.
            </p>

            <!-- Social -->
            <div class="flex items-center gap-2.5 mt-6">
              <a
                href="#"
                aria-label="Twitter"
                class="footer-social"
              >
                <i class="fa-brands fa-twitter"></i>
              </a>

              <a
                href="#"
                aria-label="LinkedIn"
                class="footer-social"
              >
                <i class="fa-brands fa-linkedin-in"></i>
              </a>

              <a
                href="#"
                aria-label="GitHub"
                class="footer-social"
              >
                <i class="fa-brands fa-github"></i>
              </a>
            </div>
          </div>

          <!-- Product -->
          <div>
            <h4 class="footer-heading">
              Product
            </h4>

            <ul class="space-y-3">
              <li>
                <a
                  href="#features"
                  class="footer-link"
                >
                  Features
                </a>
              </li>

              <li>
                <a
                  href="#pricing"
                  class="footer-link"
                >
                  Pricing
                </a>
              </li>

              <li>
                <a
                  href="#how-it-works"
                  class="footer-link"
                >
                  How It Works
                </a>
              </li>
            </ul>
          </div>

          <!-- Company -->
          <div>
            <h4 class="footer-heading">
              Company
            </h4>

            <ul class="space-y-3">
              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  About Us
                </a>
              </li>

              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  Careers
                </a>
              </li>

              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  Contact
                </a>
              </li>
            </ul>
          </div>

          <!-- Support -->
          <div>
            <h4 class="footer-heading">
              Support
            </h4>

            <ul class="space-y-3">
              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  Help Center
                </a>
              </li>

              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  Documentation
                </a>
              </li>

              <li>
                <a
                  href="#"
                  class="footer-link"
                >
                  Privacy Policy
                </a>
              </li>
            </ul>
          </div>
        </div>

        <!-- Bottom -->
        <div
          class="mt-12 pt-6 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-4"
        >
          <span class="text-xs text-slate-500 text-center md:text-left">
            &copy; {{ new Date().getFullYear() }} EasySalePoints.
            All rights reserved.
          </span>

          <div class="flex items-center gap-6">
            <a
              href="#"
              class="footer-bottom-link"
            >
              Privacy
            </a>

            <a
              href="#"
              class="footer-bottom-link"
            >
              Terms
            </a>

            <a
              href="#"
              class="footer-bottom-link"
            >
              Cookies
            </a>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const emit = defineEmits<{
  (e: 'open-login'): void;
  (e: 'open-register'): void;
}>();

const openLogin = () => emit('open-login');
const openRegister = () => emit('open-register');

const goToDashboard = () => {
  router.push('/dashboard');
};
</script>

<style scoped>
/* =========================================================
   NAVIGATION
========================================================= */

.nav-link {
  position: relative;
  display: inline-flex;
  align-items: center;
  font-size: 0.75rem;
  font-weight: 700;
  color: rgb(71 85 105);
  transition:
    color 0.25s ease,
    transform 0.25s ease;
}

.nav-link::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -7px;
  height: 2px;
  width: 0;
  margin: auto;
  border-radius: 999px;
  background: rgb(16 185 129);
  transition: width 0.25s ease;
}

.nav-link:hover {
  color: rgb(5 150 105);
}

.nav-link:hover::after {
  width: 100%;
}


/* =========================================================
   FOOTER
========================================================= */

.footer-heading {
  margin-bottom: 1rem;
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  color: rgb(255 255 255);
}

.footer-link {
  font-size: 0.8125rem;
  color: rgb(148 163 184);
  transition:
    color 0.25s ease,
    transform 0.25s ease;
}

.footer-link:hover {
  color: rgb(255 255 255);
}

.footer-social {
  display: flex;
  height: 34px;
  width: 34px;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  border: 1px solid rgb(255 255 255 / 0.08);
  background: rgb(255 255 255 / 0.04);
  color: rgb(148 163 184);
  font-size: 0.75rem;
  transition: all 0.25s ease;
}

.footer-social:hover {
  border-color: rgb(52 211 153 / 0.25);
  background: rgb(16 185 129 / 0.1);
  color: rgb(52 211 153);
  transform: translateY(-2px);
}

.footer-bottom-link {
  font-size: 0.75rem;
  color: rgb(100 116 139);
  transition: color 0.25s ease;
}

.footer-bottom-link:hover {
  color: rgb(203 213 225);
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 639px) {
  .nav-link {
    font-size: 0.7rem;
  }
}
</style>