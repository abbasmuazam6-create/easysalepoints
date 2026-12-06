<template>
  <LandingLayout @open-login="showLogin = true">
    <!-- ================= HERO ================= -->
    <section class="relative overflow-hidden bg-gradient-to-b from-emerald-50/80 via-white to-white">
      <div class="pointer-events-none absolute -right-40 -top-40 h-[560px] w-[560px] rounded-full bg-emerald-300/25 blur-[120px]"></div>
      <div class="pointer-events-none absolute -left-40 top-60 h-[420px] w-[420px] rounded-full bg-sky-200/30 blur-[120px]"></div>

      <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pb-28 lg:pt-20">
        <div>
          <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-sm">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span> POS &amp; business management, made simple
          </span>
          <h1 class="mt-6 text-4xl font-black leading-[1.05] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
            Sell faster. Track everything. <span class="bg-gradient-to-r from-emerald-600 to-teal-500 bg-clip-text text-transparent">Grow with confidence.</span>
          </h1>
          <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">
            Billing, stock, udhaar, suppliers, expenses, staff and reports in one easy system,
            made for feed &amp; fodder dealers, auto parts shops, retailers and restaurants.
          </p>
          <div class="mt-8 flex flex-wrap gap-3">
            <button class="cta-primary" @click="bookDemo"><i class="fa-solid fa-calendar-check"></i> Book a free demo</button>
            <RouterLink :to="{ path: '/', hash: '#pricing' }" class="cta-secondary"><i class="fa-solid fa-tags"></i> See pricing</RouterLink>
          </div>
          <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-slate-600">
            <span v-for="t in trust" :key="t"><i class="fa-solid fa-circle-check mr-1.5 text-emerald-500"></i>{{ t }}</span>
          </div>
        </div>

        <!-- Product mock: a general business dashboard (pure HTML) -->
        <div class="relative">
          <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-2xl shadow-emerald-900/10">
            <div class="flex items-center gap-1.5 pb-3">
              <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span><span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
              <span class="ml-3 text-[11px] font-bold text-slate-400">Dashboard · Today</span>
            </div>
            <div class="grid grid-cols-3 gap-2.5">
              <div v-for="k in mockKpis" :key="k.l" class="rounded-xl border border-slate-100 p-3" :class="k.bg">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ k.l }}</div>
                <div class="mt-1 text-base font-black text-slate-900">{{ k.v }}</div>
                <div class="text-[10px] font-bold" :class="k.tc">{{ k.s }}</div>
              </div>
            </div>
            <div class="mt-3 grid grid-cols-5 gap-3">
              <div class="col-span-3 rounded-xl border border-slate-100 p-3">
                <div class="text-[11px] font-bold text-slate-700">Sales this week</div>
                <div class="mt-3 flex h-28 items-end gap-2">
                  <div v-for="(h, i) in [45, 62, 38, 70, 58, 88, 74]" :key="i" class="flex flex-1 flex-col items-center gap-1">
                    <span class="w-full rounded-t-md" :class="i === 5 ? 'bg-emerald-500' : 'bg-emerald-200'" :style="{ height: h + '%' }"></span>
                    <span class="text-[9px] font-bold text-slate-400">{{ ['M','T','W','T','F','S','S'][i] }}</span>
                  </div>
                </div>
              </div>
              <div class="col-span-2 rounded-xl border border-slate-100 p-3">
                <div class="text-[11px] font-bold text-slate-700">Recent bills</div>
                <div class="mt-2 space-y-2">
                  <div v-for="b in mockBills" :key="b.n" class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg text-[10px]" :class="b.bg"><i :class="b.i"></i></span>
                    <span class="flex-1 truncate text-[10px] font-semibold text-slate-600">{{ b.n }}</span>
                    <b class="text-[10px] text-slate-900">{{ b.t }}</b>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="float-card -left-4 bottom-8 sm:-left-8">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"><i class="fa-solid fa-hand-holding-dollar"></i></span>
            <div><div class="text-xs font-black text-slate-900">Udhaar received</div><div class="text-[11px] text-slate-500">Balance updated</div></div>
          </div>
          <div class="float-card -right-2 -top-5 sm:-right-6">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-600"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <div><div class="text-xs font-black text-slate-900">Low stock</div><div class="text-[11px] text-slate-500">3 items to reorder</div></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= HIGHLIGHT STRIP ================= -->
    <section class="border-y border-slate-100 bg-white">
      <div class="mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-8 sm:px-6 md:grid-cols-4 lg:px-8">
        <div v-for="h in highlights" :key="h.l" class="text-center">
          <div class="text-2xl font-black text-slate-950">{{ h.v }}</div>
          <div class="mt-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ h.l }}</div>
        </div>
      </div>
    </section>

    <!-- ================= RESTAURANT SPOTLIGHT ================= -->
    <section id="restaurant" class="scroll-mt-20 bg-gradient-to-b from-amber-50/60 to-white py-20 lg:py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow eyebrow-new"><i class="fa-solid fa-utensils"></i> New · Restaurant POS</span>
          <h2 class="section-title">Now for restaurants too: first order to day-end cash</h2>
          <p class="section-sub">Built with a working restaurant in Pakistan: dine-in, takeaway and delivery, the kitchen, the counter and the owner all on one screen.</p>
        </div>
        <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <div v-for="f in restaurantFeatures" :key="f.t" class="feature">
            <span class="feature-icon"><i :class="f.i"></i></span>
            <h3 class="mt-4 font-extrabold text-slate-900">{{ f.t }}</h3>
            <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ f.d }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= BUSINESS TYPES ================= -->
    <section id="types" class="scroll-mt-20 bg-slate-50 py-20 lg:py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow"><i class="fa-solid fa-store"></i> Business types</span>
          <h2 class="section-title">One system, set up for your kind of business</h2>
          <p class="section-sub">Each business type gets its own screens and reports, on the same reliable core.</p>
        </div>
        <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
          <div v-for="t in shopTypes" :key="t.name" class="type-card">
            <div class="flex items-start justify-between">
              <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-xl" :class="t.color"><i :class="t.icon"></i></span>
              <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wider" :class="t.badgeClass">{{ t.badge }}</span>
            </div>
            <h3 class="mt-4 text-lg font-extrabold text-slate-900">{{ t.name }}</h3>
            <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ t.desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= CORE FEATURES ================= -->
    <section id="features" class="scroll-mt-20 bg-white py-20 lg:py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow"><i class="fa-solid fa-layer-group"></i> Included for every business</span>
          <h2 class="section-title">The business tools you use every day</h2>
        </div>
        <div class="mt-14 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="f in coreFeatures" :key="f.t" class="flex gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i :class="f.i"></i></span>
            <div>
              <h3 class="font-extrabold text-slate-900">{{ f.t }}</h3>
              <p class="mt-1 text-sm leading-6 text-slate-600">{{ f.d }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= MOBILE APPS ================= -->
    <section id="apps" class="relative scroll-mt-20 overflow-hidden bg-slate-950 py-20 text-white lg:py-28">
      <div class="pointer-events-none absolute right-0 top-1/2 h-[520px] w-[520px] -translate-y-1/2 rounded-full bg-emerald-500/20 blur-[130px]"></div>
      <div class="relative mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div>
          <span class="eyebrow eyebrow-dark"><i class="fa-solid fa-mobile-screen"></i> Mobile apps · Coming soon</span>
          <h2 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">Your business in your pocket</h2>
          <p class="mt-4 text-lg leading-8 text-slate-400">Android and iPhone apps for the owner on the move, and for the staff who are not at the counter.</p>
          <div class="mt-8 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
            <div v-for="a in apps" :key="a.t" class="rounded-2xl border border-white/10 bg-white/[0.04] p-4 transition hover:border-emerald-400/40 hover:bg-white/[0.07]">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400 to-teal-500 text-slate-950"><i :class="a.i"></i></span>
              <h3 class="mt-3 font-extrabold">{{ a.t }}</h3>
              <p class="mt-1 text-sm leading-6 text-slate-400">{{ a.d }}</p>
            </div>
          </div>
          <div class="mt-8 flex flex-wrap gap-3">
            <div class="store-badge"><i class="fa-brands fa-google-play text-xl text-emerald-400"></i><div><div class="text-[10px] uppercase tracking-wider text-slate-400">Coming soon</div><div class="text-sm font-bold">Google Play</div></div></div>
            <div class="store-badge"><i class="fa-brands fa-apple text-2xl"></i><div><div class="text-[10px] uppercase tracking-wider text-slate-400">Coming soon</div><div class="text-sm font-bold">App Store</div></div></div>
          </div>
        </div>

        <!-- Three phones, fanned -->
        <div class="relative flex h-[440px] items-center justify-center">
          <div class="phone phone-left">
            <div class="phone-screen">
              <div class="notch"></div>
              <div class="status"><span>9:41</span><span><i class="fa-solid fa-signal"></i> <i class="fa-solid fa-battery-three-quarters"></i></span></div>
              <div class="mt-2 text-[10px] font-bold text-emerald-600">Waiter</div>
              <div class="text-sm font-black text-slate-900">Table 6</div>
              <div class="mt-2 space-y-1.5">
                <div v-for="w in ['Chicken Karahi', 'Raita', 'Naan ×4', 'Cold drink ×2']" :key="w" class="flex items-center justify-between rounded-lg bg-slate-50 px-2 py-1.5 text-[10px] font-semibold text-slate-700">
                  {{ w }}<i class="fa-solid fa-check text-emerald-500"></i>
                </div>
              </div>
              <div class="mt-3 rounded-lg bg-slate-900 py-2 text-center text-[10px] font-black text-white">Send to kitchen</div>
            </div>
          </div>

          <div class="phone phone-center">
            <div class="phone-screen">
              <div class="notch"></div>
              <div class="status"><span>9:41</span><span><i class="fa-solid fa-signal"></i> <i class="fa-solid fa-battery-three-quarters"></i></span></div>
              <div class="mt-2 text-[10px] font-bold text-emerald-600">Owner</div>
              <div class="text-sm font-black text-slate-900">Good evening 👋</div>
              <div class="mt-3 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 p-3 text-white shadow-lg shadow-emerald-500/30">
                <div class="text-[10px] opacity-80">Today's sales</div>
                <div class="text-xl font-black tracking-tight">Rs 84,500</div>
                <div class="mt-1 text-[10px] font-bold"><i class="fa-solid fa-arrow-trend-up"></i> 12% vs yesterday</div>
              </div>
              <div class="mt-2 grid grid-cols-2 gap-2">
                <div class="rounded-xl bg-slate-50 p-2"><div class="text-[9px] text-slate-500">Bills</div><div class="text-xs font-black text-slate-900">126</div></div>
                <div class="rounded-xl bg-slate-50 p-2"><div class="text-[9px] text-slate-500">Cash in drawer</div><div class="text-xs font-black text-slate-900">Rs 41,200</div></div>
              </div>
              <div class="mt-3 flex h-14 items-end gap-1">
                <span v-for="(h, i) in [40, 65, 50, 80, 60, 95, 75]" :key="i" class="flex-1 rounded-t" :class="i === 5 ? 'bg-emerald-500' : 'bg-emerald-200'" :style="{ height: h + '%' }"></span>
              </div>
            </div>
          </div>

          <div class="phone phone-right">
            <div class="phone-screen">
              <div class="notch"></div>
              <div class="status"><span>9:41</span><span><i class="fa-solid fa-signal"></i> <i class="fa-solid fa-battery-three-quarters"></i></span></div>
              <div class="mt-2 text-[10px] font-bold text-emerald-600">Rider</div>
              <div class="text-sm font-black text-slate-900">Delivery #D-14</div>
              <div class="map mt-2"><i class="fa-solid fa-location-dot"></i></div>
              <div class="mt-2 text-[10px] font-semibold text-slate-600"><i class="fa-solid fa-user mr-1 text-slate-400"></i>Customer · Hayatabad</div>
              <div class="mt-1 text-[10px] font-semibold text-slate-600"><i class="fa-solid fa-money-bill mr-1 text-slate-400"></i>Collect Rs 2,350</div>
              <div class="mt-3 rounded-lg bg-emerald-600 py-2 text-center text-[10px] font-black text-white">Mark delivered</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= HOW IT WORKS ================= -->
    <section class="bg-white py-20 lg:py-24">
      <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow"><i class="fa-solid fa-route"></i> Getting started</span>
          <h2 class="section-title">Up and running in a day</h2>
        </div>
        <div class="mt-14 grid gap-6 md:grid-cols-3">
          <div v-for="(s, i) in steps" :key="s.t" class="relative rounded-2xl border border-slate-200 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-sm font-black text-white">{{ i + 1 }}</span>
            <h3 class="mt-4 font-extrabold text-slate-900">{{ s.t }}</h3>
            <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ s.d }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= PRICING ================= -->
    <section id="pricing" class="scroll-mt-20 bg-white py-20 lg:py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow"><i class="fa-solid fa-tags"></i> Pricing</span>
          <h2 class="section-title">Simple monthly plans</h2>
          <p class="section-sub">No hidden charges. Setup help included. Hardware such as printers and computers is not included.</p>
        </div>
        <div class="mt-14 grid items-stretch gap-6 lg:grid-cols-3">
          <div v-for="p in PLANS" :key="p.name" class="plan" :class="{ 'plan-pop': p.popular }">
            <span v-if="p.popular" class="plan-tag"><i class="fa-solid fa-star"></i> Most popular</span>
            <h3 class="text-lg font-black" :class="p.popular ? 'text-white' : 'text-slate-900'">{{ p.name }}</h3>
            <p class="mt-1 text-sm" :class="p.popular ? 'text-emerald-100' : 'text-slate-500'">{{ p.blurb }}</p>
            <div class="mt-6 flex items-end gap-1.5">
              <span class="text-sm font-bold" :class="p.popular ? 'text-emerald-100' : 'text-slate-500'">Rs</span>
              <span class="text-4xl font-black tracking-tight" :class="p.popular ? 'text-white' : 'text-slate-950'">{{ p.price.toLocaleString('en-PK') }}</span>
              <span class="pb-1 text-sm font-semibold" :class="p.popular ? 'text-emerald-100' : 'text-slate-500'">/ month</span>
            </div>
            <button class="mt-6 w-full rounded-xl py-3 text-sm font-black transition" :class="p.popular ? 'bg-white text-emerald-700 hover:bg-emerald-50' : 'bg-emerald-600 text-white hover:bg-emerald-700'" @click="bookDemo">
              Get started
            </button>
            <ul class="mt-7 space-y-3 text-sm">
              <li v-for="f in p.features" :key="f" class="flex gap-2.5" :class="p.popular ? 'text-emerald-50' : 'text-slate-600'">
                <i class="fa-solid fa-circle-check mt-0.5" :class="p.popular ? 'text-amber-300' : 'text-emerald-500'"></i><span>{{ f }}</span>
              </li>
            </ul>
          </div>
        </div>
        <p class="mt-8 text-center text-sm text-slate-500">Need more branches or a custom setup? <button class="font-bold text-emerald-600 hover:underline" @click="bookDemo">Talk to us</button>.</p>
      </div>
    </section>

    <!-- ================= FAQ ================= -->
    <section id="faq" class="scroll-mt-20 bg-slate-50 py-20 lg:py-24">
      <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
          <span class="eyebrow"><i class="fa-solid fa-circle-question"></i> FAQ</span>
          <h2 class="section-title">Questions owners ask us</h2>
        </div>
        <div class="mt-12 space-y-3">
          <details v-for="q in faqs" :key="q.q" class="faq group">
            <summary>
              <span>{{ q.q }}</span>
              <i class="fa-solid fa-plus text-sm text-emerald-600 transition group-open:rotate-45"></i>
            </summary>
            <p class="mt-3 text-sm leading-7 text-slate-600">{{ q.a }}</p>
          </details>
        </div>
      </div>
    </section>

    <!-- ================= CTA ================= -->
    <section class="bg-white py-20">
      <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-600 to-teal-600 px-8 py-14 text-center text-white shadow-xl shadow-emerald-900/20">
          <div class="pointer-events-none absolute -left-10 -top-10 h-40 w-40 rounded-full bg-white/10"></div>
          <div class="pointer-events-none absolute -bottom-16 -right-10 h-52 w-52 rounded-full bg-white/10"></div>
          <h2 class="relative text-3xl font-black tracking-tight sm:text-4xl">Ready to see it in your business?</h2>
          <p class="relative mx-auto mt-3 max-w-xl text-emerald-50">We set up your products, printers and staff with you, then train your team.</p>
          <div class="relative mt-8 flex flex-wrap justify-center gap-3">
            <button class="rounded-xl bg-white px-6 py-3 text-sm font-black text-emerald-700 shadow-lg transition hover:bg-emerald-50" @click="bookDemo"><i class="fa-solid fa-calendar-check mr-2"></i>Book a free demo</button>
            <button class="rounded-xl border border-white/40 px-6 py-3 text-sm font-black text-white transition hover:bg-white/10" @click="showLogin = true">Sign in</button>
          </div>
        </div>
      </div>
    </section>

    <LoginModal :show="showLogin" @close="showLogin = false" />
  </LandingLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import LandingLayout from '@/components/layouts/LandingLayout.vue';
