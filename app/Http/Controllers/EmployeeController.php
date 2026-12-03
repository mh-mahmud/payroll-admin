<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $r)
    {
        $employees = Employee::query()->when($r->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('first_name', 'like', "%$s%")->orWhere('middle_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('employee_code', 'like', "%$s%")))->when($r->branch_id, fn ($q, $v) => $q->where('branch_id', $v))->when($r->department_id, fn ($q, $v) => $q->where('department_id', $v))->when($r->designation_id, fn ($q, $v) => $q->where('designation_id', $v))->when($r->status, fn ($q, $v) => $q->where('employment_status', $v))->latest()->paginate(10)->withQueryString();
        $counts = ['All' => Employee::count()];
        foreach (['Active', 'Inactive', 'Probation', 'Terminated'] as $s) {
            $counts[$s] = Employee::where('employment_status', $s)->count();
        }

        return view('employees.index', compact('employees', 'counts') + $this->lookups());
    }

    public function create()
    {
        return view('employees.form', [
            'employee' => new Employee(['employee_code' => $this->nextCode()]),
            'customFields' => $this->customFields(),
            'customValues' => [],
        ] + $this->lookups());
    }

    public function show(Employee $employee)
    {
        $employee->load('documents.type');
        $data = $this->lookups($employee);
        $data['customFields'] = $this->customFields();
        $data['customValues'] = $this->customValues($employee);
        $data['branch'] = $data['branches']->firstWhere('id', $employee->branch_id);
        $data['department'] = $data['departments']->firstWhere('id', $employee->department_id);
        $data['designation'] = $data['designations']->firstWhere('id', $employee->designation_id);
        $data['shift'] = $data['shifts']->firstWhere('id', $employee->shift_id);
        $data['policy'] = $data['policies']->firstWhere('id', $employee->attendance_policy_id);
        $data['weekendSetup'] = $data['weekendSetups']->firstWhere('id', $employee->weekend_setup_id);

        return view('employees.show', compact('employee') + $data);
    }

    public function edit(Employee $employee)
    {
        $employee->load('documents.type');

        return view('employees.form', [
            'employee' => $employee,
            'customFields' => $this->customFields(),
            'customValues' => $this->customValues($employee),
        ] + $this->lookups($employee));
    }

    public function store(Request $r)
    {
        DB::transaction(function () use ($r) {
            $data = $this->validated($r);
            $customValues = $data['custom_fields'] ?? [];
            unset($data['custom_fields']);
            $e = Employee::create($this->prepare($r, $data));
            $this->saveCustomValues($e, $customValues);
            $this->documents($r, $e);
        });

        return redirect()->route('employee-list')->with('success', 'Employee created successfully.');
    }

    public function update(Request $r, Employee $employee)
    {
        DB::transaction(function () use ($r, $employee) {
            $data = $this->validated($r, $employee);
            $customValues = $data['custom_fields'] ?? [];
            unset($data['custom_fields']);
            $employee->update($this->prepare($r, $data, $employee));
            $this->saveCustomValues($employee, $customValues);
            $this->documents($r, $employee);
        });

        return redirect()->route('employee-list')->with('success', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee)
    {
        $employee->documents()->delete();
        $employee->delete();

        return back()->with('success', 'Employee deleted successfully.');
    }

    public function changePassword(Request $r, Employee $employee)
    {
        $data = $r->validate(['password' => ['required', 'string', 'min:6', 'max:72', 'confirmed']]);
        $employee->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password changed successfully.');
    }

    public function toggleStatus(Employee $employee)
    {
        $employee->update(['login_status' => ! $employee->login_status]);

        return back()->with('success', 'Employee login status changed successfully.');
    }

    public function profile(Employee $employee)
    {
        abort_unless($employee->profile_image && Storage::disk('public')->exists($employee->profile_image), 404);

        return Storage::disk('public')->response($employee->profile_image);
    }

    public function downloadDocument(EmployeeDocument $document)
    {
        abort_unless(Storage::disk('public')->exists($document->file_path), 404);
        $name = ($document->type?->name ?? 'employee-document').'.'.pathinfo($document->file_path, PATHINFO_EXTENSION);

        return Storage::disk('public')->download($document->file_path, $name);
    }

    private function lookups(?Employee $employee = null)
    {
        $shifts = DB::table('shifts');
        if (Schema::hasColumn('shifts', 'status')) {
            $shifts->where('status', 1);
        }

        $weekendSetups = DB::table('weekend_setups')->where('status', 1);
        if ($employee?->weekend_setup_id) {
            $weekendSetups->orWhere('id', $employee->weekend_setup_id);
        }

        return ['branches' => DB::table('branches')->where('status', 1)->select('id', 'branch_name as name')->get(), 'departments' => DB::table('departments')->where('status', 1)->get(), 'designations' => DB::table('designations')->where('status', 1)->get(), 'shifts' => $shifts->get(), 'policies' => DB::table('attendance_policies')->where('status', 'active')->get(), 'weekendSetups' => $weekendSetups->orderBy('title')->get(), 'documentTypes' => DB::table('document_types')->where('status', 1)->get()];
    }

    private function customFields()
    {
        return DB::table('employee_custom_attributes')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->map(function ($field) {
                $field->options = $field->options ? json_decode($field->options, true) : [];

                return $field;
            });
    }

    private function customValues(Employee $employee): array
    {
        return DB::table('employee_custom_values')
            ->where('employee_id', $employee->id)
            ->pluck('value', 'attribute_id')
            ->all();
    }

    private function saveCustomValues(Employee $employee, array $values): void
    {
        $rows = [];
        foreach ($this->customFields() as $field) {
            $value = $values[$field->id] ?? null;
            $rows[] = [
                'employee_id' => $employee->id,
                'attribute_id' => $field->id,
                'value' => $value === '' ? null : $value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rows) {
            DB::table('employee_custom_values')->upsert(
                $rows,
                ['employee_id', 'attribute_id'],
                ['value', 'updated_at']
            );
        }
    }

    private function nextCode()
    {
        return 'EMP'.str_pad((string) ((int) Employee::max('id') + 1), 7, '0', STR_PAD_LEFT);
    }

    private function validated(Request $r, ?Employee $e = null)
    {
        $optionalFields = [
            'middle_name',
            'ssn',
            'marital_status',
            'employee_code',
            'biometric_code',
            'email',
            'password',
            'branch_id',
            'department_id',
            'designation_id',
            'shift_id',
            'attendance_policy_id',
            'weekend_setup_id',
            'date_of_joining',
            'employment_type',
            'employment_status',
            'address_line_1',
            'address_line_2',
            'city',
            'state',
            'country',
            'postal_code',
            'emergency_contact_name',
            'emergency_contact_relationship',
            'emergency_contact_phone',
            'bank_name',
            'account_holder_name',
            'account_number',
            'bank_identifier_code',
            'bank_branch',
            'tax_id',
            'base_salary',
        ];

        $r->merge(collect($optionalFields)->mapWithKeys(fn ($field) => [
            $field => $r->filled($field) ? $r->input($field) : null,
        ])->all());

        $shiftRule = Rule::exists('shifts', 'id');
        if (Schema::hasColumn('shifts', 'status')) {
            $shiftRule->where('status', 1);
        }

        $weekendSetupRule = Rule::exists('weekend_setups', 'id')->where('status', 1);
        if ($e?->weekend_setup_id && (int) $r->input('weekend_setup_id') === (int) $e->weekend_setup_id) {
            $weekendSetupRule = Rule::exists('weekend_setups', 'id');
        }

        $rules = [
            'employee_code' => ['nullable', 'string', 'max:50', 'regex:/^EMP[0-9]+$/', Rule::unique('employees', 'employee_code')->ignore($e?->id)],
            'biometric_code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('employees', 'biometric_code')->ignore($e?->id)],
            'first_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'middle_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'last_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'ssn' => ['nullable', 'string', 'max:50'],
            'marital_status' => ['nullable', Rule::in(['Single', 'Married', 'Divorced', 'Widowed'])],
            'email' => ['nullable', 'string', 'email:rfc', 'max:191', Rule::unique('employees', 'email')->ignore($e?->id)],
            'password' => ['nullable', 'string', 'min:6', 'max:72'],
            'phone' => ['required', 'string', 'max:16', 'regex:/^\+?[0-9]{10,15}$/'],
            'date_of_birth' => ['required', 'date', 'before:today'], 'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('status', 1)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('status', 1)],
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where('status', 1)],
            'shift_id' => ['nullable', $shiftRule],
            'attendance_policy_id' => ['nullable', Rule::exists('attendance_policies', 'id')->where('status', 'active')],
            'weekend_setup_id' => ['nullable', $weekendSetupRule],
            'date_of_joining' => ['nullable', 'date', 'after:date_of_birth', 'before_or_equal:today'],
            'employment_type' => ['nullable', Rule::in(['Full-time', 'Part-time', 'Contract', 'Intern'])],
            'employment_status' => ['nullable', Rule::in(['Active', 'Inactive', 'Probation', 'Terminated'])], 'login_status' => ['nullable', 'boolean'],
            'address_line_1' => ['nullable', 'string', 'max:255'], 'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'], 'state' => ['nullable', 'string', 'max:100'], 'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 -]+$/'],
            'emergency_contact_name' => ['nullable', 'string', 'max:191'], 'emergency_contact_relationship' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:16', 'regex:/^\+?[0-9]{10,15}$/'],
            'bank_name' => ['nullable', 'string', 'max:191'], 'account_holder_name' => ['nullable', 'string', 'max:191'],
            'account_number' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9 -]+$/'], 'bank_identifier_code' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'bank_branch' => ['nullable', 'string', 'max:191'], 'tax_id' => ['nullable', 'string', 'max:100'], 'base_salary' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'document_type_id' => ['nullable', 'array', 'max:10'], 'document_type_id.*' => ['nullable', Rule::exists('document_types', 'id')->where('status', 1)],
            'document_file' => ['nullable', 'array', 'max:10'], 'document_file.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            'document_expiry' => ['nullable', 'array', 'max:10'], 'document_expiry.*' => ['nullable', 'date', 'after_or_equal:today'],
        ];
        $customFields = $this->customFields();
        $rules['custom_fields'] = ['nullable', 'array'];
        foreach ($customFields as $field) {
            $fieldRules = [$field->is_required ? 'required' : 'nullable'];
            if ($field->type === 'text') {
                $fieldRules = [...$fieldRules, 'string', 'max:255'];
            } elseif ($field->type === 'textarea') {
                $fieldRules = [...$fieldRules, 'string', 'max:5000'];
            } elseif ($field->type === 'number') {
                $fieldRules[] = 'numeric';
            } elseif ($field->type === 'date') {
                $fieldRules[] = 'date';
            } elseif ($field->type === 'select') {
                $fieldRules[] = Rule::in($field->options);
            }
            $rules["custom_fields.{$field->id}"] = $fieldRules;
        }
        $messages = [
            'employee_code.regex' => 'Employee ID must start with EMP followed by numbers.', 'biometric_code.regex' => 'Employee Code may contain letters, numbers, dash and underscore only.',
            'first_name.regex' => 'First Name may contain letters, spaces, apostrophes, dots and hyphens only.',
            'middle_name.regex' => 'Middle Name may contain letters, spaces, apostrophes, dots and hyphens only.',
            'last_name.regex' => 'Last Name may contain letters, spaces, apostrophes, dots and hyphens only.',
            'phone.regex' => 'Enter a valid phone number.', 'emergency_contact_phone.regex' => 'Enter a valid emergency phone number.',
            'date_of_birth.before' => 'Date of Birth must be before today.', 'date_of_joining.after' => 'Joining date must be after Date of Birth.',
            'date_of_joining.before_or_equal' => 'Joining date cannot be in the future.', 'department_id.exists' => 'Select an active department belonging to the selected branch.',
            'designation_id.exists' => 'Select an active designation belonging to the selected department.', 'profile_image.max' => 'Profile image must not exceed 2MB.',
            'document_file.*.mimes' => 'Document must be PDF, JPG, PNG, DOC or DOCX.', 'document_file.*.max' => 'Each document must not exceed 5MB.',
            'document_expiry.*.after_or_equal' => 'Document expiry date cannot be in the past.',
        ];
        $validator = Validator::make($r->all(), $rules, $messages, ['biometric_code' => 'employee code', 'branch_id' => 'branch', 'department_id' => 'department', 'designation_id' => 'designation', 'date_of_birth' => 'date of birth', 'date_of_joining' => 'date of joining', 'address_line_1' => 'address line 1', 'postal_code' => 'postal code', 'bank_identifier_code' => 'BIC / SWIFT', 'base_salary' => 'base salary']);
        $validator->after(function ($validator) use ($r) {
            $types = $r->input('document_type_id', []);
            $files = $r->file('document_file', []);
            $count = max(count($types), count($files));
            for ($i = 0; $i < $count; $i++) {
                if (! empty($types[$i]) && empty($files[$i])) {
                    $validator->errors()->add("document_file.$i", 'Please choose a file for the selected document type.');
                }if (empty($types[$i]) && ! empty($files[$i])) {
                    $validator->errors()->add("document_type_id.$i", 'Please select a document type for this file.');
                }
            }
        });

        return $validator->validate();
    }

    private function prepare(Request $r, array $d, ?Employee $e = null)
    {
        unset($d['profile_image'], $d['document_type_id'], $d['document_file'], $d['document_expiry'], $d['custom_fields']);
        $d['name'] = trim(implode(' ', array_filter([
            $d['first_name'] ?? null,
            $d['middle_name'] ?? null,
            $d['last_name'] ?? null,
        ])));
        $d['branch'] = ! empty($d['branch_id']) ? DB::table('branches')->where('id', $d['branch_id'])->value('branch_name') : null;
        $d['department'] = ! empty($d['department_id']) ? DB::table('departments')->where('id', $d['department_id'])->value('name') : null;
        $d['designation'] = ! empty($d['designation_id']) ? DB::table('designations')->where('id', $d['designation_id'])->value('name') : null;
        if (! empty($d['password'])) {
            $d['password'] = Hash::make($d['password']);
        } else {
            unset($d['password']);
        }if ($r->hasFile('profile_image')) {
            $d['profile_image'] = $r->file('profile_image')->store('employees/profiles', 'public');
        } elseif ($e) {
            $d['profile_image'] = $e->profile_image;
        }

        return $d;
    }

    private function documents(Request $r, Employee $e)
    {
        foreach ($r->input('document_type_id', []) as $i => $type) {
            $file = $r->file("document_file.$i");
            if ($type && $file) {
                $e->documents()->create(['document_type_id' => $type, 'file_path' => $file->store('employees/documents', 'public'), 'expiry_date' => $r->input("document_expiry.$i")]);
            }
        }
    }
}
