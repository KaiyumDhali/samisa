<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\FinanceAccount;
use App\Models\FinanceGroup;
use App\Models\FinanceTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Validator;
use Auth;
use App\Providers\AppServiceProvider;
use NumberFormatter;
use Rmunate\Utilities\SpellNumber;
use Illuminate\Support\Facades\Storage;
use Dompdf\Dompdf;

class FinanceTransactionController extends Controller
{

    function __construct()
    {
        $this->middleware('permission:read finance transaction|write finance transaction|create finance transaction', ['only' => ['index', 'show']]);
        $this->middleware('permission:create finance transaction', ['only' => ['create', 'store']]);
        $this->middleware('permission:write finance transaction', ['only' => ['edit', 'update', 'destroy']]);

        $this->middleware('permission:read received voucher|write received voucher|create received voucher', ['only' => ['receivedVoucher', 'receivedVoucherDateSearch']]);
        $this->middleware('permission:create received voucher', ['only' => ['receivedVoucherStore']]);

        $this->middleware('permission:read payment voucher|write payment voucher|create payment voucher', ['only' => ['paymentVoucher', 'paymentVoucherDateSearch']]);
        $this->middleware('permission:create payment voucher', ['only' => ['paymentVoucherStore']]);

        $this->middleware('permission:read general ledger', ['only' => ['generalLedger', 'generalLedgerSearch']]);
    }


    public function summaryReport()
    {
        // $warehouseId = 0;
        // $productId = 0;
        // $startDate = '1900-01-01';
        // $endDate = '2025-12-31';
        // $getTotalSummeryReport = DB::connection()->select("CALL sp_GetTotalSummeryReport(?, ?)", array($startDate, $endDate));
        // $getTotalPurchaseReport = DB::connection()->select("CALL sp_GetTotalPurchaseReport(?, ?)", array($startDate, $endDate));
        // $getTotalSalesReport = DB::connection()->select("CALL sp_GetTotalSalesReport(?, ?)", array($startDate, $endDate));
        // $getTotalExpenseReport = DB::connection()->select("CALL sp_GetTotalExpenseReport(?, ?)", array($startDate, $endDate));
        // $getTotalProfit = DB::connection()->select("CALL sp_TotalProfit(?, ?)", array($startDate, $endDate));

        // dd($stockReportMaterialWise);


        // $stockReportFinishGoodWise = DB::connection()->select("CALL sp_StockReportFinishGoodWise(?, ?, ?, ?)", array($startDate, $endDate, $warehouseId, $productId));
        // $stockReportMaterialWise = DB::connection()->select("CALL sp_StockReportMaterialWise(?, ?, ?, ?)", array($startDate, $endDate, $warehouseId, $productId));
        
        // $total_balance_value_finish = 0;

        // foreach ($stockReportFinishGoodWise as $stockReportFinishGoodWiseAll) {
        //     $finish_purchase_price = $stockReportFinishGoodWiseAll->purchase_price;
        //     $finish_balance_qty = $stockReportFinishGoodWiseAll->TotQty - $stockReportFinishGoodWiseAll->OutQty;
        //     $finish_balance_value = $finish_purchase_price * $finish_balance_qty;
        //     $total_balance_value_finish += $finish_balance_value;
        // }

        // $total_balance_value_raw = 0;

        // foreach ($stockReportMaterialWise as $stockReportMaterialWiseAll) {
        //     $raw_purchase_price = $stockReportMaterialWiseAll->purchase_price;
        //     $raw_balance_qty = $stockReportMaterialWiseAll->TotQty - $stockReportMaterialWiseAll->OutQty;
        //     $raw_balance_value = $raw_purchase_price * $raw_balance_qty;
        //     $total_balance_value_raw += $raw_balance_value;
        // }
        
        // $total_stock_balance=$total_balance_value_finish+$total_balance_value_raw;

        // dd($total_stock_balance);



        return view('pages.finance.report.summery_report');
    }

