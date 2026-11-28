<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Accounting\Entities\AssociateBill;
use Modules\Accounting\Entities\AssociateBillLine;
use Modules\Accounting\Entities\AssociatePayment;
use Modules\Accounting\Entities\Bank;
use Modules\Accounting\Entities\IssuerBranch;
use Modules\Accounting\Enums\PaymentMethod;
use Modules\Accounting\Services\AssociateApPaymentService;
use RuntimeException;

class AssociatePaymentController extends Controller
{
    public function __construct(
        protected AssociateApPaymentService $apPaymentService
    ) {
        $this->middleware('permission:accounting.associate-payments.view', ['only' => ['index', 'show']]);
        $this->middleware('permission:accounting.associate-payments.create', ['only' => ['create', 'store']]);
    }

    public function index(Request $request): View
    {
        $q = AssociatePayment::with(['bank'])
            ->withCount('allocations')
            ->orderByDesc('payment_date')
            ->orderByDesc('id');

        if ($request->filled('currency')) {
            $q->where('currency', $request->currency);
        }

        $payments = $q->paginate(20)->withQueryString();

        return view('accounting::associate_payments.index', compact('payments'));
    }

    public function create(): View
    {
        $openLines = $this->openLinesForPayment();
        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $branches = IssuerBranch::orderBy('name')->get();
        $paymentMethods = PaymentMethod::values();

        return view('accounting::associate_payments.create', compact('openLines', 'banks', 'branches', 'paymentMethods'));
    }

    /**
     * @return \Illuminate\Support\Collection<int, AssociateBillLine>
     */
    private function openLinesForPayment()
    {
        return AssociateBillLine::query()
            ->with(['associateBill.associate'])
            ->whereHas('associateBill', function ($q) {
                $q->whereNot('status', AssociateBill::STATUS_CANCELLED);
            })
            ->orderByDesc('id')
            ->get()
            ->filter(fn (AssociateBillLine $line) => $line->remaining_amount > 0.001)
            ->values();
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:128',
            'currency' => 'required|string|size:3',
            'exchange_rate' => 'required|numeric|min:0',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string|in:'.implode(',', PaymentMethod::values()),
            'bank_id' => 'nullable|exists:acc_banks,id',
            'notes' => 'nullable|string',
            'issuer_branch_id' => 'nullable|exists:acc_issuer_branches,id',
            'allocations' => 'required|array|min:1',
            'allocations.*.associate_bill_line_id' => 'required|exists:acc_associate_bill_lines,id',
            'allocations.*.amount' => 'required|numeric|min:0.01',
        ]);

        try {
            $this->apPaymentService->createPaymentWithAllocations(
                collect($validated)->except('allocations')->all(),
                $validated['allocations'],
                auth()->id()
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['allocations' => $e->getMessage()]);
        }

        return redirect()->route('accounting.associate-payments.index')->with('success', 'Payment recorded.');
    }

    public function show(AssociatePayment $associatePayment): View
    {
        $associatePayment->load(['bank', 'issuerBranch', 'allocations.billLine.associateBill.associate']);

        return view('accounting::associate_payments.show', compact('associatePayment'));
    }
}
