// Public website details, in one place. Fill in the contact fields before going live:
// empty fields are simply hidden on the landing page and legal pages.
export const SITE = {
  name: 'EasySalePoints',
  tagline: 'POS & business management for shops and restaurants',
  country: 'Pakistan',
  email: '',          // e.g. 'support@easysalepoints.com'
  phone: '',          // e.g. '+92 300 1234567'
  whatsapp: '',       // digits only with country code, e.g. '923001234567'
  address: '',
  legalUpdated: '6 December 2026',
};

/** Where "Book a demo" goes: WhatsApp if set, otherwise email, otherwise null (caller falls back). */
export function demoLink(): string | null {
  const msg = encodeURIComponent(`Hi, I would like a demo of ${SITE.name}.`);
  if (SITE.whatsapp) return `https://wa.me/${SITE.whatsapp}?text=${msg}`;
  if (SITE.email) return `mailto:${SITE.email}?subject=${encodeURIComponent(SITE.name + ' demo')}`;
  return null;
}

/** Pricing plans shown on the landing page (monthly, PKR). Edit prices and features here. */
export const PLANS = [
  {
    name: 'Starter',
    price: 3000,
    blurb: 'For a single shop getting started.',
    popular: false,
    features: [
      '1 shop, up to 3 users',
      'POS & billing with thermal printing',
      'Products & stock',
      'Customers & udhaar / khata',
      'Suppliers & purchases',
      'Expenses & day-end cash',
      'Daily sales reports',
      'WhatsApp support',
    ],
  },
  {
    name: 'Business',
    price: 5500,
    blurb: 'For busy shops and restaurants with staff.',
    popular: true,
    features: [
      'Everything in Starter',
      '1 shop, up to 10 users',
      'Roles & permissions for each staff member',
      'Restaurant: tables, kitchen screen & KOT',
      'Recipes with automatic stock deduction',
      'Staff attendance, advances & salaries',
      'Profit & loss and A–Z business report',
      'PDF reports with your letterhead',
      'Priority support',
    ],
  },
  {
    name: 'Pro',
    price: 9000,
    blurb: 'For owners running several branches.',
    popular: false,
    features: [
      'Everything in Business',
      'Up to 3 shops / branches, unlimited users',
      'Owner dashboard across all branches',
      'Daily cloud backup',
      'On-site setup & staff training',
      'In-shop offline installation (coming soon)',
      'Owner, waiter & rider apps (coming soon)',
      'Dedicated support contact',
    ],
  },
];
