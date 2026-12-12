<template>
  <div ref="rootEl" class="flex h-full min-h-[calc(100vh-7rem)] gap-3 p-3 bg-gray-50">
    <!-- ======================= LEFT: MENU ======================= -->
    <section class="flex-1 flex flex-col min-w-0 bg-white rounded-xl border border-gray-200">
      <div class="p-3 border-b border-gray-100 flex flex-wrap items-center gap-2">
        <div class="relative flex-1 min-w-[180px]">
          <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
          <input
            v-model="search"
            type="text"
            placeholder="Search menu..."
            class="w-full pl-9 pr-3 py-2 rounded-lg border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-200"
          />
        </div>
        <button class="px-3 py-2 text-sm rounded-lg border border-gray-200 hover:bg-gray-50" @click="loadMenu" title="Refresh menu">
          <i class="fa-solid fa-rotate"></i>
        </button>
      </div>

      <!-- Categories -->
      <div class="px-3 pt-3 flex gap-2 overflow-x-auto pb-2">
        <button
          class="shrink-0 px-4 py-2 rounded-full text-sm font-medium border transition"
          :class="activeCategory === null ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
          @click="activeCategory = null"
        >All</button>
        <button
          v-for="c in categories"
          :key="c.id"
          class="shrink-0 px-4 py-2 rounded-full text-sm font-medium border transition"
          :class="activeCategory === c.id ? 'text-white' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
          :style="activeCategory === c.id ? { background: c.color || '#111827', borderColor: c.color || '#111827' } : {}"
          @click="activeCategory = c.id"
        >
          {{ c.name }}<span v-if="c.name_ur" class="ml-1 opacity-80 font-normal" dir="rtl">{{ c.name_ur }}</span>
        </button>
      </div>

      <!-- Items -->
      <div class="flex-1 overflow-y-auto p-3">
        <div v-if="loadingMenu" class="text-center text-gray-400 py-16">Loading menu...</div>

        <div v-else-if="!items.length" class="text-center py-16">
          <div class="text-4xl mb-2">🍽️</div>
          <p class="text-gray-600 mb-1">The menu is empty.</p>
          <p class="text-gray-400 text-sm">Add items in <b>Restaurant &rsaquo; Menu</b>, or load the starter menu there.</p>
        </div>

        <div v-else class="grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
          <div
            v-for="it in visibleItems"
            :key="it.id"
            class="group relative rounded-xl border text-left overflow-hidden transition select-none"
            :class="it.is_available ? 'border-gray-200 hover:border-emerald-300 hover:shadow-md cursor-pointer bg-white' : 'border-gray-200 bg-gray-100 opacity-60 cursor-not-allowed'"
            @click="addToCart(it)"
          >
            <div class="w-full aspect-[4/3] flex items-center justify-center text-3xl overflow-hidden" :style="{ background: it.image ? '#f8f8fb' : tileColor(it) }">
              <img v-if="it.image" :src="itemImage(it)" class="max-h-full max-w-full object-contain" alt="" @error="($event.target as HTMLImageElement).style.display = 'none'" />
              <span v-else class="text-white/90 font-bold">{{ initials(it.name) }}</span>
            </div>
            <div class="p-2">
              <div class="text-sm font-semibold text-gray-800 leading-tight line-clamp-2">{{ it.name }}</div>
              <div v-if="it.name_ur" class="text-xs text-gray-500 mt-0.5" dir="rtl">{{ it.name_ur }}</div>
              <div class="mt-1 flex items-center justify-between">
                <span class="text-sm font-bold text-emerald-700">{{ fmt(it.price) }}</span>
                <span class="text-[10px] text-gray-400">/{{ it.unit }}</span>
              </div>
            </div>
            <span v-if="!it.is_available" class="absolute top-2 left-2 bg-gray-800 text-white text-[10px] font-bold px-2 py-0.5 rounded">SOLD OUT</span>
            <button
              class="absolute top-1 right-1 w-7 h-7 rounded-full bg-white/90 text-gray-600 text-xs shadow opacity-0 group-hover:opacity-100 transition"
              :title="it.is_available ? 'Mark sold out' : 'Mark available'"
              @click.stop="toggleSoldOut(it)"
            >
              <i :class="it.is_available ? 'fa-solid fa-ban' : 'fa-solid fa-check'"></i>
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- ======================= RIGHT: ORDER ======================= -->
    <section class="w-[400px] shrink-0 flex flex-col bg-white rounded-xl border border-gray-200">
      <!-- Running orders -->
      <div class="p-3 border-b border-gray-100 flex items-center gap-2">
        <button class="flex-1 flex items-center justify-between px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 hover:bg-amber-100 transition" @click="showRunning = true">
          <span class="text-sm font-semibold text-amber-900"><i class="fa-solid fa-list-check mr-1"></i>Running orders</span>
          <span class="text-xs font-bold text-white bg-amber-500 rounded-full px-2 py-0.5">{{ openOrders.length }}</span>
        </button>
        <button class="px-3 py-2 rounded-xl border border-gray-200 hover:bg-gray-50 text-sm" title="Tables" @click="showRunning = true; runningTab = 'tables'">
          <i class="fa-solid fa-chair"></i>
        </button>
      </div>

      <!-- Order type -->
      <div class="p-3 border-b border-gray-100 space-y-2">
        <div class="flex items-center justify-between">
          <span class="text-sm font-semibold text-gray-800">
            <template v-if="editingOrder">Editing token <span class="text-emerald-700">#{{ editingOrder.token_label }}</span></template>
            <template v-else>New order</template>
          </span>
          <button v-if="editingOrder || cart.length" class="text-xs text-gray-500 hover:text-red-600" @click="resetCart">
            <i class="fa-solid fa-xmark mr-1"></i>{{ editingOrder ? 'Close' : 'Clear' }}
          </button>
        </div>
        <div class="grid gap-1 p-1 bg-gray-100 rounded-lg" :style="{ gridTemplateColumns: `repeat(${orderTypes.length || 1}, minmax(0, 1fr))` }">
          <button
            v-for="t in orderTypes"
            :key="t.key"
            class="py-1.5 rounded-md text-sm font-medium transition"
            :class="orderType === t.key ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-800'"
            @click="orderType = t.key"
          >{{ t.label }}</button>
        </div>

        <div v-if="orderType === 'dine_in'">
          <select v-model="tableLabel" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm">
            <option value="">Select table (optional)</option>
            <option v-for="t in settings?.tables || []" :key="t" :value="t">{{ t }}{{ busyTables.has(t) ? ' • occupied' : '' }}</option>
          </select>
        </div>
        <!-- Customer (all order types, optional). A phone number finds the saved customer or saves a new one. -->
        <div class="grid grid-cols-2 gap-2">
          <input v-model="customerPhone" placeholder="Customer phone" inputmode="tel" class="px-3 py-2 rounded-lg border border-gray-200 text-sm" @blur="lookupCustomer" />
          <input v-model="customerName" placeholder="Customer name" class="px-3 py-2 rounded-lg border border-gray-200 text-sm" />
          <div v-if="customerFound" class="col-span-2 -mt-1 text-[11px] text-emerald-700"><i class="fa-solid fa-user-check"></i> Saved customer: {{ customerFound }}</div>
          <input v-if="orderType === 'delivery'" v-model="customerAddress" placeholder="Delivery address" class="col-span-2 px-3 py-2 rounded-lg border border-gray-200 text-sm" />
          <select v-if="orderType === 'delivery'" v-model="riderId" class="col-span-2 px-3 py-2 rounded-lg border border-gray-200 text-sm">
            <option :value="null">{{ riders.length ? 'Select rider' : 'No riders (add staff with type Rider)' }}</option>
            <option v-for="r in riders" :key="r.id" :value="r.id">{{ r.name }}{{ r.phone ? ' · ' + r.phone : '' }}</option>
          </select>
        </div>
      </div>

      <!-- Cart -->
      <div class="flex-1 overflow-y-auto p-3 space-y-2">
        <div v-if="!cart.length" class="text-center text-gray-400 text-sm py-10">
          <i class="fa-solid fa-bowl-food text-3xl mb-2 block"></i>
          Tap menu items to add them
        </div>
        <div v-for="(line, idx) in cart" :key="line.key" class="rounded-lg border border-gray-100 p-2">
          <div class="flex items-start gap-2">
            <div class="flex-1 min-w-0">
              <div class="text-sm font-medium text-gray-800 truncate">{{ line.name }}</div>
              <div class="text-xs text-gray-500">{{ fmt(line.price) }} / {{ line.unit }}</div>
            </div>
            <div class="flex items-center gap-1">
              <button class="w-7 h-7 rounded-md bg-gray-100 hover:bg-gray-200 text-sm" @click="changeQty(idx, -1)">−</button>
              <input
                v-model.number="line.quantity"
                type="number"
                :step="line.allowDecimal || line.amount !== null ? 0.001 : 1"
                min="0"
                title="Quantity"
                class="w-16 text-center text-sm border border-gray-200 rounded-md py-1"
                @focus="startQtyEdit(line, $event)"
                @input="line.amount = null"
                @change="normalizeQty(idx)"
              />
              <button class="w-7 h-7 rounded-md bg-gray-100 hover:bg-gray-200 text-sm" @click="changeQty(idx, 1)">+</button>
            </div>
            <!-- Amount: type Rs 200 and the quantity is worked out (and the other way round) -->
            <div class="relative w-24">
              <span class="absolute left-1.5 top-1/2 -translate-y-1/2 text-[10px] text-gray-400">{{ currency }}</span>
              <input
                :value="line.amountText ?? lineAmount(line)"
                type="number"
                min="0"
                step="1"
                title="Amount: type an amount to sell by price (e.g. Rs 200 worth)"
                class="w-full pl-6 pr-1 text-right text-sm font-semibold border rounded-md py-1"
                :class="line.amount !== null ? 'border-amber-400 bg-amber-50' : 'border-gray-200'"
                @focus="startAmountEdit(line, $event)"
                @input="setAmount(idx, ($event.target as HTMLInputElement).value)"
                @blur="endAmountEdit(idx)"
              />
            </div>
          </div>
          <div v-if="line.amount !== null" class="mt-1 text-[11px] text-amber-700">
            <i class="fa-solid fa-scale-balanced"></i> Sold by amount: {{ fmt(line.amount) }} = {{ qtyTxt(line.quantity) }} {{ line.unit }}
          </div>
          <div class="mt-1 flex items-center gap-2">
            <input v-model="line.notes" placeholder="Note for kitchen (e.g. less spicy)" class="flex-1 text-xs px-2 py-1 rounded border border-gray-100 bg-gray-50" />
            <button class="text-xs text-gray-400 hover:text-red-600" title="Remove item" @click="cart.splice(idx, 1)"><i class="fa-solid fa-trash"></i></button>
          </div>
        </div>
      </div>

      <!-- Totals -->
      <div class="p-3 border-t border-gray-100 space-y-1 text-sm">
        <div class="flex justify-between text-gray-600"><span>Subtotal</span><span>{{ fmt(est.subtotal) }}</span></div>
        <div class="flex justify-between items-center text-gray-600">
          <span>Discount</span>
          <input v-model.number="discount" type="number" min="0" class="w-24 text-right border border-gray-200 rounded px-2 py-0.5" />
        </div>
        <div v-if="est.service > 0" class="flex justify-between text-gray-600"><span>Service ({{ settings?.service_charge_percent }}%)</span><span>{{ fmt(est.service) }}</span></div>
        <div v-if="est.tax > 0" class="flex justify-between text-gray-600"><span>{{ settings?.tax_label || 'Tax' }} ({{ settings?.tax_percent }}%)</span><span>{{ fmt(est.tax) }}</span></div>
        <div v-if="est.delivery > 0" class="flex justify-between text-gray-600"><span>Delivery</span><span>{{ fmt(est.delivery) }}</span></div>
        <div class="flex justify-between text-lg font-bold text-gray-900 pt-1"><span>Total</span><span>{{ fmt(est.total) }}</span></div>

        <div v-if="settings?.cashier_can_change_copies" class="flex items-center gap-3 pt-2 text-xs text-gray-600">
          <label class="flex items-center gap-1">KOT copies
            <select v-model.number="kotCopies" class="border border-gray-200 rounded px-1 py-0.5"><option v-for="n in [0,1,2,3]" :key="n" :value="n">{{ n }}</option></select>
          </label>
          <label class="flex items-center gap-1">Bill copies
            <select v-model.number="receiptCopies" class="border border-gray-200 rounded px-1 py-0.5"><option v-for="n in [0,1,2,3]" :key="n" :value="n">{{ n }}</option></select>
          </label>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2">
          <button
            class="py-3 rounded-lg font-semibold text-sm border-2 border-gray-800 text-gray-800 hover:bg-gray-50 disabled:opacity-40"
            :disabled="!cart.length || saving"
            @click="sendToKitchen"
          >
            <i class="fa-solid fa-fire-burner mr-1"></i>{{ editingOrder ? 'Update & KOT' : settings?.kitchen_flow === false ? 'Save & print KOT' : 'Send to Kitchen' }}
          </button>
          <button
            class="py-3 rounded-lg font-semibold text-sm bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-40"
            :disabled="!cart.length || saving"
            @click="openPay"
          >
            <i class="fa-solid fa-money-bill-wave mr-1"></i>Pay {{ fmt(est.total) }}
          </button>
        </div>
      </div>
    </section>

    <!-- ======================= RUNNING ORDERS ======================= -->
    <AppModal v-model="showRunning" title="Running orders" size="xl">
      <div class="flex flex-wrap items-center gap-2 mb-3">
        <div class="mp-tabs">
          <button class="mp-tab" :class="{ active: runningTab === 'orders' }" @click="runningTab = 'orders'">Orders ({{ openOrders.length }})</button>
          <button class="mp-tab" :class="{ active: runningTab === 'tables' }" @click="runningTab = 'tables'">Tables</button>
        </div>
        <template v-if="runningTab === 'orders'">
          <div class="mp-tabs">
            <button v-for="f in runningFilters" :key="f.key" class="mp-tab" :class="{ active: runningFilter === f.key }" @click="runningFilter = f.key">{{ f.label }}</button>
          </div>
          <input v-model="runningSearch" class="mp-input" placeholder="Token, table, customer…" />
        </template>
        <span class="flex-1"></span>
        <button class="mp-btn mp-btn-ghost" @click="loadOpenOrders"><i class="fa-solid fa-rotate"></i></button>
      </div>

      <!-- Orders as cards -->
      <div v-if="runningTab === 'orders'">
        <div v-if="!runningShown.length" class="mp-empty">No running orders</div>
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr))">
          <div v-for="o in runningShown" :key="o.id" class="min-w-0 overflow-hidden rounded-xl border p-3 flex flex-col gap-2"
               :class="o.kitchen_status === 'ready' ? 'border-green-300 bg-green-50' : 'border-gray-200 bg-white'">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="text-xl font-black text-gray-900">#{{ o.token_label }}</div>
                <div class="text-xs text-gray-500">{{ o.table_label ? 'Table ' + o.table_label : typeLabel(o.order_type) }}<span v-if="o.customer_name"> · {{ o.customer_name }}</span></div>
              </div>
              <div class="text-right shrink-0">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap" :class="o.kitchen_status === 'ready' ? 'bg-green-600 text-white' : o.kitchen_status === 'served' ? 'bg-gray-200 text-gray-700' : 'bg-amber-100 text-amber-800'">
                  {{ o.kitchen_status === 'ready' ? 'Food ready' : o.kitchen_status === 'served' ? 'Served' : 'Cooking' }}
                </span>
                <div class="text-[11px] mt-1" :class="minutesAgo(o.created_at) >= 30 ? 'text-red-600 font-semibold' : 'text-gray-400'">{{ minutesAgo(o.created_at) }} min</div>
              </div>
            </div>
            <div class="text-xs text-gray-600 leading-5 line-clamp-2 min-h-[2.5rem] break-words">{{ o.items.map((i) => qtyTxt(i.quantity) + '× ' + i.name).join(', ') }}</div>
            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
              <span class="text-xs text-gray-500">{{ o.items.length }} item(s)</span>
              <span class="text-lg font-extrabold text-gray-900">{{ fmt(o.total) }}</span>
            </div>
            <div class="grid grid-cols-3 gap-1.5">
              <button class="mp-btn mp-btn-ghost justify-center" title="Print bill for the table" @click="printTableBill(o)"><i class="fa-solid fa-print"></i> Bill</button>
              <button class="mp-btn mp-btn-light justify-center" @click="openRunning(o)"><i class="fa-solid fa-plus"></i> Add</button>
              <button class="mp-btn mp-btn-primary justify-center" @click="payRunning(o)"><i class="fa-solid fa-money-bill-wave"></i> Pay</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Tables view -->
      <div v-else>
        <div v-if="!(settings?.tables || []).length" class="mp-hint">No tables yet. Add them in Settings › Restaurant › Order types &amp; tables.</div>
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(130px, 1fr))">
          <button v-for="t in settings?.tables || []" :key="t"
                  class="rounded-2xl border-2 p-3 text-left transition hover:shadow-md"
                  :class="tableOrder(t) ? (tableOrder(t)!.kitchen_status === 'ready' ? 'border-green-400 bg-green-50' : 'border-amber-300 bg-amber-50') : 'border-dashed border-gray-300 bg-white'"
                  @click="tableOrder(t) ? openRunning(tableOrder(t)!) : startTable(t)">
            <div class="text-lg font-black text-gray-800">{{ t }}</div>
            <template v-if="tableOrder(t)">
              <div class="text-xs text-gray-600">#{{ tableOrder(t)!.token_label }} · {{ minutesAgo(tableOrder(t)!.created_at) }}m</div>
              <div class="text-sm font-bold">{{ fmt(tableOrder(t)!.total) }}</div>
            </template>
            <div v-else class="text-xs text-gray-400">Free · tap to start</div>
          </button>
        </div>
      </div>
    </AppModal>

    <!-- ======================= PAY MODAL ======================= -->
    <div v-if="showPay" class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" @click.self="showPay = false">
      <div class="bg-white rounded-2xl w-full max-w-md p-5 space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-bold">Receive payment</h3>
          <button class="text-gray-400 hover:text-gray-700" @click="showPay = false"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="text-center">
          <div class="text-xs text-gray-500">Amount due</div>
          <div class="text-3xl font-extrabold text-gray-900">{{ fmt(est.total) }}</div>
          <div class="text-[11px] text-gray-400">Final total is confirmed by the server</div>
        </div>
        <div class="grid grid-cols-3 gap-2">
          <button
            v-for="m in paymentMethods"
            :key="m.key"
            class="py-2 rounded-lg border text-sm font-medium"
            :class="payMethod === m.key ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-gray-200 hover:bg-gray-50'"
            @click="payMethod = m.key"
          >{{ m.label }}</button>
          <button
            v-if="settings?.allow_credit"
            class="py-2 rounded-lg border text-sm font-medium"
            :class="payMethod === CREDIT_METHOD ? 'border-amber-600 bg-amber-50 text-amber-800' : 'border-gray-200 hover:bg-gray-50'"
            @click="payMethod = CREDIT_METHOD"
          >Udhaar</button>
        </div>

        <!-- Udhaar: pick or add the customer whose khata gets this bill -->
        <div v-if="payMethod === CREDIT_METHOD" class="space-y-2">
          <div v-if="creditCustomer" class="flex items-center justify-between p-2 rounded-lg bg-amber-50 border border-amber-200">
            <div>
              <div class="font-semibold text-sm">{{ creditCustomer.name }}</div>
              <div class="text-xs text-gray-600">{{ creditCustomer.phone || 'No phone' }} · Current khata {{ fmt(creditCustomer.balance) }}</div>
            </div>
            <button class="text-xs text-gray-500 hover:text-red-600" @click="creditCustomer = null">Change</button>
          </div>
          <template v-else>
            <input v-model="customerQuery" placeholder="Search customer by name or phone" class="w-full px-3 py-2 border border-gray-200 rounded-lg" @input="searchCustomers" />
            <div v-if="customerResults.length" class="max-h-40 overflow-y-auto border border-gray-100 rounded-lg divide-y">
              <button v-for="c in customerResults" :key="c.id" class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50" @click="creditCustomer = c">
                {{ c.name }} <span class="text-gray-400">{{ c.phone }}</span>
              </button>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <input v-model="newCustomerName" placeholder="New customer name" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" />
              <input v-model="newCustomerPhone" placeholder="Phone" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" />
            </div>
            <button class="w-full py-2 rounded-lg border border-gray-200 text-sm hover:bg-gray-50 disabled:opacity-40" :disabled="!newCustomerName.trim() || saving" @click="addCustomer">
              <i class="fa-solid fa-user-plus mr-1"></i>Add customer
            </button>
          </template>
          <p class="text-xs text-gray-500">The full bill goes on the customer's khata. Payments are received later in Customers › Receipts.</p>
        </div>

        <div v-if="payMethod === 'cash'" class="space-y-2">
          <label class="text-sm text-gray-600">Cash received</label>
          <input v-model.number="amountReceived" type="number" min="0" class="w-full text-2xl font-bold px-3 py-2 border border-gray-200 rounded-lg" @focus="($event.target as HTMLInputElement).select()" />
          <div class="flex gap-2 flex-wrap">
            <button v-for="q in quickCash" :key="q" class="px-3 py-1 text-xs rounded-full bg-gray-100 hover:bg-gray-200" @click="amountReceived = q">{{ fmt(q) }}</button>
          </div>
          <div class="flex justify-between text-sm" :class="changeDue < 0 ? 'text-red-600' : 'text-green-700'">
            <span>{{ changeDue < 0 ? 'Short by' : 'Change to return' }}</span>
            <span class="font-bold">{{ fmt(Math.abs(changeDue)) }}</span>
          </div>
        </div>
        <div v-else-if="payMethod !== CREDIT_METHOD" class="space-y-1">
          <label class="text-sm text-gray-600">
            Transaction reference
            <span v-if="selectedMethod?.requires_reference" class="text-red-600">*</span>
          </label>
          <input v-model="payReference" placeholder="e.g. TID from Easypaisa / JazzCash SMS" class="w-full px-3 py-2 border border-gray-200 rounded-lg" />
          <p class="text-xs text-gray-400">Check the merchant phone / SoundBox, then confirm.</p>
        </div>
        <button
          class="w-full py-3 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 disabled:opacity-40"
          :disabled="saving || (payMethod === 'cash' && changeDue < 0) || (payMethod === CREDIT_METHOD && !creditCustomer)"
          @click="confirmPay"
        >
          <i class="fa-solid fa-check mr-1"></i>Confirm & Print
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { restaurantApi, mediaUrl, money, apiError, ORDER_TYPE_LABELS, CREDIT_METHOD } from '@/api/restaurant';
import type { MenuCategory, MenuItem, RestaurantOrder, OrderPayload } from '@/api/restaurant';
import { useRestaurant } from '@/composables/useRestaurant';
import { printKot, printKotAndReceipt, printReceipt } from '@/utils/restaurantPrint';
import AppModal from '@/components/common/AppModal.vue';
import '@/styles/module-pages.css';
import { useToastStore } from '@/stores/toast';

