// Public website details, in one place. Fill in the contact fields before going live:
// empty fields are simply hidden on the landing page and legal pages.
export const SITE = {
  name: 'EasySalePoints',
  tagline: 'POS & business management for restaurants and shops',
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