import LoginModal from '@/components/auth/LoginModal.vue';
import { demoLink, PLANS } from '@/config/site';

const showLogin = ref(false);

function bookDemo() {
  const link = demoLink();
  if (link) window.open(link, '_blank', 'noopener');
  else showLogin.value = true;
}

const trust = ['Udhaar / khata built in', 'Prints on receipt printers', 'Cash, JazzCash, EasyPaisa, Raast, Card'];

const mockKpis = [
  { l: 'Sales', v: 'Rs 84,500', s: '▲ 12%', bg: 'bg-emerald-50/60', tc: 'text-emerald-600' },
  { l: 'Bills', v: '126', s: 'today', bg: 'bg-white', tc: 'text-slate-400' },
  { l: 'Udhaar due', v: 'Rs 18,200', s: '9 customers', bg: 'bg-amber-50/60', tc: 'text-amber-600' },
];
const mockBills = [
  { n: 'Wanda 50kg ×10', t: '42,000', i: 'fa-solid fa-wheat-awn', bg: 'bg-amber-100 text-amber-600' },
  { n: 'Brake pads set', t: '3,400', i: 'fa-solid fa-gears', bg: 'bg-sky-100 text-sky-600' },
  { n: 'Table 4 · Karahi', t: '3,860', i: 'fa-solid fa-utensils', bg: 'bg-rose-100 text-rose-500' },
  { n: 'Oil filter ×2', t: '1,700', i: 'fa-solid fa-oil-can', bg: 'bg-sky-100 text-sky-600' },
];