interface CartLine {
  key: string;
  menuItemId: number;
  name: string;
  price: number;
  unit: string;
  allowDecimal: boolean;
  quantity: number;
  amount: number | null; // set when sold by amount (e.g. Rs 200 worth); null = qty x price
  amountText?: string | null; // what the cashier is typing in the amount box (may be empty while typing)
  prevQty?: number; // quantity before editing, restored if the box is left empty / 0
  notes: string;
}

const round3 = (n: number) => Math.round(n * 1000) / 1000;
const currency = computed(() => settings.value?.currency || 'Rs');
/** Line total: the typed amount, or quantity x price. */
function lineAmount(l: CartLine): number {
  return l.amount !== null ? l.amount : Math.round(l.price * (Number(l.quantity) || 0) * 100) / 100;
}
/** Clicking a box selects its number, so typing replaces it. */
function selectAll(e: Event) {
  const el = e.target as HTMLInputElement;
  setTimeout(() => el.select(), 0);
}
function startQtyEdit(line: CartLine, e: Event) {
  line.prevQty = Number(line.quantity) || 1;
  selectAll(e);
}
function startAmountEdit(line: CartLine, e: Event) {
  line.amountText = String(lineAmount(line));
  selectAll(e);
}
/** Amount typed -> quantity = amount / price. While the box is empty nothing changes (the cashier is typing). */
function setAmount(idx: number, raw: string) {
  const line = cart.value[idx];
  line.amountText = raw;
  const amt = Number(raw);
  if (!raw || !(amt > 0) || !(line.price > 0)) return;
  line.amount = Math.round(amt * 100) / 100;
  line.quantity = Math.max(0.001, round3(line.amount / line.price));
}
/** Leaving the amount box: empty/0 keeps the previous amount; an amount equal to qty x price is a normal line. */
function endAmountEdit(idx: number) {
  const line = cart.value[idx];
  if (!line) return;
  line.amountText = null;
  if (line.amount !== null && Math.abs(line.price * line.quantity - line.amount) < 0.005 && (line.allowDecimal || Number.isInteger(line.quantity))) line.amount = null;
}

