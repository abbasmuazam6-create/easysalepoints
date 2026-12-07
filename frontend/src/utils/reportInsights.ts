// Plain-language findings for the owner, worked out from the report data.
// Every sentence is based only on numbers in the report, so it can be checked against the tables.

/** Colours used by report charts, in order. */
export const CHART_COLORS = ['#059669', '#0ea5e9', '#f59e0b', '#8b5cf6', '#ef4444', '#14b8a6', '#ec4899', '#64748b', '#84cc16', '#f97316'];

export type Tone = 'good' | 'bad' | 'warn' | 'info';
export interface Insight { tone: Tone; icon: string; title: string; text: string }

type Fmt = (v: any) => string;
const n = (v: any) => Number(v || 0);
const pctOf = (a: number, b: number) => (b > 0 ? Math.round((a / b) * 100) : 0);

/** % change vs previous, or null when there is nothing to compare with. */
export function change(now: any, before: any): number | null {
  const a = n(now), b = n(before);
  if (b === 0) return null;
  return Math.round(((a - b) / Math.abs(b)) * 100);
}

const weekday = (d: string) => new Date(String(d).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { weekday: 'long', day: 'numeric', month: 'short' });
const hourLabel = (h: number) => `${((h + 11) % 12) + 1} ${h < 12 ? 'am' : 'pm'}`;

// Usual range for restaurants in Pakistan: food cost about 28-35% of revenue (sales without tax).
export const FOOD_COST_OK = { low: 25, high: 38 };

/**
 * @param s     summary block (totals, by_day, top_items, by_cashier, expenses_by_category, cancelled, open, previous)
 * @param extra optional Business-report extras (udhaar, inventory, by_hour, items_not_sold, staff)
 */
