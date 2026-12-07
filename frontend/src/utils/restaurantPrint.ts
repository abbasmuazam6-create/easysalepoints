/**
 * Restaurant printing: customer bill and kitchen order ticket (KOT).
 *
 * Uses the browser print dialog with an 80mm / 58mm receipt layout, which works
 * with any thermal printer installed in Windows. Each copy is printed on its own
 * page (cut), and reprints are marked "DUPLICATE".
 */
import type { RestaurantOrder, RestaurantSettings, RestaurantShopInfo } from '@/api/restaurant';
import { ORDER_TYPE_LABELS, paymentLabel, CREDIT_METHOD } from '@/api/restaurant';

const esc = (v: any) =>
  String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c] as string));

const num = (v: any) => {
  const n = Number(v || 0);
  return n.toLocaleString('en-PK', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
};

const qty = (v: any) => {
  const n = Number(v || 0);
  return Number.isInteger(n) ? String(n) : n.toFixed(3).replace(/0+$/, '').replace(/\.$/, '');
};

function itemName(it: { name: string; name_ur?: string | null }, lang: string): string {
  if (lang === 'ur' && it.name_ur) return `<span class="ur">${esc(it.name_ur)}</span>`;
  if (lang === 'both' && it.name_ur) return `${esc(it.name)}<br><span class="ur">${esc(it.name_ur)}</span>`;
  return esc(it.name);
}

function baseCss(width: number): string {
  const w = width === 58 ? '54mm' : '76mm';
  return `
    @page { margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Courier New', monospace; color: #000; }
    .ticket { width: ${w}; padding: 2mm 1mm 4mm; font-size: 12px; line-height: 1.3; page-break-after: always; }
    .ticket:last-child { page-break-after: auto; }
    .c { text-align: center; } .r { text-align: right; } .b { font-weight: 700; }
    .shop { font-size: 16px; font-weight: 700; }
    .token { font-size: 34px; font-weight: 900; letter-spacing: 1px; border: 2px solid #000; margin: 4px auto; padding: 2px 6px; display: inline-block; }
    .tag { font-size: 14px; font-weight: 800; border: 1px dashed #000; padding: 1px 4px; display: inline-block; margin: 2px 0; }
    .dup { font-size: 16px; font-weight: 900; border: 2px solid #000; padding: 1px 6px; display: inline-block; margin: 3px 0; }
    hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 1px 0; }
    .ur { font-family: 'Jameel Noori Nastaleeq', 'Noto Nastaliq Urdu', 'Noto Naskh Arabic', serif; direction: rtl; font-size: 14px; }
    .kot-item { font-size: 16px; font-weight: 700; }
    .note { font-size: 12px; font-style: italic; }
    .grand { font-size: 16px; font-weight: 900; }
    img.logo { max-width: 40mm; max-height: 18mm; }
  `;
}

function receiptHtml(
  order: RestaurantOrder,
  settings: RestaurantSettings,
  shop: RestaurantShopInfo,
  opts: { duplicate: boolean; copyNo: number; copies: number; logoUrl?: string | null }
): string {
  const cur = settings.currency || 'Rs';
  const lang = settings.receipt_language || 'en';
  const lines = order.items
    .map(
      (it) => `<tr><td>${itemName(it, lang)}${it.notes ? `<div class="note">* ${esc(it.notes)}</div>` : ''}</td>
        <td class="r">${qty(it.quantity)} x ${num(it.unit_price)}</td>
        <td class="r b">${num(it.line_total)}</td></tr>`
    )
    .join('');

  const row = (label: string, value: any, cls = '') =>
    `<tr class="${cls}"><td>${label}</td><td class="r">${cur} ${num(value)}</td></tr>`;

  const paid = order.status === 'paid';
  const method = paymentLabel(order.payment_method, settings);
  const credit = order.payment_method === CREDIT_METHOD;

  return `<div class="ticket">
    <div class="c">
      ${settings.show_logo_on_receipt && opts.logoUrl ? `<img class="logo" src="${esc(opts.logoUrl)}" onerror="this.style.display='none'"><br>` : ''}
      <div class="shop">${esc(shop.name)}</div>
      ${shop.address ? `<div>${esc(shop.address)}</div>` : ''}
      ${shop.phone ? `<div>Ph: ${esc(shop.phone)}</div>` : ''}
      ${settings.receipt_header ? `<div>${esc(settings.receipt_header)}</div>` : ''}
      ${opts.duplicate ? '<div class="dup">DUPLICATE</div>' : ''}
      <div>TOKEN</div>
      <div class="token">${esc(order.token_label)}</div>
      <div class="tag">${esc(ORDER_TYPE_LABELS[order.order_type] || order.order_type)}${order.table_label ? ' - ' + esc(order.table_label) : ''}</div>
    </div>
    <hr>
    <div>Bill: ${esc(order.order_no)}</div>
    <div>Date: ${new Date(order.created_at).toLocaleString('en-PK')}</div>
    ${order.user?.name ? `<div>Cashier: ${esc(order.user.name)}</div>` : ''}
    ${order.customer_name ? `<div>Customer: ${esc(order.customer_name)}</div>` : ''}
    ${order.customer_phone ? `<div>Phone: ${esc(order.customer_phone)}</div>` : ''}
    ${order.customer_address ? `<div>Address: ${esc(order.customer_address)}</div>` : ''}
    <hr>
    <table>${lines}</table>
    <hr>
    <table>
      ${row('Subtotal', order.subtotal)}
      ${Number(order.discount_amount) > 0 ? row('Discount', -Number(order.discount_amount)) : ''}
      ${Number(order.service_charge_amount) > 0 ? row(`Service (${num(order.service_charge_percent)}%)`, order.service_charge_amount) : ''}
      ${Number(order.tax_amount) > 0 ? row(`${esc(settings.tax_label || 'Tax')} (${num(order.tax_percent)}%)`, order.tax_amount) : ''}
      ${Number(order.delivery_fee) > 0 ? row('Delivery', order.delivery_fee) : ''}
      ${row('TOTAL', order.total, 'grand')}
      ${paid && !credit ? row(`Paid (${esc(method)})`, Number(order.paid_amount) + Number(order.change_amount)) : ''}
      ${credit ? row('On khata (udhaar)', order.total) : ''}
      ${paid && Number(order.change_amount) > 0 ? row('Change', order.change_amount) : ''}
    </table>
    ${paid && order.payment_reference ? `<div>${credit ? 'Khata bill' : 'Ref'}: ${esc(order.payment_reference)}</div>` : ''}
    ${!paid && order.status !== 'cancelled' ? '<div class="c b">*** UNPAID ***</div>' : ''}
    ${order.status === 'cancelled' ? '<div class="c b">*** CANCELLED ***</div>' : ''}
    ${!paid && settings.payment_qr_text ? `<hr><div class="c">${esc(settings.payment_qr_text)}</div>` : ''}
    <hr>
    ${settings.receipt_footer ? `<div class="c">${esc(settings.receipt_footer)}</div>` : ''}
    ${opts.copies > 1 ? `<div class="c" style="font-size:10px">Copy ${opts.copyNo} of ${opts.copies}</div>` : ''}
  </div>`;
}

function kotHtml(order: RestaurantOrder, settings: RestaurantSettings, opts: { duplicate: boolean }): string {
  const lang = settings.receipt_language === 'en' ? 'en' : 'both';
  const round = Number(order.kitchen_round || 1);
  const lines = order.items
    .map((it) => {
      const done = Math.min(Number(it.done_quantity || 0), Number(it.quantity));
      const fresh = Math.round((Number(it.quantity) - done) * 1000) / 1000;
      const name = `${itemName(it, lang)}${it.unit && it.unit !== 'plate' ? ` <span style="font-size:12px">(${esc(it.unit)})</span>` : ''}`;
      const note = it.notes ? `<div class="note">* ${esc(it.notes)}</div>` : '';
      let out = '';
      if (fresh > 0) out += `<tr><td class="kot-item" style="width:18%">${qty(fresh)}</td><td class="kot-item">${round > 1 ? '<b>NEW</b> ' : ''}${name}${note}</td></tr>`;
      if (done > 0) out += `<tr><td style="width:18%;text-decoration:line-through;color:#555">${qty(done)}</td><td style="text-decoration:line-through;color:#555">${name} (done)</td></tr>`;
      return out;
    })
    .join('');

  return `<div class="ticket">
    <div class="c">
      <div class="b" style="font-size:16px">KITCHEN ORDER (KOT)</div>
      ${Number(order.kitchen_round || 1) > 1 ? `<div class="dup">ADD-ON #${Number(order.kitchen_round) - 1}</div>` : ''}
      ${opts.duplicate ? '<div class="dup">REPRINT</div>' : ''}
      <div class="token">${esc(order.token_label)}</div>
      <div class="tag">${esc(ORDER_TYPE_LABELS[order.order_type] || order.order_type)}${order.table_label ? ' - ' + esc(order.table_label) : ''}</div>
    </div>
    <div>${new Date().toLocaleString('en-PK')}</div>
    <hr>
    <table>${lines}</table>
    ${order.notes ? `<hr><div class="b">Note: ${esc(order.notes)}</div>` : ''}
    <hr>
  </div>`;
}

/**
 * Thermal printers use roll paper: set the page to exactly the bill's height,
 * otherwise the browser uses the printer's default paper length (e.g. 297 mm)
 * and feeds blank paper after the bill. Every copy is one page of this size.
 */
function fitPaperToBill(doc: Document, width: number): void {
  const mm = (px: number) => Math.max(40, Math.ceil((px * 25.4) / 96) + 2); // px -> mm, a little space before the cut
  const tickets = Array.from(doc.querySelectorAll<HTMLElement>('.ticket'));
  const heights = tickets.map((t) => mm(t.getBoundingClientRect().height));
  // Default page = tallest ticket; each ticket also gets its own named page (bill and KOT differ in length)
  let css = `@page { size: ${width}mm ${Math.max(40, ...heights)}mm; margin: 0; }`;
  tickets.forEach((t, i) => {
    css += ` @page t${i} { size: ${width}mm ${heights[i]}mm; margin: 0; }`;
    t.style.setProperty('page', `t${i}`);
  });
  const style = doc.createElement('style');
  style.textContent = css;
  doc.head.appendChild(style);
}

function printHtml(body: string, width: number, title: string): void {
  const iframe = document.createElement('iframe');
  // Off-screen but with real width, so the bill can be measured before printing
  iframe.style.position = 'fixed';
  iframe.style.left = '-10000px';
  iframe.style.top = '0';
  iframe.style.width = `${width}mm`;
  iframe.style.height = '10px';
  iframe.style.border = '0';
  document.body.appendChild(iframe);

  const doc = iframe.contentWindow?.document;
  if (!doc) return;
  doc.open();
  doc.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>${esc(title)}</title><style>${baseCss(width)}</style></head><body>${body}</body></html>`);
  doc.close();

  const go = () => {
    try {
      fitPaperToBill(doc, width);
      iframe.contentWindow?.focus();
      iframe.contentWindow?.print();
    } finally {
      setTimeout(() => iframe.remove(), 1500);
    }
  };

  // Wait for the logo image (if any) before printing
  const imgs = Array.from(doc.images);
  if (imgs.length === 0) {
    setTimeout(go, 50);
  } else {
    let left = imgs.length;
    const done = () => (--left <= 0 ? go() : null);
    imgs.forEach((img) => (img.complete ? done() : ((img.onload = done), (img.onerror = done))));
    setTimeout(() => left > 0 && ((left = 0), go()), 2000);
  }
}