const { showToast } = useToastStore();
const { settings, shop, loadSettings, logoUrl } = useRestaurant();

// Menu
const categories = ref<MenuCategory[]>([]);
const items = ref<MenuItem[]>([]);
const activeCategory = ref<number | null>(null);
const search = ref('');
const loadingMenu = ref(false);

// Order
const openOrders = ref<RestaurantOrder[]>([]);
const editingOrder = ref<RestaurantOrder | null>(null);
const cart = ref<CartLine[]>([]);
const orderType = ref('dine_in');
const tableLabel = ref('');
const customerName = ref('');
const customerPhone = ref('');
const customerAddress = ref('');
const riderId = ref<number | null>(null);
const riders = ref<{ id: number; name: string; phone?: string }[]>([]);
const customerFound = ref('');

/** Phone typed: fill name/address from the saved customer (the server also links or saves it on save). */
async function lookupCustomer() {
  customerFound.value = '';
  const digits = customerPhone.value.replace(/\D+/g, '');
  if (digits.length < 7) return;
  try {
    const res = await restaurantApi.searchCustomers(digits.slice(-7));
    const d = res.data?.data;
    const list: any[] = Array.isArray(d) ? d : d?.data || [];
    const hit = list.find((c) => String(c.phone || '').replace(/\D+/g, '').slice(-10) === digits.slice(-10));
    if (hit) {
      customerFound.value = hit.name;
      if (!customerName.value) customerName.value = hit.name;
      if (!customerAddress.value && hit.address) customerAddress.value = hit.address;
    }
  } catch {
    /* lookup is only a convenience */
  }
}
async function loadRiders() {
  try {
    riders.value = (await restaurantApi.getRiders()).data.data || [];
  } catch {
    riders.value = [];
  }
}
const discount = ref<number>(0);
const kotCopies = ref(1);
const receiptCopies = ref(1);
const saving = ref(false);