export function buildInsights(s: any, fmt: Fmt, extra: any = null): Insight[] {
  const t = s?.totals || {};
  const out: Insight[] = [];
  if (!t || n(t.orders) === 0) {
    out.push({ tone: 'info', icon: 'fa-solid fa-circle-info', title: 'No sales in this period', text: 'There are no paid bills between these dates. Pick another date range above.' });
    if (n(s?.open?.orders)) out.push({ tone: 'warn', icon: 'fa-solid fa-hourglass-half', title: 'Unpaid running orders', text: `${s.open.orders} order(s) worth ${fmt(s.open.amount)} are still open and are not counted until paid.` });
    return out;
  }

  const prev = s.previous?.totals;
  const days = s.previous?.days || 1;
  const prevLabel = days === 1 ? 'the day before' : `the previous ${days} days`;

  // 1. Sales vs previous period
  const ch = prev ? change(t.sales, prev.sales) : null;
  if (ch !== null) {
    out.push({
      tone: ch >= 0 ? 'good' : 'bad',
      icon: ch >= 0 ? 'fa-solid fa-arrow-trend-up' : 'fa-solid fa-arrow-trend-down',
      title: `Sales ${ch >= 0 ? 'up' : 'down'} ${Math.abs(ch)}%`,
      text: `${fmt(t.sales)} from ${t.orders} bills, compared with ${fmt(prev.sales)} from ${prev.orders} bills in ${prevLabel}.`,
    });
  } else {
    out.push({ tone: 'info', icon: 'fa-solid fa-cash-register', title: `${fmt(t.sales)} in sales`, text: `${t.orders} paid bills, ${fmt(t.average_bill)} per bill on average.` });
  }

  // 2. Profit or loss, and what drove it
  const margin = pctOf(n(t.net_profit), n(t.sales));
  if (n(t.net_profit) >= 0) {
    const pch = prev ? change(t.net_profit, prev.net_profit) : null;
    out.push({
      tone: 'good', icon: 'fa-solid fa-sack-dollar', title: `Profit ${fmt(t.net_profit)} (${margin}% of sales)`,
      text: `After food cost ${fmt(t.food_cost)}, expenses ${fmt(t.expenses)}${n(t.wastage) ? ` and wastage ${fmt(t.wastage)}` : ''}.` + (pch !== null && n(prev.net_profit) > 0 ? ` That is ${Math.abs(pch)}% ${pch >= 0 ? 'more' : 'less'} than ${prevLabel}.` : ''),
    });
  } else {
    const costs = [['food cost', n(t.food_cost)], ['expenses', n(t.expenses)], ['wastage', n(t.wastage)]].sort((a: any, b: any) => b[1] - a[1]);
    out.push({
      tone: 'bad', icon: 'fa-solid fa-triangle-exclamation', title: `Loss of ${fmt(Math.abs(n(t.net_profit)))}`,
      text: `Costs were higher than income (sales without tax ${fmt(t.net_revenue)}). The biggest cost was ${costs[0][0]}: ${fmt(costs[0][1])}.`,
    });
  }

  // 3. Food cost health / missing costs
  const items: any[] = s.top_items || [];
  const noCost = items.filter((i) => n(i.amount) > 0 && n(i.cost) === 0);
  const fc = pctOf(n(t.food_cost), n(t.net_revenue));
  if (n(t.food_cost) === 0) {
    out.push({ tone: 'warn', icon: 'fa-solid fa-scale-unbalanced', title: 'Food cost is not set', text: 'No food cost was recorded for the items sold, so the profit shown is higher than the real profit. Add a cost or a recipe to menu items in Menu.' });
  } else {
    if (noCost.length) {
      out.push({ tone: 'warn', icon: 'fa-solid fa-scale-unbalanced', title: `${noCost.length} item(s) have no food cost`, text: `${noCost.slice(0, 4).map((i) => i.name).join(', ')}${noCost.length > 4 ? '…' : ''}: their sales of ${fmt(noCost.reduce((a, i) => a + n(i.amount), 0))} are counted as 100% profit. Add their cost or recipe in Menu.` });
    }
    if (fc > FOOD_COST_OK.high) out.push({ tone: 'warn', icon: 'fa-solid fa-carrot', title: `Food cost is high: ${fc}% of revenue`, text: `Most restaurants stay around ${FOOD_COST_OK.low}–${FOOD_COST_OK.high}%. Check portion sizes, wastage, supplier prices, or raise prices on low-margin items.` });
    else if (fc >= FOOD_COST_OK.low && !noCost.length) out.push({ tone: 'good', icon: 'fa-solid fa-carrot', title: `Food cost is healthy: ${fc}% of revenue`, text: `Within the usual ${FOOD_COST_OK.low}–${FOOD_COST_OK.high}% range for restaurants.` });
  }

  // 4. Best seller and best earner
  if (items.length) {
    const byAmount = [...items].sort((a, b) => n(b.amount) - n(a.amount));
    const top = byAmount[0];
    const withProfit = items.filter((i) => n(i.cost) > 0).map((i) => ({ ...i, profit: n(i.amount) - n(i.cost) })).sort((a, b) => b.profit - a.profit);
    let text = `${top.name} brought ${fmt(top.amount)} (${pctOf(n(top.amount), n(t.subtotal) || n(t.sales))}% of food sales).`;
    if (withProfit.length && withProfit[0].name !== top.name) text += ` ${withProfit[0].name} earned the most profit: ${fmt(withProfit[0].profit)}.`;
    out.push({ tone: 'info', icon: 'fa-solid fa-trophy', title: `Best seller: ${top.name}`, text });
    const lowMargin = items.filter((i) => n(i.cost) > 0 && n(i.amount) > 0 && (n(i.amount) - n(i.cost)) / n(i.amount) < 0.4);
    if (lowMargin.length) out.push({ tone: 'warn', icon: 'fa-solid fa-percent', title: `${lowMargin.length} item(s) earn less than 40%`, text: `${lowMargin.slice(0, 4).map((i) => i.name).join(', ')}${lowMargin.length > 4 ? '…' : ''}. Consider a small price increase or a smaller portion.` });
  }

  // 5. Best and weakest day
  const byDay: any[] = (s.by_day || []).filter((d: any) => n(d.sales) > 0);
  if (byDay.length > 1) {
    const sorted = [...byDay].sort((a, b) => n(b.sales) - n(a.sales));
    out.push({ tone: 'info', icon: 'fa-solid fa-calendar-day', title: `Best day: ${weekday(sorted[0].d)}`, text: `${fmt(sorted[0].sales)} from ${sorted[0].orders} bills. Weakest day: ${weekday(sorted[sorted.length - 1].d)} with ${fmt(sorted[sorted.length - 1].sales)}.` });
  }

  // 6. Busiest hour (business report)
  const byHour: any[] = extra?.by_hour || [];
  if (byHour.length) {
    const h = [...byHour].sort((a, b) => n(b.sales) - n(a.sales))[0];
    out.push({ tone: 'info', icon: 'fa-solid fa-clock', title: `Busiest hour: ${hourLabel(n(h.h))}–${hourLabel((n(h.h) + 1) % 24)}`, text: `${h.orders} bills and ${fmt(h.sales)} in sales in that hour. Keep full staff on duty then.` });
  }

  // 7. Discounts
  const discPct = pctOf(n(t.discounts), n(t.subtotal));
  if (n(t.discounts) > 0) {
    const topCashier = [...(s.by_cashier || [])].sort((a: any, b: any) => n(b.discounts) - n(a.discounts))[0];
    out.push({
      tone: discPct > 5 ? 'warn' : 'info', icon: 'fa-solid fa-tags', title: `Discounts: ${fmt(t.discounts)} (${discPct}% of food sales)`,
      text: (topCashier && n(topCashier.discounts) > 0 ? `Most given by ${topCashier.cashier || 'unknown'}: ${fmt(topCashier.discounts)}.` : '') + (discPct > 5 ? ' This is high; check who is allowed to give discounts.' : ''),
    });
  }

  // 8. Cancelled and unpaid
  if (n(s.cancelled?.orders)) out.push({ tone: n(s.cancelled.orders) > 3 ? 'warn' : 'info', icon: 'fa-solid fa-ban', title: `${s.cancelled.orders} bill(s) cancelled`, text: `Worth ${fmt(s.cancelled.amount)}. Each cancellation is saved with its reason and the user's name in the audit log.` });
  if (n(s.open?.orders)) out.push({ tone: 'warn', icon: 'fa-solid fa-hourglass-half', title: `${s.open.orders} order(s) still unpaid`, text: `Worth ${fmt(s.open.amount)}. They are not counted in sales until paid. Close them in Orders & Payments.` });

  // 9. Biggest expense
  const exp: any[] = s.expenses_by_category || [];
  if (exp.length && n(t.expenses) > 0) {
    const e = [...exp].sort((a, b) => n(b.amount) - n(a.amount))[0];
    out.push({ tone: 'info', icon: 'fa-solid fa-wallet', title: `Biggest expense: ${e.category}`, text: `${fmt(e.amount)}, ${pctOf(n(e.amount), n(t.expenses))}% of all expenses (${fmt(t.expenses)}).` });
  }

  if (extra) {
    // 10. Udhaar
    const u = extra.udhaar;
    if (u && n(u.outstanding) > 0) {
      const d = (u.top_debtors || [])[0];
      out.push({ tone: 'warn', icon: 'fa-solid fa-book', title: `${fmt(u.outstanding)} udhaar to collect`, text: (d ? `Largest: ${d.name}${d.phone ? ` (${d.phone})` : ''} owes ${fmt(d.due)}. ` : '') + `In this period ${fmt(u.given)} was given on udhaar and ${fmt(u.collected)} collected.` });
    }
    // 11. Supplier dues
    if (n(extra.purchases?.supplier_dues) > 0) out.push({ tone: 'info', icon: 'fa-solid fa-truck-field', title: `You owe suppliers ${fmt(extra.purchases.supplier_dues)}`, text: 'Pay or schedule these from Purchases & Stock-In.' });
    // 12. Low stock / wastage
    const low = extra.inventory?.low || [];
    if (low.length) out.push({ tone: 'warn', icon: 'fa-solid fa-boxes-stacked', title: `${low.length} stock item(s) running low`, text: `${low.slice(0, 5).map((l: any) => l.name).join(', ')}${low.length > 5 ? '…' : ''}. Buy soon to avoid "sold out" items.` });
    if (n(extra.inventory?.wastage) > 0) out.push({ tone: pctOf(n(extra.inventory.wastage), n(t.food_cost)) > 5 ? 'warn' : 'info', icon: 'fa-solid fa-trash-can', title: `Wastage ${fmt(extra.inventory.wastage)}`, text: `${pctOf(n(extra.inventory.wastage), n(t.food_cost))}% of food cost. Recording wastage keeps stock and profit accurate.` });
    // 13. Items not sold
    const notSold = extra.items_not_sold || [];
    if (notSold.length) out.push({ tone: 'info', icon: 'fa-solid fa-bowl-food', title: `${notSold.length} menu item(s) not sold at all`, text: `${notSold.slice(0, 5).join(', ')}${notSold.length > 5 ? '…' : ''}. Consider promoting or removing them.` });
    // 14. Staff
    const st = extra.staff;
    if (st && st.rows?.length) {
      const absent = st.rows.reduce((a: number, r: any) => a + n(r.absent), 0);
      const notMarked = st.rows.reduce((a: number, r: any) => a + n(r.not_marked), 0);
      if (absent || notMarked) out.push({ tone: absent ? 'warn' : 'info', icon: 'fa-solid fa-user-clock', title: `Staff: ${absent} absent day(s)`, text: `${st.active} staff in this period.${notMarked ? ` ${notMarked} attendance day(s) were not marked, so salaries may not be accurate.` : ''}${n(st.salary_due) ? ` Salaries still unpaid: ${fmt(st.salary_due)}.` : ''}` });
    }
  }

  // Bad and warnings first, then good, then info, keeping the order inside each group
  const rank: Record<Tone, number> = { bad: 0, warn: 1, good: 2, info: 3 };
  return out.map((x, i) => ({ x, i })).sort((a, b) => rank[a.x.tone] - rank[b.x.tone] || a.i - b.i).map((o) => o.x);
}

