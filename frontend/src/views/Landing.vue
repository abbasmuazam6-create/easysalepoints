<template>
  <LandingLayout
    @open-login="showLogin = true"
    @open-register="showRegister = true"
  >
    <!-- =========================================================
         HERO
    ========================================================== -->
    <section
      class="relative overflow-hidden bg-gradient-to-b from-emerald-50/40 via-white to-emerald-50/20 pt-16 pb-20 lg:pt-24 lg:pb-28"
    >
      <!-- Magical Green Background -->
      <div class="absolute inset-0 pointer-events-none overflow-hidden">
        <!-- Main glow -->
        <div
          class="absolute -top-52 -right-52 h-[800px] w-[800px] rounded-full bg-emerald-300/20 blur-[140px]"
        ></div>
        
        <div
          class="absolute -bottom-60 -left-52 h-[700px] w-[700px] rounded-full bg-teal-300/20 blur-[140px]"
        ></div>
        
        <!-- Small magical orbs -->
        <div
          class="absolute top-1/4 left-1/4 h-32 w-32 rounded-full bg-emerald-200/30 blur-[60px] animate-pulse"
        ></div>
        
        <div
          class="absolute bottom-1/3 right-1/4 h-40 w-40 rounded-full bg-teal-200/25 blur-[70px] animate-pulse"
          style="animation-delay: 2s;"
        ></div>
        
        <!-- Subtle grid overlay -->
        <div
          class="absolute inset-0 opacity-[0.04]"
          style="
            background-image: 
              linear-gradient(rgba(16,185,129,0.2) 1px, transparent 1px),
              linear-gradient(90deg, rgba(16,185,129,0.2) 1px, transparent 1px);
            background-size: 60px 60px;
          "
        ></div>

        <!-- Decorative lines -->
        <div
          class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-emerald-300/30 to-transparent"
        ></div>
        
        <div
          class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-emerald-300/20 to-transparent"
        ></div>
      </div>

      <div class="container mx-auto px-6 relative z-10">
        <div
          class="grid grid-cols-1 lg:grid-cols-12 gap-14 lg:gap-8 items-center max-w-7xl mx-auto"
        >
          <!-- LEFT -->
          <div class="lg:col-span-5">
            <!-- Badge -->
            <div
              class="inline-flex items-center gap-2.5 rounded-full border border-emerald-200/60 bg-white/80 backdrop-blur-sm px-4 py-2 text-xs font-bold text-emerald-700 shadow-sm mb-7"
            >
              <span class="relative flex h-2 w-2">
                <span
                  class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"
                ></span>
                <span
                  class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500 shadow-lg shadow-emerald-300/50"
                ></span>
              </span>

              Smart POS for Modern Businesses
            </div>

            <!-- Heading -->
            <h1
              class="text-[2.7rem] sm:text-5xl lg:text-[4.25rem] font-black tracking-[-0.045em] leading-[1.04] text-slate-950"
            >
              Run your business.
              <span
                class="block mt-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-400 bg-clip-text text-transparent"
              >
                Simply smarter.
              </span>
            </h1>

            <!-- Description -->
            <p
              class="mt-7 max-w-xl text-base sm:text-lg leading-8 text-slate-600"
            >
              Powerful POS, inventory, customer management, and business
              insights — brought together in one simple platform.
            </p>

            <!-- Buttons -->
            <div class="flex flex-col sm:flex-row gap-3.5 mt-9">
              <button
                @click="showLogin = true"
                class="group inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 px-7 py-4 text-sm font-bold text-white shadow-xl shadow-emerald-200/50 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-2xl hover:shadow-emerald-300/50 hover:from-emerald-700 hover:to-teal-700"
              >
                Start Now
                <i
                  class="fa-solid fa-arrow-right text-xs transition-transform duration-300 group-hover:translate-x-1"
                ></i>
              </button>

              <a
                href="#features"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200/60 bg-white/80 backdrop-blur-sm px-7 py-4 text-sm font-bold text-emerald-700 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-white hover:shadow-emerald-100/50"
              >
                <i class="fa-solid fa-grid-2 text-emerald-500 text-xs"></i>
                Explore Features
              </a>
            </div>

            <!-- Trust -->
            <div class="flex items-center gap-4 mt-9">
              <div class="flex -space-x-2">
                <div
                  v-for="i in 5"
                  :key="i"
                  class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-gradient-to-br from-emerald-100 to-emerald-50 text-[10px] font-black text-emerald-700 shadow-md shadow-emerald-100/50"
                >
                  {{ ['A', 'S', 'M', 'R', 'K'][i - 1] }}
                </div>
              </div>

              <div class="h-8 w-px bg-emerald-200/50"></div>

              <div>
                <p class="text-xs font-semibold text-slate-700">
                  Trusted by
                  <span class="font-black text-emerald-600">1,200+</span>
                  businesses
                </p>

                <div class="flex items-center gap-1 mt-1">
                  <span class="text-emerald-400 text-xs">★★★★★</span>
                  <span class="text-[11px] text-slate-400">
                    4.9/5 customer rating
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- RIGHT: PRODUCT PREVIEW -->
          <div class="lg:col-span-7 relative lg:pl-8">
            <!-- Decorative glow -->
            <div
              class="absolute -inset-6 rounded-[2.5rem] bg-gradient-to-br from-emerald-200/30 via-teal-200/20 to-emerald-200/30 blur-3xl"
            ></div>

            <!-- Main browser card -->
            <div
              class="relative rounded-[1.75rem] border border-emerald-200/40 bg-white/90 backdrop-blur-sm p-2.5 sm:p-3 shadow-[0_35px_90px_-25px_rgba(16,185,129,0.2)] transition-all duration-500 hover:-translate-y-1 hover:shadow-[0_45px_100px_-25px_rgba(16,185,129,0.25)]"
            >
              <!-- Browser header -->
              <div
                class="flex items-center justify-between px-3 py-2.5 border-b border-emerald-100/50"
              >
                <div class="flex items-center gap-1.5">
                  <span class="h-2.5 w-2.5 rounded-full bg-emerald-300"></span>
                  <span class="h-2.5 w-2.5 rounded-full bg-emerald-200"></span>
                  <span class="h-2.5 w-2.5 rounded-full bg-emerald-100"></span>
                </div>

                <div
                  class="flex items-center gap-1.5 rounded-full bg-emerald-50/80 backdrop-blur-sm px-2.5 py-1 text-[10px] font-bold text-emerald-600 border border-emerald-100/50"
                >
                  <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shadow-lg shadow-emerald-300/50"></span>
                  Live Preview
                </div>
              </div>

              <!-- Dashboard -->
              <div class="overflow-hidden rounded-xl mt-2">
                <img
                  src="/dashboard-preview.png"
                  alt="EasySalePoints Dashboard"
                  class="block w-full h-auto"
                />
              </div>
            </div>

            <!-- Floating stat -->
            <div
              class="absolute -bottom-5 -left-3 sm:-left-8 rounded-2xl border border-emerald-200/40 bg-white/95 backdrop-blur-md px-4 py-3 shadow-[0_20px_45px_-15px_rgba(16,185,129,0.15)]"
            >
              <div class="flex items-center gap-3">
                <div
                  class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-100 to-emerald-50 text-emerald-600 shadow-sm"
                >
                  <i class="fa-solid fa-chart-line"></i>
                </div>

                <div>
                  <p class="text-[10px] font-medium text-emerald-500">
                    Business Performance
                  </p>
                  <p class="text-sm font-black text-slate-900">
                    Growing with confidence
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         FEATURES
    ========================================================== -->
    <section
      id="features"
      class="relative py-24 lg:py-28 bg-gradient-to-b from-white via-emerald-50/20 to-white border-y border-emerald-100/30"
    >
      <div class="container mx-auto px-6">
        <div class="max-w-3xl mx-auto text-center mb-16">
          <span
            class="inline-flex items-center rounded-full border border-emerald-200/60 bg-white/80 backdrop-blur-sm px-4 py-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-emerald-600 shadow-sm"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-2 shadow-lg shadow-emerald-300/50"></span>
            Powerful Features
          </span>

          <h2
            class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-black tracking-[-0.035em] text-slate-950"
          >
            Everything your business needs
          </h2>

          <p
            class="mt-4 text-base sm:text-lg leading-7 text-slate-500"
          >
            One connected system to help you sell, manage, understand, and
            grow.
          </p>
        </div>

        <div
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5 max-w-6xl mx-auto"
        >
          <div
            v-for="feature in features"
            :key="feature.title"
            class="group relative overflow-hidden rounded-2xl border border-emerald-100/50 bg-white/80 backdrop-blur-sm p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300/60 hover:shadow-[0_20px_45px_-15px_rgba(16,185,129,0.15)]"
          >
            <!-- Hover glow -->
            <div
              class="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-emerald-100/30 opacity-0 blur-2xl transition-opacity duration-300 group-hover:opacity-100"
            ></div>

            <div
              class="relative flex h-12 w-12 items-center justify-center rounded-xl border border-emerald-100/50 bg-gradient-to-br from-emerald-50 to-white text-emerald-600 transition-all duration-300 group-hover:border-emerald-200 group-hover:bg-emerald-100/50 group-hover:scale-105 group-hover:shadow-md"
            >
              <i :class="feature.icon" class="text-lg"></i>
            </div>

            <h4
              class="relative mt-5 text-base font-bold text-slate-900"
            >
              {{ feature.title }}
            </h4>

            <p
              class="relative mt-2 text-sm leading-6 text-slate-500"
            >
              {{ feature.description }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         HOW IT WORKS
    ========================================================== -->
    <section
      id="how-it-works"
      class="relative py-24 lg:py-28 bg-gradient-to-b from-white via-emerald-50/10 to-white"
    >
      <div class="container mx-auto px-6">
        <div class="max-w-3xl mx-auto text-center mb-16">
          <span
            class="inline-flex items-center rounded-full border border-teal-200/60 bg-white/80 backdrop-blur-sm px-4 py-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-teal-600 shadow-sm"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-teal-500 mr-2 shadow-lg shadow-teal-300/50"></span>
            Simple Setup
          </span>

          <h2
            class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-black tracking-[-0.035em] text-slate-950"
          >
            From setup to selling in minutes
          </h2>

          <p class="mt-4 text-base sm:text-lg text-slate-500">
            A simple workflow designed for busy business owners.
          </p>
        </div>

        <div
          class="grid grid-cols-1 md:grid-cols-3 gap-5 max-w-5xl mx-auto"
        >
          <div
            v-for="(step, index) in steps"
            :key="index"
            class="group relative rounded-2xl border border-emerald-100/50 bg-white/80 backdrop-blur-sm p-8 text-center transition-all duration-300 hover:-translate-y-1 hover:bg-white hover:border-emerald-300/60 hover:shadow-[0_20px_50px_-15px_rgba(16,185,129,0.12)]"
          >
            <!-- Number -->
            <div
              class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-600 text-lg font-black text-white shadow-xl shadow-emerald-200/50 transition-all duration-300 group-hover:scale-105 group-hover:shadow-2xl"
            >
              {{ index + 1 }}
            </div>

            <h4
              class="mt-6 text-lg font-bold text-slate-900"
            >
              {{ step.title }}
            </h4>

            <p
              class="mt-2 text-sm leading-6 text-slate-500"
            >
              {{ step.description }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         TESTIMONIALS
    ========================================================== -->
    <section
      id="testimonials"
      class="relative py-24 lg:py-28 bg-gradient-to-b from-white via-emerald-50/20 to-white border-y border-emerald-100/30"
    >
      <div class="container mx-auto px-6">
        <div class="max-w-3xl mx-auto text-center mb-16">
          <span
            class="inline-flex items-center rounded-full border border-emerald-200/60 bg-white/80 backdrop-blur-sm px-4 py-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-emerald-600 shadow-sm"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-2 shadow-lg shadow-emerald-300/50"></span>
            Customer Stories
          </span>

          <h2
            class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-black tracking-[-0.035em] text-slate-950"
          >
            Loved by business owners
          </h2>

          <p class="mt-4 text-base sm:text-lg text-slate-500">
            See why businesses choose EasySalePoints every day.
          </p>
        </div>

        <div
          class="grid grid-cols-1 md:grid-cols-3 gap-5 max-w-6xl mx-auto"
        >
          <div
            v-for="testimonial in testimonials"
            :key="testimonial.name"
            class="relative rounded-2xl border border-emerald-100/50 bg-white/80 backdrop-blur-sm p-7 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300/60 hover:shadow-[0_20px_45px_-15px_rgba(16,185,129,0.12)]"
          >
            <!-- Quote icon -->
            <div
              class="absolute right-6 top-6 text-3xl font-black text-emerald-100"
            >
              “
            </div>

            <!-- Stars -->
            <div class="flex items-center gap-1 text-emerald-400 text-xs">
              <i class="fa-solid fa-star"></i>
              <i class="fa-solid fa-star"></i>
              <i class="fa-solid fa-star"></i>
              <i class="fa-solid fa-star"></i>
              <i class="fa-solid fa-star"></i>
            </div>

            <p
              class="mt-5 text-sm leading-7 text-slate-600"
            >
              “{{ testimonial.quote }}”
            </p>

            <div
              class="mt-7 pt-5 border-t border-emerald-100/50"
            >
              <p class="text-sm font-bold text-emerald-700">
                {{ testimonial.name }}
              </p>

              <p class="mt-1 text-xs text-slate-400">
                {{ testimonial.business }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         FAQ
    ========================================================== -->
    <section
      id="faq"
      class="relative py-24 lg:py-28 bg-gradient-to-b from-white via-emerald-50/10 to-white"
    >
      <div class="container mx-auto px-6 max-w-4xl">
        <div class="text-center mb-14">
          <span
            class="inline-flex items-center rounded-full border border-teal-200/60 bg-white/80 backdrop-blur-sm px-4 py-1.5 text-[11px] font-black uppercase tracking-[0.18em] text-teal-600 shadow-sm"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-teal-500 mr-2 shadow-lg shadow-teal-300/50"></span>
            FAQ
          </span>

          <h2
            class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-black tracking-[-0.035em] text-slate-950"
          >
            Questions, answered
          </h2>

          <p class="mt-4 text-base sm:text-lg text-slate-500">
            Everything you need to know before getting started.
          </p>
        </div>

        <div class="space-y-3">
          <div
            v-for="(item, index) in faqs"
            :key="index"
            class="group rounded-2xl border border-emerald-100/50 bg-white/80 backdrop-blur-sm transition-all duration-300 hover:border-emerald-300/60 hover:shadow-[0_10px_30px_-10px_rgba(16,185,129,0.08)]"
          >
            <details class="faq-details">
              <summary
                class="flex cursor-pointer list-none items-center justify-between gap-6 px-6 py-5 text-sm sm:text-base font-bold text-slate-900"
              >
                <span>{{ item.question }}</span>

                <span
                  class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50/80 text-emerald-500 transition-all duration-300 group-hover:bg-emerald-100/50 group-hover:text-emerald-600"
                >
                  <i class="fa-solid fa-plus text-xs"></i>
                </span>
              </summary>

              <div class="px-6 pb-6">
                <p
                  class="max-w-3xl text-sm leading-7 text-slate-500"
                >
                  {{ item.answer }}
                </p>
              </div>
            </details>
          </div>
        </div>
      </div>
    </section>

    <!-- =========================================================
         CTA
    ========================================================== -->
    <section
      class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-800 to-teal-800 py-24 lg:py-28"
    >
      <!-- Magical Background -->
      <div class="absolute inset-0 pointer-events-none">
        <div
          class="absolute -top-48 left-1/2 h-[600px] w-[800px] -translate-x-1/2 rounded-full bg-emerald-400/10 blur-[140px]"
        ></div>

        <div
          class="absolute -bottom-60 -right-40 h-[500px] w-[500px] rounded-full bg-teal-400/10 blur-[140px]"
        ></div>

        <div
          class="absolute inset-0 opacity-[0.03]"
          style="
            background-image: 
              linear-gradient(rgba(255,255,255,.6) 1px, transparent 1px),
              linear-gradient(90deg, rgba(255,255,255,.6) 1px, transparent 1px);
            background-size: 50px 50px;
          "
        ></div>

        <!-- Floating particles -->
        <div
          class="absolute top-20 left-10 h-2 w-2 rounded-full bg-emerald-300/30 animate-pulse"
        ></div>
        <div
          class="absolute bottom-20 right-20 h-3 w-3 rounded-full bg-teal-300/20 animate-pulse"
          style="animation-delay: 1.5s;"
        ></div>
        <div
          class="absolute top-1/2 right-1/4 h-1.5 w-1.5 rounded-full bg-emerald-200/20 animate-pulse"
          style="animation-delay: 3s;"
        ></div>
      </div>

      <div class="container mx-auto px-6 relative z-10">
        <div class="max-w-3xl mx-auto text-center">
          <div
            class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-emerald-300 shadow-lg shadow-emerald-500/20"
          >
            <i class="fa-solid fa-rocket text-xl"></i>
          </div>

          <h2
            class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-[-0.035em] text-white"
          >
            Ready to run your business smarter?
          </h2>

          <p
            class="mx-auto mt-5 max-w-xl text-base sm:text-lg leading-7 text-emerald-100/80"
          >
            Join more than 1,200 businesses using EasySalePoints to simplify
            daily operations and make better decisions.
          </p>

          <button
            @click="showLogin = true"
            class="group mt-9 inline-flex items-center justify-center gap-2 rounded-xl bg-white px-8 py-4 text-sm font-black text-emerald-700 shadow-2xl shadow-emerald-900/30 transition-all duration-300 hover:-translate-y-0.5 hover:bg-emerald-50 hover:shadow-emerald-900/40"
          >
            Get Started Free

            <i
              class="fa-solid fa-arrow-right text-xs transition-transform duration-300 group-hover:translate-x-1"
            ></i>
          </button>

          <p class="mt-5 text-xs text-emerald-200/60">
            No credit card needed
            <span class="mx-2 text-emerald-300/30">•</span>
            Start instantly
          </p>
        </div>
      </div>
    </section>

    <!-- =========================================================
         MODALS
    ========================================================== -->
    <LoginModal
      :show="showLogin"
      @close="showLogin = false"
      @login-success="handleLoginSuccess"
    />

    <RegisterModal
      :show="showRegister"
      @close="showRegister = false"
      @register-success="handleRegisterSuccess"
    />
  </LandingLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';

import LandingLayout from '@/components/layouts/LandingLayout.vue';
import LoginModal from '@/components/auth/LoginModal.vue';
import RegisterModal from '@/components/auth/RegisterModal.vue';

const router = useRouter();

const showLogin = ref(false);
const showRegister = ref(false);

const handleLoginSuccess = () => {
  router.push('/dashboard');
};

const handleRegisterSuccess = () => {
  router.push('/dashboard');
};

const features = [
  {
    icon: 'fa-solid fa-cash-register',
    title: 'Point of Sale',
    description: 'Fast, simple checkout designed for everyday sales.'
  },
  {
    icon: 'fa-solid fa-boxes',
    title: 'Inventory',
    description: 'Know what is in stock with real-time inventory tracking.'
  },
  {
    icon: 'fa-solid fa-users',
    title: 'Customers',
    description: 'Keep customer information organized and accessible.'
  },
  {
    icon: 'fa-solid fa-chart-line',
    title: 'Analytics',
    description: 'Turn your business data into clear, useful insights.'
  },
  {
    icon: 'fa-solid fa-building',
    title: 'Multi-Branch',
    description: 'Manage multiple business locations from one platform.'
  },
  {
    icon: 'fa-solid fa-shield-halved',
    title: 'Security',
    description: 'Keep your business information protected and reliable.'
  },
  {
    icon: 'fa-solid fa-mobile-screen',
    title: 'Mobile Ready',
    description: 'Stay connected with your business wherever you work.'
  },
  {
    icon: 'fa-solid fa-cloud',
    title: 'Cloud Based',
    description: 'Access your business system with everything kept in sync.'
  }
];

const steps = [
  {
    title: 'Create Account',
    description: 'Create your account and get started in just a few minutes.'
  },
  {
    title: 'Set Up Store',
    description: 'Add your products, business details, and staff.'
  },
  {
    title: 'Start Selling',
    description: 'Start managing sales, inventory, and customers with ease.'
  }
];

const testimonials = [
  {
    name: 'Ahmed Khan',
    business: 'Retail Owner',
    quote: 'EasySalePoints made running my store so much easier.'
  },
  {
    name: 'Sara Ali',
    business: 'Restaurant Manager',
    quote: 'Simple, fast, and our team loves using it every day.'
  },
  {
    name: 'Usman Malik',
    business: 'E-commerce',
    quote: 'Managing multiple locations has never been easier.'
  }
];

const faqs = [
  {
    question: 'What is EasySalePoints?',
    answer:
      'EasySalePoints is a modern business management and POS platform designed to help retail and service businesses manage sales, inventory, customers, and daily operations.'
  },
  {
    question: 'Can I use multiple locations?',
    answer:
      'Yes. EasySalePoints supports multi-location management so you can keep your business operations organized across different branches.'
  },
  {
    question: 'Is my data secure?',
    answer:
      'Your business data is protected using modern security practices and reliable cloud infrastructure.'
  },
  {
    question: 'Can I import my data?',
    answer:
      'Yes. You can import existing product and business data using supported formats such as Excel and CSV.'
  }
];
</script>

<style scoped>
.container {
  width: 100%;
  max-width: 1280px;
  margin: 0 auto;
  padding-left: 1rem;
  padding-right: 1rem;
}

@media (min-width: 640px) {
  .container {
    padding-left: 1.5rem;
    padding-right: 1.5rem;
  }
}

@media (min-width: 1024px) {
  .container {
    padding-left: 2rem;
    padding-right: 2rem;
  }
}

:global(html) {
  scroll-behavior: smooth;
}

.faq-details summary::-webkit-details-marker {
  display: none;
}

.faq-details summary {
  list-style: none;
}

.faq-details[open] summary span i {
  transform: rotate(45deg);
}

.faq-details summary span i {
  transition: transform 0.25s ease;
}

@media (max-width: 639px) {
  .container {
    padding-left: 1rem;
    padding-right: 1rem;
  }
}
</style>