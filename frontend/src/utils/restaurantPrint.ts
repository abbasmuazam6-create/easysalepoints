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
  const narrow = width === 58;
  const w = narrow ? '48mm' : '72mm'; // the printer's printable width on 58 / 80 mm paper
  const f = (px: number) => `${narrow ? Math.round(px * 0.85) : px}px`; // smaller type on 58 mm paper
  // Thermal printers print pure black only: no grey, no colours. Black bands = inverted headings.
  return `
    @page { margin: 0; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { width: ${narrow ? 58 : 80}mm; }
    body { font-family: 'Segoe UI', Arial, Helvetica, sans-serif; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .ticket { width: ${w}; margin: 0 auto; padding: 3mm 1.5mm 3mm; font-size: ${f(12)}; line-height: 1.32; page-break-after: always; }
    .ticket:last-child { page-break-after: auto; }
    .num, .r { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .c { text-align: center; } .b { font-weight: 700; } .xb { font-weight: 900; }
    .sm { font-size: ${f(10.5)}; } .xs { font-size: ${f(9.5)}; }
    .ur { font-family: 'Jameel Noori Nastaleeq', 'Noto Nastaliq Urdu', 'Noto Naskh Arabic', serif; direction: rtl; unicode-bidi: embed; }
    img.logo { display: block; margin: 0 auto 2mm; max-width: 38mm; max-height: 18mm; object-fit: contain; }
    .shop { font-size: ${f(19)}; font-weight: 900; letter-spacing: .3px; text-transform: uppercase; line-height: 1.15; }
    .shop-sub { font-size: ${f(11)}; margin-top: 1px; }
    .band { background: #000; color: #fff; text-align: center; font-weight: 900; letter-spacing: 2px; text-transform: uppercase; padding: 3px 0; margin: 6px 0 5px; font-size: ${f(13)}; }
    .band.big { font-size: ${f(16)}; padding: 5px 0; }
    .stamp { border: 2px solid #000; text-align: center; font-weight: 900; letter-spacing: 1.5px; padding: 2px 0; margin: 5px 0; font-size: ${f(14)}; }
    .rule { border-top: 1px dashed #000; margin: 5px 0; }
    .rule2 { border-top: 2px solid #000; margin: 5px 0; }
    .meta { width: 100%; border-collapse: collapse; }
    .meta td { padding: 1px 0; vertical-align: top; }
    .meta td.k { white-space: nowrap; padding-right: 4px; }
    .meta td.v { font-weight: 700; text-align: right; }
    .tokenbox { display: flex; align-items: center; justify-content: space-between; gap: 6px; border: 2px solid #000; padding: 3px 6px; margin: 5px 0; }
    .tokenbox .t-l { font-size: ${f(10)}; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
    .tokenbox .t-v { font-size: ${f(30)}; font-weight: 900; line-height: 1; }
    .tokenbox .t-type { text-align: right; font-weight: 900; font-size: ${f(13)}; text-transform: uppercase; line-height: 1.15; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { font-size: ${f(10.5)}; text-transform: uppercase; letter-spacing: .5px; text-align: left; padding: 2px 0; border-bottom: 2px solid #000; }
    table.items th.num { text-align: right; }
    table.items td { padding: 3px 0; vertical-align: top; border-bottom: 1px dotted #000; }
    table.items tr:last-child td { border-bottom: 0; }
    .iname { font-weight: 700; }
    .inote { font-size: ${f(10.5)}; font-style: italic; }
    table.tot { width: 100%; border-collapse: collapse; }
    table.tot td { padding: 1.5px 0; }
    .grand { display: flex; justify-content: space-between; align-items: center; background: #000; color: #fff; padding: 5px 6px; margin: 5px 0; font-weight: 900; }
    .grand .g-l { font-size: ${f(14)}; letter-spacing: 1px; }
    .grand .g-v { font-size: ${f(20)}; font-variant-numeric: tabular-nums; }
    .thanks { font-size: ${f(13)}; font-weight: 800; margin-top: 4px; }
    /* KOT */
    .k-row { display: flex; gap: 6px; align-items: flex-start; padding: 4px 0; border-bottom: 1px dashed #000; }
    .k-row:last-child { border-bottom: 0; }
    .k-qty { min-width: 11mm; text-align: center; border: 2px solid #000; font-size: ${f(18)}; font-weight: 900; line-height: 1.2; padding: 0 2px; }
    .k-name { font-size: ${f(17)}; font-weight: 800; line-height: 1.2; }
    .k-name .ur { font-size: ${f(18)}; display: block; }
    .k-note { margin-top: 2px; font-size: ${f(13)}; font-weight: 800; font-style: italic; }
    .k-done { opacity: 1; }
    .k-done .k-qty { border-style: dashed; font-size: ${f(13)}; }
    .k-done .k-name { font-size: ${f(12)}; font-weight: 600; text-decoration: line-through; }
    .k-new { font-size: ${f(10)}; font-weight: 900; background: #000; color: #fff; padding: 0 3px; margin-right: 3px; vertical-align: middle; }
    .k-notes { border: 2px solid #000; padding: 4px 6px; font-size: ${f(14)}; font-weight: 800; margin-top: 5px; }

    /* LIGHT design: same layout, outlines instead of solid black, lighter weights (less ink, paper lasts longer) */
    .light .band { background: none; color: #000; border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: 700; letter-spacing: 3px; padding: 2px 0; }
    .light .band.big { font-size: ${f(15)}; border-width: 1.5px; }
    .light .shop { font-weight: 800; }
    .light .tokenbox { border: 1px solid #000; }
    .light .tokenbox .t-v { font-weight: 800; }
    .light .tokenbox .t-type { font-weight: 700; }
    .light .stamp { border: 1px dashed #000; font-weight: 700; letter-spacing: 1px; }
    .light .rule2 { border-top-width: 1px; }
    .light table.items th { border-bottom-width: 1px; font-weight: 700; }
    .light table.items td { border-bottom: 0; }
    .light .iname { font-weight: 600; }
    .light .grand { background: none; color: #000; border-top: 1px solid #000; border-bottom: 3px double #000; padding: 4px 0; font-weight: 800; }
    .light .grand .g-v { font-size: ${f(18)}; }
    .light .thanks { font-weight: 600; }
    .light .k-qty { border-width: 1px; font-weight: 800; }
    .light .k-name { font-weight: 700; }
    .light .k-new { background: none; color: #000; border: 1px solid #000; font-weight: 800; }
    .light .k-notes { border-width: 1px; font-weight: 700; }
  `;
}