// Pay
const showPay = ref(false);
const payMethod = ref('cash');
const payReference = ref('');
const amountReceived = ref<number>(0);

// Udhaar (khata)
const creditCustomer = ref<any | null>(null);
const customerQuery = ref('');
const customerResults = ref<any[]>([]);
const newCustomerName = ref('');
const newCustomerPhone = ref('');
let customerTimer: number | undefined;

const rootEl = ref<HTMLElement | null>(null);

// Running orders panel
const showRunning = ref(false);
const runningTab = ref<'orders' | 'tables'>('orders');
const runningFilter = ref('all');
const runningSearch = ref('');
const runningFilters = [
  { key: 'all', label: 'All' },
  { key: 'dine_in', label: 'Dine-In' },
  { key: 'takeaway', label: 'Takeaway' },
  { key: 'delivery', label: 'Delivery' },
  { key: 'ready', label: 'Food ready' },
];

// ------------------------------------------------------------
const fmt = (v: any) => money(v, settings.value?.currency || 'Rs');
const typeLabel = (t: string) => ORDER_TYPE_LABELS[t] || t;
const itemImage = (it: MenuItem) => mediaUrl(it.image_url) || '';
const initials = (name: string) => name.split(' ').slice(0, 2).map((w) => w[0]).join('').toUpperCase();
const tileColor = (it: MenuItem) => categories.value.find((c) => c.id === it.category_id)?.color || '#9CA3AF';

