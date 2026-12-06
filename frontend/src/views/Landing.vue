<template>
  <LandingLayout @open-login="showLogin = true">
    <!-- ================= HERO ================= -->
    <section class="relative overflow-hidden bg-gradient-to-b from-emerald-50/80 via-white to-white">
      <div class="pointer-events-none absolute -right-40 -top-40 h-[560px] w-[560px] rounded-full bg-emerald-300/25 blur-[120px]"></div>
      <div class="pointer-events-none absolute -left-40 top-60 h-[420px] w-[420px] rounded-full bg-amber-200/30 blur-[120px]"></div>

      <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pb-28 lg:pt-20">
        <div>
          <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-sm">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span> New: complete Restaurant POS
          </span>
          <h1 class="mt-6 text-4xl font-black leading-[1.05] tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
            Run your restaurant <span class="bg-gradient-to-r from-emerald-600 to-teal-500 bg-clip-text text-transparent">without the chaos.</span>
          </h1>
          <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">
            Orders, kitchen, tables, udhaar, stock, staff and day-end cash in one simple system.
            Also built for feed &amp; fodder, auto parts and retail shops.
          </p>
          <div class="mt-8 flex flex-wrap gap-3">
            <button class="cta-primary" @click="bookDemo"><i class="fa-solid fa-calendar-check"></i> Book a free demo</button>
            <button class="cta-secondary" @click="showLogin = true"><i class="fa-solid fa-arrow-right-to-bracket"></i> Sign in</button>
          </div>
          <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-slate-600">
            <span v-for="t in trust" :key="t"><i class="fa-solid fa-circle-check mr-1.5 text-emerald-500"></i>{{ t }}</span>
          </div>
        </div>

        <!-- Product mock (pure HTML, no screenshot needed) -->
        <div class="relative">
          <div class="mock rounded-3xl border border-slate-200 bg-white p-3 shadow-2xl shadow-emerald-900/10">
            <div class="flex items-center gap-1.5 px-2 pb-3">
              <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span><span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
              <span class="ml-3 text-[11px] font-bold text-slate-400">POS · Dine-in · Table 4</span>
            </div>
            <div class="grid grid-cols-5 gap-3">
              <div class="col-span-3 grid grid-cols-2 gap-2">
                <div v-for="m in mockMenu" :key="m.n" class="rounded-xl border border-slate-100 bg-slate-50 p-2.5">
                  <div class="flex h-12 items-center justify-center rounded-lg text-xl" :class="m.bg"><i :class="m.i"></i></div>
                  <div class="mt-2 truncate text-[11px] font-bold text-slate-800">{{ m.n }}</div>
                  <div class="text-[11px] font-black text-emerald-600">Rs {{ m.p }}</div>
                </div>
              </div>
              <div class="col-span-2 flex flex-col rounded-2xl bg-slate-900 p-3 text-white">
                <div class="flex items-center justify-between text-[11px]"><b>Order #A-27</b><span class="rounded bg-amber-400 px-1.5 text-[10px] font-black text-slate-900">Token 27</span></div>
                <div class="mt-3 flex-1 space-y-2 text-[11px]">
                  <div v-for="c in mockCart" :key="c.n" class="flex justify-between"><span class="text-slate-300">{{ c.q }}× {{ c.n }}</span><b>{{ c.t }}</b></div>
                </div>
                <div class="mt-3 border-t border-white/10 pt-2 text-[11px] text-slate-300">Total</div>
                <div class="text-xl font-black">Rs 3,860</div>
                <div class="mt-2 grid grid-cols-2 gap-1.5 text-[10px] font-bold">
                  <span class="rounded-lg bg-white/10 py-1.5 text-center">Send KOT</span>
                  <span class="rounded-lg bg-emerald-500 py-1.5 text-center">Pay</span>
                </div>
              </div>
            </div>
          </div>
          <div class="float-card -left-4 bottom-10 sm:-left-8">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600"><i class="fa-solid fa-bell-concierge"></i></span>
            <div><div class="text-xs font-black text-slate-900">Order ready!</div><div class="text-[11px] text-slate-500">Token 24 · Table 2</div></div>
          </div>
          <div class="float-card -right-2 -top-5 sm:-right-6">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-600"><i class="fa-solid fa-chart-line"></i></span>
            <div><div class="text-xs font-black text-slate-900">Today's sales</div><div class="text-[11px] text-slate-500">Live on your dashboard</div></div>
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
    <section id="restaurant" class="scroll-mt-20 bg-white py-20 lg:py-24">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
          <span class="eyebrow"><i class="fa-solid fa-utensils"></i> For restaurants</span>
          <h2 class="section-title">Everything from first order to day-end cash</h2>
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

        <div class="mt-14 grid gap-5 lg:grid-cols-3">
          <!-- Featured: Restaurant -->
          <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-700 p-8 text-white shadow-xl shadow-emerald-900/20 lg:row-span-2">
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10"></div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-slate-900"><i class="fa-solid fa-star"></i> Most complete</span>
            <div class="mt-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-2xl"><i class="fa-solid fa-utensils"></i></div>
            <h3 class="mt-5 text-2xl font-black">Restaurants &amp; cafés</h3>
            <p class="mt-2 text-sm leading-6 text-emerald-50">Dine-in, takeaway and delivery with tables, tokens and a kitchen screen.</p>
            <ul class="mt-6 space-y-2.5 text-sm font-semibold">
              <li v-for="x in restaurantList" :key="x"><i class="fa-solid fa-check mr-2 text-amber-300"></i>{{ x }}</li>
            </ul>
            <button class="mt-8 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-black text-emerald-700 transition hover:bg-emerald-50" @click="bookDemo">
              See it in action <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
          </div>

          <div v-for="t in shopTypes" :key="t.name" class="type-card">
            <div class="flex items-start justify-between">
              <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-xl" :class="t.color"><i :class="t.icon"></i></span>
              <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wider" :class="t.live ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">{{ t.live ? 'Live' : 'On request' }}</span>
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
    <section id="apps" class="scroll-mt-20 overflow-hidden bg-slate-950 py-20 text-white lg:py-24">
      <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div>
          <span class="eyebrow eyebrow-dark"><i class="fa-solid fa-mobile-screen"></i> Mobile apps</span>
          <h2 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">Your business in your pocket</h2>
          <p class="mt-4 text-lg leading-8 text-slate-400">Android and iPhone apps for the people who are not at the counter.</p>
          <div class="mt-8 space-y-4">
            <div v-for="a in apps" :key="a.t" class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-4">
              <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-400"><i :class="a.i"></i></span>
              <div>
                <h3 class="font-extrabold">{{ a.t }}</h3>
                <p class="mt-0.5 text-sm leading-6 text-slate-400">{{ a.d }}</p>
              </div>
            </div>
          </div>
          <div class="mt-8 flex flex-wrap gap-3">
            <div class="store-badge"><i class="fa-brands fa-google-play text-xl"></i><div><div class="text-[10px] text-slate-400">Coming soon on</div><div class="text-sm font-bold">Google Play</div></div></div>
            <div class="store-badge"><i class="fa-brands fa-apple text-2xl"></i><div><div class="text-[10px] text-slate-400">Coming soon on</div><div class="text-sm font-bold">App Store</div></div></div>
          </div>
        </div>

        <!-- Phone mocks -->
        <div class="relative flex justify-center gap-6">
          <div class="phone translate-y-8">
            <div class="phone-screen">
              <div class="text-[10px] font-bold text-slate-400">Owner app</div>
              <div class="mt-1 text-sm font-black text-slate-900">Today</div>
              <div class="mt-3 rounded-xl bg-emerald-600 p-3 text-white">
                <div class="text-[10px] opacity-80">Sales</div><div class="text-lg font-black">Rs ●●●●●</div>
              </div>
              <div class="mt-2 grid grid-cols-2 gap-2">
                <div class="rounded-lg bg-slate-100 p-2"><div class="text-[9px] text-slate-500">Orders</div><div class="h-2.5 w-10 rounded bg-slate-300 mt-1"></div></div>
                <div class="rounded-lg bg-slate-100 p-2"><div class="text-[9px] text-slate-500">Expenses</div><div class="h-2.5 w-8 rounded bg-slate-300 mt-1"></div></div>
              </div>
              <div class="mt-3 flex h-16 items-end gap-1">
                <span v-for="(h, i) in [40, 65, 50, 80, 60, 95, 75]" :key="i" class="flex-1 rounded-t bg-emerald-400" :style="{ height: h + '%' }"></span>
              </div>
            </div>
          </div>
          <div class="phone -translate-y-4">
            <div class="phone-screen">
              <div class="text-[10px] font-bold text-slate-400">Rider app</div>
              <div class="mt-1 text-sm font-black text-slate-900">Delivery #D-14</div>
              <div class="mt-3 h-24 rounded-xl bg-[linear-gradient(135deg,#d1fae5_25%,#ecfdf5_25%,#ecfdf5_50%,#d1fae5_50%,#d1fae5_75%,#ecfdf5_75%)] bg-[length:22px_22px] relative">
                <i class="fa-solid fa-location-dot absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-2xl text-rose-500"></i>
              </div>
              <div class="mt-3 space-y-1.5">
                <div class="h-2.5 w-3/4 rounded bg-slate-200"></div>
                <div class="h-2.5 w-1/2 rounded bg-slate-200"></div>
              </div>
              <div class="mt-4 rounded-lg bg-emerald-600 py-2 text-center text-[11px] font-black text-white">Mark delivered</div>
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
          <h2 class="relative text-3xl font-black tracking-tight sm:text-4xl">Ready to see it in your restaurant?</h2>
          <p class="relative mx-auto mt-3 max-w-xl text-emerald-50">We set up your menu, tables, printers and staff with you, then train your team.</p>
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
import { demoLink } from '@/config/site';