const fmtDate = (d: Date) => d.toLocaleDateString('en-PK', { day: '2-digit', month: 'short', year: 'numeric' });
const fmtTime = (d: Date) => d.toLocaleTimeString('en-PK', { hour: '2-digit', minute: '2-digit' });
const typeText = (o: RestaurantOrder) => esc(ORDER_TYPE_LABELS[o.order_type] || o.order_type);


/** Payment lines on the bill: one method, or each part of a split / part-udhaar payment. */
function paymentBlock(order: RestaurantOrder, settings: RestaurantSettings, cur: string): string {
  const row = (label: string, value: any, bold = false) =>
    `<tr${bold ? ' class="b"' : ''}><td>${label}</td><td class="num">${num(value)}</td></tr>`;
  const lines = (order.payments || []).length
    ? (order.payments || []).map((p) => ({ method: p.method, amount: Number(p.amount), reference: p.reference || '' }))
    : [{ method: order.payment_method || '', amount: Number(order.total), reference: order.payment_reference || '' }];
  const credit = lines.filter((l) => l.method === CREDIT_METHOD).reduce((t, l) => t + l.amount, 0);
  const received = lines.filter((l) => l.method !== CREDIT_METHOD);
  let html = '';
  if (received.length) {
    html += '<table class="tot">';
    for (const l of received) {
      const tendered = l.method === 'cash' ? l.amount + Number(order.change_amount || 0) : l.amount;
      html += row(`Paid by ${esc(paymentLabel(l.method, settings))}`, tendered, true);
      if (l.reference) html += `<tr><td colspan="2" class="sm">Ref: ${esc(l.reference)}</td></tr>`;
    }
    if (Number(order.change_amount) > 0) html += row('Change returned', order.change_amount);
    html += '</table>';
  }
  if (credit > 0) {
    html += `<div class="stamp">${received.length ? 'BALANCE ' : ''}ON KHATA (UDHAAR) · ${esc(cur)} ${num(credit)}</div>`;
    if (order.customer_name || order.customer_phone) html += `<div class="sm c">${esc(order.customer_name || '')} ${esc(order.customer_phone || '')}</div>`;
  }
  return html;
}