const orderTypes = computed(() => (settings.value?.order_types || []).filter((t) => t.active));
const paymentMethods = computed(() => (settings.value?.payment_methods || []).filter((m) => m.active));
const selectedMethod = computed(() => paymentMethods.value.find((m) => m.key === payMethod.value));
const busyTables = computed(() => new Set(openOrders.value.filter((o) => o.table_label && o.id !== editingOrder.value?.id).map((o) => o.table_label as string)));

const visibleItems = computed(() => {
  const s = search.value.trim().toLowerCase();
  return items.value.filter((it) => {
    if (activeCategory.value !== null && it.category_id !== activeCategory.value) return false;
    if (!s) return true;
    return it.name.toLowerCase().includes(s) || (it.name_ur || '').includes(search.value.trim());
  });
});

// Client-side ESTIMATE only, for display. The server recomputes the real totals.
const est = computed(() => {
  const subtotal = cart.value.reduce((sum, l) => sum + lineAmount(l), 0);
  const disc = Math.min(Number(discount.value) || 0, subtotal);
  const after = subtotal - disc;
  const service = orderType.value === 'dine_in' ? round2(after * (Number(settings.value?.service_charge_percent) || 0) / 100) : 0;
  const tax = round2((after + service) * (Number(settings.value?.tax_percent) || 0) / 100);
  const delivery = orderType.value === 'delivery' ? Number(settings.value?.delivery_fee) || 0 : 0;
  return { subtotal, discount: disc, service, tax, delivery, total: round2(after + service + tax + delivery) };
});
const changeDue = computed(() => round2((Number(amountReceived.value) || 0) - est.value.total));
const quickCash = computed(() => {
  const t = est.value.total;
  const set = new Set<number>([Math.ceil(t)]);
  [100, 500, 1000, 5000].forEach((step) => set.add(Math.ceil(t / step) * step));
  return Array.from(set).filter((v) => v >= t).sort((a, b) => a - b).slice(0, 5);
});

