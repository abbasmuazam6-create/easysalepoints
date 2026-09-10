<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\PaymentAllocation;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $shopId = $request->shop_id;

        $payments = Payment::with(['user', 'payable'])
            ->where('shop_id', $shopId)
            ->when($request->payment_type, function($query) use ($request) {
                return $query->where('payment_type', $request->payment_type);
            })
            ->when($request->payment_method, function($query) use ($request) {
                return $query->where('payment_method', $request->payment_method);
            })
            ->when($request->status, function($query) use ($request) {
                return $query->where('status', $request->status);
            })
            ->when($request->start_date && $request->end_date, function($query) use ($request) {
                return $query->whereBetween('payment_date', [$request->start_date, $request->end_date]);
            })
            ->orderBy($request->sort_by ?? 'id', $request->sort_order ?? 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->paginated($payments, 'Payments retrieved successfully');
    }

    // Customer Receipt
    public function customerReceipt(Request $request)
    {
        $shopId = $request->shop_id;

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
            'allocations' => 'nullable|array',
            'allocations.*.sale_id' => 'required|exists:sales,id',
            'allocations.*.amount' => 'required|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        DB::beginTransaction();

        try {
            $customer = Customer::where('shop_id', $shopId)->find($request->customer_id);

            if (!$customer) {
                return $this->error('Customer not found', 404);
            }

            $payment = Payment::create([
                'shop_id' => $shopId,
                'user_id' => $request->user()->id,
                'payment_type' => 'customer_receipt',
                'payable_type' => 'App\Models\Customer',
                'payable_id' => $customer->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number ?? 'RCP-' . date('Ymd') . '-' . Str::random(6),
                'payment_date' => now(),
                'status' => 'completed',
                'notes' => $request->notes
            ]);

            // Handle allocations if provided
            $allocatedTotal = 0;
            if ($request->allocations) {
                foreach ($request->allocations as $allocation) {
                    $sale = Sale::where('shop_id', $shopId)->find($allocation['sale_id']);
                    if ($sale) {
                        PaymentAllocation::create([
                            'payment_id' => $payment->id,
                            'invoice_type' => 'sale',
                            'invoice_id' => $sale->id,
                            'allocated_amount' => $allocation['amount']
                        ]);

                        $sale->paid += $allocation['amount'];
                        $sale->balance -= $allocation['amount'];
                        $sale->updatePaymentStatus();
                        $sale->save();

                        $allocatedTotal += $allocation['amount'];
                    }
                }
            }

            // Update customer balance
            $customer->balance -= $request->amount;
            $customer->save();

            DB::commit();

            return $this->success($payment->load('allocations'), 'Customer receipt created successfully', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to create receipt: ' . $e->getMessage(), 500);
        }
    }

    // Supplier Payment
    public function supplierPayment(Request $request)
    {
        $shopId = $request->shop_id;

        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
            'allocations' => 'nullable|array',
            'allocations.*.purchase_id' => 'required|exists:purchases,id',
            'allocations.*.amount' => 'required|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        DB::beginTransaction();

        try {
            $supplier = Supplier::where('shop_id', $shopId)->find($request->supplier_id);

            if (!$supplier) {
                return $this->error('Supplier not found', 404);
            }

            $payment = Payment::create([
                'shop_id' => $shopId,
                'user_id' => $request->user()->id,
                'payment_type' => 'supplier_payment',
                'payable_type' => 'App\Models\Supplier',
                'payable_id' => $supplier->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number ?? 'PAY-' . date('Ymd') . '-' . Str::random(6),
                'payment_date' => now(),
                'status' => 'completed',
                'notes' => $request->notes
            ]);

            $allocatedTotal = 0;
            if ($request->allocations) {
                foreach ($request->allocations as $allocation) {
                    $purchase = Purchase::where('shop_id', $shopId)->find($allocation['purchase_id']);
                    if ($purchase) {
                        PaymentAllocation::create([
                            'payment_id' => $payment->id,
                            'invoice_type' => 'purchase',
                            'invoice_id' => $purchase->id,
                            'allocated_amount' => $allocation['amount']
                        ]);

                        $purchase->paid += $allocation['amount'];
                        $purchase->balance -= $allocation['amount'];
                        $purchase->updatePaymentStatus();
                        $purchase->save();

                        $allocatedTotal += $allocation['amount'];
                    }
                }
            }

            $supplier->balance -= $request->amount;
            $supplier->save();

            DB::commit();

            return $this->success($payment->load('allocations'), 'Supplier payment created successfully', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to create payment: ' . $e->getMessage(), 500);
        }
    }
}