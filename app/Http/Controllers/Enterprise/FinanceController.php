<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\FinancialTransaction;
use App\Services\Calculator\SafeMathEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FinanceController extends Controller
{
    public function index()
    {
        $budgets = Budget::withSum(['transactions as spent_sum' => fn ($q) => $q->where('type', 'gider')->where('status', 'onaylandi')], 'total_amount')
            ->latest('id')->get();
        $transactions = FinancialTransaction::with('budget')->latest('tx_date')->latest('id')->paginate(20);

        $stats = [
            'planned' => (float) $budgets->sum('planned_amount'),
            'income' => (float) FinancialTransaction::where('type', 'gelir')->where('status', 'onaylandi')->sum('total_amount'),
            'expense' => (float) FinancialTransaction::where('type', 'gider')->where('status', 'onaylandi')->sum('total_amount'),
            'pending' => FinancialTransaction::where('status', 'onay_bekliyor')->count(),
        ];

        return view('finans.index', compact('budgets', 'transactions', 'stats'));
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2040'],
            'scope_type' => ['required', 'in:kurumsal,birim,modul,proje,egitim'],
            'department' => ['nullable', 'string', 'max:120'],
            'planned_amount' => ['required', 'string'],
        ]);

        $amount = SafeMathEvaluator::parseTurkishNumber($data['planned_amount']);
        abort_if($amount < 0, 422, 'Bütçe tutarı negatif olamaz.');

        Budget::create([
            'code' => 'BTC-'.$data['fiscal_year'].'-'.strtoupper(Str::random(4)),
            'title' => $data['title'],
            'fiscal_year' => $data['fiscal_year'],
            'scope_type' => $data['scope_type'],
            'department' => $data['department'] ?? null,
            'planned_amount' => $amount,
            'status' => 'taslak',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Bütçe kalemi oluşturuldu.');
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'budget_id' => ['nullable', 'exists:budgets,id'],
            'type' => ['required', 'in:gelir,gider'],
            'category' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'string'],
            'vat_rate' => ['nullable', 'string'],
            'tx_date' => ['required', 'date'],
            'supplier' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = SafeMathEvaluator::parseTurkishNumber($data['amount']);
        $vatRate = ! empty($data['vat_rate']) ? SafeMathEvaluator::parseTurkishNumber($data['vat_rate']) : 0.0;
        abort_if($amount <= 0 || $vatRate < 0, 422, 'Geçersiz tutar veya KDV oranı.');

        $vatAmt = round($amount * $vatRate / 100, 2);
        $total = round($amount + $vatAmt, 2);

        FinancialTransaction::create([
            'tx_no' => 'FNS-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'budget_id' => $data['budget_id'] ?? null,
            'type' => $data['type'],
            'category' => $data['category'],
            'amount' => $amount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmt,
            'total_amount' => $total,
            'tx_date' => $data['tx_date'],
            'supplier' => $data['supplier'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => 'onay_bekliyor',
            'payment_status' => 'bekliyor',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Finansal işlem oluşturuldu ve onaya gönderildi.');
    }

    public function approveTransaction(Request $request, FinancialTransaction $islem): RedirectResponse
    {
        abort_unless($islem->status === 'onay_bekliyor', 422);
        $islem->update([
            'status' => 'onaylandi',
            'payment_status' => 'odendi',
            'payment_date' => now()->toDateString(),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        AuditLog::record('finans', 'approve', "Finansal işlem onaylandı: {$islem->tx_no}", $islem);

        return back()->with('success', 'İşlem onaylandı.');
    }

    /** Silme yerine ters kayıt (accounting reversal) oluşturur; onaylı kayıt asla silinmez. */
    public function reverseTransaction(Request $request, FinancialTransaction $islem): RedirectResponse
    {
        abort_unless($islem->status === 'onaylandi', 422, 'Yalnızca onaylı işlemlere ters kayıt oluşturulabilir.');

        $rev = FinancialTransaction::create([
            'tx_no' => 'REV-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'budget_id' => $islem->budget_id,
            'type' => $islem->type === 'gider' ? 'gelir' : 'gider',
            'category' => 'Ters Kayıt · '.$islem->category,
            'amount' => $islem->amount,
            'vat_rate' => $islem->vat_rate,
            'vat_amount' => $islem->vat_amount,
            'total_amount' => $islem->total_amount,
            'tx_date' => now()->toDateString(),
            'payment_status' => 'iptal',
            'status' => 'ters_kayit',
            'reversed_of_id' => $islem->id,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'description' => "Ters kayıt ({$islem->tx_no})",
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('finans', 'restore', "Finansal ters kayıt oluşturuldu: {$islem->tx_no} → {$rev->tx_no}", $rev);

        return back()->with('warning', "Onaylı kayıt silinmedi; ters kayıt ({$rev->tx_no}) oluşturuldu.");
    }
}