const minutesAgo = (iso: string) => Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
const qtyTxt = (v: any) => (Number(v) % 1 === 0 ? String(Number(v)) : Number(v).toFixed(2));
const runningShown = computed(() => {
  const q = runningSearch.value.trim().toLowerCase();
  return openOrders.value.filter((o) => {
    if (runningFilter.value === 'ready' && o.kitchen_status !== 'ready') return false;
    if (!['all', 'ready'].includes(runningFilter.value) && o.order_type !== runningFilter.value) return false;
    return !q || [o.token_label, o.table_label, o.customer_name, o.customer_phone].some((v) => (v || '').toLowerCase().includes(q));
  });
});
const tableOrder = (t: string) => openOrders.value.find((o) => o.table_label === t) || null;

function openRunning(o: RestaurantOrder) {
  loadOrderIntoCart(o);
  showRunning.value = false;
}
function payRunning(o: RestaurantOrder) {
  loadOrderIntoCart(o);
  showRunning.value = false;
  openPay();
}
function startTable(t: string) {
  resetCart();
  orderType.value = 'dine_in';
  tableLabel.value = t;
  showRunning.value = false;
  showToast(`New order for table ${t}: tap menu items`, 'info');
}
function printTableBill(o: RestaurantOrder) {
  if (!settings.value || !shop.value) return;
  printReceipt(o, settings.value, shop.value, 1, o.receipt_print_count > 0, logoUrl());
  restaurantApi.markPrinted(o.id, 'receipt').then((r) => (o.receipt_print_count = r.data.data.count)).catch(() => {});
}

