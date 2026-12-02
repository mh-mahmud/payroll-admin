<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeCustomAttributeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $attributes = DB::table('employee_custom_attributes')->orderBy('sort_order')->orderBy('label')->get();

        return view('employee_custom_attributes.index', compact('attributes'));
    }

    public function create()
    {
        return view('employee_custom_attributes.form', ['attribute' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        DB::table('employee_custom_attributes')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('employee-custom-attributes.index')->with('success', 'Custom attribute created.');
    }

    public function edit(int $attribute)
    {
        $attribute = DB::table('employee_custom_attributes')->where('id', $attribute)->firstOrFail();
        $attribute->options = $attribute->options ? implode(PHP_EOL, json_decode($attribute->options, true) ?: []) : '';

        return view('employee_custom_attributes.form', compact('attribute'));
    }

    public function update(Request $request, int $attribute)
    {
        $current = DB::table('employee_custom_attributes')->where('id', $attribute)->firstOrFail();
        $data = $this->validatedData($request, $attribute);
        DB::table('employee_custom_attributes')->where('id', $current->id)->update($data + ['updated_at' => now()]);

        return redirect()->route('employee-custom-attributes.index')->with('success', 'Custom attribute updated.');
    }

    public function destroy(int $attribute)
    {
        DB::table('employee_custom_attributes')->where('id', $attribute)->delete();

        return redirect()->route('employee-custom-attributes.index')->with('success', 'Custom attribute deleted.');
    }

    private function validatedData(Request $request, ?int $attributeId = null): array
    {
        $request->merge([
            'options' => $request->input('type') === 'select'
                ? trim((string) $request->input('options'))
                : null,
        ]);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['text', 'textarea', 'number', 'date', 'select'])],
            'options' => ['nullable', 'string', 'max:5000', 'required_if:type,select'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($data['label']);
        $existing = DB::table('employee_custom_attributes')
            ->where('slug', $slug)
            ->when($attributeId, fn ($query) => $query->where('id', '!=', $attributeId))
            ->exists();
        if ($existing) {
            throw ValidationException::withMessages(['label' => 'An attribute with this label already exists.']);
        }

        $options = $data['type'] === 'select'
            ? array_values(array_unique(array_filter(
                array_map('trim', preg_split('/\r\n|\r|\n/', $data['options']) ?: []),
                fn ($option) => $option !== ''
            )))
            : null;
        if ($data['type'] === 'select' && ! $options) {
            throw ValidationException::withMessages(['options' => 'Enter at least one choice for the dropdown.']);
        }

        return [
            'label' => $data['label'],
            'slug' => $slug,
            'type' => $data['type'],
            'options' => $options ? json_encode($options, JSON_THROW_ON_ERROR) : null,
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? 0,
        ];
    }
}
