<template>
  <LandingLayout @open-login="showLogin = true">
    <section class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/70 to-white">
      <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-600">Legal</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">{{ doc.title }}</h1>
        <p class="mt-3 text-sm text-slate-500">Last updated: {{ SITE.legalUpdated }}</p>
        <div class="mt-5 flex gap-2 text-sm">
          <RouterLink to="/privacy" class="tab" :class="{ on: page === 'privacy' }">Privacy Policy</RouterLink>
          <RouterLink to="/terms" class="tab" :class="{ on: page === 'terms' }">Terms &amp; Conditions</RouterLink>
        </div>
      </div>
    </section>

    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
      <p class="text-[15px] leading-7 text-slate-600">{{ doc.intro }}</p>
      <section v-for="(sec, i) in doc.sections" :key="sec.h" class="mt-9">
        <h2 class="text-lg font-extrabold text-slate-900">{{ i + 1 }}. {{ sec.h }}</h2>
        <p v-for="(para, j) in sec.p" :key="j" class="mt-3 text-[15px] leading-7 text-slate-600">{{ para }}</p>
        <ul v-if="sec.list" class="mt-3 space-y-2">
          <li v-for="li in sec.list" :key="li" class="flex gap-2.5 text-[15px] leading-7 text-slate-600">
            <i class="fa-solid fa-circle-check mt-1.5 text-sm text-emerald-500"></i><span>{{ li }}</span>
          </li>
        </ul>
      </section>

      <div class="mt-12 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-6">
        <h2 class="text-base font-extrabold text-slate-900">Questions?</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">
          Contact us about this {{ page === 'privacy' ? 'policy' : 'agreement' }}<template v-if="contactLine">: {{ contactLine }}</template><template v-else> through your account manager or the contact details on our website</template>.
        </p>
      </div>
    </article>

    <LoginModal :show="showLogin" @close="showLogin = false" />
  </LandingLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import LandingLayout from '@/components/layouts/LandingLayout.vue';
import LoginModal from '@/components/auth/LoginModal.vue';
import { SITE } from '@/config/site';

const props = defineProps<{ page: 'privacy' | 'terms' }>();
const showLogin = ref(false);
const n = SITE.name;
const contactLine = [SITE.email, SITE.phone].filter(Boolean).join(' · ');

type Doc = { title: string; intro: string; sections: { h: string; p: string[]; list?: string[] }[] };

const privacy: Doc = {
  title: 'Privacy Policy',
  intro: `This policy explains what information ${n} ("we", "us") collects when businesses and their staff use our point-of-sale and business management software, how we use it, and the choices you have. By using ${n} you agree to this policy.`,
  sections: [
    {
      h: 'Who this applies to',
      p: [`${n} is used by businesses ("customers") such as restaurants and shops, and by the people they authorise ("users"), for example owners, managers, cashiers, waiters, kitchen staff and riders. Each business controls the data it enters about its own customers, suppliers and staff; we process that data on the business's behalf.`],
    },
    {
      h: 'Information we collect',
      p: ['We collect only what is needed to run the service:'],
      list: [
        'Account details: name, email address, username, phone number and an encrypted (hashed) password.',
        'Business data you enter: shop details, products and menu, sales and orders, purchases, expenses, stock, customer and supplier records, credit (udhaar) balances.',
        'Staff records you enter: staff type, contact details, attendance, salary, advances and deductions.',
        'Technical data: device and browser type, IP address, log-in times and error logs, used for security and to fix problems.',
      ],
    },
    {
      h: 'How we use information',
      list: [
        'To provide the service: process sales, print bills and kitchen tickets, keep stock and accounts, and produce reports.',
        'To secure accounts, apply roles and permissions, and prevent misuse.',
        'To provide support, fix errors and improve the software.',
        'To contact you about your account, billing, updates and important notices.',
      ],
      p: ['We do not sell your data, and we do not use your business data for advertising.'],
    },
    {
      h: 'Sharing',
      p: ['We share information only when necessary:'],
      list: [
        'With service providers that host or back up the system for us, under confidentiality obligations.',
        'With tax authorities or payment providers only when the business enables such an integration.',
        'When required by law, a court order, or to protect the rights and safety of our users or the public.',
      ],
    },
    {
      h: 'Storage, offline installations and security',
      p: [
        'Data is stored on secured servers. Where a business uses a local (in-shop) installation, its data is stored on that business\'s own computer and copied to our servers only when backup or sync is turned on.',
        'We use encrypted connections, hashed passwords, per-shop data separation and role-based access. No system is completely secure, so please keep passwords private and give each staff member only the permissions they need.',
      ],
    },
    {
      h: 'Retention and deletion',
      p: ['We keep business data for as long as the account is active. When an account is closed, the business can ask us for an export of its data; we then delete or anonymise it within a reasonable period, unless the law requires us to keep it longer.'],
    },
    {
      h: 'Your choices',
      list: [
        'Business owners can view, correct, export or delete records inside the app.',
        'Users can ask their business owner, or us, to correct their account details.',
        'You can ask us what personal information we hold about you.',
      ],
      p: [],
    },
    {
      h: 'Mobile apps',
      p: ['Our staff and owner mobile apps follow this same policy. A rider app may use the device location only while a delivery is active and only if the rider allows it.'],
    },
    {
      h: 'Changes',
      p: ['We may update this policy from time to time. The "last updated" date above shows the latest version; significant changes will be announced inside the app.'],
    },
  ],
};