/** Short definitions shown under "How these numbers are calculated". */
export const REPORT_GLOSSARY: { term: string; text: string }[] = [
  { term: 'Sales', text: 'Everything customers paid on paid bills: food after discounts, plus service charge, delivery fee and tax. Unpaid running orders and cancelled bills are not included.' },
  { term: 'Revenue (without tax)', text: 'Sales minus the tax collected. Tax belongs to the government, so it is not your income.' },
  { term: 'Food cost', text: 'The cost of what was sold, taken from each menu item’s recipe or the cost you set. If an item has no cost, its food cost counts as zero.' },
  { term: 'Gross profit', text: 'Revenue minus food cost: what the food itself earned.' },
  { term: 'Expenses', text: 'All expenses entered for these dates (salaries paid, rent, gas, bills…), except cancelled ones.' },
  { term: 'Net profit', text: 'Gross profit minus expenses and recorded wastage. This is what the business actually earned.' },
  { term: 'Cash in drawer', text: 'Cash bills plus udhaar collected in cash, minus expenses and supplier payments made from the drawer. Count the drawer and compare.' },
  { term: 'Udhaar to collect', text: 'Bills put on customers’ khata that are not yet paid, for all dates (not only this period).' },
  { term: 'Compared with', text: 'Arrows compare with the same number of days just before the selected dates, e.g. 1–7 Dec with 24–30 Nov.' },
];
