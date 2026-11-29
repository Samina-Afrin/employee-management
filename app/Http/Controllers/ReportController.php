<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\Loan;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // ==================== REPORT DASHBOARD ====================
    public function index()
    {
        $m = now()->month;
        $y = now()->year;

        $stats = [
            'total_payrolls'   => Payroll::where('month', $m)->where('year', $y)->count(),
            'total_gross'      => Payroll::where('month', $m)->where('year', $y)->sum('gross_salary'),
            'total_net'        => Payroll::where('month', $m)->where('year', $y)->sum('net_salary'),
            'total_deduction'  => Payroll::where('month', $m)->where('year', $y)->sum('total_deduction'),
            'paid_payrolls'    => Payroll::where('month', $m)->where('year', $y)->where('status', 'paid')->count(),
            'pending_payrolls' => Payroll::where('month', $m)->where('year', $y)->where('status', 'pending')->count(),
            'total_loans'      => Loan::count(),
            'active_loans'     => Loan::where('status', 'approved')->count(),
            'pending_loans'    => Loan::where('status', 'pending')->count(),
            'total_loan_amount'=> Loan::sum('amount'),
            'paid_loan_amount' => Loan::where('status', 'paid')->sum('amount'),
        ];

        return view('reports.index', compact('stats', 'm', 'y'));
    }

    // ==================== SALARY REPORT ====================
    public function salary(Request $request)
    {
        $month  = $request->month  ?? now()->month;
        $year   = $request->year   ?? now()->year;
        $status = $request->status;

        $query = Payroll::with('employee.department', 'employee.designation')
            ->where('month', $month)->where('year', $year);

        if ($status) {
            $query->where('status', $status);
        }

        $payrolls = (clone $query)->latest()->paginate(20)->withQueryString();

        $summary = [
            'count'           => $query->count(),
            'gross_total'     => $query->sum('gross_salary'),
            'net_total'       => $query->sum('net_salary'),
            'allowance_total' => $query->sum('total_allowance'),
            'deduction_total' => $query->sum('total_deduction'),
            'paid_count'      => $query->where('status', 'paid')->count(),
            'pending_count'   => $query->where('status', 'pending')->count(),
        ];

        return view('reports.salary', compact('payrolls', 'summary', 'month', 'year', 'status'));
    }

    // ==================== PAYROLL REPORT ====================
    public function payroll(Request $request)
    {
        $month  = $request->month  ?? now()->month;
        $year   = $request->year   ?? now()->year;
        $status = $request->status;

        $query = Payroll::with('employee.department', 'employee.designation', 'details')
            ->where('month', $month)->where('year', $year);

        if ($status) {
            $query->where('status', $status);
        }

        $payrolls = (clone $query)->latest()->paginate(20)->withQueryString();

        $summary = [
            'count'           => $query->count(),
            'gross_total'     => $query->sum('gross_salary'),
            'net_total'       => $query->sum('net_salary'),
            'allowance_total' => $query->sum('total_allowance'),
            'deduction_total' => $query->sum('total_deduction'),
            'paid_count'      => $query->where('status', 'paid')->count(),
            'pending_count'   => $query->where('status', 'pending')->count(),
        ];

        return view('reports.payroll', compact('payrolls', 'summary', 'month', 'year', 'status'));
    }

    // ==================== LOAN REPORT ====================
    public function loan(Request $request)
    {
        $status = $request->status;

        $query = Loan::with('employee.department', 'employee.designation');

        if ($status) {
            $query->where('status', $status);
        }

        $loans = (clone $query)->latest()->paginate(20)->withQueryString();

        $summary = [
            'count'          => $query->count(),
            'total_amount'   => $query->sum('amount'),
            'paid_total'     => $query->where('status', 'paid')->sum('amount'),
            'pending_total'  => $query->where('status', 'pending')->sum('amount'),
            'approved_total' => $query->where('status', 'approved')->sum('amount'),
            'pending_count'  => $query->where('status', 'pending')->count(),
            'approved_count' => $query->where('status', 'approved')->count(),
            'paid_count'     => $query->where('status', 'paid')->count(),
        ];

        return view('reports.loan', compact('loans', 'summary', 'status'));
    }

    // ==================== SALARY EXPORT ====================
    public function exportSalary(Request $request)
    {
        $month = $request->month ?? now()->month;
        $year  = $request->year  ?? now()->year;

        $payrolls = Payroll::with('employee.department', 'employee.designation')
            ->where('month', $month)->where('year', $year)->get();

        $filename = "salary-report-{$year}-{$month}.csv";

        return response()->streamDownload(function () use ($payrolls) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Employee', 'Department', 'Designation', 'Basic', 'Allowance', 'Deduction', 'Gross', 'Net', 'Status']);
            foreach ($payrolls as $p) {
                fputcsv($h, [
                    $p->employee?->name, $p->employee?->department?->name,
                    $p->employee?->designation?->name,
                    $p->basic_salary, $p->total_allowance, $p->total_deduction,
                    $p->gross_salary, $p->net_salary, $p->status,
                ]);
            }
            fclose($h);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ==================== PAYROLL EXPORT ====================
    public function exportPayroll(Request $request)
    {
        $month = $request->month ?? now()->month;
        $year  = $request->year  ?? now()->year;

        $payrolls = Payroll::with('employee.department', 'employee.designation')
            ->where('month', $month)->where('year', $year)->get();

        $filename = "payroll-report-{$year}-{$month}.csv";

        return response()->streamDownload(function () use ($payrolls) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Employee', 'Department', 'Designation', 'Basic', 'Allowance', 'Deduction', 'Gross', 'Net', 'Status', 'Payment Date']);
            foreach ($payrolls as $p) {
                fputcsv($h, [
                    $p->employee?->name, $p->employee?->department?->name,
                    $p->employee?->designation?->name,
                    $p->basic_salary, $p->total_allowance, $p->total_deduction,
                    $p->gross_salary, $p->net_salary, $p->status,
                    $p->payment_date?->format('Y-m-d'),
                ]);
            }
            fclose($h);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ==================== LOAN EXPORT ====================
    public function exportLoan(Request $request)
    {
        $loans = Loan::with('employee.department', 'employee.designation')->get();

        $filename = 'loan-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($loans) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Employee', 'Department', 'Designation', 'Amount', 'Installment', 'Applied Date', 'Status']);
            foreach ($loans as $l) {
                fputcsv($h, [
                    $l->employee?->name, $l->employee?->department?->name,
                    $l->employee?->designation?->name,
                    $l->amount, $l->installment ?? '-',
                    $l->created_at?->format('Y-m-d'), $l->status,
                ]);
            }
            fclose($h);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}