const terms: Doc = {
  title: 'Terms & Conditions',
  intro: `These terms are an agreement between ${n} and the business that uses the software ("you"). By creating an account or using ${n} you accept them. If you use ${n} on behalf of a business, you confirm you are allowed to accept these terms for it.`,
  sections: [
    {
      h: 'The service',
      p: [`${n} provides point-of-sale, inventory, accounting, staff and reporting tools, delivered online and, where agreed, as a local installation. Features may vary by business type and plan, and we may improve or change features over time.`],
    },
    {
      h: 'Accounts and access',
      list: [
        'You are responsible for the users you create, their roles and permissions, and keeping passwords confidential.',
        'Tell us promptly if you think an account has been misused.',
        'We may suspend access that threatens the security or stability of the service.',
      ],
      p: [],
    },
    {
      h: 'Fees and payment',
      p: ['Subscription, setup and support fees are as agreed in your quotation or invoice. Unpaid fees may lead to suspension after reasonable notice. Fees already paid are non-refundable unless agreed otherwise in writing.'],
    },
    {
      h: 'Your data',
      p: [
        'You own the data you enter. You give us permission to store and process it only to provide the service, as described in our Privacy Policy.',
        'You are responsible for the accuracy of your records, prices, taxes and for meeting legal requirements that apply to your business, including tax invoicing.',
      ],
    },
    {
      h: 'Acceptable use',
      p: ['You agree not to:'],
      list: [
        'use the service for anything unlawful or fraudulent;',
        'try to access other businesses\' data, or test, break or overload the system;',
        'copy, resell or reverse-engineer the software without our written permission.',
      ],
    },
    {
      h: 'Hardware, internet and local installations',
      p: ['Printers, computers, tablets, networks and internet connections are your responsibility unless supplied by us under a separate agreement. For local installations, you are responsible for power backup (UPS) and for keeping the computer safe; we recommend leaving automatic backups switched on.'],
    },
    {
      h: 'Availability and support',
      p: ['We work to keep the service available and to fix problems quickly, but we do not guarantee it will be uninterrupted or error-free. Planned maintenance will be announced where possible. Support is provided through the channels in your agreement.'],
    },
    {
      h: 'Limitation of liability',
      p: [`To the extent the law allows, ${n} is not liable for indirect losses such as lost profit, lost business or lost data caused by events outside our reasonable control. Our total liability for any claim is limited to the fees you paid us in the three months before the claim.`],
    },
    {
      h: 'Ending the agreement',
      p: ['You may stop using the service at any time. We may end the agreement for a serious breach of these terms or for non-payment, after notice. On ending, you may request an export of your data within 30 days.'],
    },
    {
      h: 'Governing law',
      p: [`These terms are governed by the laws of ${SITE.country}. Disputes will first be discussed in good faith; if not resolved, they will be handled by the competent courts of ${SITE.country}.`],
    },
    {
      h: 'Changes to these terms',
      p: ['We may update these terms. Continued use after an update means you accept the new version; significant changes will be announced inside the app.'],
    },
  ],
};

const doc = computed(() => (props.page === 'terms' ? terms : privacy));
</script>

<style scoped>
.tab { padding: 6px 14px; border-radius: 999px; border: 1px solid rgb(226 232 240); font-weight: 700; color: rgb(71 85 105); background: #fff; }
.tab.on { background: rgb(5 150 105); border-color: rgb(5 150 105); color: #fff; }
</style>