const highlights = [
  { v: '5', l: 'Business types' },
  { v: '5', l: 'Payment methods' },
  { v: '1–3', l: 'Print copies per bill' },
  { v: 'A–Z', l: 'Business report' },
];

const restaurantFeatures = [
  { i: 'fa-solid fa-cash-register', t: 'Fast POS', d: 'Dine-in, takeaway and delivery with token numbers and running orders on hold.' },
  { i: 'fa-solid fa-fire-burner', t: 'Kitchen screen & KOT', d: 'Orders go straight to the kitchen. Add-on items are marked clearly as a new round.' },
  { i: 'fa-solid fa-chair', t: 'Tables', d: 'See free and busy tables at a glance. Tap a table to start or continue its order.' },
  { i: 'fa-solid fa-bell-concierge', t: 'Ready alerts', d: 'The counter hears a chime and sees which token is ready to serve.' },
  { i: 'fa-solid fa-book', t: 'Udhaar / khata', d: 'Put a bill on a customer\'s account and collect it later, with a clear balance.' },
  { i: 'fa-solid fa-scale-balanced', t: 'Recipes & stock', d: 'Link menu items to ingredients. Stock goes down as you sell, with low-stock warnings.' },
  { i: 'fa-solid fa-id-badge', t: 'Staff & salaries', d: 'Waiters, cooks and riders with attendance, advances and salary slips.' },
  { i: 'fa-solid fa-sack-dollar', t: 'Day-end cash', d: 'Know exactly how much cash should be in the drawer, after expenses.' },
];