/** "Fish counter F-012" etc. on the bill, so the customer can collect from each station. */
function stationTokensLine(order: RestaurantOrder, settings: RestaurantSettings): string {
  const tokens = (order as any).station_tokens || {};
  const list = Object.entries(tokens).map(([k, t]) => {
    const name = (settings.kitchen_stations || []).find((s) => s.key === k)?.name || k;
    return `${esc(name)} <b>${esc(String(t))}</b>`;
  });
  return list.length ? `<tr><td class="k">Also collect</td><td class="v">${list.join('<br>')}</td></tr>` : '';
}

function receiptHtml(
  order: RestaurantOrder,
  settings: RestaurantSettings,
  shop: RestaurantShopInfo,
  opts: { duplicate: boolean; copyNo: number; copies: number; logoUrl?: string | null }
): string {
  const cur = settings.currency || 'Rs';
  const lang = settings.receipt_language || 'en';
  const created = new Date(order.created_at);
  const paid = order.status === 'paid';
  const cancelled = order.status === 'cancelled';
  const credit = order.payment_method === CREDIT_METHOD;
  const itemCount = order.items.length;
  const qtyCount = order.items.reduce((t, it) => t + Number(it.quantity || 0), 0);

  const lines = order.items
    .map(
      (it) => `<tr>
        <td><div class="iname">${itemName(it, lang)}</div>${it.amount_entered ? `<div class="inote">${esc(settings.currency || 'Rs')} ${num(it.amount_entered)} worth</div>` : ''}${it.notes ? `<div class="inote">» ${esc(it.notes)}</div>` : ''}</td>
        <td class="num">${qty(it.quantity)}</td>
        <td class="num">${num(it.unit_price)}</td>
        <td class="num b">${num(it.line_total)}</td></tr>`
    )
    .join('');

  const row = (label: string, value: any, bold = false) =>
    `<tr${bold ? ' class="b"' : ''}><td>${label}</td><td class="num">${num(value)}</td></tr>`;
  const meta = (k: string, v: string) => (v ? `<tr><td class="k">${k}</td><td class="v">${v}</td></tr>` : '');

  const title = cancelled ? 'Cancelled bill' : paid ? (credit ? 'Credit invoice' : 'Sales receipt') : 'Bill';

  return `<div class="ticket">
    <div class="c">
      ${settings.show_logo_on_receipt && opts.logoUrl ? `<img class="logo" src="${esc(opts.logoUrl)}" onerror="this.style.display='none'">` : ''}
      <div class="shop">${esc(shop.name)}</div>
      ${shop.address ? `<div class="shop-sub">${esc(shop.address)}</div>` : ''}
      ${shop.phone ? `<div class="shop-sub">Tel: ${esc(shop.phone)}</div>` : ''}
      ${settings.receipt_header ? `<div class="shop-sub">${esc(settings.receipt_header).replace(/\n/g, '<br>')}</div>` : ''}
    </div>
    <div class="band">${title}</div>
    ${opts.duplicate && settings.show_duplicate_on_reprint !== false ? '<div class="stamp">DUPLICATE COPY</div>' : ''}

    <div class="tokenbox">
      <div><div class="t-l">Token</div><div class="t-v">${esc(order.token_label)}</div></div>
      <div class="t-type">${typeText(order)}${order.table_label ? `<br>${esc(order.table_label)}` : ''}</div>
    </div>

    <table class="meta">
      ${meta('Bill no.', esc(order.order_no))}
      ${stationTokensLine(order, settings)}
      ${meta('Date', `${fmtDate(created)} · ${fmtTime(created)}`)}
      ${meta('Cashier', esc(order.paid_by_user?.name || order.user?.name || ''))}
      ${meta('Customer', esc(order.customer_name || ''))}
      ${meta('Phone', esc(order.customer_phone || ''))}
      ${meta('Rider', esc((order as any).rider_name || ''))}
    </table>
    ${order.customer_address ? `<div class="sm"><b>Address:</b> ${esc(order.customer_address)}</div>` : ''}

    <div class="rule2"></div>
    <table class="items">
      <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
      <tbody>${lines}</tbody>
    </table>
    <div class="rule2"></div>
    <div class="sm">Items: <b>${itemCount}</b> &nbsp;·&nbsp; Quantity: <b>${qty(qtyCount)}</b></div>
    <div class="rule"></div>

    <table class="tot">
      ${row('Subtotal', order.subtotal)}
      ${Number(order.discount_amount) > 0 ? row('Discount', -Number(order.discount_amount)) : ''}
      ${Number(order.service_charge_amount) > 0 ? row(Number(order.service_charge_percent) > 0 ? `Service charge (${num(order.service_charge_percent)}%)` : 'Service charge', order.service_charge_amount) : ''}
      ${Number(order.tax_amount) > 0 ? row(`${esc(settings.tax_label || 'Tax')} (${num(order.tax_percent)}%)`, order.tax_amount) : ''}
      ${Number(order.delivery_fee) > 0 ? row('Delivery charges', order.delivery_fee) : ''}
    </table>
    <div class="grand"><span class="g-l">TOTAL</span><span class="g-v">${esc(cur)} ${num(order.total)}</span></div>

    ${paid ? paymentBlock(order, settings, cur) : ''}
    ${!paid && !cancelled ? '<div class="stamp">UNPAID · PLEASE PAY AT COUNTER</div>' : ''}
    ${cancelled ? '<div class="stamp">CANCELLED · NOT VALID</div>' : ''}
    ${!paid && !cancelled && settings.payment_qr_text ? `<div class="c sm" style="margin-top:3px">${esc(settings.payment_qr_text)}</div>` : ''}

    <div class="rule"></div>
    <div class="c thanks">${settings.receipt_footer ? esc(settings.receipt_footer).replace(/\n/g, '<br>') : 'Thank you for dining with us!'}</div>
    <div class="c xs" style="margin-top:4px">Printed ${fmtDate(new Date())} ${fmtTime(new Date())}${opts.copies > 1 ? ` · Copy ${opts.copyNo} of ${opts.copies}` : ''}</div>
  </div>`;
}