function round2(n: number) {
  return Math.round(n * 100) / 100;
}

// ------------------------------------------------------------
async function loadMenu() {
  loadingMenu.value = true;
  try {
    const res = await restaurantApi.getPosMenu();
    categories.value = res.data.data.categories;
    items.value = res.data.data.items;
  } catch (e) {
    showToast(apiError(e, 'Could not load menu'), 'error');
  } finally {
    loadingMenu.value = false;
  }
}

async function loadOpenOrders() {
  try {
    const res = await restaurantApi.getOrders({ status: 'open', all_dates: 1 });
    openOrders.value = res.data.data;
  } catch {
    /* silent: shown on next refresh */
  }
}

function addToCart(it: MenuItem) {
  if (!it.is_available) {
    showToast(`${it.name} is sold out`, 'warning');
    return;
  }
  const existing = cart.value.find((l) => l.menuItemId === it.id && !l.notes && l.amount === null);
  if (existing) {
    existing.quantity = Number(existing.quantity) + 1;
  } else {
    cart.value.push({
      key: `${it.id}-${Date.now()}`,
      menuItemId: it.id,
      name: it.name,
      price: Number(it.price),
      unit: it.unit,
      allowDecimal: !!it.allow_decimal_qty,
      quantity: 1,
      amount: null,
      notes: '',
    });
  }
}

function changeQty(idx: number, delta: number) {
  const line = cart.value[idx];
  line.amount = null; // +/- goes back to quantity pricing
  const step = line.allowDecimal ? 0.25 : 1;
  if (!line.allowDecimal && !Number.isInteger(Number(line.quantity))) line.quantity = delta > 0 ? Math.floor(Number(line.quantity)) : Math.ceil(Number(line.quantity));
  const next = round2((Number(line.quantity) || 0) + delta * step);
  line.quantity = next <= 0 ? step : next; // minus stops at the minimum; use the bin button to remove
}

function normalizeQty(idx: number) {
  const line = cart.value[idx];
  let q = Number(line.quantity) || 0;
  if (!line.allowDecimal && line.amount === null) q = Math.round(q);
  // empty or 0 does not remove the item: the previous quantity comes back (remove with the bin button)
  line.quantity = q > 0 ? Math.round(q * 1000) / 1000 : line.prevQty || 1;
}

async function toggleSoldOut(it: MenuItem) {
  try {
    const res = await restaurantApi.toggleItem(it.id);
    it.is_available = res.data.data.is_available;
    showToast(res.data.message, 'info');
  } catch (e) {
    showToast(apiError(e), 'error');
  }
}

function resetCart() {
  cart.value = [];
  editingOrder.value = null;
  tableLabel.value = '';
  customerName.value = '';
  customerPhone.value = '';
  customerAddress.value = '';
  customerFound.value = '';
  riderId.value = null;
  discount.value = 0;
  payReference.value = '';
  kotCopies.value = settings.value?.kot_copies ?? 1;
  receiptCopies.value = settings.value?.receipt_copies ?? 1;
}

function loadOrderIntoCart(o: RestaurantOrder) {
  editingOrder.value = o;
  orderType.value = o.order_type;
  tableLabel.value = o.table_label || '';
  customerName.value = o.customer_name || '';
  customerPhone.value = o.customer_phone || '';
  customerAddress.value = o.customer_address || '';
  riderId.value = o.rider_id ?? null;
  customerFound.value = '';
  discount.value = Number(o.discount_amount) || 0;
  cart.value = o.items.map((it, i) => {
    const menu = items.value.find((m) => m.id === it.menu_item_id);
    return {
      key: `${it.menu_item_id}-${i}-${Date.now()}`,
      menuItemId: it.menu_item_id as number,
      name: it.name,
      price: Number(menu?.price ?? it.unit_price),
      unit: it.unit || menu?.unit || 'plate',
      allowDecimal: !!menu?.allow_decimal_qty,
      quantity: Number(it.quantity),
      amount: it.amount_entered != null ? Number(it.amount_entered) : null,
      notes: it.notes || '',
    };
  });
}

function buildPayload(): OrderPayload {
  return {
    order_type: orderType.value,
    table_label: orderType.value === 'dine_in' ? tableLabel.value || null : null,
    customer_name: customerName.value || null,
    customer_phone: customerPhone.value || null,
    customer_address: orderType.value === 'delivery' ? customerAddress.value || null : null,
    rider_id: orderType.value === 'delivery' ? riderId.value : null,
    discount_amount: Number(discount.value) || 0,
    items: cart.value
      .filter((l) => Number(l.quantity) > 0)
      .map((l) => ({ menu_item_id: l.menuItemId, quantity: Number(l.quantity), amount: l.amount, notes: l.notes || null })),
  };
}