const LIVE = { badge: 'Live', badgeClass: 'bg-emerald-50 text-emerald-700' };
const ON_REQUEST = { badge: 'On request', badgeClass: 'bg-slate-100 text-slate-500' };
const shopTypes = [
  { name: 'Feed & Fodder', icon: 'fa-solid fa-wheat-awn', color: 'bg-amber-50 text-amber-600', ...LIVE, desc: 'Sales, stock, customer credit and supplier bills for feed and fodder dealers.' },
  { name: 'Auto Parts', icon: 'fa-solid fa-gears', color: 'bg-sky-50 text-sky-600', ...LIVE, desc: 'Fast counter sales, stock, workshop and customer credit, and supplier purchases.' },
  { name: 'Restaurants', icon: 'fa-solid fa-utensils', color: 'bg-rose-50 text-rose-500', badge: 'New', badgeClass: 'bg-amber-100 text-amber-700', desc: 'Tables, tokens, kitchen screen & KOT, recipes, udhaar and day-end cash.' },
  { name: 'Grocery & Retail', icon: 'fa-solid fa-basket-shopping', color: 'bg-violet-50 text-violet-600', ...ON_REQUEST, desc: 'Quick checkout, stock levels and supplier purchases for everyday retail.' },
  { name: 'Pharmacy', icon: 'fa-solid fa-prescription-bottle-medical', color: 'bg-teal-50 text-teal-600', ...ON_REQUEST, desc: 'Sales, purchases and stock, set up around your pharmacy on request.' },
];