interface KotStation { key: string; name: string; token: string; other?: boolean }

function kotHtml(order: RestaurantOrder, settings: RestaurantSettings, opts: { duplicate: boolean; station?: KotStation | null; items?: RestaurantOrder['items'] }): string {
  const lang = settings.receipt_language === 'en' ? 'en' : 'both';
  const round = Number(order.kitchen_round || 1);
  const st = opts.station || null;
  let fresh = 0;
  const lines = (opts.items || order.items)
    .map((it) => {
      const done = Math.min(Number(it.done_quantity || 0), Number(it.quantity));
      const left = Math.round((Number(it.quantity) - done) * 1000) / 1000;
      const unit = it.unit && it.unit !== 'plate' ? ` <span class="sm">(${esc(it.unit)})</span>` : '';
      let out = '';
      if (left > 0) {
        fresh += left;
        out += `<div class="k-row"><div class="k-qty">${qty(left)}</div><div>
          <div class="k-name">${round > 1 ? '<span class="k-new">NEW</span>' : ''}${itemName(it, lang)}${unit}</div>
          ${it.amount_entered ? `<div class="k-note">${esc(settings.currency || 'Rs')} ${num(it.amount_entered)} worth</div>` : ''}
          ${it.notes ? `<div class="k-note">» ${esc(it.notes)}</div>` : ''}</div></div>`;
      }
      if (done > 0) {
        out += `<div class="k-row k-done"><div class="k-qty">${qty(done)}</div><div><div class="k-name">${esc(it.name)} — already made</div></div></div>`;
      }
      return out;
    })
    .join('');
  const now = new Date();

  return `<div class="ticket">
    <div class="band big">${st ? esc(st.name) : 'Kitchen order'}</div>
    ${round > 1 ? `<div class="stamp">ADD-ON #${round - 1} · MAKE NEW ITEMS ONLY</div>` : ''}
    ${opts.duplicate ? '<div class="stamp">REPRINT</div>' : ''}

    <div class="tokenbox">
      <div><div class="t-l">Token</div><div class="t-v">${esc(st ? st.token : order.token_label)}</div></div>
      <div class="t-type">${typeText(order)}${order.table_label ? `<br>${esc(order.table_label)}` : ''}</div>
    </div>
    <table class="meta">
      ${st && st.token !== order.token_label ? `<tr><td class="k">Bill token</td><td class="v">${esc(order.token_label)}</td></tr>` : ''}
      <tr><td class="k">Time</td><td class="v">${fmtTime(now)} · ${fmtDate(now)}</td></tr>
      <tr><td class="k">Order</td><td class="v">${esc(order.order_no)}</td></tr>
      ${order.customer_name ? `<tr><td class="k">Customer</td><td class="v">${esc(order.customer_name)}</td></tr>` : ''}
      ${order.user?.name ? `<tr><td class="k">By</td><td class="v">${esc(order.user.name)}</td></tr>` : ''}
      ${(order as any).rider_name ? `<tr><td class="k">Rider</td><td class="v">${esc((order as any).rider_name)}</td></tr>` : ''}
    </table>
    <div class="rule2"></div>
    ${lines}
    <div class="rule2"></div>
    ${order.notes ? `<div class="k-notes">NOTE: ${esc(order.notes)}</div>` : ''}
    <div class="c b" style="margin-top:4px">Total to make: ${qty(fresh)}</div>
  </div>`;
}

/**
 * One KOT per kitchen station (main kitchen first), each with its own token and only its items.
 * On an add-on, stations with nothing new are skipped. Without stations: one KOT as before.
 */
export function kotTicketsHtml(order: RestaurantOrder, settings: RestaurantSettings, duplicate: boolean, allStations = false): string {
  const stations = (settings.kitchen_stations || []);
  const groups = new Map<string, RestaurantOrder['items']>();
  for (const it of order.items) {
    const key = (it as any).station || 'main';
    if (!groups.has(key)) groups.set(key, []);
    groups.get(key)!.push(it);
  }
  if (!stations.length) return kotHtml(order, settings, { duplicate });
  const tokens = (order as any).station_tokens || {};
  const ordered = ['main', ...stations.map((s) => s.key)].filter((k) => groups.has(k));
  for (const k of groups.keys()) if (!ordered.includes(k)) ordered.push(k);
  const multi = ordered.length > 1 || ordered[0] !== 'main';
  const toMake = (items: RestaurantOrder['items']) => items.some((it) => Number(it.quantity) - Math.min(Number(it.done_quantity || 0), Number(it.quantity)) > 0.0005);
  let keys = !allStations && Number(order.kitchen_round || 1) > 1 ? ordered.filter((k) => toMake(groups.get(k)!)) : ordered;
  if (!keys.length) keys = ordered; // reprint of a finished order: print all
  return keys
    .map((k) => {
      const def = stations.find((s) => s.key === k);
      const station: KotStation | null = multi
        ? { key: k, name: k === 'main' ? settings.main_kitchen_name || 'Kitchen' : def?.name || k, token: k === 'main' ? order.token_label : tokens[k] || order.token_label }
        : null;
      return kotHtml(order, settings, { duplicate, station, items: groups.get(k)! });
    })
    .join('');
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

/** Full HTML document for printing or previewing. style: 'bold' (default) or 'light'. */
/**
 * Where the bill sits on the paper: its width (Print width setting, else the printer's print area)
 * and how far it is moved left (-) or right (+). Same rules for printing and the Settings preview.
 */
export function layoutCss(width: number, printWidth: number, offsetMm: number): string {
  const pw = printWidth > 0 ? printWidth : 0;
  const rules: string[] = [];
  if (pw > 0) rules.push(`width: ${pw}mm !important; padding-left: 0.5mm !important; padding-right: 0.5mm !important;`);
  if (offsetMm) rules.push(`position: relative; left: ${offsetMm}mm;`);
  return rules.length ? `.ticket { ${rules.join(' ')} }` : '';
}

export function ticketDocument(body: string, width: number, title: string, style: string = 'bold'): string {
  const cls = style === 'light' ? 'light' : 'bold';
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><title>${esc(title)}</title><style>${baseCss(width)}</style></head><body class="${cls}">${body}</body></html>`;
}