const showLogin = ref(false);

function bookDemo() {
  const link = demoLink();
  if (link) window.open(link, '_blank', 'noopener');
  else showLogin.value = true;
}

const trust = ['Urdu & English menu', 'Prints bills & KOT', 'Cash, JazzCash, EasyPaisa, Raast, Card'];

const mockMenu = [
  { n: 'Chicken Karahi', p: '1,800', i: 'fa-solid fa-bowl-food', bg: 'bg-amber-100 text-amber-600' },
  { n: 'Seekh Kabab', p: '650', i: 'fa-solid fa-fire', bg: 'bg-rose-100 text-rose-500' },
  { n: 'Chicken Pulao', p: '550', i: 'fa-solid fa-bowl-rice', bg: 'bg-emerald-100 text-emerald-600' },
  { n: 'Naan', p: '40', i: 'fa-solid fa-bread-slice', bg: 'bg-orange-100 text-orange-500' },
];
const mockCart = [
  { q: 1, n: 'Chicken Karahi', t: '1,800' },
  { q: 2, n: 'Seekh Kabab', t: '1,300' },
  { q: 1, n: 'Chicken Pulao', t: '550' },
  { q: 4, n: 'Naan', t: '160' },
];

const highlights = [
  { v: '3', l: 'Order types' },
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

const restaurantList = ['Menu with photos & Urdu names', 'Tables, tokens & running orders', 'Kitchen display & KOT printing', 'Udhaar, expenses & day-end cash', 'Recipes, stock & wastage', 'Staff attendance & salaries'];

const shopTypes = [
  { name: 'Feed & Fodder', icon: 'fa-solid fa-wheat-awn', color: 'bg-amber-50 text-amber-600', live: true, desc: 'Sales, stock, customer credit and supplier bills for feed and fodder dealers.' },
  { name: 'Auto Parts', icon: 'fa-solid fa-gears', color: 'bg-sky-50 text-sky-600', live: true, desc: 'Fast counter sales, stock, workshop and customer credit, and supplier purchases.' },
  { name: 'Grocery & Retail', icon: 'fa-solid fa-basket-shopping', color: 'bg-violet-50 text-violet-600', live: false, desc: 'Quick checkout, stock levels and supplier purchases for everyday retail.' },
  { name: 'Pharmacy', icon: 'fa-solid fa-prescription-bottle-medical', color: 'bg-rose-50 text-rose-500', live: false, desc: 'Sales, purchases and stock, set up around your pharmacy on request.' },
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
.store-badge { display: inline-flex; align-items: center; gap: .7rem; border-radius: .8rem; border: 1px solid rgba(255,255,255,.15); background: rgba(255,255,255,.05); padding: .55rem 1rem; }
.phone { width: 190px; border-radius: 2rem; border: 6px solid #1e293b; background: #1e293b; box-shadow: 0 30px 60px rgba(0,0,0,.45); }
.phone-screen { min-height: 330px; border-radius: 1.5rem; background: #fff; padding: 1.4rem .9rem .9rem; }
.faq { border-radius: 1rem; border: 1px solid #e2e8f0; background: #fff; padding: 1.1rem 1.3rem; }
.faq summary { display: flex; cursor: pointer; list-style: none; align-items: center; justify-content: space-between; gap: 1rem; font-weight: 800; color: #0f172a; }
.faq summary::-webkit-details-marker { display: none; }
@media (max-width: 640px) { .phone { width: 150px; } .phone-screen { min-height: 280px; } .float-card { display: none; } }
</style>