const coreFeatures = [
  { i: 'fa-solid fa-boxes-stacked', t: 'Inventory', d: 'Stock levels, stock-in from suppliers, wastage and low-stock alerts.' },
  { i: 'fa-solid fa-users', t: 'Customers & khata', d: 'Customer balances, receipts and a clear history for every account.' },
  { i: 'fa-solid fa-truck-field', t: 'Suppliers & purchases', d: 'Supplier bills, part payments and what you still owe.' },
  { i: 'fa-solid fa-wallet', t: 'Expenses', d: 'Daily expenses by category, including cash paid from the drawer.' },
  { i: 'fa-solid fa-file-invoice', t: 'Printable reports', d: 'Sales, profit & loss, attendance and salary sheets as PDF with your letterhead.' },
  { i: 'fa-solid fa-user-shield', t: 'Roles & permissions', d: 'Each person sees only what their job needs: cashier, waiter, kitchen, manager.' },
  { i: 'fa-solid fa-code-branch', t: 'Multi-branch', d: 'Run several shops or branches from one account and switch in a click.' },
  { i: 'fa-solid fa-print', t: 'Thermal printing', d: 'Bills and kitchen tickets on standard 80mm or 58mm receipt printers.' },
  { i: 'fa-solid fa-language', t: 'Urdu friendly', d: 'Urdu item names on the menu, screens and printed bills.' },
];