export function printReceipt(
  order: RestaurantOrder,
  settings: RestaurantSettings,
  shop: RestaurantShopInfo,
  copies: number,
  duplicate: boolean,
  logoUrl?: string | null
): void {
  const n = Math.max(1, Math.min(3, Math.round(copies || 1)));
  const body = Array.from({ length: n }, (_, i) =>
    receiptHtml(order, settings, shop, { duplicate, copyNo: i + 1, copies: n, logoUrl })
  ).join('');
  printHtml(body, settings.paper_width_mm || 80, `Bill ${order.token_label}`);
}

export function printKot(order: RestaurantOrder, settings: RestaurantSettings, copies: number, duplicate: boolean): void {
  const n = Math.max(1, Math.min(3, Math.round(copies || 1)));
  const body = Array.from({ length: n }, () => kotHtml(order, settings, { duplicate })).join('');
  printHtml(body, settings.paper_width_mm || 80, `KOT ${order.token_label}`);
}

/** KOT + bill in ONE print job (one dialog), e.g. when an order is paid at the counter. */
export function printKotAndReceipt(
  order: RestaurantOrder,
  settings: RestaurantSettings,
  shop: RestaurantShopInfo,
  kotCopies: number,
  receiptCopies: number,
  logoUrl?: string | null
): void {
  const k = Math.max(0, Math.min(3, Math.round(kotCopies || 0)));
  const r = Math.max(0, Math.min(3, Math.round(receiptCopies || 0)));
  const parts = [
    ...Array.from({ length: k }, () => kotHtml(order, settings, { duplicate: false })),
    ...Array.from({ length: r }, (_, i) =>
      receiptHtml(order, settings, shop, { duplicate: false, copyNo: i + 1, copies: r, logoUrl })
    ),
  ];
  if (parts.length) printHtml(parts.join(''), settings.paper_width_mm || 80, `Token ${order.token_label}`);
}
