<?php

namespace App\Services;

use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class EmployeeWorkHistoryService
{
    /**
     * Build chronological work history events (newest first) for an employee.
     *
     * @return list<array<string, mixed>>
     */
    public static function build(Employee $employee): array
    {
        $events = [];

        foreach ($employee->contracts as $contract) {
            $sortDate = $contract->copy_provided_date
                ?? $contract->signed_date
                ?? $contract->printed_date
                ?? $contract->created_at;

            $stage = $contract->stage_status ?? 'Not Started';
            $tone = match (true) {
                $contract->copy_provided_date !== null => 'emerald',
                $contract->signed_date !== null => 'accent',
                $contract->printed_date !== null => 'amber',
                default => 'slate',
            };

            $details = array_values(array_filter([
                ['label' => 'Status', 'value' => "{$stage} ({$contract->completed_steps_count}/3)"],
                ['label' => 'Printed', 'value' => self::formatActorDate($contract->formatMilestoneDate('printed'), $contract->printedBy?->name)],
                ['label' => 'Signed', 'value' => self::formatActorDate($contract->formatMilestoneDate('signed'), $contract->signedBy?->name)],
                ['label' => 'Copy Provided', 'value' => self::formatActorDate($contract->formatMilestoneDate('copy_provided'), $contract->copyProvidedBy?->name)],
            ], fn (array $item): bool => filled($item['value'])));

            $links = [];
            if (filled($contract->attachment_path)) {
                $links[] = [
                    'label' => 'View Scanned Contract',
                    'url' => Storage::disk('public')->url($contract->attachment_path),
                ];
            }

            $events[] = [
                'id' => "contract-{$contract->id}",
                'category' => 'contract',
                'category_label' => 'Contract',
                'title' => $contract->contract_label ?: 'Employment Contract',
                'subtitle' => $contract->is_current ? 'Current agreement' : 'Previous / renewal agreement',
                'date_label' => $sortDate ? Carbon::parse($sortDate)->format('d M, Y') : 'No date',
                'sort_ts' => $sortDate ? Carbon::parse($sortDate)->timestamp : 0,
                'tone' => $tone,
                'badges' => array_values(array_filter([
                    $contract->is_current ? 'Current' : 'History',
                    "{$stage} ({$contract->completed_steps_count}/3)",
                ])),
                'details' => $details,
                'notes' => $contract->remarks,
                'links' => $links,
            ];
        }

        foreach ($employee->promotions as $promotion) {
            $sortDate = $promotion->promotion_date ?? $promotion->created_at;
            $from = $promotion->fromDesignation?->name ?? 'Previous Role';
            $to = $promotion->toDesignation?->name ?? 'New Role';
            $fromDept = $promotion->fromDepartment?->name ?? '—';
            $toDept = $promotion->toDepartment?->name ?? '—';

            $events[] = [
                'id' => "promotion-{$promotion->id}",
                'category' => 'job',
                'category_label' => 'Promotion',
                'title' => "{$from} → {$to}",
                'subtitle' => "{$fromDept} → {$toDept}",
                'date_label' => $sortDate ? Carbon::parse($sortDate)->format('d M, Y') : '—',
                'sort_ts' => $sortDate ? Carbon::parse($sortDate)->timestamp : 0,
                'tone' => 'emerald',
                'badges' => [
                    $promotion->acknowledged ? 'Acknowledged' : 'Pending Ack',
                    $promotion->hrms_synced ? 'HRMS Synced' : 'HRMS Pending',
                ],
                'details' => array_values(array_filter([
                    ['label' => 'From Role', 'value' => "{$from} ({$fromDept})"],
                    ['label' => 'New Role', 'value' => "{$to} ({$toDept})"],
                    ['label' => 'Acknowledged', 'value' => $promotion->acknowledged ? ('Yes'.($promotion->acknowledged_at ? ' · '.Carbon::parse($promotion->acknowledged_at)->format('d M, Y') : '')) : 'Pending'],
                    ['label' => 'HRMS Sync', 'value' => $promotion->hrms_synced ? ('Synced'.($promotion->hrms_synced_at ? ' · '.Carbon::parse($promotion->hrms_synced_at)->format('d M, Y') : '')) : 'Pending'],
                ])),
                'notes' => $promotion->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->transfers as $transfer) {
            $sortDate = $transfer->transfer_date ?? $transfer->created_at;
            $fromDept = $transfer->fromDepartment?->name ?? 'Previous Dept';
            $toDept = $transfer->toDepartment?->name ?? 'New Dept';
            $fromRole = $transfer->fromDesignation?->name;
            $toRole = $transfer->toDesignation?->name;

            $events[] = [
                'id' => "transfer-{$transfer->id}",
                'category' => 'job',
                'category_label' => 'Transfer',
                'title' => "{$fromDept} → {$toDept}",
                'subtitle' => ($fromRole || $toRole) ? (($fromRole ?? '—').' → '.($toRole ?? '—')) : 'Department transfer',
                'date_label' => $sortDate ? Carbon::parse($sortDate)->format('d M, Y') : '—',
                'sort_ts' => $sortDate ? Carbon::parse($sortDate)->timestamp : 0,
                'tone' => 'accent',
                'badges' => [
                    $transfer->acknowledged ? 'Acknowledged' : 'Pending Ack',
                    $transfer->hrms_synced ? 'HRMS Synced' : 'HRMS Pending',
                ],
                'details' => [
                    ['label' => 'From', 'value' => $fromDept.($fromRole ? " · {$fromRole}" : '')],
                    ['label' => 'To', 'value' => $toDept.($toRole ? " · {$toRole}" : '')],
                    ['label' => 'Acknowledged', 'value' => $transfer->acknowledged ? ('Yes'.($transfer->acknowledged_at ? ' · '.Carbon::parse($transfer->acknowledged_at)->format('d M, Y') : '')) : 'Pending'],
                    ['label' => 'HRMS Sync', 'value' => $transfer->hrms_synced ? ('Synced'.($transfer->hrms_synced_at ? ' · '.Carbon::parse($transfer->hrms_synced_at)->format('d M, Y') : '')) : 'Pending'],
                ],
                'notes' => $transfer->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->potentialTransfers as $pt) {
            $sortDate = $pt->expected_transfer_date ?? $pt->training_start_date ?? $pt->created_at;
            $fromDept = $pt->fromDepartment?->name ?? '—';
            $toDept = $pt->toDepartment?->name ?? '—';

            $events[] = [
                'id' => "potential-transfer-{$pt->id}",
                'category' => 'job',
                'category_label' => 'Planned Transfer',
                'title' => "{$fromDept} → {$toDept}",
                'subtitle' => 'Planned / training transfer',
                'date_label' => $sortDate ? Carbon::parse($sortDate)->format('d M, Y') : '—',
                'sort_ts' => $sortDate ? Carbon::parse($sortDate)->timestamp : 0,
                'tone' => 'amber',
                'badges' => [ucfirst((string) ($pt->status ?? 'Pending'))],
                'details' => array_values(array_filter([
                    $pt->training_start_date ? ['label' => 'Training Start', 'value' => Carbon::parse($pt->training_start_date)->format('d M, Y')] : null,
                    $pt->expected_transfer_date ? ['label' => 'Expected Date', 'value' => Carbon::parse($pt->expected_transfer_date)->format('d M, Y')] : null,
                    $pt->transferred_at ? ['label' => 'Transferred On', 'value' => Carbon::parse($pt->transferred_at)->format('d M, Y')] : null,
                    ['label' => 'Status', 'value' => ucfirst((string) ($pt->status ?? 'Pending'))],
                ])),
                'notes' => $pt->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->suspensions as $suspension) {
            $start = $suspension->start_date ? Carbon::parse($suspension->start_date) : null;
            $end = $suspension->end_date ? Carbon::parse($suspension->end_date) : null;
            $days = ($start && $end) ? ($start->diffInDays($end) + 1) : null;

            $links = [];
            if (is_array($suspension->attachments)) {
                foreach ($suspension->attachments as $idx => $path) {
                    if (filled($path)) {
                        $links[] = [
                            'label' => 'Attachment #'.($idx + 1),
                            'url' => Storage::disk('public')->url($path),
                        ];
                    }
                }
            }

            $events[] = [
                'id' => "suspension-{$suspension->id}",
                'category' => 'suspension',
                'category_label' => 'Suspension',
                'title' => ($start ? $start->format('d M, Y') : '—').' → '.($end ? $end->format('d M, Y') : '—'),
                'subtitle' => $days ? "{$days} ".($days === 1 ? 'day' : 'days').' suspension' : 'Disciplinary suspension',
                'date_label' => $start ? $start->format('d M, Y') : '—',
                'sort_ts' => $start ? $start->timestamp : ($suspension->created_at?->timestamp ?? 0),
                'tone' => 'amber',
                'badges' => [ucfirst((string) ($suspension->status ?? 'Active'))],
                'details' => array_values(array_filter([
                    $start ? ['label' => 'From', 'value' => $start->format('d M, Y')] : null,
                    $end ? ['label' => 'To', 'value' => $end->format('d M, Y')] : null,
                    $days ? ['label' => 'Duration', 'value' => "{$days} days"] : null,
                    ['label' => 'Status', 'value' => ucfirst((string) ($suspension->status ?? 'Active'))],
                ])),
                'notes' => $suspension->reason,
                'links' => $links,
            ];
        }

        foreach ($employee->nametagDistributions as $dist) {
            $date = $dist->date ? Carbon::parse($dist->date) : $dist->created_at;
            $events[] = [
                'id' => "nametag-dist-{$dist->id}",
                'category' => 'pay',
                'category_label' => 'Nametag Issued',
                'title' => 'Nametag Distributed',
                'subtitle' => 'Status: '.($dist->status ?? 'Issued'),
                'date_label' => $date ? $date->format('d M, Y') : '—',
                'sort_ts' => $date?->timestamp ?? 0,
                'tone' => 'slate',
                'badges' => [$dist->status ?? 'Issued'],
                'details' => [
                    ['label' => 'Issue Date', 'value' => $date ? $date->format('d M, Y') : '—'],
                    ['label' => 'Status', 'value' => $dist->status ?? 'Issued'],
                ],
                'notes' => $dist->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->nametagReturns as $ret) {
            $date = $ret->return_date ? Carbon::parse($ret->return_date) : $ret->created_at;
            $events[] = [
                'id' => "nametag-ret-{$ret->id}",
                'category' => 'pay',
                'category_label' => 'Nametag Return',
                'title' => 'Nametag Returned',
                'subtitle' => 'Condition: '.($ret->condition ?? 'Normal'),
                'date_label' => $date ? $date->format('d M, Y') : '—',
                'sort_ts' => $date?->timestamp ?? 0,
                'tone' => 'slate',
                'badges' => [$ret->condition ?? 'Returned'],
                'details' => [
                    ['label' => 'Return Date', 'value' => $date ? $date->format('d M, Y') : '—'],
                    ['label' => 'Condition', 'value' => $ret->condition ?? 'Normal'],
                ],
                'notes' => $ret->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->nametagFines as $fine) {
            $events[] = [
                'id' => "nametag-fine-{$fine->id}",
                'category' => 'pay',
                'category_label' => 'Nametag Fine',
                'title' => 'Fine: ₹'.number_format((float) $fine->amount, 2),
                'subtitle' => $fine->reason ?: 'Nametag fine',
                'date_label' => "{$fine->for_month}/{$fine->for_year}",
                'sort_ts' => $fine->created_at?->timestamp ?? 0,
                'tone' => 'rose',
                'badges' => [
                    $fine->acknowledged ? 'Staff Ack' : 'Pending Ack',
                    $fine->finance_acknowledged ? 'Finance Ack' : 'Finance Pending',
                ],
                'details' => [
                    ['label' => 'Amount', 'value' => '₹'.number_format((float) $fine->amount, 2)],
                    ['label' => 'Month / Year', 'value' => "{$fine->for_month}/{$fine->for_year}"],
                    ['label' => 'Staff Acknowledged', 'value' => $fine->acknowledged ? 'Yes' : 'No'],
                    ['label' => 'Finance Acknowledged', 'value' => $fine->finance_acknowledged ? 'Yes' : 'No'],
                ],
                'notes' => $fine->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->idCardFines as $fine) {
            $events[] = [
                'id' => "id-card-fine-{$fine->id}",
                'category' => 'pay',
                'category_label' => 'ID Card Fine',
                'title' => 'ID Card Fine: NPR '.number_format((float) $fine->amount, 2),
                'subtitle' => $fine->reason ?: 'ID card fine',
                'date_label' => ucfirst((string) $fine->for_month)."/{$fine->for_year}",
                'sort_ts' => $fine->created_at?->timestamp ?? 0,
                'tone' => 'rose',
                'badges' => [
                    $fine->acknowledged ? 'HR Ack' : 'Pending HR Ack',
                    $fine->finance_acknowledged ? 'Finance Ack' : 'Finance Pending',
                ],
                'details' => array_values(array_filter([
                    ['label' => 'Amount', 'value' => 'NPR '.number_format((float) $fine->amount, 2)],
                    ['label' => 'Reason', 'value' => $fine->reason ?: '—'],
                    ['label' => 'Month / Year', 'value' => ucfirst((string) $fine->for_month)." {$fine->for_year}"],
                    $fine->id_card_request_id ? ['label' => 'ID Card Request', 'value' => "#{$fine->id_card_request_id}"] : null,
                    ['label' => 'HR Acknowledged', 'value' => $fine->acknowledged ? 'Yes' : 'No'],
                    ['label' => 'Finance Acknowledged', 'value' => $fine->finance_acknowledged ? 'Yes' : 'No'],
                ])),
                'notes' => $fine->remarks,
                'links' => [],
            ];
        }

        foreach ($employee->adjustments as $adj) {
            $events[] = [
                'id' => "adjustment-{$adj->id}",
                'category' => 'pay',
                'category_label' => 'Adjustment',
                'title' => ($adj->type ?? 'Payroll Adjustment').($adj->for_month ? " ({$adj->for_month})" : ''),
                'subtitle' => 'Status: '.($adj->status ?? 'Recorded'),
                'date_label' => $adj->created_at?->format('d M, Y') ?? '—',
                'sort_ts' => $adj->created_at?->timestamp ?? 0,
                'tone' => 'accent',
                'badges' => [$adj->status ?? 'Recorded'],
                'details' => array_values(array_filter([
                    ['label' => 'Type', 'value' => $adj->type ?? '—'],
                    $adj->for_month ? ['label' => 'For Month', 'value' => $adj->for_month] : null,
                    ['label' => 'Status', 'value' => $adj->status ?? '—'],
                    filled($adj->notes_by_hr) ? ['label' => 'HR Notes', 'value' => $adj->notes_by_hr] : null,
                    filled($adj->notes_by_finance) ? ['label' => 'Finance Notes', 'value' => $adj->notes_by_finance] : null,
                ])),
                'notes' => null,
                'links' => [],
            ];
        }

        foreach ($employee->tipsAdjustment as $tAdj) {
            $events[] = [
                'id' => "tips-adj-{$tAdj->id}",
                'category' => 'pay',
                'category_label' => 'Tips Adjustment',
                'title' => 'Tips Adjustment: ₹'.number_format((float) ($tAdj->amount ?? 0), 2),
                'subtitle' => trim(($tAdj->type ?? '').' '.($tAdj->for_month ? "({$tAdj->for_month} {$tAdj->year})" : '')),
                'date_label' => $tAdj->created_at?->format('d M, Y') ?? '—',
                'sort_ts' => $tAdj->created_at?->timestamp ?? 0,
                'tone' => 'accent',
                'badges' => [$tAdj->status ?? 'Recorded'],
                'details' => array_values(array_filter([
                    ['label' => 'Amount', 'value' => '₹'.number_format((float) ($tAdj->amount ?? 0), 2)],
                    $tAdj->type ? ['label' => 'Type', 'value' => $tAdj->type] : null,
                    ($tAdj->for_month || $tAdj->year) ? ['label' => 'Period', 'value' => trim("{$tAdj->for_month} {$tAdj->year}")] : null,
                    ['label' => 'Status', 'value' => $tAdj->status ?? '—'],
                ])),
                'notes' => $tAdj->remarks,
                'links' => [],
            ];
        }

        if ($employee->leaver) {
            $leaver = $employee->leaver;
            $leaveDate = $leaver->leaving_date ? Carbon::parse($leaver->leaving_date) : $leaver->created_at;
            $events[] = [
                'id' => "leaver-{$leaver->id}",
                'category' => 'exit',
                'category_label' => 'Resignation / Leaving',
                'title' => 'Resignation / Leaving Record',
                'subtitle' => $leaveDate ? 'Leaving date: '.$leaveDate->format('d M, Y') : 'Separation logged',
                'date_label' => $leaveDate ? $leaveDate->format('d M, Y') : '—',
                'sort_ts' => $leaveDate?->timestamp ?? 0,
                'tone' => 'rose',
                'badges' => array_values(array_filter([
                    $leaver->status ?: null,
                    $leaver->offboarded ? 'Offboarded' : 'Offboarding Pending',
                ])),
                'details' => array_values(array_filter([
                    $leaveDate ? ['label' => 'Leaving Date', 'value' => $leaveDate->format('d M, Y')] : null,
                    ['label' => 'Hold Salary', 'value' => $leaver->hold_salary ? 'Yes' : 'No'],
                    ['label' => 'Hold Tips', 'value' => $leaver->hold_tips ? 'Yes' : 'No'],
                    ['label' => 'Offboarded', 'value' => $leaver->offboarded ? 'Yes' : 'No'],
                ])),
                'notes' => $leaver->remarks,
                'links' => [],
            ];
        }

        if ($employee->terminatedEmployee) {
            $term = $employee->terminatedEmployee;
            $termDate = $term->termination_date ?? $term->last_working_date ?? $term->created_at;
            $events[] = [
                'id' => "terminated-{$term->id}",
                'category' => 'exit',
                'category_label' => 'Termination',
                'title' => 'Employment Terminated',
                'subtitle' => $term->last_working_date ? 'Last working day: '.$term->last_working_date->format('d M, Y') : 'Termination recorded',
                'date_label' => $termDate ? Carbon::parse($termDate)->format('d M, Y') : '—',
                'sort_ts' => $termDate ? Carbon::parse($termDate)->timestamp : 0,
                'tone' => 'rose',
                'badges' => [
                    $term->is_letter_printed ? 'Letter Printed' : 'Letter Not Printed',
                    $term->is_letter_released ? 'Letter Released' : 'Not Released',
                ],
                'details' => array_values(array_filter([
                    $term->last_working_date ? ['label' => 'Last Working Date', 'value' => $term->last_working_date->format('d M, Y')] : null,
                    $term->termination_date ? ['label' => 'Termination Date', 'value' => $term->termination_date->format('d M, Y')] : null,
                    ['label' => 'Letter Printed', 'value' => $term->is_letter_printed ? 'Yes' : 'No'],
                    ['label' => 'Letter Released', 'value' => $term->is_letter_released ? 'Yes' : 'No'],
                ])),
                'notes' => $term->reason,
                'links' => [],
            ];
        }

        usort($events, fn (array $a, array $b): int => $b['sort_ts'] <=> $a['sort_ts']);

        $joinCarbon = Employee::parseDateValue($employee->join_date_formatted);
        $events[] = [
            'id' => 'joined-company',
            'category' => 'milestone',
            'category_label' => 'Joined',
            'title' => 'Joined Waldo',
            'subtitle' => trim(($employee->department?->name ?? 'Unassigned Dept').($employee->designation?->name ? ' · '.$employee->designation->name : '')),
            'date_label' => $employee->join_date_formatted ?: ($joinCarbon?->format('d M, Y') ?? 'Not recorded'),
            'sort_ts' => $joinCarbon?->timestamp ?? 0,
            'tone' => 'emerald',
            'badges' => array_values(array_filter([
                $employee->shift ? "{$employee->shift} Shift" : null,
                strtolower($employee->onboarded ?? '') === 'yes' ? 'Onboarded' : 'Pending Onboard',
            ])),
            'details' => array_values(array_filter([
                ['label' => 'Employee Code', 'value' => $employee->employee_code],
                $employee->department?->name ? ['label' => 'Department', 'value' => $employee->department->name] : null,
                $employee->designation?->name ? ['label' => 'Role', 'value' => $employee->designation->name] : null,
                ['label' => 'Join Date', 'value' => $employee->join_date_formatted ?: '—'],
            ])),
            'notes' => null,
            'links' => [],
        ];

        return $events;
    }

    protected static function formatActorDate(?string $date, ?string $actor): ?string
    {
        if (blank($date)) {
            return null;
        }

        return filled($actor) ? "{$date} ({$actor})" : $date;
    }
}