const apps = [
  { i: 'fa-solid fa-chart-pie', t: 'Owner app', d: 'Today\'s sales, expenses and cash from anywhere.' },
  { i: 'fa-solid fa-clipboard-list', t: 'Waiter app', d: 'Take orders at the table and send them straight to the kitchen.' },
  { i: 'fa-solid fa-motorcycle', t: 'Rider app', d: 'Delivery list, customer address and one-tap "delivered".' },
];

const steps = [
  { t: 'Free demo', d: 'We show you the system with your own menu and answer every question.' },
  { t: 'Set-up together', d: 'We add your menu, tables, staff and printers, and connect your counter and kitchen.' },
  { t: 'Start selling', d: 'Your team is trained on day one, and we stay on call for support.' },
];

const faqs = [
  { q: 'Which businesses can use it?', a: 'Feed & fodder dealers, auto parts shops and restaurants use it today, with screens made for each. Grocery, retail and pharmacy setups are available on request.' },
  { q: 'Does it work for my type of restaurant?', a: 'Yes. Dhabas, BBQ and karahi restaurants, fast food, cafés and bakeries all use the same order flow: dine-in, takeaway and delivery, with or without tables.' },
  { q: 'Can I print bills and kitchen tickets?', a: 'Yes. It prints customer bills and kitchen order tickets (KOT) on standard thermal receipt printers, and the cashier can choose 1 to 3 copies.' },
  { q: 'Which payment methods are supported?', a: 'Cash, JazzCash, EasyPaisa, Raast and card, plus udhaar (credit) on a customer\'s account.' },
  { q: 'What if the internet goes down?', a: 'We are adding an in-restaurant installation, so the counter, kitchen and printers keep working on your local network without internet and data is backed up when the connection returns. Ask us about it during your demo.' },
  { q: 'Can my staff see everything?', a: 'No. Each person gets a role, such as cashier, waiter, kitchen or manager, and only sees the screens that role allows. Sales and profit reports can stay owner-only.' },
  { q: 'Is my data safe?', a: 'Every shop\'s data is kept separate, passwords are encrypted and access is controlled by roles. See our Privacy Policy for details.' },
];
</script>