/**
 * fit = 'exact'  : page length set to each bill (best for PDF / drivers that accept custom sizes)
 * fit = 'printer': no page size; bill drawn at the printer's print width (72 mm on 80 mm paper,
 *                  48 mm on 58 mm) and the driver's roll paper size (e.g. 80 x 3276 mm) ends the bill.
 */
/**
 * Every ticket (each KOT, each kitchen's KOT, each bill copy) is sent as its OWN print job, one after
 * another. Roll printers set to "let the printer decide" (80 x 3276 mm) print only the first page of
 * a job, so KOT + bill or two kitchens' KOTs in one job lost everything after the first ticket.
 */
let printQueue: Promise<void> = Promise.resolve();

function printHtml(body: string, width: number, title: string, style: string = 'bold', fit: string = 'exact', printWidth: number = 0, offsetMm: number = 0): void {
  const tpl = document.createElement('template');
  tpl.innerHTML = body;
  const tickets = Array.from(tpl.content.children).map((el) => el.outerHTML).filter((h) => h.trim());
  const jobs = tickets.length ? tickets : [body];
  jobs.forEach((ticket, i) => {
    const name = jobs.length > 1 ? `${title} (${i + 1} of ${jobs.length})` : title;
    printQueue = printQueue.then(() => printOne(ticket, width, name, style, fit, printWidth, offsetMm)).catch(() => undefined);
  });
}

