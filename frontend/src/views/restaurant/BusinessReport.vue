<template>
  <div class="mp-page mp-scroll">
    <div class="mp-toolbar mp-card mp-card-pad" style="position: sticky; top: 0; z-index: 7; margin-bottom: 10px">
      <div class="mp-tabs">
        <button v-for="x in presets" :key="x.key" class="mp-tab" :class="{ active: preset === x.key }" @click="applyPreset(x.key)">{{ x.label }}</button>
      </div>
      <input v-model="from" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span class="mp-muted">to</span>
      <input v-model="to" type="date" class="mp-input" @change="preset = 'custom'; load()" />
      <span style="flex: 1"></span>
      <button class="mp-btn mp-btn-ghost" :disabled="loading" @click="load"><font-awesome-icon icon="fa-solid fa-rotate" :class="{ 'fa-spin': loading }" /> Refresh</button>
      <button class="mp-btn mp-btn-primary" :disabled="!r" @click="print"><font-awesome-icon icon="fa-solid fa-file-pdf" /> Print / PDF</button>
    </div>

    <div v-if="loading && !r" class="mp-empty">Preparing report…</div>

    <div v-if="r" ref="reportEl" class="rp-shell">
      <!-- Jump to -->
      <nav class="rp-jump">
        <span class="rp-jump-l">Jump to</span>
        <a v-for="j in jumps" :key="j.id" @click.prevent="jump(j.id)"><i :class="j.icon" :style="{ color: j.color }"></i> {{ j.label }}</a>
      </nav>

      <!-- Headline numbers -->
      <div class="kp-grid">
        <div v-for="k in kpis" :key="k.label" class="kp" :class="'rs-' + k.color">
          <div class="kp-top"><span class="kp-l">{{ k.label }}</span><span class="kp-ic"><i :class="k.icon"></i></span></div>
          <div class="kp-v" :class="k.tone">{{ k.value }}</div>
          <div class="kp-s">
            <DeltaChip v-if="k.before !== undefined" :now="k.now" :before="k.before" :lower-is-better="k.lower" />
            <span>{{ k.sub }}</span>
          </div>
        </div>
      </div>

      <ReportInsights :summary="s" :fmt="fmt" :extra="r" :limit="5" />

      <!-- ===================== GROUP 1: MONEY ===================== -->
      <div class="rp-group">
        <div class="rp-group-h"><span class="g-no">1</span><span class="g-t">Money</span><span class="g-s">profit, daily results and cash</span></div>

        <ReportSection anchor="sec-pl" number="1" title="Profit & Loss" color="green" icon="fa-solid fa-scale-balanced"
          subtitle="Read top to bottom: what customers paid, minus tax, food cost, expenses and wastage = what the business really earned."
          :figure="fmt(t.net_profit)" :figure-label="t.net_profit >= 0 ? 'net profit' : 'net loss'">
          <div class="rp-grid-2">
            <table class="rp-table">
              <tbody>
                <tr><td>Food sold (menu price)</td><td class="r">{{ fmt(t.subtotal) }}</td></tr>
                <tr class="minus"><td>− Discounts given</td><td class="r">{{ fmt(t.discounts) }}</td></tr>
                <tr><td>+ Service charges</td><td class="r">{{ fmt(t.service_charges) }}</td></tr>
                <tr><td>+ Delivery fees</td><td class="r">{{ fmt(t.delivery_fees) }}</td></tr>
                <tr><td>+ Tax collected</td><td class="r">{{ fmt(t.tax) }}</td></tr>
                <tr style="font-weight: 700"><td>= Total collected from customers</td><td class="r">{{ fmt(t.sales) }}</td></tr>
                <tr class="minus"><td>− Tax (belongs to government)</td><td class="r">{{ fmt(t.tax) }}</td></tr>
                <tr class="minus"><td>− Food cost (ingredients of what was sold)</td><td class="r">{{ fmt(t.food_cost) }}</td></tr>
                <tr style="font-weight: 700"><td>= Gross profit</td><td class="r">{{ fmt(t.gross_profit) }}</td></tr>
                <tr class="minus"><td>− Expenses (salaries, rent, gas, bills…)</td><td class="r">{{ fmt(t.expenses) }}</td></tr>
                <tr class="minus"><td>− Wastage &amp; spoilage</td><td class="r">{{ fmt(t.wastage) }}</td></tr>
                <tr class="result" :class="{ loss: t.net_profit < 0 }"><td>= {{ t.net_profit >= 0 ? 'NET PROFIT' : 'NET LOSS' }}</td><td class="r">{{ fmt(t.net_profit) }}</td></tr>
              </tbody>
            </table>
            <div class="rs-block">
              <p class="rs-cap">Sales and profit by day</p>
              <SimpleChart v-if="dayRows.length" type="bar" :labels="dayRows.map((x) => dayShort(x.d))" :series="[{ label: 'Sales', values: dayRows.map((x) => x.sales), color: '#059669' }, { label: 'Profit', values: dayRows.map((x) => x.profit), color: '#0ea5e9' }]" :format="fmt" :height="250" />
              <div v-else class="rp-bd-empty">No sales in this period</div>
              <p class="mp-muted" style="margin-top: 8px; font-size: 11px">Not in the figures: {{ s.open?.orders || 0 }} unpaid running order(s) worth {{ fmt(s.open?.amount) }}; {{ s.cancelled?.orders || 0 }} cancelled bill(s) worth {{ fmt(s.cancelled?.amount) }}.</p>
            </div>
          </div>
        </ReportSection>

        <ReportSection v-if="dayRows.length" anchor="sec-days" number="2" title="Day by day" color="green" icon="fa-solid fa-calendar-days"
          subtitle="Profit per day = sales − tax − food cost − expenses entered that day. Wastage is counted only in the total."
          :figure="dayRows.length" figure-label="days">
          <table class="rp-table">
            <thead><tr><th>Date</th><th class="r">Bills</th><th class="r">Sales</th><th class="r">Tax</th><th class="r">Food cost</th><th class="r">Expenses</th><th class="r">Profit</th></tr></thead>
            <tbody>
              <tr v-for="d in dayRows" :key="d.d">
                <td>{{ dayLong(d.d) }}</td><td class="r">{{ d.orders }}</td><td class="r">{{ fmt(d.sales) }}</td><td class="r">{{ fmt(d.tax) }}</td>
                <td class="r">{{ fmt(d.food_cost) }}</td><td class="r">{{ fmt(d.expenses) }}</td><td class="r" :class="d.profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(d.profit) }}</td>
              </tr>
            </tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ sumBy(dayRows, 'orders') }}</td><td class="r">{{ fmt(sumBy(dayRows, 'sales')) }}</td><td class="r">{{ fmt(sumBy(dayRows, 'tax')) }}</td><td class="r">{{ fmt(sumBy(dayRows, 'food_cost')) }}</td><td class="r">{{ fmt(sumBy(dayRows, 'expenses')) }}</td><td class="r">{{ fmt(sumBy(dayRows, 'profit')) }}</td></tr></tfoot>
          </table>
        </ReportSection>

        <ReportSection anchor="sec-cash" number="3" title="Cash drawer" color="indigo" icon="fa-solid fa-money-bill-wave"
          subtitle="Count the cash in the drawer and compare it with the last line. A difference means a missing entry or cash taken without a record."
          :figure="fmt(r.drawer.expected_in_drawer)" figure-label="should be in drawer">
          <div class="rp-grid-2">
            <table class="rp-table">
              <tbody>
                <tr><td>Cash bills</td><td class="r">{{ fmt(r.drawer.cash_sales) }}</td></tr>
                <tr><td>+ Udhaar collected in cash</td><td class="r">{{ fmt(r.drawer.udhaar_collected_cash) }}</td></tr>
                <tr class="minus"><td>− Expenses paid from drawer</td><td class="r">{{ fmt(r.drawer.drawer_expenses) }}</td></tr>
                <tr class="minus"><td>− Suppliers paid from drawer</td><td class="r">{{ fmt(r.drawer.supplier_paid_from_drawer) }}</td></tr>
                <tr class="result"><td>= Cash that should be in drawer</td><td class="r">{{ fmt(r.drawer.expected_in_drawer) }}</td></tr>
              </tbody>
            </table>
            <table class="rp-table">
              <thead><tr><th>Paid from drawer</th><th>Date</th><th class="r">Amount</th></tr></thead>
              <tbody>
                <tr v-for="(e, i) in r.drawer.drawer_expense_list" :key="i"><td>{{ e.name }} <span class="mp-muted">({{ e.category }})</span></td><td>{{ String(e.expense_date).substring(0, 10) }}</td><td class="r">{{ fmt(e.amount) }}</td></tr>
                <tr v-if="!r.drawer.drawer_expense_list.length"><td colspan="3" class="mp-muted">Nothing paid from the drawer. (Choose “Drawer cash” as payment type in Expenses.)</td></tr>
              </tbody>
            </table>
          </div>
        </ReportSection>
      </div>

      <!-- ===================== GROUP 2: SALES & MENU ===================== -->
      <div class="rp-group">
        <div class="rp-group-h"><span class="g-no">2</span><span class="g-t">Sales &amp; menu</span><span class="g-s">who paid, how, when, and for what</span></div>

        <ReportSection anchor="sec-sales" number="4" title="Sales" color="blue" icon="fa-solid fa-cash-register"
          subtitle="How customers paid, which order types bring the money, the busiest hours and each cashier's sales and discounts."
          :figure="fmt(t.sales)" :figure-label="`${t.orders || 0} bills · avg ${fmt(t.average_bill)}`">
          <div class="rp-grid-2">
            <div class="rs-block">
              <p class="rs-cap">How customers paid</p>
              <BreakdownChart :items="(s.by_payment_method || []).map((x: any) => ({ label: paymentLabel(x.payment_method, settings), value: Number(x.amount), sub: x.orders + ' bills' }))" :fmt="fmt" center-label="received" />
            </div>
            <div class="rs-block">
              <p class="rs-cap">Dine-in, takeaway &amp; delivery</p>
              <BreakdownChart :items="(s.by_order_type || []).map((x: any) => ({ label: typeLabel(x.order_type), value: Number(x.amount), sub: `${x.orders} bills · avg ${fmt(Number(x.amount) / Math.max(1, x.orders))}` }))" :fmt="fmt" center-label="sales" />
            </div>
          </div>
          <div class="rs-divider"></div>
          <div class="rp-grid-2">
            <div class="rs-block">
              <p class="rs-cap">Sales by hour of the day</p>
              <SimpleChart v-if="hourRows.length" type="bar" color="#0284c7" :labels="hourRows.map((h: any) => hourLabel(Number(h.h)))" :values="hourRows.map((h: any) => Number(h.sales))" :format="fmt" :height="210" />
              <div v-else class="rp-bd-empty">No sales</div>
            </div>
            <div class="rs-block">
              <p class="rs-cap">By cashier</p>
              <table class="rp-table">
                <thead><tr><th>Cashier</th><th class="r">Bills</th><th class="r">Sales</th><th class="r">Discounts</th></tr></thead>
                <tbody>
                  <tr v-for="c in s.by_cashier" :key="c.cashier || 'x'"><td>{{ c.cashier || '—' }}</td><td class="r">{{ c.orders }}</td><td class="r">{{ fmt(c.amount) }}</td><td class="r" :class="Number(c.discounts) ? 'rp-bad' : ''">{{ fmt(c.discounts) }}</td></tr>
                  <tr v-if="!(s.by_cashier || []).length"><td colspan="4" class="mp-muted">No sales</td></tr>
                </tbody>
                <tfoot v-if="(s.by_cashier || []).length"><tr><td>Total</td><td class="r">{{ sumBy(s.by_cashier, 'orders') }}</td><td class="r">{{ fmt(sumBy(s.by_cashier, 'amount')) }}</td><td class="r">{{ fmt(sumBy(s.by_cashier, 'discounts')) }}</td></tr></tfoot>
              </table>
            </div>
          </div>
        </ReportSection>

        <ReportSection v-if="(s.by_rider || []).length" anchor="sec-riders" title="Deliveries by rider" color="teal" icon="fa-solid fa-motorcycle"
          subtitle="Paid delivery orders per rider. “Cash to hand over” is what each rider collected in cash."
          :figure="sumBy(s.by_rider, 'orders')" figure-label="deliveries">
          <table class="rp-table">
            <thead><tr><th>Rider</th><th class="r">Deliveries</th><th class="r">Amount</th><th class="r">Cash to hand over</th></tr></thead>
            <tbody><tr v-for="x in s.by_rider" :key="x.rider"><td>{{ x.rider }}</td><td class="r">{{ x.orders }}</td><td class="r">{{ fmt(x.amount) }}</td><td class="r"><b>{{ fmt(x.cash) }}</b></td></tr></tbody>
            <tfoot><tr><td>Total</td><td class="r">{{ sumBy(s.by_rider, 'orders') }}</td><td class="r">{{ fmt(sumBy(s.by_rider, 'amount')) }}</td><td class="r">{{ fmt(sumBy(s.by_rider, 'cash')) }}</td></tr></tfoot>
          </table>
        </ReportSection>

        <ReportSection anchor="sec-menu" number="5" title="Menu items" color="amber" icon="fa-solid fa-bowl-food"
          subtitle="What sells and what earns. Margin = profit ÷ sales; red is below 40%; “no cost” means the item has no cost or recipe yet."
          :figure="itemRows.length" figure-label="items sold">
          <div v-if="itemRows.length" class="rp-grid-2">
            <div class="rs-block">
              <p class="rs-cap">Top 10 by sales</p>
              <SimpleChart type="bar" horizontal color="#d97706" :labels="topBySales.map((i) => i.name)" :values="topBySales.map((i) => i.amount)" :format="fmt" :height="Math.max(150, topBySales.length * 28)" />
            </div>
            <div class="rs-block">
              <p class="rs-cap">Top 10 by profit</p>
              <SimpleChart v-if="topByProfit.length" type="bar" horizontal color="#059669" :labels="topByProfit.map((i) => i.name)" :values="topByProfit.map((i) => i.profit)" :format="fmt" :height="Math.max(150, topByProfit.length * 28)" />
              <div v-else class="rp-bd-empty">Set a cost or recipe for menu items to see profit per item</div>
            </div>
          </div>
          <div v-if="itemRows.length" class="rs-divider"></div>
          <table class="rp-table">
            <thead><tr><th>#</th><th>Item</th><th class="r">Sold</th><th class="r">Sales</th><th class="r">Food cost</th><th class="r">Profit</th><th class="r">Margin</th></tr></thead>
            <tbody>
              <tr v-for="(i, idx) in itemRows" :key="i.name"><td>{{ idx + 1 }}</td><td>{{ i.name }}</td><td class="r">{{ qty(i.qty) }}</td><td class="r">{{ fmt(i.amount) }}</td><td class="r">{{ fmt(i.cost) }}</td><td class="r" :class="i.profit >= 0 ? 'rp-good' : 'rp-bad'">{{ fmt(i.profit) }}</td><td class="r" :class="i.cost === 0 ? 'mp-muted' : i.margin < 40 ? 'rp-bad' : ''">{{ i.cost === 0 ? 'no cost' : i.margin + '%' }}</td></tr>
              <tr v-if="!itemRows.length"><td colspan="7" class="mp-muted">No items sold in this period</td></tr>
            </tbody>
            <tfoot v-if="itemRows.length"><tr><td></td><td>Total</td><td></td><td class="r">{{ fmt(sumBy(itemRows, 'amount')) }}</td><td class="r">{{ fmt(sumBy(itemRows, 'cost')) }}</td><td class="r">{{ fmt(sumBy(itemRows, 'profit')) }}</td><td></td></tr></tfoot>
          </table>
          <p v-if="r.items_not_sold.length" class="mp-muted" style="margin-top: 8px; font-size: 11.5px"><b>Not sold at all:</b> {{ r.items_not_sold.join(', ') }}</p>
        </ReportSection>
      </div>

      <!-- ===================== GROUP 3: PEOPLE & STOCK ===================== -->
      <div class="rp-group">
        <div class="rp-group-h"><span class="g-no">3</span><span class="g-t">People &amp; stock</span><span class="g-s">customers, suppliers, expenses and staff</span></div>

        <ReportSection anchor="sec-udhaar" number="6" title="Udhaar (customer khata)" color="rose" icon="fa-solid fa-book"
          subtitle="Money customers still owe you. “Still to collect” covers all dates, so old unpaid bills are not forgotten."
          :figure="fmt(r.udhaar.outstanding)" figure-label="to collect">
          <div class="rp-grid-2">
            <table class="rp-table">
              <tbody>
                <tr><td>Bills given on udhaar in this period</td><td class="r">{{ fmt(r.udhaar.given) }}</td></tr>
                <tr><td>Udhaar collected in this period</td><td class="r rp-good">{{ fmt(r.udhaar.collected) }}</td></tr>
                <tr class="result" :class="{ loss: r.udhaar.outstanding > 0 }"><td>Still to collect (all time)</td><td class="r">{{ fmt(r.udhaar.outstanding) }}</td></tr>
              </tbody>
            </table>
            <table class="rp-table">
              <thead><tr><th>Customer</th><th>Phone</th><th class="r">Bills</th><th class="r">Due</th></tr></thead>
              <tbody>
                <tr v-for="d in r.udhaar.top_debtors" :key="d.name + d.phone"><td>{{ d.name }}</td><td>{{ d.phone || '' }}</td><td class="r">{{ d.bills }}</td><td class="r rp-bad">{{ fmt(d.due) }}</td></tr>
                <tr v-if="!r.udhaar.top_debtors.length"><td colspan="4" class="mp-muted">No pending udhaar</td></tr>
              </tbody>
            </table>
          </div>
        </ReportSection>

        <ReportSection v-if="r.purchases || r.inventory" anchor="sec-stock" number="7" title="Purchases, stock & wastage" color="violet" icon="fa-solid fa-boxes-stacked"
          subtitle="What you bought and still owe suppliers, the value of stock on hand, and food thrown away."
          :figure="fmt(r.purchases?.supplier_dues || 0)" figure-label="owed to suppliers">
          <div class="rp-grid-2">
            <table v-if="r.purchases" class="rp-table">
              <thead><tr><th>Supplier</th><th class="r">Bills</th><th class="r">Bought</th><th class="r">Still owed</th></tr></thead>
              <tbody><tr v-for="x in r.purchases.by_supplier" :key="x.supplier"><td>{{ x.supplier }}</td><td class="r">{{ x.bills }}</td><td class="r">{{ fmt(x.total) }}</td><td class="r" :class="Number(x.due) > 0 ? 'rp-bad' : ''">{{ fmt(x.due) }}</td></tr>
                <tr v-if="!r.purchases.by_supplier.length"><td colspan="4" class="mp-muted">No purchases in this period</td></tr></tbody>
              <tfoot><tr><td>Total</td><td class="r">{{ r.purchases.bills }}</td><td class="r">{{ fmt(r.purchases.total) }}</td><td class="r">{{ fmt(r.purchases.due) }}</td></tr></tfoot>
            </table>
            <table v-if="r.inventory" class="rp-table">
              <tbody>
                <tr><td>Stock value now (average cost)</td><td class="r">{{ fmt(r.inventory.stock_value) }}</td></tr>
                <tr><td>Stock used / sold in this period</td><td class="r">{{ fmt(r.inventory.used_value) }}</td></tr>
                <tr class="minus"><td>Wastage &amp; spoilage</td><td class="r">{{ fmt(r.inventory.wastage) }}</td></tr>
                <tr v-for="w in r.inventory.wastage_by_reason" :key="w.reason"><td style="padding-left: 20px" class="mp-muted">{{ w.reason }}</td><td class="r mp-muted">{{ fmt(w.value) }}</td></tr>
              </tbody>
            </table>
          </div>
          <template v-if="r.inventory">
            <div class="rs-divider"></div>
            <p class="rs-cap">Low stock — buy soon</p>
            <table class="rp-table">
              <thead><tr><th>Item</th><th class="r">In stock</th><th class="r">Alert at</th></tr></thead>
              <tbody><tr v-for="l in r.inventory.low" :key="l.name"><td>{{ l.name }}</td><td class="r rp-bad">{{ qty(l.stock) }} {{ l.unit }}</td><td class="r">{{ qty(l.min) }}</td></tr>
                <tr v-if="!r.inventory.low.length"><td colspan="3" class="mp-muted">All stock is above its alert level</td></tr></tbody>
            </table>
          </template>
        </ReportSection>

        <ReportSection anchor="sec-exp" number="8" title="Expenses" color="orange" icon="fa-solid fa-wallet"
          subtitle="Running costs by category. Expenses marked “Drawer cash” are also subtracted from the cash drawer."
          :figure="fmt(t.expenses)" figure-label="total expenses">
          <div class="rp-grid-2">
            <BreakdownChart :items="(s.expenses_by_category || []).map((e: any) => ({ label: e.category, value: Number(e.amount) }))" :fmt="fmt" center-label="expenses" :colors="['#ea580c', '#f59e0b', '#ef4444', '#8b5cf6', '#0ea5e9', '#14b8a6', '#64748b', '#ec4899']" empty-text="No expenses entered" />
            <table class="rp-table">
              <thead><tr><th>Category</th><th class="r">Amount</th><th class="r">Share</th></tr></thead>
              <tbody><tr v-for="e in s.expenses_by_category" :key="e.category"><td>{{ e.category }}</td><td class="r">{{ fmt(e.amount) }}</td><td class="r">{{ pct(e.amount, t.expenses) }}</td></tr>
                <tr v-if="!(s.expenses_by_category || []).length"><td colspan="3" class="mp-muted">No expenses entered</td></tr></tbody>
              <tfoot><tr><td>Total</td><td class="r">{{ fmt(t.expenses) }}</td><td></td></tr></tfoot>
            </table>
          </div>
        </ReportSection>

        <ReportSection v-if="r.staff" anchor="sec-staff" number="9" title="Staff — attendance & salaries" color="teal" icon="fa-solid fa-id-badge"
          :subtitle="`${r.staff.days} day(s) in this period · ${r.staff.active} active staff · monthly payroll ${fmt(r.staff.monthly_payroll)}`"
          :figure="fmt(r.staff.salary_due)" figure-label="salaries unpaid">
          <table class="rp-table">
            <thead><tr><th>Staff</th><th>Type</th><th class="r">Present</th><th class="r">Absent</th><th class="r">Half day</th><th class="r">Leave</th><th class="r">Off</th><th class="r">Not marked</th><th class="r">Salary</th><th class="r">Paid</th><th class="r">Advances</th></tr></thead>
            <tbody>
              <tr v-for="m in r.staff.rows" :key="m.name"><td>{{ m.name }}</td><td>{{ m.type || '' }}</td><td class="r rp-good">{{ m.present }}</td><td class="r" :class="m.absent ? 'rp-bad' : ''">{{ m.absent }}</td><td class="r">{{ m.half_day }}</td><td class="r">{{ m.leave }}</td><td class="r">{{ m.off }}</td><td class="r mp-muted">{{ m.not_marked }}</td><td class="r">{{ fmt(m.salary) }}</td><td class="r">{{ fmt(m.salary_paid) }}</td><td class="r">{{ fmt(m.advances) }}</td></tr>
              <tr v-if="!r.staff.rows.length"><td colspan="11" class="mp-muted">No staff added</td></tr>
            </tbody>
            <tfoot v-if="r.staff.rows.length"><tr><td>Total</td><td></td><td class="r">{{ sumBy(r.staff.rows, 'present') }}</td><td class="r">{{ sumBy(r.staff.rows, 'absent') }}</td><td class="r">{{ sumBy(r.staff.rows, 'half_day') }}</td><td class="r">{{ sumBy(r.staff.rows, 'leave') }}</td><td class="r">{{ sumBy(r.staff.rows, 'off') }}</td><td></td><td class="r">{{ fmt(r.staff.monthly_payroll) }}</td><td class="r">{{ fmt(r.staff.salary_paid) }}</td><td class="r">{{ fmt(r.staff.advances) }}</td></tr></tfoot>
          </table>
        </ReportSection>
      </div>

      <ReportSection anchor="sec-help" title="How these numbers are calculated" color="slate" icon="fa-solid fa-circle-question" subtitle="Short definitions of every figure in this report.">
        <div class="rp-gloss">
          <div v-for="g in REPORT_GLOSSARY" :key="g.term"><b>{{ g.term }}:</b> {{ g.text }}</div>
        </div>
      </ReportSection>
    </div>
  </div>
