@extends('layouts.app')
@section('title', 'Edit Invoice — ' . $sale->invoice_no)
@section('heading', 'Edit: ' . $sale->invoice_no)

@section('content')
<div x-data="editApp()" class="flex flex-col lg:flex-row gap-4 h-[calc(100vh-130px)] min-h-[650px]">

    {{-- ══ LEFT: Items Management & Notes ═══════════════════════════════ --}}
    <div class="flex-1 flex flex-col min-w-0 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

        {{-- Header --}}
        <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between flex-shrink-0 bg-slate-50/50">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-amber-100 text-amber-700 rounded-xl flex items-center justify-center font-bold text-sm shadow-sm">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <p class="font-bold text-slate-800 text-sm tracking-tight">{{ $sale->invoice_no }}</p>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                            {{ $sale->branch?->name ?? 'Branch' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">{{ $sale->created_at->format('d M Y, h:i A') }}</p>
                </div>
            </div>
            <a href="{{ route('branch.sales.show', [$branch, $sale]) }}"
               class="text-slate-500 hover:text-slate-700 text-xs font-semibold flex items-center gap-1.5 hover:bg-slate-100 px-3 py-1.5 rounded-lg transition-colors border border-slate-200">
                <i class="fas fa-times text-[10px]"></i> Cancel
            </a>
        </div>

        {{-- Product Search to Add --}}
        <div class="px-4 py-3 border-b border-slate-100 flex-shrink-0 relative bg-white" @click.outside="searchResults = []">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" x-model="searchQuery" @input.debounce.300ms="searchProducts()"
                       placeholder="Search product by name, barcode or SKU to add..."
                       class="w-full pl-8 pr-9 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50/70 focus:bg-white transition-all">
                <div x-show="searchLoading" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <i class="fas fa-spinner fa-spin text-blue-500 text-xs"></i>
                </div>
            </div>

            {{-- Search Results Dropdown --}}
            <div x-show="searchResults.length > 0" x-cloak
                 class="absolute left-4 right-4 top-full mt-1 bg-white border border-slate-200 rounded-2xl shadow-2xl z-40 overflow-hidden max-h-80 overflow-y-auto">
                <template x-for="p in searchResults" :key="p.id">
                    <div class="px-4 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50/80 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center flex-shrink-0 overflow-hidden">
                                <template x-if="p.image">
                                    <img :src="p.image" :alt="p.name" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!p.image">
                                    <i class="fas fa-box text-slate-400 text-sm"></i>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-slate-800 truncate" x-text="p.name"></p>
                                    <span x-show="p.category" class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.2 rounded font-medium" x-text="p.category"></span>
                                </div>
                                <p class="text-xs text-slate-400 mt-0.5" x-text="'Stock: ' + p.stock_qty + (p.unit ? ' ' + p.unit : '')"></p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <p class="text-sm font-bold text-blue-600">৳<span x-text="Number(p.price).toLocaleString()"></span></p>
                                <button type="button" @click="addProduct(p)"
                                        :disabled="p.stock_qty === 0"
                                        class="mt-1 text-xs px-2.5 py-1 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white font-semibold rounded-lg transition-colors">
                                    + Add Item
                                </button>
                            </div>
                        </div>

                        {{-- Variants if available --}}
                        <template x-if="p.variants && p.variants.length > 0">
                            <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-wrap items-center gap-1.5 pl-13">
                                <span class="text-[11px] font-semibold text-slate-500 mr-1">Variants:</span>
                                <template x-for="v in p.variants" :key="v.id">
                                    <button type="button" @click="addProduct(p, v)"
                                            :disabled="v.stock_qty === 0"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-xs font-medium border border-indigo-200 bg-indigo-50/60 text-indigo-700 hover:bg-indigo-100 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                                        <span x-text="v.variant_name"></span>
                                        <span class="font-bold text-indigo-900">৳<span x-text="Number(v.price || p.price).toLocaleString()"></span></span>
                                        <span class="text-[10px] text-indigo-500 font-normal" x-text="'(' + v.stock_qty + ')'"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- Items Table --}}
        <div class="flex-1 overflow-y-auto min-h-0">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 sticky top-0 z-10">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase tracking-wide">Product</th>
                        <th class="px-4 py-2.5 text-center text-xs font-semibold text-slate-600 uppercase tracking-wide w-32">Qty</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase tracking-wide w-36">Unit Price</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase tracking-wide w-32">Total</th>
                        <th class="px-4 py-2.5 w-12 text-center"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(item, i) in cart" :key="item._key">
                        <tr class="hover:bg-blue-50/20 transition-colors group">
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-800 text-[13px]" x-text="item.name"></p>
                                <template x-if="item.variant_name">
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 bg-indigo-50 border border-indigo-100 text-indigo-600 rounded text-[11px] font-semibold"
                                          x-text="item.variant_name"></span>
                                </template>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button" @click="item.quantity > 1 ? item.quantity-- : removeItem(i)"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-red-100 hover:text-red-500 text-slate-600 font-bold flex items-center justify-center transition-colors text-sm">−</button>
                                    <input type="number" x-model.number="item.quantity" min="1"
                                           class="w-14 text-center border border-slate-200 rounded-lg py-1 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                                    <button type="button" @click="item.quantity++"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-blue-100 hover:text-blue-600 text-slate-600 font-bold flex items-center justify-center transition-colors text-sm">+</button>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="relative">
                                    <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs">৳</span>
                                    <input type="number" x-model.number="item.unit_price" min="0" step="0.01"
                                           class="w-full pl-6 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-sm font-bold text-right text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="font-bold text-slate-900 text-sm">৳<span x-text="Number(item.quantity * item.unit_price).toLocaleString()"></span></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" @click="removeItem(i)"
                                        title="Remove product from order"
                                        class="w-7 h-7 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 flex items-center justify-center transition-all opacity-80 group-hover:opacity-100">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="cart.length === 0">
                        <td colspan="5" class="px-4 py-16 text-center text-slate-400">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-2">
                                <i class="fas fa-box-open text-xl"></i>
                            </div>
                            <p class="text-sm font-semibold text-slate-600">No items in this invoice</p>
                            <p class="text-xs text-slate-400 mt-0.5">Search above to add products to the invoice</p>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- Notice when items were removed --}}
            <div x-show="removedItemsCount > 0" x-cloak
                 class="m-3 p-3 bg-amber-50 border border-amber-200 rounded-xl flex items-center justify-between text-xs text-amber-900">
                <div class="flex items-center gap-2.5">
                    <div class="w-6 h-6 rounded-lg bg-amber-200 flex items-center justify-center text-amber-800 flex-shrink-0">
                        <i class="fas fa-rotate-left text-[11px]"></i>
                    </div>
                    <span>
                        <strong x-text="removedItemsCount"></strong> item(s) removed from this order. They will be logged to <strong>Partial Return</strong> for inventory tracking.
                    </span>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider bg-amber-200 text-amber-800 px-2 py-0.5 rounded-full">Auto Return</span>
            </div>
        </div>

        {{-- Order Note / Instructions (Bottom of Left Column) --}}
        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex-shrink-0">
            <label class="block text-xs font-semibold text-slate-600 mb-1 flex items-center gap-1.5">
                <i class="fas fa-comment-alt text-[10px] text-slate-400"></i> Order Note / Special Instructions
            </label>
            <textarea x-model="note" rows="2" placeholder="Add any special order notes, delivery instructions, or remarks..."
                      class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-400 resize-none"></textarea>
        </div>
    </div>

    {{-- ══ RIGHT: Customer, Delivery & Financials ═════════════════════════ --}}
    <div class="w-full lg:w-[400px] flex-shrink-0 flex flex-col gap-3 overflow-y-auto pr-0.5">

        {{-- ── Card 1: Customer Details ────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 space-y-3">
            <div class="flex items-center justify-between pb-1 border-b border-slate-100">
                <p class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1.5">
                    <i class="fas fa-user-circle text-blue-600 text-sm"></i> Customer Details
                </p>
                <span class="text-[10px] font-medium text-slate-400">Full Edit</span>
            </div>

            {{-- Existing Customer Select / Quick Search --}}
            <div class="relative" @click.outside="customerOpen = false">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pick / Search Existing Customer</label>
                <button type="button" @click="customerOpen = !customerOpen"
                        class="w-full flex items-center gap-2 border rounded-xl px-3 py-2 text-xs transition-all bg-slate-50/60"
                        :class="customerOpen ? 'border-blue-400 ring-2 ring-blue-100 bg-white' : 'border-slate-200 hover:border-slate-300'">
                    <div class="w-5 h-5 rounded-full flex-shrink-0 flex items-center justify-center"
                         :class="customerId ? 'bg-blue-100 text-blue-600' : 'bg-slate-200 text-slate-500'">
                        <i class="fas fa-user text-[9px]"></i>
                    </div>
                    <span class="flex-1 text-left truncate font-semibold"
                          :class="customerId ? 'text-slate-800' : 'text-slate-500'"
                          x-text="customerId ? customerName : 'Select from saved customers...'"></span>
                    <i class="fas fa-chevron-down text-[9px] text-slate-400 transition-transform" :class="customerOpen ? 'rotate-180' : ''"></i>
                </button>

                {{-- Dropdown --}}
                <div x-show="customerOpen" x-cloak
                     class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 overflow-hidden">
                    <div class="p-2 border-b border-slate-100 bg-slate-50">
                        <input type="text" x-model="customerSearch" placeholder="Type name or phone..." @click.stop
                               class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                    </div>
                    <div class="max-h-48 overflow-y-auto divide-y divide-slate-50">
                        <div @click="clearCustomer()"
                             class="flex items-center gap-2 px-3 py-2 cursor-pointer hover:bg-slate-50 transition-colors">
                            <div class="w-5 h-5 rounded-full bg-slate-100 flex items-center justify-center text-[9px] text-slate-500">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <span class="text-xs text-slate-600 flex-1 font-medium">New / Custom Customer</span>
                        </div>
                        <template x-for="c in filteredCustomers" :key="c.id">
                            <div @click="selectCustomer(c)"
                                 class="flex items-center gap-2 px-3 py-2 cursor-pointer hover:bg-blue-50 transition-colors"
                                 :class="customerId == c.id ? 'bg-blue-50' : ''">
                                <div class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-700 text-[10px] font-bold">
                                    <span x-text="c.name ? c.name.charAt(0).toUpperCase() : 'C'"></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate" x-text="c.name"></p>
                                    <p class="text-[10px] text-slate-400 truncate" x-text="c.phone"></p>
                                </div>
                                <i x-show="customerId == c.id" class="fas fa-check text-blue-600 text-xs flex-shrink-0"></i>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Customer Name & Phone --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px]"></i>
                        <input type="text" x-model="customerName" placeholder="Customer name"
                               class="w-full pl-7 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                        Phone <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-phone absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px]"></i>
                        <input type="text" x-model="customerPhone" placeholder="01XXXXXXXXX"
                               class="w-full pl-7 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
            </div>

            {{-- Delivery Zone Selection (Inside / Sub / Outside Dhaka) --}}
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1.5 flex items-center justify-between">
                    <span>Delivery Location</span>
                    <span class="text-[10px] text-slate-400">Inside / Outside Dhaka</span>
                </label>
                <div class="grid grid-cols-3 gap-1.5">
                    {{-- Inside Dhaka --}}
                    <button type="button" @click="setDeliveryZone('inside')"
                            class="flex flex-col items-center justify-center py-2 px-1 rounded-xl border text-center transition-all"
                            :class="deliveryZone === 'inside'
                                ? 'bg-emerald-50 border-emerald-400 text-emerald-800 ring-2 ring-emerald-100 font-bold'
                                : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'">
                        <i class="fas fa-city text-xs mb-1" :class="deliveryZone === 'inside' ? 'text-emerald-600' : 'text-slate-400'"></i>
                        <span class="text-[11px] leading-tight">Inside Dhaka</span>
                        <span class="text-[9.5px] mt-0.5 opacity-80">৳<span x-text="defaultCharges.inside"></span></span>
                    </button>

                    {{-- Sub Dhaka --}}
                    <button type="button" @click="setDeliveryZone('sub_dhaka')"
                            class="flex flex-col items-center justify-center py-2 px-1 rounded-xl border text-center transition-all"
                            :class="deliveryZone === 'sub_dhaka'
                                ? 'bg-blue-50 border-blue-400 text-blue-800 ring-2 ring-blue-100 font-bold'
                                : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'">
                        <i class="fas fa-truck-ramp-box text-xs mb-1" :class="deliveryZone === 'sub_dhaka' ? 'text-blue-600' : 'text-slate-400'"></i>
                        <span class="text-[11px] leading-tight">Sub Dhaka</span>
                        <span class="text-[9.5px] mt-0.5 opacity-80">৳<span x-text="defaultCharges.sub_dhaka"></span></span>
                    </button>

                    {{-- Outside Dhaka --}}
                    <button type="button" @click="setDeliveryZone('outside')"
                            class="flex flex-col items-center justify-center py-2 px-1 rounded-xl border text-center transition-all"
                            :class="deliveryZone === 'outside'
                                ? 'bg-amber-50 border-amber-400 text-amber-800 ring-2 ring-amber-100 font-bold'
                                : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'">
                        <i class="fas fa-truck text-xs mb-1" :class="deliveryZone === 'outside' ? 'text-amber-600' : 'text-slate-400'"></i>
                        <span class="text-[11px] leading-tight">Outside Dhaka</span>
                        <span class="text-[9.5px] mt-0.5 opacity-80">৳<span x-text="defaultCharges.outside"></span></span>
                    </button>
                </div>
            </div>

            {{-- Address --}}
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Full Delivery Address</label>
                <div class="relative">
                    <i class="fas fa-map-marker-alt absolute left-2.5 top-2 text-slate-400 text-[10px]"></i>
                    <textarea x-model="customerAddress" rows="2" placeholder="House, Road, Area address..."
                              class="w-full pl-7 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400 resize-none"></textarea>
                </div>
            </div>

            {{-- District & Thana --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">District (জেলা)</label>
                    <input type="text" x-model="district" placeholder="e.g. Dhaka, Chittagong"
                           class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Thana / Upazila (থানা)</label>
                    <input type="text" x-model="thana" placeholder="e.g. Mirpur, Sadar"
                           class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
                </div>
            </div>
        </div>

        {{-- ── Card 2: Financials & Pricing ─────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 space-y-2.5">
            <p class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1.5 pb-1 border-b border-slate-100">
                <i class="fas fa-calculator text-blue-600 text-sm"></i> Order Pricing & Amounts
            </p>

            {{-- Subtotal --}}
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-500 font-semibold">Subtotal</span>
                <span class="font-bold text-slate-800 text-sm">৳<span x-text="Number(subtotal).toLocaleString()"></span></span>
            </div>

            {{-- Delivery Charge --}}
            <div class="flex items-center justify-between text-xs">
                <label class="text-slate-600 font-semibold flex items-center gap-1">
                    <i class="fas fa-shipping-fast text-slate-400 text-[10px]"></i> Delivery Charge (৳)
                </label>
                <input type="number" x-model.number="deliveryCharge" min="0" step="1"
                       class="w-24 text-right border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>

            {{-- Discount --}}
            <div class="flex items-center justify-between text-xs">
                <label class="text-slate-600 font-semibold">Discount (৳)</label>
                <input type="number" x-model.number="discount" min="0" :max="subtotal" step="1"
                       class="w-24 text-right border border-slate-200 rounded-lg px-2 py-1 text-xs font-semibold text-emerald-600 focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>

            {{-- Tax --}}
            <div class="flex items-center justify-between text-xs">
                <label class="text-slate-600 font-semibold">Tax (৳)</label>
                <input type="number" x-model.number="tax" min="0" step="1"
                       class="w-24 text-right border border-slate-200 rounded-lg px-2 py-1 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>

            {{-- Total --}}
            <div class="flex justify-between items-center pt-2 border-t border-slate-200">
                <span class="font-extrabold text-slate-800 text-sm">Grand Total</span>
                <span class="font-extrabold text-lg text-blue-600">৳<span x-text="Number(total).toLocaleString()"></span></span>
            </div>

            {{-- Paid Amount --}}
            <div class="pt-2 border-t border-slate-100">
                <div class="flex items-center justify-between mb-1">
                    <label class="text-[11px] font-bold text-slate-700">Paid Amount (৳)</label>
                    <button type="button" @click="paidAmount = total"
                            class="text-[10px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-2 py-0.5 rounded-full hover:bg-blue-100 transition-colors">
                        Pay Full
                    </button>
                </div>
                <input type="number" x-model.number="paidAmount" min="0" :max="total" step="1"
                       class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-right text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-slate-50/50">
            </div>

            {{-- Due --}}
            <div class="flex justify-between items-center text-xs pt-1">
                <span class="text-slate-600 font-bold">Due Amount</span>
                <span class="font-extrabold text-sm" :class="due > 0 ? 'text-red-500' : 'text-emerald-600'">
                    ৳<span x-text="Number(Math.max(0, due)).toLocaleString()"></span>
                </span>
            </div>
        </div>

        {{-- ── Card 3: Status & Payment Method ──────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 space-y-3">
            <p class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1.5 pb-1 border-b border-slate-100">
                <i class="fas fa-tasks text-blue-600 text-sm"></i> Order & Payment Status
            </p>

            {{-- Order Status --}}
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Order Status</label>
                <select x-model="orderStatus"
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                    @foreach($orderStatuses as $os)
                    <option value="{{ $os->name }}">{{ $os->name }}</option>
                    @endforeach
                    @if(!$orderStatuses->contains('name', $sale->order_status) && $sale->order_status)
                    <option value="{{ $sale->order_status }}">{{ ucfirst($sale->order_status) }}</option>
                    @endif
                </select>
            </div>

            {{-- Payment Method & Payment Status --}}
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Payment Method</label>
                    <select x-model="paymentMethod"
                            class="w-full border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                        @foreach($paymentMethods as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Payment Status</label>
                    <select x-model="paymentStatus"
                            class="w-full border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-400 bg-white"
                            :class="paymentStatus === 'paid' ? 'text-emerald-700' : (paymentStatus === 'partial' ? 'text-amber-700' : 'text-red-600')">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="partial">Partial</option>
                        <option value="unpaid">Unpaid</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ── Save Button ─────────────────────────────────────────────── --}}
        <button type="button" @click="saveUpdate()" :disabled="saving || cart.length === 0"
                class="w-full bg-amber-500 hover:bg-amber-600 disabled:opacity-50 disabled:cursor-not-allowed text-white py-3.5 rounded-2xl font-bold text-sm transition-all shadow-md shadow-amber-200/80 active:scale-[0.99] flex items-center justify-center gap-2">
            <span x-show="!saving" class="flex items-center gap-2">
                <i class="fas fa-check-circle"></i> Update Invoice & Save Changes
            </span>
            <span x-show="saving" class="flex items-center gap-2">
                <i class="fas fa-spinner fa-spin"></i> Saving Updates...
            </span>
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
function editApp() {
    return {
        initialCart: @json($initialCart),
        cart: @json($initialCart),
        customerId: '{{ $sale->customer_id ?? "" }}',
        customerName: @json($sale->customer?->name ?? ''),
        customerPhone: @json($sale->customer?->phone ?? ''),
        customerAddress: @json($sale->customer?->address ?? ''),
        district: @json($sale->district ?? ($sale->customer?->district ?? '')),
        thana: @json($sale->thana ?? ($sale->customer?->thana ?? '')),
        deliveryZone: @json($sale->delivery_zone ?: 'inside'),
        deliveryCharge: {{ (float) ($sale->delivery_charge ?? ($defaultCharges[$sale->delivery_zone ?: 'inside'] ?? 60)) }},
        defaultCharges: @json($defaultCharges),
        customerSearch: '',
        customerOpen: false,
        allCustomers: @json($customers),
        discount: {{ (float)$sale->discount }},
        tax: {{ (float)$sale->tax }},
        paidAmount: {{ (float)$sale->paid_amount }},
        paymentMethod: @json($sale->payment_method),
        paymentStatus: @json($sale->payment_status ?: 'pending'),
        orderStatus: @json($sale->order_status ?: 'pending'),
        note: @json($sale->note ?? ''),
        searchQuery: '',
        searchResults: [],
        searchLoading: false,
        saving: false,

        get removedItemsCount() {
            const currentKeys = this.cart.map(c => c._key);
            return this.initialCart.filter(i => !currentKeys.includes(i._key)).length;
        },

        get subtotal() {
            return this.cart.reduce((s, i) => s + (Number(i.quantity) || 0) * (Number(i.unit_price) || 0), 0);
        },

        get total() {
            const base = Math.max(0, this.subtotal - (Number(this.discount) || 0) + (Number(this.tax) || 0));
            return base + (Number(this.deliveryCharge) || 0);
        },

        get due() {
            return Math.max(0, this.total - (Number(this.paidAmount) || 0));
        },

        get filteredCustomers() {
            if (!this.customerSearch.trim()) return this.allCustomers;
            const q = this.customerSearch.toLowerCase().trim();
            return this.allCustomers.filter(c =>
                (c.name && c.name.toLowerCase().includes(q)) ||
                (c.phone && c.phone.toLowerCase().includes(q))
            );
        },

        setDeliveryZone(zone) {
            this.deliveryZone = zone;
            if (this.defaultCharges && this.defaultCharges[zone] !== undefined) {
                this.deliveryCharge = Number(this.defaultCharges[zone]);
            }
            if (zone === 'inside' && (!this.district || this.district.toLowerCase() !== 'dhaka')) {
                this.district = 'Dhaka';
            }
        },

        selectCustomer(c) {
            this.customerId      = c.id;
            this.customerName    = c.name || '';
            this.customerPhone   = c.phone || '';
            this.customerAddress = c.address || '';
            if (c.district) this.district = c.district;
            if (c.thana)    this.thana    = c.thana;
            this.customerOpen    = false;
            this.customerSearch  = '';
        },

        clearCustomer() {
            this.customerId      = '';
            this.customerOpen    = false;
            this.customerSearch  = '';
        },

        async searchProducts() {
            if (!this.searchQuery.trim()) { this.searchResults = []; return; }
            this.searchLoading = true;
            try {
                const params = new URLSearchParams({ search: this.searchQuery, category_id: '' });
                const res = await fetch(`{{ route('branch.pos.products', $branch) }}?${params}`);
                this.searchResults = await res.json();
            } catch (e) {
                console.error(e);
            } finally {
                this.searchLoading = false;
            }
        },

        addProduct(product, variant = null) {
            if (variant) {
                if (variant.stock_qty === 0) return;
                const key = `${product.id}_${variant.id}`;
                const existing = this.cart.find(c => c._key === key);
                if (existing) {
                    existing.quantity++;
                } else {
                    this.cart.push({
                        _key: key,
                        product_id: product.id,
                        name: product.name,
                        quantity: 1,
                        unit_price: parseFloat(variant.price || product.price),
                        variant_id: variant.id,
                        variant_name: variant.variant_name,
                    });
                }
            } else {
                if (product.stock_qty === 0) return;
                const key = `${product.id}_base`;
                const existing = this.cart.find(c => c._key === key);
                if (existing) {
                    existing.quantity++;
                } else {
                    this.cart.push({
                        _key: key,
                        product_id: product.id,
                        name: product.name,
                        quantity: 1,
                        unit_price: parseFloat(product.price),
                        variant_id: null,
                        variant_name: null,
                    });
                }
            }
            this.searchQuery = '';
            this.searchResults = [];
        },

        removeItem(i) {
            this.cart.splice(i, 1);
        },

        async saveUpdate() {
            if (this.cart.length === 0) {
                showToast('Please add at least one product item.', 'error');
                return;
            }

            // Sync payment status with due if not manually changed to partial
            if (this.due <= 0 && this.paidAmount > 0) {
                this.paymentStatus = 'paid';
            } else if (this.paidAmount > 0 && this.due > 0) {
                this.paymentStatus = 'partial';
            }

            this.saving = true;

            try {
                const res = await fetch('{{ route('branch.sales.update', [$branch, $sale]) }}', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        customer_id:      this.customerId || null,
                        customer_name:    this.customerName || 'Walk-in Customer',
                        customer_phone:   this.customerPhone || '',
                        customer_address: this.customerAddress || '',
                        district:         this.district || '',
                        thana:            this.thana || '',
                        delivery_zone:    this.deliveryZone || 'inside',
                        delivery_charge:  Number(this.deliveryCharge) || 0,
                        discount:         Number(this.discount) || 0,
                        tax:              Number(this.tax) || 0,
                        paid_amount:      Number(this.paidAmount) || 0,
                        payment_method:   this.paymentMethod,
                        payment_status:   this.paymentStatus,
                        order_status:     this.orderStatus,
                        note:             this.note || '',
                        items: this.cart.map(i => ({
                            product_id:   i.product_id,
                            variant_id:   i.variant_id || null,
                            variant_name: i.variant_name || null,
                            quantity:     parseInt(i.quantity) || 1,
                            unit_price:   parseFloat(i.unit_price) || 0,
                        })),
                    }),
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    showToast('Invoice updated successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = data.redirect || '{{ route('branch.sales.show', [$branch, $sale]) }}';
                    }, 600);
                } else {
                    const msg = data.message || Object.values(data.errors ?? {}).flat().join(', ') || 'Save failed.';
                    showToast(msg, 'error');
                }
            } catch (e) {
                console.error(e);
                showToast('Connection error. Please try again.', 'error');
            } finally {
                this.saving = false;
            }
        },

        init() {
            // Watch due amount to automatically update payment status unless overridden
            this.$watch('paidAmount', () => {
                if (this.due <= 0 && this.paidAmount > 0) {
                    this.paymentStatus = 'paid';
                } else if (this.paidAmount > 0 && this.due > 0) {
                    this.paymentStatus = 'partial';
                } else if (this.paidAmount === 0) {
                    this.paymentStatus = 'pending';
                }
            });
        }
    };
}
</script>
@endpush
