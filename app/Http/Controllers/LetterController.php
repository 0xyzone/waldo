<?php

namespace App\Http\Controllers;

use App\Helpers\NepaliDate\NepaliDate;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeePromotion;
use App\Models\EmployeeTransfer;
use App\Models\GeneratedLetter;
use App\Models\Leaver;
use App\Models\LetterGlobalVariable;
use App\Models\LetterTemplate;
use App\Models\TerminatedEmployee;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LetterController extends Controller
{
    public function index(Request $request)
    {
        $allowedPerPage = [6, 12, 18, 24, 30, 36, 42, 48, 54, 60];
        $perPage = (int) $request->input('per_page', 6);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 6;
        }

        $query = LetterTemplate::query()->orderByDesc('id');

        if ($search = trim((string) $request->input('search'))) {
            $cleanSearch = ltrim($search, '#');
            $query->where(function ($q) use ($search, $cleanSearch) {
                $q->where('title', 'like', "%{$search}%");
                if (is_numeric($cleanSearch)) {
                    $q->orWhere('id', (int) $cleanSearch);
                }
            });
        }

        $templates = $query->paginate($perPage)->withQueryString();

        return view('letters.index', compact('templates', 'allowedPerPage'));
    }

    public function history(Request $request)
    {
        $query = GeneratedLetter::with(['employee', 'template'])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('template_title', 'like', "%{$search}%");
            });
        }

        if ($templateId = $request->input('template_id')) {
            $query->where('letter_template_id', $templateId);
        }

        $letters = $query->paginate(12)->withQueryString();
        $templates = LetterTemplate::orderBy('title')->get();

        return view('letters.generated.index', compact('letters', 'templates'));
    }

    public function saveGenerated(Request $request)
    {
        $validated = $request->validate([
            'letters' => 'required|array',
            'letters.*.letter_template_id' => 'nullable|integer|exists:letter_templates,id',
            'letters.*.employee_code' => 'required|string|exists:employees,employee_code',
            'letters.*.template_title' => 'required|string',
            'letters.*.employee_name' => 'required|string',
            'letters.*.content' => 'required|string',
            'letters.*.custom_values' => 'nullable|array',
            'letters.*.margins' => 'nullable|array',
        ]);

        $createdIds = [];
        foreach ($validated['letters'] as $item) {
            $record = GeneratedLetter::create([
                'letter_template_id' => $item['letter_template_id'] ?? null,
                'employee_code' => $item['employee_code'],
                'template_title' => $item['template_title'],
                'employee_name' => $item['employee_name'],
                'content' => HtmlSanitizer::cleanLetterHtml($item['content']),
                'custom_values' => $item['custom_values'] ?? [],
                'margins' => $item['margins'] ?? [],
            ]);
            $createdIds[] = $record->id;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => count($createdIds).' letter(s) saved to history successfully.',
                'ids' => $createdIds,
            ]);
        }

        return redirect()->route('letters.history')->with('success', count($createdIds).' letter(s) saved to history.');
    }

    public function showGenerated($id)
    {
        $letter = GeneratedLetter::with(['employee', 'template'])->findOrFail($id);

        return view('letters.generated.show', compact('letter'));
    }

    public function editGenerated($id)
    {
        $letter = GeneratedLetter::with(['employee.department', 'employee.designation', 'template'])->findOrFail($id);

        return view('letters.generated.edit', compact('letter'));
    }

    public function updateGenerated(Request $request, $id)
    {
        $letter = GeneratedLetter::findOrFail($id);

        $validated = $request->validate([
            'template_title' => 'required|string|max:255',
            'employee_name' => 'required|string|max:255',
            'content' => 'required|string',
            'custom_values' => 'nullable|array',
            'margin_top' => 'required|integer|min:0|max:100',
            'margin_bottom' => 'required|integer|min:0|max:100',
            'margin_left' => 'required|integer|min:0|max:100',
            'margin_right' => 'required|integer|min:0|max:100',
            'different_first_page_margins' => 'nullable|boolean',
            'first_page_margin_top' => 'nullable|integer|min:0|max:100',
            'first_page_margin_bottom' => 'nullable|integer|min:0|max:100',
            'first_page_margin_left' => 'nullable|integer|min:0|max:100',
            'first_page_margin_right' => 'nullable|integer|min:0|max:100',
        ]);

        $diffFirst = $request->boolean('different_first_page_margins');

        $letter->update([
            'template_title' => $validated['template_title'],
            'employee_name' => $validated['employee_name'],
            'content' => HtmlSanitizer::cleanLetterHtml($validated['content']),
            'custom_values' => $validated['custom_values'] ?? $letter->custom_values,
            'margins' => [
                'top' => (int) $validated['margin_top'],
                'bottom' => (int) $validated['margin_bottom'],
                'left' => (int) $validated['margin_left'],
                'right' => (int) $validated['margin_right'],
                'different_first_page' => $diffFirst,
                'first_page' => [
                    'top' => (int) ($validated['first_page_margin_top'] ?? $validated['margin_top']),
                    'bottom' => (int) ($validated['first_page_margin_bottom'] ?? $validated['margin_bottom']),
                    'left' => (int) ($validated['first_page_margin_left'] ?? $validated['margin_left']),
                    'right' => (int) ($validated['first_page_margin_right'] ?? $validated['margin_right']),
                ],
            ],
        ]);

        return redirect()->route('letters.history')->with('success', 'Generated letter updated successfully.');
    }

    public function destroyGenerated($id)
    {
        $letter = GeneratedLetter::findOrFail($id);
        $letter->delete();

        return redirect()->route('letters.history')->with('success', 'Generated letter removed from history.');
    }

    public function create()
    {
        $globalVariables = LetterGlobalVariable::orderBy('label')->get();

        return view('letters.create', compact('globalVariables'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'variables.*.key' => 'required|string|alpha_dash',
            'variables.*.type' => 'required|string|in:text,date,daterange,number,amount,boolean,dropdown,richtext,calculated',
            'variables.*.dummy' => 'nullable|string',
            'variables.*.options' => 'nullable|string',
            'variables.*.formulas' => 'nullable|array',
            'variables.*.formulas.*.key' => 'required_with:variables.*.formulas|string',
            'variables.*.formulas.*.label' => 'nullable|string',
            'variables.*.formulas.*.expression' => 'required_with:variables.*.formulas|string',
            'margin_top' => 'required|integer|min:0|max:100',
            'margin_bottom' => 'required|integer|min:0|max:100',
            'margin_left' => 'required|integer|min:0|max:100',
            'margin_right' => 'required|integer|min:0|max:100',
            'different_first_page_margins' => 'nullable|boolean',
            'first_page_margin_top' => 'nullable|integer|min:0|max:100',
            'first_page_margin_bottom' => 'nullable|integer|min:0|max:100',
            'first_page_margin_left' => 'nullable|integer|min:0|max:100',
            'first_page_margin_right' => 'nullable|integer|min:0|max:100',
        ]);

        LetterTemplate::create([
            'title' => $validated['title'],
            'content' => HtmlSanitizer::cleanLetterHtml($validated['content']),
            'variables' => $validated['variables'] ?? [],
            'margin_top' => $validated['margin_top'],
            'margin_bottom' => $validated['margin_bottom'],
            'margin_left' => $validated['margin_left'],
            'margin_right' => $validated['margin_right'],
            'different_first_page_margins' => $request->boolean('different_first_page_margins'),
            'first_page_margin_top' => $request->input('first_page_margin_top'),
            'first_page_margin_bottom' => $request->input('first_page_margin_bottom'),
            'first_page_margin_left' => $request->input('first_page_margin_left'),
            'first_page_margin_right' => $request->input('first_page_margin_right'),
        ]);

        return redirect()->route('letters.index')->with('success', 'Template created successfully.');
    }

    public function edit($id)
    {
        $template = LetterTemplate::findOrFail($id);
        $globalVariables = LetterGlobalVariable::orderBy('label')->get();

        return view('letters.edit', compact('template', 'globalVariables'));
    }

    public function update(Request $request, $id)
    {
        $template = LetterTemplate::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'variables.*.key' => 'required|string|alpha_dash',
            'variables.*.type' => 'required|string|in:text,date,daterange,number,amount,boolean,dropdown,richtext,calculated',
            'variables.*.dummy' => 'nullable|string',
            'variables.*.options' => 'nullable|string',
            'variables.*.formulas' => 'nullable|array',
            'variables.*.formulas.*.key' => 'required_with:variables.*.formulas|string',
            'variables.*.formulas.*.label' => 'nullable|string',
            'variables.*.formulas.*.expression' => 'required_with:variables.*.formulas|string',
            'margin_top' => 'required|integer|min:0|max:100',
            'margin_bottom' => 'required|integer|min:0|max:100',
            'margin_left' => 'required|integer|min:0|max:100',
            'margin_right' => 'required|integer|min:0|max:100',
            'different_first_page_margins' => 'nullable|boolean',
            'first_page_margin_top' => 'nullable|integer|min:0|max:100',
            'first_page_margin_bottom' => 'nullable|integer|min:0|max:100',
            'first_page_margin_left' => 'nullable|integer|min:0|max:100',
            'first_page_margin_right' => 'nullable|integer|min:0|max:100',
        ]);

        $template->update([
            'title' => $validated['title'],
            'content' => HtmlSanitizer::cleanLetterHtml($validated['content']),
            'variables' => $validated['variables'] ?? [],
            'margin_top' => $validated['margin_top'],
            'margin_bottom' => $validated['margin_bottom'],
            'margin_left' => $validated['margin_left'],
            'margin_right' => $validated['margin_right'],
            'different_first_page_margins' => $request->boolean('different_first_page_margins'),
            'first_page_margin_top' => $request->input('first_page_margin_top'),
            'first_page_margin_bottom' => $request->input('first_page_margin_bottom'),
            'first_page_margin_left' => $request->input('first_page_margin_left'),
            'first_page_margin_right' => $request->input('first_page_margin_right'),
        ]);

        return redirect()->route('letters.index')->with('success', 'Template updated successfully.');
    }

    public function destroy($id)
    {
        $template = LetterTemplate::findOrFail($id);
        $template->delete();

        return redirect()->route('letters.index')->with('success', 'Template deleted successfully.');
    }

    public function generate()
    {
        $query = Employee::with(['department', 'designation']);
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $query->orderByRaw('CAST(SUBSTR(employee_code, 4) AS INTEGER) asc');
        } else {
            $query->orderByRaw('CAST(SUBSTR(employee_code, 4) AS UNSIGNED) asc');
        }

        $employees = $query->get();
        $templates = LetterTemplate::orderBy('title')->get();
        $permanentVariables = LetterGlobalVariable::where('is_permanent', true)->orderBy('label')->get();
        $selectedTemplateId = request('template_id', '');
        $prefilledEmployeeCode = request('employee_code', '');
        $rawCodes = request('employee_codes');
        $prefilledEmployeeCodes = [];
        if (is_array($rawCodes)) {
            $prefilledEmployeeCodes = array_values(array_filter(array_map('trim', $rawCodes), fn (string $c): bool => $c !== ''));
        } elseif (is_string($rawCodes) && trim($rawCodes) !== '') {
            $prefilledEmployeeCodes = array_values(array_filter(array_map('trim', explode(',', $rawCodes)), fn (string $c): bool => $c !== ''));
        }
        if (empty($prefilledEmployeeCodes) && filled($prefilledEmployeeCode)) {
            $prefilledEmployeeCodes = [(string) $prefilledEmployeeCode];
        }
        $prefilledCustomValues = [];

        $sourceType = request('source_type');
        $sourceId = request('source_id');

        if ($sourceType && $sourceId) {
            if ($sourceType === 'promotion') {
                $record = EmployeePromotion::with(['fromDepartment', 'fromDesignation', 'toDepartment', 'toDesignation'])->find($sourceId);
                if ($record) {
                    $prefilledEmployeeCode = $prefilledEmployeeCode ?: (string) $record->employee_id;
                    $prefilledCustomValues = [
                        'promotion_date' => $record->promotion_date?->format('jS F, Y') ?? '',
                        'from_department' => $record->fromDepartment?->name ?? '',
                        'from_designation' => $record->fromDesignation?->name ?? '',
                        'to_department' => $record->toDepartment?->name ?? '',
                        'to_designation' => $record->toDesignation?->name ?? '',
                        'promotion_remarks' => (string) ($record->remarks ?? ''),
                    ];
                }
            } elseif ($sourceType === 'transfer') {
                $record = EmployeeTransfer::with(['fromDepartment', 'fromDesignation', 'toDepartment', 'toDesignation'])->find($sourceId);
                if ($record) {
                    $prefilledEmployeeCode = $prefilledEmployeeCode ?: (string) $record->employee_id;
                    $prefilledCustomValues = [
                        'transfer_date' => $record->transfer_date?->format('jS F, Y') ?? '',
                        'from_department' => $record->fromDepartment?->name ?? '',
                        'from_designation' => $record->fromDesignation?->name ?? '',
                        'to_department' => $record->toDepartment?->name ?? '',
                        'to_designation' => $record->toDesignation?->name ?? '',
                        'transfer_remarks' => (string) ($record->remarks ?? ''),
                    ];
                }
            } elseif ($sourceType === 'leaver') {
                $record = Leaver::find($sourceId);
                if ($record) {
                    $prefilledEmployeeCode = $prefilledEmployeeCode ?: (string) $record->employee_id;
                    $leavingDate = $record->leaving_date
                        ? Carbon::parse($record->leaving_date)->format('jS F, Y')
                        : '';
                    $resignationDate = $record->resignation_date
                        ? Carbon::parse($record->resignation_date)->format('jS F, Y')
                        : '';
                    $prefilledCustomValues = [
                        'last_working_date' => $leavingDate,
                        'leaving_date' => $leavingDate,
                        'resignation_date' => $resignationDate,
                        'leaver_reason' => (string) ($record->reason ?? ''),
                        'leaver_remarks' => (string) ($record->remarks ?? ''),
                    ];
                }
            } elseif ($sourceType === 'terminated') {
                $record = TerminatedEmployee::find($sourceId);
                if ($record) {
                    $prefilledEmployeeCode = $prefilledEmployeeCode ?: (string) $record->employee_id;
                    $prefilledCustomValues = [
                        'termination_date' => $record->termination_date?->format('jS F, Y') ?? '',
                        'last_working_date' => $record->last_working_date?->format('jS F, Y') ?? '',
                        'termination_reason' => (string) ($record->reason ?? ''),
                    ];
                }
            } elseif ($sourceType === 'contract') {
                $record = EmployeeContract::find($sourceId);
                if ($record) {
                    $prefilledEmployeeCode = $prefilledEmployeeCode ?: (string) $record->employee_id;
                    if (empty($prefilledEmployeeCodes) && $prefilledEmployeeCode !== '') {
                        $prefilledEmployeeCodes = [(string) $prefilledEmployeeCode];
                    }
                    $prefilledCustomValues = [
                        'contract_label' => (string) ($record->contract_label ?? 'Employment Contract'),
                        'contract_status' => (string) $record->stage_status,
                        'printed_date' => $record->formatMilestoneDate('printed') ?? '',
                        'signed_date' => $record->formatMilestoneDate('signed') ?? '',
                        'copy_provided_date' => $record->formatMilestoneDate('copy_provided') ?? '',
                        'contract_remarks' => (string) ($record->remarks ?? ''),
                    ];
                }
            }
        }

        return view('letters.generate', compact(
            'employees',
            'templates',
            'permanentVariables',
            'selectedTemplateId',
            'prefilledEmployeeCode',
            'prefilledEmployeeCodes',
            'prefilledCustomValues'
        ));
    }

    public function convertDate(Request $request)
    {
        $dateStr = $request->input('date');
        if (! $dateStr) {
            return response()->json(['error' => 'Date is required'], 422);
        }

        try {
            $c = Carbon::parse($dateStr);
            $converter = new NepaliDate;
            $bs = $converter->convertAdToBs($c->year, $c->month, $c->day);
            if (empty($bs)) {
                return response()->json(['error' => 'Date out of range for Nepali calendar conversion (2000-2090 BS)'], 422);
            }

            $enDetails = $converter->getDetails($c->year, $c->month, $c->day, 'ad', 'en');
            $npDetails = $converter->getDetails($c->year, $c->month, $c->day, 'ad', 'np');

            $digitsToPreeti = [
                '0' => ')', '1' => '!', '2' => '@', '3' => '#', '4' => '$',
                '5' => '%', '6' => '^', '7' => '&', '8' => '*', '9' => '(',
            ];
            $monthsToPreeti = [
                1 => 'j}zfv', 2 => 'h]7', 3 => 'c;f/', 4 => ';fpg',
                5 => 'ebf}', 6 => 'c;f]h', 7 => 'sflt{s', 8 => 'd+l;/',
                9 => "k';", 10 => 'df3', 11 => "kmfu'g", 12 => 'r}t',
            ];

            $preetiYear = strtr((string) $bs['year'], $digitsToPreeti);
            $preetiMonthNum = strtr(sprintf('%02d', $bs['month']), $digitsToPreeti);
            $preetiDay = strtr((string) $bs['day'], $digitsToPreeti);
            $preetiMonthName = $monthsToPreeti[$bs['month']] ?? '';

            return response()->json([
                'ad' => $c->format('Y-m-d'),
                'ad_formatted' => $c->format('jS F, Y'),
                'bs_year' => $bs['year'],
                'bs_month' => $bs['month'],
                'bs_day' => $bs['day'],
                'bs_date' => sprintf('%04d-%02d-%02d', $bs['year'], $bs['month'], $bs['day']),
                'bs_words' => $bs['day'].' '.($enDetails['F'] ?? '').', '.$bs['year'],
                'bs_unicode' => ($npDetails['d'] ?? $bs['day']).' '.($npDetails['F'] ?? '').' '.($npDetails['Y'] ?? $bs['year']),
                'bs_unicode_digits' => sprintf('%s-%s-%s', $npDetails['Y'] ?? $bs['year'], $npDetails['m'] ?? sprintf('%02d', $bs['month']), $npDetails['d'] ?? sprintf('%02d', $bs['day'])),
                'bs_preeti_words' => $preetiDay.' '.$preetiMonthName.' '.$preetiYear,
                'bs_preeti_digits' => $preetiYear.'.'.$preetiMonthNum.'.'.$preetiDay,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function convertNumber(Request $request)
    {
        $number = $request->input('number');
        if ($number === null || $number === '') {
            return response()->json(['error' => 'Number is required'], 422);
        }

        $digitsToPreeti = [
            '0' => ')', '1' => '!', '2' => '@', '3' => '#', '4' => '$',
            '5' => '%', '6' => '^', '7' => '&', '8' => '*', '9' => '(',
        ];
        $digitsToDevanagari = [
            '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४',
            '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९',
        ];

        $cleanStr = trim((string) $number);
        $isNegative = str_starts_with($cleanStr, '-');
        $cleanStr = $isNegative ? substr($cleanStr, 1) : $cleanStr;
        $parts = explode('.', $cleanStr);

        $intNum = is_numeric($parts[0]) ? (float) $parts[0] : 0;
        $intWithComma = number_format($intNum);
        $intNoComma = $parts[0];
        $decPart = isset($parts[1]) ? '.'.$parts[1] : '';

        $enNoComma = ($isNegative ? '-' : '').$intNoComma.$decPart;
        $enWithComma = ($isNegative ? '-' : '').$intWithComma.$decPart;

        return response()->json([
            'en' => $enNoComma,
            'en_comma' => $enWithComma,
            'devanagari' => strtr($enNoComma, $digitsToDevanagari),
            'devanagari_comma' => strtr($enWithComma, $digitsToDevanagari),
            'preeti' => strtr($enNoComma, $digitsToPreeti),
            'preeti_comma' => strtr($enWithComma, $digitsToPreeti),
        ]);
    }
}