    public function summaryReportSearch($startDate, $endDate, $pdf)
    {
        $warehouseId = 0;
        $typeId = 0;
        $productId = 0;
        // $getTotalSummeryReport = DB::connection()->select("CALL sp_GetTotalSummeryReport(?, ?)", array($startDate, $endDate));

        $getTotalPurchaseReport = DB::connection()->select("CALL sp_GetTotalPurchaseReport(?, ?)", array($startDate, $endDate));
        $getTotalSalesReport = DB::connection()->select("CALL sp_GetTotalSalesReport(?, ?)", array($startDate, $endDate));
        $getTotalExpenseReport = DB::connection()->select("CALL sp_GetTotalExpenseReport(?, ?)", array($startDate, $endDate));
        $getTotalProfit = DB::connection()->select("CALL sp_TotalProfit(?, ?)", array($startDate, $endDate));

        $stockReportFinishGoodWise = DB::connection()->select("CALL sp_StockReportFinishGoodWise(?, ?, ?, ?, ?)", array($startDate, $endDate, $warehouseId, $productId, $typeId));
        $stockReportMaterialWise = DB::connection()->select("CALL sp_StockReportMaterialWise(?, ?, ?, ?)", array($startDate, $endDate, $warehouseId, $productId));
        
        $total_balance_value_finish = 0;

        foreach ($stockReportFinishGoodWise as $stockReportFinishGoodWiseAll) {
            $finish_purchase_price = $stockReportFinishGoodWiseAll->purchase_price;
            $finish_balance_qty = $stockReportFinishGoodWiseAll->TotQty - $stockReportFinishGoodWiseAll->OutQty;
            $finish_balance_value = $finish_purchase_price * $finish_balance_qty;
            $total_balance_value_finish += $finish_balance_value;
        }

        $total_balance_value_raw = 0;

        foreach ($stockReportMaterialWise as $stockReportMaterialWiseAll) {
            $raw_purchase_price = $stockReportMaterialWiseAll->purchase_price;
            $raw_balance_qty = $stockReportMaterialWiseAll->TotQty - $stockReportMaterialWiseAll->OutQty;
            $raw_balance_value = $raw_purchase_price * $raw_balance_qty;
            $total_balance_value_raw += $raw_balance_value;
        }
        
        $getTotalStockBalance=formatCurrency($total_balance_value_finish+$total_balance_value_raw);

// dd($getTotalStockBalance);

        if ($pdf == "list") {
            // return response()->json($getTotalSummeryReport);
            return response()->json([
                // 'totalSummeryReport' => $getTotalSummeryReport,
                'totalPurchaseReport' => $getTotalPurchaseReport,
                'totalSalesReport' => $getTotalSalesReport,
                'totalExpenseReport' => $getTotalExpenseReport,
                'totalProfit' => $getTotalProfit,
                'total_stock_balance' => $getTotalStockBalance,
            ]);
        }
        if ($pdf == "pdfurl") {
            $companySetting = CompanySetting::where('status', 1)->latest()->first();
            $data = ['company_name' => $companySetting->company_name];
            $data['start_date'] = $startDate;
            $data['end_date'] = $endDate;


            // For Current Stock
            $total_purchase_amount = $getTotalPurchaseReport[0]->total_purchase_amount;
            $total_purchase = $getTotalProfit[0]->total_purchase;
            $total_purchase_amount_number = floatval(str_replace(",", "", $total_purchase_amount));
            $total_purchase_number = floatval(str_replace(",", "", $total_purchase));
            $total_stock = formatCurrency($total_purchase_amount_number - $total_purchase_number);
            // For Current Stock

            $pdf = PDF::loadView('pages.pdf.summeryReport_pdf', array('getTotalPurchaseReport' => $getTotalPurchaseReport, 'getTotalSalesReport' => $getTotalSalesReport, 'getTotalExpenseReport' => $getTotalExpenseReport,  'getTotalProfit' => $getTotalProfit, 'total_stock' => $total_stock, 'getTotalStockBalance' => $getTotalStockBalance, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-summeryReport.pdf');
        }
    }

    // accountNameList
    public function accountList($code)
    {
        $acList = FinanceAccount::where('account_status', 1)->where('account_group_code', $code)->pluck('account_name', 'id');
        // $acList = FinanceAccount::where('account_status', 1)->where('account_group_code', 'like', '10002%')->whereNotIn('account_group_code', ['100020001'])->pluck('account_name', 'id');
        // return response()->json($accountNameList);
        return response()->json(['acList' => $acList,]);
    }
    // accountNameList
    public function accountNameList()
    {
        $accountNameList = FinanceAccount::pluck('account_name', 'id')->all();
        $acList = FinanceAccount::where('account_status', 1)->where('account_group_code', 'like', '10002%')->whereNotIn('account_group_code', ['100020001'])->pluck('account_name', 'id');
        // return response()->json($accountNameList);
        return response()->json([
            'accountNameList' => $accountNameList,
            'acList' => $acList,
        ]);
    }
    // journal voucher
    public function journalVoucher()
    {
        $startDate = Carbon::now()->format('d-m-Y');
        $endDate = Carbon::now()->format('d-m-Y');
        $accountList = FinanceAccount::pluck('account_name', 'id')->all();
        return view('pages.finance.voucher.journal_voucher', compact('accountList', 'startDate', 'endDate'));
    }
    // journal Stor 
    public function journalVoucherStore(Request $request)
    {
        // $data = $request->all();
        // dd($data);
        $this->validate($request, [
            'voucher_date'   => 'required|date',
            'account_id'     => 'required|array|min:2',
            'account_names'  => 'required|array|min:2',
            'balance_type'   => 'required|array|min:2',
            'amount'         => 'required|array|min:2',
            'narration'      => 'nullable|string|max:255',
        ]);

        $voucherDate = $request->input('voucher_date');
        $accountIds = $request->input('account_id');
        $accountNames = $request->input('account_names');
        $balanceTypes = $request->input('balance_type');
        $amounts = $request->input('amount');
        $narration = $request->input('narration');
        $doneBy = Auth::user()->name;

        // Ensure the sum of credit and debit amounts are equal
        $totalCredit = 0;
        $totalDebit = 0;
        foreach ($balanceTypes as $index => $type) {
            if ($type === 'Cr') {
                $totalCredit += $amounts[$index];
            } elseif ($type === 'Dr') {
                $totalDebit += $amounts[$index];
            }
        }

        if ($totalCredit !== $totalDebit) {
            return back()->withErrors(['error' => 'Total Credit and Debit amounts must be equal.'])->withInput();
        }

        DB::beginTransaction();

        try {
            // Generate a unique voucher number
            $voucherNo = $this->generateVoucherNumber();

            // Create Finance Transactions with matched Cr and Dr accounts
            foreach ($balanceTypes as $index => $type) {
                if ($type === 'Cr') {
                    // Find corresponding Dr entry
                    $drIndex = array_search('Dr', $balanceTypes);
                    if ($drIndex === false) {
                        throw new \Exception('No matching Dr entry found for Cr account.');
                    }

                    FinanceTransaction::create([
                        'company_code'      => '01',
                        'voucher_no'        => $voucherNo,
                        'voucher_date'      => $voucherDate,
                        'acid'              => $accountIds[$index],         // Cr account ID
                        'to_acc_name'       => $accountNames[$drIndex],     // Corresponding Dr account name
                        'type'              => 'JV',
                        'amount'            => $amounts[$index],
                        'balance_type'      => $balanceTypes[$index],
                        'payment_type'      => 'Journal',
                        'narration'         => $narration,
                        'transaction_date'  => $voucherDate,
                        'transaction_by'    => $doneBy,
                        'done_by'           => $doneBy,
                        'updated_by'        => $doneBy,
                    ]);

                    // Now create the corresponding Dr transaction
                    FinanceTransaction::create([
                        'company_code'      => '01',
                        'voucher_no'        => $voucherNo,
                        'voucher_date'      => $voucherDate,
                        'acid'              => $accountIds[$drIndex],       // Dr account ID
                        'to_acc_name'       => $accountNames[$index],       // Corresponding Cr account name
                        'type'              => 'JV',
                        'amount'            => $amounts[$drIndex],
                        'balance_type'      => $balanceTypes[$drIndex],
                        'payment_type'      => 'Journal',
                        'narration'         => $narration,
                        'transaction_date'  => $voucherDate,
                        'transaction_by'    => $doneBy,
                        'done_by'           => $doneBy,
                        'updated_by'        => $doneBy,
                    ]);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('Journal Voucher Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'An error occurred. Please try again.'])->withInput();
        }

        return back()->with([
            'message' => 'Journal Voucher Entry Added Successfully!',
            'alert-type' => 'success'
        ]);
    }

    // received voucher search list and PDF
    public function journalVoucherDateSearch($startDate, $endDate, $pdf)
    {
        // Invoice Type
        $inv = '01JV';
        // $SVInv = '01SV';
        // Base query for received vouchers
        // $receivedVouchersQuery = FinanceTransaction::join('finance_accounts', 'finance_transactions.acid', '=', 'finance_accounts.id')
        //     ->select('finance_transactions.*', 'finance_accounts.account_name as acid_name')
        //     // ->where('finance_transactions.balance_type', 'Cr') // Filter by balance_type 'Cr'
        //     ->when($startDate && $endDate && $startDate !== '0' && $endDate !== '0', function ($query) use ($startDate, $endDate) {
        //         $query->whereBetween(DB::raw('DATE(voucher_date)'), [$startDate, $endDate]);
        //     })
        //     ->where(function ($query) use ($inv, $SVInv) {
        //         $query->where('voucher_no', 'LIKE', '%' . $inv . '%')
        //             ->orWhere(function ($query) use ($SVInv) {
        //                 $query->where('voucher_no', 'LIKE', '%' . $SVInv . '%')
        //                     ->where('acid', '!=', $GLOBALS['SalesAccountID'])
        //                     ->where('to_acc_name', '!=', $GLOBALS['SalesAccountName']);
        //             });
        //     });

        $receivedVouchersQuery = FinanceTransaction::join('finance_accounts', 'finance_transactions.acid', '=', 'finance_accounts.id')
            ->select('finance_transactions.*', 'finance_accounts.account_name as acid_name')
            //->where('finance_transactions.balance_type', 'Cr') // Filter by balance_type 'Cr'
            ->when($startDate && $endDate && $startDate !== '0' && $endDate !== '0', function ($query) use ($startDate, $endDate) {
                $query->whereBetween(DB::raw('DATE(voucher_date)'), [$startDate, $endDate]);
            })
            ->where('voucher_no', 'LIKE', '%' . $inv . '%');  // Match only $inv

        // Handle JSON response
        if ($pdf == "list") {
            $receivedVouchers = $receivedVouchersQuery->orderBy('finance_transactions.voucher_date', 'DESC')->orderBy('finance_transactions.id', 'DESC')->get();
            return response()->json($receivedVouchers);
        }
        // Handle PDF response
        if ($pdf == "pdfurl") {
            $receivedVouchers = $receivedVouchersQuery->orderBy('finance_transactions.voucher_date', 'ASC')->get();
            $companySetting = CompanySetting::where('status', 1)->latest()->first();
            $data = [
                'company_name' => $companySetting->company_name,
                'company_address' => $companySetting->company_address,
                'company_logo_one' => $companySetting->company_logo_one,
                'company_mobile' => $companySetting->company_mobile,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
            $pdf = PDF::loadView('pages.pdf.journal_voucher_date_pdf', ['receivedVouchers' => $receivedVouchers, 'data' => $data]);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream(Carbon::now() . '-journal_voucher_date_pdf.pdf');
        }

        return response()->json(['error' => 'Invalid PDF type specified'], 400); // Handle invalid pdf parameter
    }

    private function generateVoucherNumber()
    {
        $voucherData = DB::table('invoiceno')->first(['voucher_no']);
        $currentVoucherNo = $voucherData->voucher_no;
        $newVoucherNo = '01JV' . str_pad($currentVoucherNo, 6, '0', STR_PAD_LEFT);

        DB::table('invoiceno')->update(['voucher_no' => $currentVoucherNo + 1]);

        return $newVoucherNo;
    }

    // received voucher
    public function receivedVoucher()
    {
        $startDate = Carbon::now()->format('d-m-Y');
        $endDate = Carbon::now()->format('d-m-Y');

        return view('pages.finance.voucher.received_voucher', compact('startDate', 'endDate'));
    }
    // received voucher search list and PDF
    public function receivedVoucherDateSearch($startDate, $endDate, $pdf)
    {
        // Invoice Type
        $inv = '01CR';
        $SVInv = '01SV';
        // Base query for received vouchers
        $receivedVouchersQuery = FinanceTransaction::join('finance_accounts', 'finance_transactions.acid', '=', 'finance_accounts.id')
            ->select('finance_transactions.*', 'finance_accounts.account_name as acid_name')
            ->where('finance_transactions.balance_type', 'Cr') // Filter by balance_type 'Cr'
            ->when($startDate && $endDate && $startDate !== '0' && $endDate !== '0', function ($query) use ($startDate, $endDate) {
                $query->whereBetween(DB::raw('DATE(voucher_date)'), [$startDate, $endDate]);
            })
            ->where(function ($query) use ($inv, $SVInv) {
                $query->where('voucher_no', 'LIKE', '%' . $inv . '%')
                    ->orWhere(function ($query) use ($SVInv) {
                        $query->where('voucher_no', 'LIKE', '%' . $SVInv . '%')
                            ->where('acid', '!=', $GLOBALS['SalesAccountID'])
                            ->where('to_acc_name', '!=', $GLOBALS['SalesAccountName']);
                    });
            });
        // Handle JSON response
        if ($pdf == "list") {
            $receivedVouchers = $receivedVouchersQuery->orderBy('finance_transactions.voucher_date', 'DESC')->orderBy('finance_transactions.id', 'DESC')->get();
            return response()->json($receivedVouchers);
        }
        // Handle PDF response
        if ($pdf == "pdfurl") {
            $receivedVouchers = $receivedVouchersQuery->orderBy('finance_transactions.voucher_date', 'ASC')->get();
            $companySetting = CompanySetting::where('status', 1)->latest()->first();
            $data = [
                'company_name' => $companySetting->company_name,
                'company_address' => $companySetting->company_address,
                'company_logo_one' => $companySetting->company_logo_one,
                'company_mobile' => $companySetting->company_mobile,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];

            $pdf = PDF::loadView('pages.pdf.received_voucher_date_search_pdf', ['receivedVouchers' => $receivedVouchers, 'data' => $data]);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream(Carbon::now() . '-received_voucher_date_search_pdf.pdf');
        }

        return response()->json(['error' => 'Invalid PDF type specified'], 400); // Handle invalid pdf parameter
    }

    // Voucher PDF
    public function voucherReportPdf($invoices, $voucherType)
    {
        $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
        $data['company_name'] = $companySetting->company_name;
        $data['company_address'] = $companySetting->company_address;
        // $data['title'] = 'Testing Page Number In Body';
        $data['company_logo_one'] = $companySetting->company_logo_one;

        $voucherNo = FinanceTransaction::where('voucher_no', $invoices)->orderBy('id', 'DESC')->get();
        // dd( $voucherNo);
        if ($voucherType == 'receivedVoucher') {
            $data['title'] = 'Money Receipt';
            $pdf = PDF::loadView('pages.pdf.received_voucher_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-received_voucher_report_pdf.pdf');
        } else if ($voucherType == 'paymentVoucher') {
            $data['title'] = 'Payment Voucher';
            $pdf = PDF::loadView('pages.pdf.payment_voucher_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-payment_voucher_report_pdf.pdf');
        } else if ($voucherType == 'debitVoucher') {
            $data['title'] = 'Debit Voucher';
            $pdf = PDF::loadView('pages.pdf.payment_voucher_debit_journal_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-payment_voucher_debit_journal_report_pdf.pdf');
        } else if ($voucherType == 'paymentJournalVoucher') {
            $data['title'] = 'Journal Voucher';
            $pdf = PDF::loadView('pages.pdf.payment_voucher_debit_journal_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-payment_voucher_debit_journal_report_pdf.pdf');
        } else if ($voucherType == 'creditVoucher') {
            $data['title'] = 'Credit Voucher';
            $pdf = PDF::loadView('pages.pdf.received_voucher_credit_journal_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-received_voucher_credit_journal_report_pdf.pdf');
        } else if ($voucherType == 'receivedJournalVoucher') {
            $data['title'] = 'Journal Voucher';
            $pdf = PDF::loadView('pages.pdf.received_voucher_credit_journal_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
            $pdf->setPaper('A4', 'portrait');
            return $pdf->stream('-received_voucher_credit_journal_report_pdf.pdf');
        } else {
        }
    }


    // receivedVoucher Store
    public function receivedVoucherStore(Request $request)
    {
        // $data = $request->all();
        // dd($data);

        $validator = Validator::make($request->all(), [
            'date' => 'required',
            'accounts_name' => 'required',
            'received_from' => 'required',
            'payment_type' => 'required',
            'amount' => 'required',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
        $done_by = Auth::user()->name;

        $date = $request->input('date');
        $acid = $request->input('accounts_name');
        $to_acc_id = $request->input('received_from');
        $amount = $request->input('amount');
        $remarks = $request->input('remarks');


        // dd($payment_type);
        // $narration = $request->input('narration');
        $bank_name = $request->input('bank_name');
        $branch_name = $request->input('branch_name');
        $ac_no = $request->input('ac_no');
        $cheque_type = $request->input('cheque_type');
        $cheque_no = $request->input('cheque_no');
        $cheque_date = $request->input('cheque_date');

        $mobile_bank_name = $request->input('mobile_bank_name');
        $mobile_number = $request->input('mobile_number');
        $transaction_id = $request->input('transaction_id');

        $acid_name = FinanceAccount::where('id', $acid)->value('account_name');
        $to_acc_name = FinanceAccount::where('id', $to_acc_id)->value('account_name');
        // dd($to_acc_name);

        $payAccGroupName = FinanceAccount::leftJoin('finance_groups', 'finance_accounts.account_group_code', '=', 'finance_groups.group_code')
            ->where('finance_accounts.account_status', 1)
            ->where('finance_accounts.id', $acid)
            ->value('finance_groups.group_name');
        // dd($payAccGroupName);
        //$payment_type = $request->input('payment_type');
        $payment_type = $payAccGroupName;
        // Bank Account   Mobile Bank   Cash in hand
        $formatAmount = formatCurrency($amount);
        // $narration[] = "$acid_name Received From: $to_acc_name, Through $payAccGroupName Received Amount:$formatAmount TK\n";
        if ($payAccGroupName == 'Bank Account') {
            if ($cheque_type == 'Cheque') {
                $narration[] = "$acid_name Received From: $to_acc_name, Through Bank $cheque_type, Cheque No:$cheque_no, Cheque Date:$cheque_date, Received Amount:$formatAmount TK $remarks\n";
            } else {
                $narration[] = "$acid_name Received From: $to_acc_name, Through Bank $cheque_type, Received Amount:$formatAmount TK $remarks\n";
            }
        } else if ($payAccGroupName == 'Mobile Bank') {
            $narration[] = "$acid_name Received From: $to_acc_name, Through Mobile Bank:$mobile_bank_name, Mobile Number: $mobile_number, Transaction ID:$transaction_id, Received Amount:$formatAmount TK $remarks\n";
        } else {
            $narration[] = "$acid_name Received From: $to_acc_name, Through Cash Received Amount:$formatAmount TK $remarks\n";
        }
        $narration = implode("\n", $narration);
        echo $narration;

        DB::beginTransaction();
        try {
            $crVoucher = DB::table('invoiceno')->first('voucher_no');
            $getCrVoucherNo = $crVoucher->voucher_no;
            $crVoucherNo = '01CR' . str_pad($getCrVoucherNo, 6, '0', STR_PAD_LEFT);
            DB::table('invoiceno')->update([
                'voucher_no' => $getCrVoucherNo + 1,
            ]);
            // dd('done');
            $FinanceTransactionCr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $crVoucherNo,
                'voucher_date' => $date,
                'acid' => $to_acc_id,
                'to_acc_name' => $acid_name,
                'type' => 'CR',
                'amount' => $amount,
                'balance_type' => 'Cr',
                'payment_type' => $payment_type,
                'narration' => $narration,
                'cheque_no' => $cheque_no,
                'cheque_date' => $cheque_date,
                'cheque_type' => $cheque_type,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            $FinanceTransactionDr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $crVoucherNo,
                'voucher_date' => $date,
                'acid' => $acid,
                'to_acc_name' => $to_acc_name,
                'type' => 'CR',
                'amount' => $amount,
                'balance_type' => 'Dr',
                'payment_type' => $payment_type,
                'narration' => $narration,
                'cheque_no' => $cheque_no,
                'cheque_date' => $cheque_date,
                'cheque_type' => $cheque_type,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Ops ! Could Not add Received Voucher Entry. DB transaction lost']);
        }
        return back()->with([
            'message' => 'Received Voucher Entry Added Successfully!',
            'alert-type' => 'success'
        ]);
    }

    // paymentVoucher
    public function paymentVoucher()
    {
        // dd($GLOBALS['PurchaseAccount'].':'. $GLOBALS['PurchaseAccountID']);
        $startDate = Carbon::now()->format('d-m-Y');
        $endDate = Carbon::now()->format('d-m-Y');
        return view('pages.finance.voucher.payment_voucher', compact('startDate', 'endDate'));
    }

    // received voucher search list PDF
    public function paymentVoucherDateSearch($startDate, $endDate, $pdf)
    {
        // Invoice Type
        $inv = '01CP';
        $SVInv = '01PV';
        // Base query for received vouchers
        $paymentVouchersQuery = FinanceTransaction::join('finance_accounts', 'finance_transactions.acid', '=', 'finance_accounts.id')
            ->select('finance_transactions.*', 'finance_accounts.account_name as acid_name')
            ->where('finance_transactions.balance_type', 'Dr') // Filter by balance_type 'Dr'
            ->when($startDate && $endDate && $startDate !== '0' && $endDate !== '0', function ($query) use ($startDate, $endDate) {
                $query->whereBetween(DB::raw('DATE(voucher_date)'), [$startDate, $endDate]);
            })
            ->where(function ($query) use ($inv, $SVInv) {
                $query->where('voucher_no', 'LIKE', '%' . $inv . '%')
                    ->orWhere(function ($query) use ($SVInv) {
                        $query->where('voucher_no', 'LIKE', '%' . $SVInv . '%')
                            ->where('acid', '!=', $GLOBALS['PurchaseAccountID'])
                            ->where('to_acc_name', '!=', $GLOBALS['PurchaseAccountName']);
                    });
            });
        // Handle JSON response
        if ($pdf == "list") {
            $paymentVouchers = $paymentVouchersQuery->orderBy('finance_transactions.voucher_date', 'DESC')->orderBy('finance_transactions.id', 'DESC')->get();
            return response()->json($paymentVouchers);
        }
        // Handle PDF response
        if ($pdf == "pdfurl") {
            $paymentVouchers = $paymentVouchersQuery->orderBy('finance_transactions.voucher_date', 'ASC')->get();
            $companySetting = CompanySetting::where('status', 1)->latest()->first();
            $data = [
                'company_name' => $companySetting->company_name,
                'company_address' => $companySetting->company_address,
                'company_logo_one' => $companySetting->company_logo_one,
                'company_mobile' => $companySetting->company_mobile,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];
            $pdf = PDF::loadView('pages.pdf.payment_voucher_date_search_pdf', array('paymentVouchers' => $paymentVouchers, 'data' => $data));
            $pdf->setPaper('A4', 'portrait '); // landscape
            return $pdf->stream(Carbon::now() . '-payment_voucher_date_search_pdf.pdf');
        }

        return response()->json(['error' => 'Invalid PDF type specified'], 400); // Handle invalid pdf parameter
    }

    // receivedVoucher PDF
    public function paymentVoucherReportPdf($invoices)
    {
        $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
        $data['company_name'] = $companySetting->company_name;
        $data['company_logo_one'] = $companySetting->company_logo_one;
        $data['title'] = 'Testing Page Number In Body';
        // voucherNo data
        $voucherNo = FinanceTransaction::where('voucher_no', $invoices)->orderBy('id', 'DESC')->get();
        $amount = $voucherNo[0]->amount;
        $data['amount'] = $amount;

        // $data['amount'] = $voucherNo[0]->amount;
        $pdf = PDF::loadView('pages.pdf.payment_voucher_report_pdf', array('voucherNo' => $voucherNo, 'data' => $data));
        $pdf->setPaper('A4', 'portrait');
        return $pdf->stream('-payment_voucher_report_pdf.pdf');
    }

    // paymentVoucher Store
    public function paymentVoucherStore(Request $request)
    {
        // $data = $request->all();
        // dd($data);

        $validator = Validator::make($request->all(), [
            'date' => 'required',
            'accounts_name' => 'required',
            'received_to' => 'required',
            'payment_type' => 'required',
            'amount' => 'required',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
        $done_by = Auth::user()->name;

        $date = $request->input('date');
        $acid = $request->input('accounts_name');
        $to_acc_id = $request->input('received_to');
        $amount = $request->input('amount');
        $remarks = $request->input('remarks');

        $bank_name = $request->input('bank_name');
        $branch_name = $request->input('branch_name');
        $ac_no = $request->input('ac_no');
        $cheque_type = $request->input('cheque_type');
        $cheque_no = $request->input('cheque_no');
        $cheque_date = $request->input('cheque_date');

        $mobile_bank_name = $request->input('mobile_bank_name');
        $mobile_number = $request->input('mobile_number');
        $transaction_id = $request->input('transaction_id');

        $acid_name = FinanceAccount::where('id', $acid)->value('account_name');
        $to_acc_name = FinanceAccount::where('id', $to_acc_id)->value('account_name');
        // dd($acid_name);

        $payAccGroupName = FinanceAccount::leftJoin('finance_groups', 'finance_accounts.account_group_code', '=', 'finance_groups.group_code')
            ->where('finance_accounts.account_status', 1)
            ->where('finance_accounts.id', $acid)
            ->value('finance_groups.group_name');
        // dd($payAccGroupName);
        //$payment_type = $request->input('payment_type');
        $payment_type = $payAccGroupName;

        $formatAmount = formatCurrency($amount);
        if ($payAccGroupName == 'Bank Account') {
            if ($cheque_type == 'Cheque') {
                $narration[] = "$acid_name Payment To: $to_acc_name, Through Bank $cheque_type, Cheque No:$cheque_no, Cheque Date:$cheque_date, Payment Amount:$formatAmount TK $remarks\n";
            } else {
                $narration[] = "$acid_name Payment To: $to_acc_name, Through Bank $cheque_type, Payment Amount:$formatAmount TK $remarks\n";
            }
        } else if ($payAccGroupName == 'Mobile Bank') {
            $narration[] = "$acid_name Payment To: $to_acc_name, Through Mobile Bank:$mobile_bank_name, Mobile Number: $mobile_number, Transaction ID:$transaction_id, Payment Amount:$formatAmount TK $remarks\n";
        } else {
            $narration[] = "$acid_name Payment To: $to_acc_name, Through Cash, Payment Amount:$formatAmount TK $remarks\n";
        }
        $narration = implode("\n", $narration);
        echo $narration;

        DB::beginTransaction();
        try {
            $cpVoucher = DB::table('invoiceno')->first('voucher_no');
            $getCpVoucherNo = $cpVoucher->voucher_no;
            $cpVoucherNo = '01CP' . str_pad($getCpVoucherNo, 6, '0', STR_PAD_LEFT);
            DB::table('invoiceno')->update([
                'voucher_no' => $getCpVoucherNo + 1,
            ]);
            // dd('done');

            $FinanceTransactionDr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $cpVoucherNo,
                'voucher_date' => $date,
                'acid' => $to_acc_id,
                'to_acc_name' => $acid_name,
                'type' => 'CP',
                'amount' => $amount,
                'balance_type' => 'Dr',
                'payment_type' => $payment_type,
                'narration' => $narration,
                'cheque_no' => $cheque_no,
                'cheque_date' => $cheque_date,
                'cheque_type' => $cheque_type,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            $FinanceTransactionCr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $cpVoucherNo,
                'voucher_date' => $date,
                'acid' => $acid,
                'to_acc_name' => $to_acc_name,
                'type' => 'CP',
                'amount' => $amount,
                'balance_type' => 'Cr',
                'payment_type' => $payment_type,
                'narration' => $narration,
                'cheque_no' => $cheque_no,
                'cheque_date' => $cheque_date,
                'cheque_type' => $cheque_type,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Ops ! Could Not add Payment Voucher Entry. DB transaction lost']);
        }
        return back()->with([
            'message' => 'Payment Voucher Entry Added Successfully!',
            'alert-type' => 'success'
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // $data = $request->all();
        // dd($data);

        $validator = Validator::make($request->all(), [
            'date' => 'required',
            'accounts_name' => 'required',
            'received_from' => 'required',
            'amount' => 'required',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $date = $request->input('date');
        $accounts_name = $request->input('accounts_name');
        $received_from = $request->input('received_from');
        $amount = $request->input('amount');
        $narration = $request->input('narration');
        $done_by = Auth::user()->name;

        DB::beginTransaction();
        try {
            $crVoucher = DB::table('invoiceno')->first('cr_voucher_no');
            $getCrVoucherNo = $crVoucher->cr_voucher_no;
            $crVoucherNo = '01CR' . str_pad($getCrVoucherNo, 6, '0', STR_PAD_LEFT);
            DB::table('invoiceno')->update([
                'cr_voucher_no' => $getCrVoucherNo + 1,
            ]);
            // dd('done');

            $FinanceTransactionDr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $crVoucherNo,
                'voucher_date' => $date,
                'acid' => $accounts_name,
                'received_acid' => $received_from,
                'type' => 'CR',
                'amount' => $amount,
                'balance_type' => 'Dr',
                'narration' => $narration,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            $FinanceTransactionCr = FinanceTransaction::create([
                'company_code' => '01',
                'voucher_no' => $crVoucherNo,
                'voucher_date' => $date,
                'acid' => $accounts_name,
                'received_acid' => $received_from,
                'type' => 'CR',
                'amount' => $amount,
                'balance_type' => 'Cr',
                'narration' => $narration,
                'transaction_date' => $date,
                'transaction_by' => $done_by,
                'done_by' => $done_by,
                'updated_by' => $done_by,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Ops ! Could Not add Received Voucher Entry. DB transaction lost']);
        }
        return back()->with([
            'message' => 'Received Voucher Entry Added Successfully!',
            'alert-type' => 'success'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(FinanceTransaction $financeTransaction)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FinanceTransaction $financeTransaction)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FinanceTransaction $financeTransaction)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FinanceTransaction $financeTransaction)
    {
        //
    }

    public function generalLedger()
    {
        $accountList = FinanceAccount::pluck('account_name', 'id')->all();
        return view('pages.finance.ledger.index', compact('accountList'));
    }
    public function generalLedgerSearch($accountHead, $startDate, $endDate, $pdf)
    {
        //        dd($request->all());
        $ac_id = $accountHead;
        $start_date = $startDate;
        $end_date = $endDate;
        $start_date2 = '0001-01-01';
        $end_date2 = Carbon::parse($start_date)->subDay();
        $general_ledger = DB::connection()->select("CALL sp_GeneralLedgerByAccount(?, ?, ?, ?, ?)", array($ac_id, $start_date, $end_date, $start_date2, $end_date2));
        //        dd($general_ledger);
        if ($pdf == "list") {
            return response()->json($general_ledger);
        }
        if ($pdf == "pdfurl") {
            $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
            $data['company_name'] = $companySetting->company_name;
            $data['company_address'] = $companySetting->company_address;
            $data['factory_address'] = $companySetting->factory_address;
            $data['company_logo_one'] = $companySetting->company_logo_one;
            $data['company_mobile'] = $companySetting->company_mobile;
            $data['start_date'] = $startDate;
            $data['end_date'] = $endDate;
            $data['customerInfo'] = FinanceAccount::where('id', $ac_id)->select('account_name', 'account_mobile', 'account_email', 'account_address')->first();

            $pdf = PDF::loadView('pages.pdf.generalLedger_pdf', array('generalLedger' => $general_ledger, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-recentstat.pdf');
        }
    }

    // Total Customer Receivable List
    public function totalCustomerReceivableList()
    {
        return view('pages.finance.ledger.total_customer_receivable_list');
    }
    // Total Customer Receivable List Search
    public function totalCustomerReceivableListSearch($pdf)
    {
        $query = "
            WITH cte AS (
                SELECT fa.account_name, fa.account_mobile,
                    SUM(CASE WHEN ft.balance_type = 'Dr' THEN ft.amount ELSE 0 END) AS total_dr,
                    SUM(CASE WHEN ft.balance_type = 'Cr' THEN ft.amount ELSE 0 END) AS total_cr
                FROM finance_transactions AS ft
                INNER JOIN finance_accounts AS fa ON ft.acid = fa.id
                WHERE fa.account_group_code = '100020001'
                GROUP BY fa.account_name, fa.account_mobile
            )

            SELECT account_name, account_mobile, total_dr, total_cr, (total_dr - total_cr) AS due
            FROM cte
            WHERE (total_dr - total_cr) > 0
        ";
        $customerReceivableListSearch = DB::table(DB::raw("($query) AS subquery"))
            ->select('account_name', 'account_mobile', 'due')
            ->get();

        if ($pdf == "list") {
            return response()->json($customerReceivableListSearch);
        }
        if ($pdf == "pdfurl") {
            $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
            $data['company_name'] = $companySetting->company_name;
            $data['report_date'] = now()->format('d F Y');
            // pdf
            $pdf = PDF::loadView('pages.pdf.total_customer_receivable_list_pdf', array('customerReceivableList' => $customerReceivableListSearch, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-total_customer_receivable_list_pdf.pdf');
        }
    }

    // Total Supplier Payable List
    public function totalSupplierPayableList()
    {
        return view('pages.finance.ledger.total_supplier_payable_list');
    }
    // Total Supplier Payable List Search
    public function totalSupplierPayableListSearch($pdf)
    {
        $query = "
            WITH cte AS (
                SELECT fa.account_name, fa.account_mobile,
                    SUM(CASE WHEN ft.balance_type = 'Dr' THEN ft.amount ELSE 0 END) AS total_dr,
                    SUM(CASE WHEN ft.balance_type = 'Cr' THEN ft.amount ELSE 0 END) AS total_cr
                FROM finance_transactions AS ft
                INNER JOIN finance_accounts AS fa ON ft.acid = fa.id
                WHERE fa.account_group_code = '400010001'
                GROUP BY fa.account_name, fa.account_mobile
            )

            SELECT account_name, account_mobile, total_dr, total_cr, (total_cr-total_dr) AS due
            FROM cte
            WHERE ( total_cr-total_dr) > 0
        ";
        $supplierPayableListSearch = DB::table(DB::raw("($query) AS subquery"))
            ->select('account_name', 'account_mobile', 'due')
            ->get();

        if ($pdf == "list") {
            return response()->json($supplierPayableListSearch);
        }
        if ($pdf == "pdfurl") {
            $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
            $data['company_name'] = $companySetting->company_name;
            $data['report_date'] = now()->format('d F Y');
            // pdf
            $pdf = PDF::loadView('pages.pdf.total_supplier_payable_list_pdf', array('supplierPayableList' => $supplierPayableListSearch, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-total_supplier_payable_list_pdf.pdf');
        }
    }

    // cash book ledger
    public function cashBookLedger()
    {
        $accountList = FinanceAccount::where('account_status', 1)->where('account_group_code', '100020002')->pluck('account_name', 'id')->all();
        return view('pages.finance.ledger.cash_book_ledger_list', compact('accountList'));
    }
    // cash book ledger Search
    public function cashBookLedgerSearch($accountHead, $startDate, $endDate, $pdf)
    {
        $ac_id = $accountHead;
        $start_date = $startDate;
        $end_date = $endDate;
        $start_date2 = '0001-01-01';
        $end_date2 = Carbon::parse($start_date)->subDay();
        $bank_book = DB::connection()->select("CALL sp_GeneralLedgerByAccount(?, ?, ?, ?, ?)", array($ac_id, $start_date, $end_date, $start_date2, $end_date2));
        //        dd($general_ledger);
        if ($pdf == "list") {
            return response()->json($bank_book);
        }
        if ($pdf == "pdfurl") {
            $accountHead = FinanceAccount::where('id', $ac_id)->first('account_name');
            $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
            $data['company_name'] = $companySetting->company_name;
            $data['company_address'] = $companySetting->company_address;
            $data['company_logo_one'] = $companySetting->company_logo_one;
            $data['company_mobile'] = $companySetting->company_mobile;
            $data['start_date'] = $startDate;
            $data['end_date'] = $endDate;
            $data['customerInfo'] = FinanceAccount::where('id', $ac_id)->select('account_name', 'account_mobile', 'account_email', 'account_address')->first();

            $pdf = PDF::loadView('pages.pdf.cash_book_pdf', array('bank_book' => $bank_book, 'accountHead' => $accountHead, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-cash_book_pdf.pdf');
        }
    }

    // bank book ledger
    public function bankBookLedger()
    {
        $accountList = FinanceAccount::where('account_status', 1)->where('account_group_code', '100020004')->pluck('account_name', 'id')->all();
        return view('pages.finance.ledger.bank_book_ledger_list', compact('accountList'));
    }
    // bank book ledger Search
    public function bankBookLedgerSearch($accountHead, $startDate, $endDate, $pdf)
    {
        $ac_id = $accountHead;
        $start_date = $startDate;
        $end_date = $endDate;
        $start_date2 = '0001-01-01';
        $end_date2 = Carbon::parse($start_date)->subDay();
        $bank_book = DB::connection()->select("CALL sp_GeneralLedgerByAccount(?, ?, ?, ?, ?)", array($ac_id, $start_date, $end_date, $start_date2, $end_date2));
        //        dd($general_ledger);
        if ($pdf == "list") {
            return response()->json($bank_book);
        }
        if ($pdf == "pdfurl") {
            $accountHead = FinanceAccount::where('id', $ac_id)->first('account_name');
            $companySetting = CompanySetting::where('status', 1)->orderBy('id', 'desc')->first();
            $data['company_name'] = $companySetting->company_name;
            $data['company_address'] = $companySetting->company_address;
            $data['company_logo_one'] = $companySetting->company_logo_one;
            $data['company_mobile'] = $companySetting->company_mobile;
            $data['start_date'] = $startDate;
            $data['end_date'] = $endDate;
            $data['customerInfo'] = FinanceAccount::where('id', $ac_id)->select('account_name', 'account_mobile', 'account_email', 'account_address')->first();

            $pdf = PDF::loadView('pages.pdf.bank_book_pdf', array('bank_book' => $bank_book, 'accountHead' => $accountHead, 'data' => $data));
            // $pdf->setPaper('A4', 'landscape');
            return $pdf->stream(Carbon::now() . '-recentstat.pdf');
        }
    }
}