async function markPrinted(order: RestaurantOrder, kot: number, bill: number) {
  try {
    if (kot > 0) await restaurantApi.markPrinted(order.id, 'kot');
    if (bill > 0) await restaurantApi.markPrinted(order.id, 'receipt');
  } catch {
    /* counter only */
  }
}

async function sendToKitchen() {
  if (!settings.value) return;
  saving.value = true;
  try {
    const payload = buildPayload();
    const res = editingOrder.value
      ? await restaurantApi.updateOrder(editingOrder.value.id, payload)
      : await restaurantApi.createOrder(payload);
    const order: RestaurantOrder = res.data.data;
    if (settings.value.auto_print_kot && kotCopies.value > 0) {
      printKot(order, settings.value, kotCopies.value, false);
      await markPrinted(order, kotCopies.value, 0);
    }
    showToast(settings.value?.kitchen_flow === false ? `Token #${order.token_label} saved` : `Token #${order.token_label} sent to kitchen`, 'success');
    resetCart();
    loadOpenOrders();
  } catch (e) {
    showToast(apiError(e, 'Could not save the order'), 'error');
  } finally {
    saving.value = false;
  }
}

function searchCustomers() {
  if (customerTimer) window.clearTimeout(customerTimer);
  const q = customerQuery.value.trim();
  if (q.length < 2) {
    customerResults.value = [];
    return;
  }
  customerTimer = window.setTimeout(async () => {
    try {
      const res = await restaurantApi.searchCustomers(q);
      const d = res.data?.data;
      customerResults.value = Array.isArray(d) ? d : d?.data || [];
    } catch {
      customerResults.value = [];
    }
  }, 300);
}

async function addCustomer() {
  try {
    const res = await restaurantApi.createCustomer({ name: newCustomerName.value.trim(), phone: newCustomerPhone.value.trim() || null });
    creditCustomer.value = res.data.data;
    newCustomerName.value = '';
    newCustomerPhone.value = '';
  } catch (e) {
    showToast(apiError(e, 'Could not add customer'), 'error');
  }
}

function openPay() {
  creditCustomer.value = null;
  customerQuery.value = '';
  customerResults.value = [];
  newCustomerName.value = customerName.value || '';
  newCustomerPhone.value = customerPhone.value || '';
  payMethod.value = paymentMethods.value[0]?.key || 'cash';
  amountReceived.value = Math.ceil(est.value.total);
  payReference.value = '';
  showPay.value = true;
}

async function confirmPay() {
  if (!settings.value || !shop.value) return;
  if (selectedMethod.value?.requires_reference && !payReference.value.trim()) {
    showToast('Please enter the transaction reference', 'warning');
    return;
  }
  saving.value = true;
  const payment = {
    method: payMethod.value,
    customer_id: payMethod.value === CREDIT_METHOD ? creditCustomer.value?.id ?? null : null,
    reference: payReference.value.trim() || null,
    amount_received: payMethod.value === 'cash' ? Number(amountReceived.value) || null : null,
  };
  try {
    let order: RestaurantOrder;
    const isNew = !editingOrder.value;
    if (editingOrder.value) {
      await restaurantApi.updateOrder(editingOrder.value.id, buildPayload());
      order = (await restaurantApi.payOrder(editingOrder.value.id, payment)).data.data;
    } else {
      order = (await restaurantApi.createOrder({ ...buildPayload(), payment })).data.data;
    }

    // New order paid at the counter: KOT + bill in one print job. Running order: bill only.
    const kot = isNew && settings.value.auto_print_kot ? kotCopies.value : 0;
    const bill = settings.value.auto_print_receipt ? receiptCopies.value : 0;
    if (kot + bill > 0) {
      printKotAndReceipt(order, settings.value, shop.value, kot, bill, logoUrl());
      await markPrinted(order, kot, bill);
    }

    const change = Number(order.change_amount) > 0 ? ` · Change ${fmt(order.change_amount)}` : '';
    showToast(
      order.payment_method === CREDIT_METHOD
        ? `Token #${order.token_label} added to ${creditCustomer.value?.name || 'customer'}'s khata`
        : `Paid · Token #${order.token_label}${change}`,
      'success',
      5000
    );
    showPay.value = false;
    resetCart();
    loadOpenOrders();
  } catch (e) {
    showToast(apiError(e, 'Payment failed'), 'error');
  } finally {
    saving.value = false;
  }
}

watch(orderTypes, (types) => {
  if (types.length && !types.find((t) => t.key === orderType.value)) orderType.value = types[0].key;
});

onMounted(async () => {
  try {
    await loadSettings();
  } catch (e) {
    showToast(apiError(e, 'Could not load restaurant settings'), 'error');
  }
  kotCopies.value = settings.value?.kot_copies ?? 1;
  receiptCopies.value = settings.value?.receipt_copies ?? 1;
  await Promise.all([loadMenu(), loadOpenOrders(), loadRiders()]);
});

// No auto refresh: running orders reload when the cashier opens the panel (and after every save / payment)
watch(showRunning, (open) => open && loadOpenOrders());
</script>