function printOne(body: string, width: number, title: string, style: string, fit: string, printWidth: number, offsetMm: number): Promise<void> {
  return new Promise((resolve) => {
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
    if (!doc) {
      iframe.remove();
      resolve();
      return;
    }
    doc.open();
    doc.write(ticketDocument(body, width, title, style));
    doc.close();

    let started = false;
    const go = () => {
      if (started) return;
      started = true;
      try {
        // Width (Print width setting) and left/right position on the paper
        const css = layoutCss(width, printWidth, offsetMm);
        if (css) {
          const st = doc.createElement('style');
          st.textContent = css;
          doc.head.appendChild(st);
        }
        if (fit !== 'printer') {
          fitPaperToBill(doc, width);
        }
        iframe.contentWindow?.focus();
        iframe.contentWindow?.print(); // waits while the print window is open; returns at once with direct (kiosk) printing
      } finally {
        // a short gap so the printer driver takes the jobs in order
        setTimeout(() => {
          iframe.remove();
          resolve();
        }, 700);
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
      setTimeout(go, 2000);
    }
  });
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
  printHtml(body, settings.paper_width_mm || 80, `Bill ${order.token_label}`, settings.receipt_style, settings.receipt_fit, Number(settings.receipt_print_width_mm) || 0, Number(settings.receipt_offset_mm) || 0);
}

/** allStations: a reprint from the print button gives every kitchen's KOT, not only kitchens with new items. */
export function printKot(order: RestaurantOrder, settings: RestaurantSettings, copies: number, duplicate: boolean, allStations = false): void {
  const n = Math.max(1, Math.min(3, Math.round(copies || 1)));
  const body = Array.from({ length: n }, () => kotTicketsHtml(order, settings, duplicate, allStations)).join('');
  printHtml(body, settings.paper_width_mm || 80, `KOT ${order.token_label}`, settings.receipt_style, settings.receipt_fit, Number(settings.receipt_print_width_mm) || 0, Number(settings.receipt_offset_mm) || 0);
}

/** KOT(s) + bill, e.g. when an order is paid at the counter (each ticket is its own print job). */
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
    ...Array.from({ length: k }, () => kotTicketsHtml(order, settings, false)),
    ...Array.from({ length: r }, (_, i) =>
      receiptHtml(order, settings, shop, { duplicate: false, copyNo: i + 1, copies: r, logoUrl })
    ),
  ];
  if (parts.length) printHtml(parts.join(''), settings.paper_width_mm || 80, `Token ${order.token_label}`, settings.receipt_style, settings.receipt_fit, Number(settings.receipt_print_width_mm) || 0, Number(settings.receipt_offset_mm) || 0);
}

