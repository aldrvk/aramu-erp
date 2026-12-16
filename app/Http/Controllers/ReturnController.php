<?php

namespace App\Http\Controllers;

use App\Kernel\AuditLog;
use App\Kernel\Decimal;
use App\Kernel\Enums\DocStatus;
use App\Kernel\GeneralLedger\GeneralLedger;
use App\Kernel\NamingSeries;
use App\Kernel\StockLedger\StockLedger;
use App\Kernel\Tax;
use App\Kernel\Voucher;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Sales\Models\SalesInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Retur Penjualan dan Retur Pembelian: membalik stok dan jurnal faktur secara terkontrol tanpa menghapus faktur asli.
 */
class ReturnController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->can('sales_invoice.view') || $user->can('purchase_invoice.view'), 403);

        $salesReturns = DB::table('sales_returns as r')
            ->join('customers as c', 'c.id', '=', 'r.customer_id')
            ->orderByDesc('r.id')
            ->get(['r.id', 'r.number', 'r.posting_date', 'c.name as party', 'r.total', 'r.reason']);

        $purchaseReturns = DB::table('purchase_returns as r')
            ->join('suppliers as s', 's.id', '=', 'r.supplier_id')
            ->orderByDesc('r.id')
            ->get(['r.id', 'r.number', 'r.posting_date', 's.name as party', 'r.total', 'r.reason']);

        return Inertia::render('documents/Returns', [
            'canSalesReturn' => $user->can('sales_order.create') || $user->can('sales_invoice.cancel'),
            'canPurchaseReturn' => $user->can('purchase_order.create') || $user->can('purchase_invoice.cancel'),
            'salesInvoices' => SalesInvoice::with(['customer', 'lines.item'])->where('status', DocStatus::Submitted)->orderByDesc('id')->get()
                ->map(fn (SalesInvoice $inv) => [
                    'id' => $inv->id,
                    'number' => $inv->number,
                    'party' => $inv->customer->name,
                    'lines' => $inv->lines->map(fn ($l) => ['item_id' => $l->item_id, 'name' => $l->item->name, 'qty' => (float) $l->qty, 'rate' => (float) $l->rate]),
                ]),
            'purchaseInvoices' => PurchaseInvoice::with(['supplier', 'lines.item'])->where('status', DocStatus::Submitted)->orderByDesc('id')->get()
                ->map(fn (PurchaseInvoice $inv) => [
                    'id' => $inv->id,
                    'number' => $inv->number,
                    'party' => $inv->supplier->name,
                    'lines' => $inv->lines->map(fn ($l) => ['item_id' => $l->item_id, 'name' => $l->item->name, 'qty' => (float) $l->qty, 'rate' => (float) $l->rate]),
                ]),
            'batches' => Batch::orderBy('code')->get(['id', 'code', 'item_id']),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'salesReturns' => $salesReturns,
            'purchaseReturns' => $purchaseReturns,
        ]);
    }

    public function storeSalesReturn(Request $request, StockLedger $stock, GeneralLedger $ledger): RedirectResponse
    {
        abort_unless($request->user()->can('sales_order.create') || $request->user()->can('sales_invoice.cancel'), 403);

        $data = $request->validate([
            'sales_invoice_id' => ['required', 'integer', Rule::exists('sales_invoices', 'id')],
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')],
            'batch_id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')],
            'qty' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $invoice = SalesInvoice::with('lines')->findOrFail($data['sales_invoice_id']);
        $line = $invoice->lines->firstWhere('item_id', (int) $data['item_id']) ?? $invoice->lines->firstOrFail();
        $qty = bcadd((string) $data['qty'], '0', 4);
        $amount = Decimal::round(bcmul($qty, $line->rate, 6), 2);
        $tax = Tax::ppn($amount);
        $total = bcadd($amount, $tax, 2);

        $number = DB::transaction(function () use ($request, $data, $invoice, $line, $qty, $amount, $tax, $total, $stock, $ledger) {
            $today = today();
            $no = NamingSeries::next('SRET', $today);

            $id = DB::table('sales_returns')->insertGetId([
                'number' => $no,
                'status' => DocStatus::Submitted->value,
                'posting_date' => $today->toDateString(),
                'source_type' => 'sales_invoice',
                'source_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'warehouse_id' => $data['warehouse_id'],
                'subtotal' => $amount,
                'tax' => $tax,
                'total' => $total,
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('sales_return_items')->insert([
                'sales_return_id' => $id,
                'item_id' => $line->item_id,
                'batch_id' => $data['batch_id'],
                'qty' => $qty,
                'rate' => $line->rate,
                'amount' => $amount,
            ]);

            $voucher = new Voucher('sales_return', $no, $today->toDateString());
            $stock->receive($voucher, Batch::findOrFail($data['batch_id']), Warehouse::findOrFail($data['warehouse_id']), $qty, $line->rate);
            $ledger->post($voucher, [
                ['4101', $amount, 0],
                ['2201', $tax, 0],
                ['1201', 0, $total],
            ]);

            AuditLog::record($request->user(), 'submitted', $no, "Retur penjualan {$no} dari {$invoice->number}", 'sales_return', $id);

            return $no;
        });

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Retur penjualan {$number} dicatat."]);

        return to_route('returns.index');
    }

    public function storePurchaseReturn(Request $request, StockLedger $stock, GeneralLedger $ledger): RedirectResponse
    {
        abort_unless($request->user()->can('purchase_order.create') || $request->user()->can('purchase_invoice.cancel'), 403);

        $data = $request->validate([
            'purchase_invoice_id' => ['required', 'integer', Rule::exists('purchase_invoices', 'id')],
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')],
            'batch_id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'warehouse_id' => ['required', 'integer', Rule::exists('warehouses', 'id')],
            'qty' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $invoice = PurchaseInvoice::with('lines')->findOrFail($data['purchase_invoice_id']);
        $line = $invoice->lines->firstWhere('item_id', (int) $data['item_id']) ?? $invoice->lines->firstOrFail();
        $qty = bcadd((string) $data['qty'], '0', 4);
        $amount = Decimal::round(bcmul($qty, $line->rate, 6), 2);
        $tax = Tax::ppn($amount);
        $total = bcadd($amount, $tax, 2);

        $number = DB::transaction(function () use ($request, $data, $invoice, $line, $qty, $amount, $tax, $total, $stock, $ledger) {
            $today = today();
            $no = NamingSeries::next('PRET', $today);

            $id = DB::table('purchase_returns')->insertGetId([
                'number' => $no,
                'status' => DocStatus::Submitted->value,
                'posting_date' => $today->toDateString(),
                'source_type' => 'purchase_invoice',
                'source_id' => $invoice->id,
                'supplier_id' => $invoice->supplier_id,
                'warehouse_id' => $data['warehouse_id'],
                'subtotal' => $amount,
                'tax' => $tax,
                'total' => $total,
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('purchase_return_items')->insert([
                'purchase_return_id' => $id,
                'item_id' => $line->item_id,
                'batch_id' => $data['batch_id'],
                'qty' => $qty,
                'rate' => $line->rate,
                'amount' => $amount,
            ]);

            $voucher = new Voucher('purchase_return', $no, $today->toDateString());
            $item = Item::findOrFail($line->item_id);
            $costOut = $stock->issue($voucher, Batch::findOrFail($data['batch_id']), Warehouse::findOrFail($data['warehouse_id']), $qty);
            $invAcc = $item->item_type->value === 'finished_good' ? '1302' : '1301';

            $ledger->post($voucher, [
                ['2101', bcadd($costOut, $tax, 2), 0],
                [$invAcc, 0, $costOut],
                ['1401', 0, $tax],
            ]);

            AuditLog::record($request->user(), 'submitted', $no, "Retur pembelian {$no} dari {$invoice->number}", 'purchase_return', $id);

            return $no;
        });

        Inertia::flash('toast', ['kind' => 'success', 'message' => "Retur pembelian {$number} dicatat."]);

        return to_route('returns.index');
    }
}