<style scoped>
.cta-primary { display: inline-flex; align-items: center; gap: .5rem; border-radius: .9rem; background: #059669; padding: .85rem 1.4rem; font-size: .9rem; font-weight: 800; color: #fff; box-shadow: 0 14px 30px rgba(5,150,105,.28); transition: .2s; }
.cta-primary:hover { background: #047857; transform: translateY(-1px); }
.cta-secondary { display: inline-flex; align-items: center; gap: .5rem; border-radius: .9rem; border: 1px solid #e2e8f0; background: #fff; padding: .85rem 1.4rem; font-size: .9rem; font-weight: 800; color: #0f172a; transition: .2s; }
.cta-secondary:hover { border-color: #a7f3d0; background: #ecfdf5; color: #047857; }
.eyebrow { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; background: #ecfdf5; padding: .35rem .8rem; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: #047857; }
.eyebrow-dark { background: rgba(16,185,129,.15); color: #6ee7b7; }
.eyebrow-new { background: #fef3c7; color: #b45309; }
.section-title { margin-top: 1rem; font-size: clamp(1.75rem, 3.5vw, 2.5rem); font-weight: 900; letter-spacing: -.03em; line-height: 1.15; color: #020617; }
.section-sub { margin-top: 1rem; font-size: 1.05rem; line-height: 1.75; color: #475569; }
.feature { border-radius: 1.25rem; border: 1px solid #e2e8f0; background: #fff; padding: 1.5rem; transition: .25s; }
.feature:hover { border-color: #a7f3d0; box-shadow: 0 18px 40px -18px rgba(5,150,105,.35); transform: translateY(-3px); }
.feature-icon { display: flex; height: 2.75rem; width: 2.75rem; align-items: center; justify-content: center; border-radius: .9rem; background: linear-gradient(135deg, #10b981, #0d9488); color: #fff; box-shadow: 0 8px 18px rgba(16,185,129,.3); }
.type-card { border-radius: 1.5rem; border: 1px solid #e2e8f0; background: #fff; padding: 1.5rem; transition: .25s; }
.type-card:hover { box-shadow: 0 18px 40px -20px rgba(15,23,42,.25); transform: translateY(-2px); }
.float-card { position: absolute; display: flex; align-items: center; gap: .7rem; border-radius: 1rem; border: 1px solid #e2e8f0; background: #fff; padding: .65rem .9rem; box-shadow: 0 18px 40px -12px rgba(15,23,42,.25); animation: bob 4s ease-in-out infinite; }
.float-card:nth-of-type(3) { animation-delay: 2s; }
@keyframes bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
.store-badge { display: inline-flex; align-items: center; gap: .7rem; border-radius: .9rem; border: 1px solid rgba(255,255,255,.18); background: #000; padding: .6rem 1.1rem; }
.phone { position: absolute; width: 200px; border-radius: 2.2rem; padding: 7px; background: linear-gradient(145deg, #334155, #0f172a); box-shadow: 0 40px 80px rgba(0,0,0,.55), inset 0 0 0 1px rgba(255,255,255,.08); }
.phone-screen { position: relative; min-height: 380px; overflow: hidden; border-radius: 1.8rem; background: #fff; padding: 1.6rem .85rem .9rem; }
.phone-center { z-index: 3; transform: translateY(-10px); }
.phone-left { z-index: 2; transform: translateX(-62%) rotate(-8deg) scale(.88); opacity: .95; }
.phone-right { z-index: 2; transform: translateX(62%) rotate(8deg) scale(.88); opacity: .95; }
.notch { position: absolute; left: 50%; top: 8px; height: 16px; width: 64px; transform: translateX(-50%); border-radius: 999px; background: #0f172a; }
.status { display: flex; justify-content: space-between; font-size: 9px; font-weight: 700; color: #0f172a; margin-top: 6px; }
.map { position: relative; height: 92px; border-radius: .8rem; background: linear-gradient(135deg, #d1fae5 25%, #ecfdf5 25%, #ecfdf5 50%, #d1fae5 50%, #d1fae5 75%, #ecfdf5 75%); background-size: 22px 22px; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #f43f5e; }
.plan { position: relative; display: flex; flex-direction: column; border-radius: 1.5rem; border: 1px solid #e2e8f0; background: #fff; padding: 2rem; transition: .25s; }
.plan:hover { box-shadow: 0 24px 50px -24px rgba(15,23,42,.3); }
.plan-pop { border: 0; background: linear-gradient(160deg, #059669, #0f766e); box-shadow: 0 30px 60px -20px rgba(5,150,105,.5); transform: translateY(-8px); }
.plan-tag { position: absolute; right: 1.25rem; top: 1.25rem; border-radius: 999px; background: #fbbf24; padding: .25rem .7rem; font-size: .68rem; font-weight: 900; text-transform: uppercase; letter-spacing: .06em; color: #0f172a; }
.faq { border-radius: 1rem; border: 1px solid #e2e8f0; background: #fff; padding: 1.1rem 1.3rem; }
.faq summary { display: flex; cursor: pointer; list-style: none; align-items: center; justify-content: space-between; gap: 1rem; font-weight: 800; color: #0f172a; }
.faq summary::-webkit-details-marker { display: none; }
@media (max-width: 640px) { .phone { width: 160px; } .phone-screen { min-height: 320px; } .phone-left { transform: translateX(-48%) rotate(-8deg) scale(.82); } .phone-right { transform: translateX(48%) rotate(8deg) scale(.82); } .float-card { display: none; } }
@media (max-width: 1023px) { .plan-pop { transform: none; } }
</style>