/** A realistic sample order for previews and test prints. */
export function sampleOrder(settings: RestaurantSettings, opts: { table?: string; token?: string; addOn?: boolean } = {}): RestaurantOrder {
  const subtotal = 3260;
  const discount = 100;
  const tax = Math.round((subtotal - discount) * Number(settings.tax_percent || 0)) / 100;
  const total = subtotal - discount + tax;
  return {
    id: 0, order_no: 'RO-SAMPLE-0027', business_date: '', token_no: 27,
    token_label: opts.token || 'A-27', order_type: 'dine_in', table_label: opts.table || 'Table 4',
    status: 'paid', kitchen_status: 'pending', kitchen_round: opts.addOn ? 2 : 1,
    subtotal, discount_amount: discount, service_charge_percent: 0, service_charge_amount: 0,
    tax_percent: settings.tax_percent || 0, tax_amount: tax, delivery_fee: 0,
    total, paid_amount: total, change_amount: Math.ceil(total / 500) * 500 - total,
    payment_method: 'cash', receipt_print_count: 0, kot_print_count: 0, created_at: new Date().toISOString(),
    notes: 'Serve together',
    items: [
      { menu_item_id: null, name: 'Chicken Karahi (Full)', name_ur: 'چکن کڑاہی', unit_price: 1800, quantity: 1, line_total: 1800, done_quantity: opts.addOn ? 1 : 0, notes: 'Less spicy' },
      { menu_item_id: null, name: 'Seekh Kabab', name_ur: 'سیخ کباب', unit_price: 500, quantity: 2, line_total: 1000, done_quantity: 0 },
      { menu_item_id: null, name: 'Naan', name_ur: 'نان', unit_price: 40, quantity: 4, line_total: 160, done_quantity: 0 },
      { menu_item_id: null, name: 'Cold Drink 1.5L', name_ur: null, unit_price: 300, quantity: 1, line_total: 300, done_quantity: 0 },
    ],
    user: { id: 0, name: 'Cashier' },
  } as unknown as RestaurantOrder;
}

/** Bill or KOT preview as a full HTML document, for an <iframe srcdoc> in Settings. */
export function previewDocument(
  kind: 'bill' | 'kot',
  settings: RestaurantSettings,
  shop: RestaurantShopInfo,
  style: 'bold' | 'light',
  logoUrl?: string | null
): string {
  const order = sampleOrder(settings, { addOn: kind === 'kot' });
  const body = kind === 'kot'
    ? kotHtml(order, settings, { duplicate: false })
    : receiptHtml(order, settings, shop, { duplicate: false, copyNo: 1, copies: 1, logoUrl });
  const css = layoutCss(settings.paper_width_mm || 80, Number(settings.receipt_print_width_mm) || 0, Number(settings.receipt_offset_mm) || 0);
  const extra = css ? `<style>${css}</style>` : '';
  return ticketDocument(body, settings.paper_width_mm || 80, 'Preview', style).replace('</head>', `${extra}</head>`);
}