</template>

<script setup lang="ts">
import '@/styles/module-pages.css';
import { ref, computed, onMounted } from 'vue';
import api from '@/api';
import SimpleChart from '@/components/charts/SimpleChart.vue';
import ReportInsights from '@/components/restaurant/ReportInsights.vue';
import BreakdownChart from '@/components/charts/BreakdownChart.vue';
import DeltaChip from '@/components/restaurant/DeltaChip.vue';
import ReportSection from '@/components/restaurant/ReportSection.vue';
import { REPORT_GLOSSARY } from '@/utils/reportInsights';
import { money, apiError, paymentLabel, ORDER_TYPE_LABELS } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printReport, periodLabel } from '@/utils/printReport';
import { todayIso } from '@/api/staff';
import { useToastStore } from '@/stores/toast';

const { showToast } = useToastStore();
const { settings, loadSettings } = useRestaurant();

const presets = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: 'week', label: 'Last 7 days' },
  { key: 'month', label: 'This month' },
  { key: 'last_month', label: 'Last month' },
];
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const preset = ref('month');
const now = new Date();
const from = ref(iso(new Date(now.getFullYear(), now.getMonth(), 1)));
const to = ref(todayIso());
const r = ref<any>(null);
const loading = ref(false);
const reportEl = ref<HTMLElement | null>(null);

const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const qty = (v: any) => (Number(v) % 1 === 0 ? Number(v) : Number(v).toFixed(2));
const typeLabel = (k: string) => ORDER_TYPE_LABELS[k] || k;
const pct = (a: any, b: any) => (Number(b) > 0 ? Math.round((Number(a) / Number(b)) * 100) + '%' : '—');
const sumBy = (list: any[], key: string) => Math.round((list || []).reduce((t, x) => t + Number(x[key] || 0), 0) * 100) / 100;
const dayShort = (d: string) => new Date(String(d).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
const hourLabel = (h: number) => `${((h + 11) % 12) + 1}:00 ${h < 12 ? 'am' : 'pm'}`;

const s = computed(() => r.value?.summary || {});
const t = computed(() => s.value.totals || {});
const p = computed(() => s.value.previous?.totals || null);
const dayLong = (d: string) => new Date(String(d).substring(0, 10) + 'T00:00:00').toLocaleDateString('en-PK', { weekday: 'short', day: 'numeric', month: 'short' });
// One row per day that had sales or expenses
const dayRows = computed(() => {
  const exp: Record<string, number> = Array.isArray(s.value.expenses_by_day) ? {} : (s.value.expenses_by_day || {});
  const map = new Map<string, any>();
  for (const d of s.value.by_day || []) {
    const k = String(d.d).substring(0, 10);
    map.set(k, { d: k, orders: Number(d.orders), sales: Number(d.sales), tax: Number(d.tax || 0), food_cost: Number(d.food_cost || 0), expenses: 0 });
  }
  for (const [k, v] of Object.entries(exp)) {
    if (!map.has(k)) map.set(k, { d: k, orders: 0, sales: 0, tax: 0, food_cost: 0, expenses: 0 });
    map.get(k).expenses = Number(v);
  }
  return [...map.values()]
    .map((x) => ({ ...x, profit: Math.round((x.sales - x.tax - x.food_cost - x.expenses) * 100) / 100 }))
    .sort((a, b) => a.d.localeCompare(b.d));
});
// Headline cards: colour, icon, value, comparison
const kpis = computed(() => {
  const x = r.value || {};
  const prev = p.value;
  return [
    { label: 'Total sales', icon: 'fa-solid fa-cash-register', color: 'blue', value: fmt(t.value.sales), now: t.value.sales, before: prev ? prev.sales : undefined, lower: false, tone: '', sub: prev ? `before ${fmt(prev.sales)}` : `${t.value.orders || 0} bills` },
    { label: t.value.net_profit >= 0 ? 'Net profit' : 'Net loss', icon: 'fa-solid fa-sack-dollar', color: t.value.net_profit >= 0 ? 'green' : 'rose', value: fmt(t.value.net_profit), now: t.value.net_profit, before: prev ? prev.net_profit : undefined, lower: false, tone: t.value.net_profit >= 0 ? 'good' : 'bad', sub: `${margin.value}% of sales` },
    { label: 'Cash in drawer', icon: 'fa-solid fa-money-bill-wave', color: 'indigo', value: fmt(x.drawer?.expected_in_drawer), now: 0, before: undefined, lower: false, tone: '', sub: 'should be there now' },
    { label: 'Udhaar to collect', icon: 'fa-solid fa-book', color: 'rose', value: fmt(x.udhaar?.outstanding), now: 0, before: undefined, lower: false, tone: Number(x.udhaar?.outstanding) > 0 ? 'bad' : '', sub: 'all customers, all time' },
    { label: 'Food cost', icon: 'fa-solid fa-carrot', color: 'amber', value: fmt(t.value.food_cost), now: t.value.food_cost, before: prev ? prev.food_cost : undefined, lower: true, tone: '', sub: `${pct(t.value.food_cost, t.value.net_revenue)} of revenue` },
    { label: 'Expenses', icon: 'fa-solid fa-wallet', color: 'orange', value: fmt(t.value.expenses), now: t.value.expenses, before: prev ? prev.expenses : undefined, lower: true, tone: '', sub: 'incl. salaries paid' },
    { label: 'Owed to suppliers', icon: 'fa-solid fa-truck-field', color: 'violet', value: fmt(x.purchases?.supplier_dues || 0), now: 0, before: undefined, lower: false, tone: Number(x.purchases?.supplier_dues) > 0 ? 'bad' : '', sub: 'supplier balances' },
    { label: 'Stock value now', icon: 'fa-solid fa-boxes-stacked', color: 'teal', value: fmt(x.inventory?.stock_value || 0), now: 0, before: undefined, lower: false, tone: '', sub: `${x.inventory?.items || 0} stock items` },
  ];
});

const jumps = computed(() => [
  { id: 'sec-pl', label: 'Profit & loss', icon: 'fa-solid fa-scale-balanced', color: '#059669' },
  ...(dayRows.value.length ? [{ id: 'sec-days', label: 'Day by day', icon: 'fa-solid fa-calendar-days', color: '#059669' }] : []),
  { id: 'sec-cash', label: 'Cash drawer', icon: 'fa-solid fa-money-bill-wave', color: '#4f46e5' },
  { id: 'sec-sales', label: 'Sales', icon: 'fa-solid fa-cash-register', color: '#0284c7' },
  { id: 'sec-menu', label: 'Menu items', icon: 'fa-solid fa-bowl-food', color: '#d97706' },
  { id: 'sec-udhaar', label: 'Udhaar', icon: 'fa-solid fa-book', color: '#e11d48' },
  ...(r.value?.purchases || r.value?.inventory ? [{ id: 'sec-stock', label: 'Stock', icon: 'fa-solid fa-boxes-stacked', color: '#7c3aed' }] : []),
  { id: 'sec-exp', label: 'Expenses', icon: 'fa-solid fa-wallet', color: '#ea580c' },
  ...(r.value?.staff ? [{ id: 'sec-staff', label: 'Staff', icon: 'fa-solid fa-id-badge', color: '#0d9488' }] : []),
]);
function jump(id: string) {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

const margin = computed(() => (Number(t.value.sales) > 0 ? Math.round((Number(t.value.net_profit) / Number(t.value.sales)) * 100) : 0));
const hourRows = computed(() => [...(r.value?.by_hour || [])].sort((a: any, b: any) => Number(a.h) - Number(b.h)));
const topBySales = computed(() => [...itemRows.value].sort((a: any, b: any) => b.amount - a.amount).slice(0, 10));
const topByProfit = computed(() => itemRows.value.filter((i: any) => i.cost > 0).sort((a: any, b: any) => b.profit - a.profit).slice(0, 10));
const itemRows = computed(() =>
  (s.value.top_items || []).map((i: any) => {
    const amount = Number(i.amount);
    const cost = Number(i.cost);
    return { name: i.name, qty: Number(i.qty), amount, cost, profit: amount - cost, margin: amount > 0 ? Math.round(((amount - cost) / amount) * 100) : 0 };
  })
);

function applyPreset(key: string) {
  preset.value = key;
  const n = new Date();
  if (key === 'today') from.value = to.value = iso(n);
  if (key === 'yesterday') { const y = new Date(n); y.setDate(y.getDate() - 1); from.value = to.value = iso(y); }
  if (key === 'week') { const w = new Date(n); w.setDate(w.getDate() - 6); from.value = iso(w); to.value = iso(n); }
  if (key === 'month') { from.value = iso(new Date(n.getFullYear(), n.getMonth(), 1)); to.value = iso(n); }
  if (key === 'last_month') { from.value = iso(new Date(n.getFullYear(), n.getMonth() - 1, 1)); to.value = iso(new Date(n.getFullYear(), n.getMonth(), 0)); }
  load();
}

async function load() {
  loading.value = true;
  try {
    r.value = (await api.get('/restaurant/reports/business', { params: { from: from.value, to: to.value } })).data.data;
  } catch (e) {
    showToast(apiError(e, 'Could not load the report'), 'error');
  } finally {
    loading.value = false;
  }
}

function print() {
  if (!r.value) return;
  printReport({ element: reportEl.value, title: 'Business Report', period: periodLabel(r.value.from, r.value.to), shop: r.value.shop, printedBy: r.value.generated_by });
}

onMounted(async () => {
  await loadSettings().catch(() => {});
  load();
});
</script>
