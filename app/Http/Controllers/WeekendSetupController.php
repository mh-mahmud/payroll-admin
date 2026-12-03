<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WeekendSetupController extends Controller
{
    private const DAYS = [
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    public function index(Request $request)
    {
        $setups = DB::table('weekend_setups')
            ->leftJoin('employees', 'weekend_setups.id', '=', 'employees.weekend_setup_id')
            ->select('weekend_setups.*', DB::raw('COUNT(employees.id) as employees_count'))
            ->when($request->filled('search'), fn ($query) => $query->where('weekend_setups.title', 'like', '%'.$request->search.'%'))
            ->groupBy('weekend_setups.id', 'weekend_setups.title', 'weekend_setups.days', 'weekend_setups.status', 'weekend_setups.created_at', 'weekend_setups.updated_at')
            ->orderBy('weekend_setups.title')
            ->paginate(10)
            ->withQueryString()
            ->through(function ($setup) {
                $setup->days = json_decode($setup->days, true) ?: [];

                return $setup;
            });

        return view('weekend-setups.index', compact('setups'));
    }

    public function create()
    {
        return view('weekend-setups.form', [
            'setup' => null,
            'days' => self::DAYS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::table('weekend_setups')->insert([
            'title' => $data['title'],
            'days' => json_encode(array_values(array_unique($data['days']))),
            'status' => $data['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('weekend-setups.index')->with('success', 'Weekend setup created successfully.');
    }

    public function edit(int $weekend_setup)
    {
        $setup = DB::table('weekend_setups')->find($weekend_setup);
        abort_unless($setup, 404);
        $setup->days = json_decode($setup->days, true) ?: [];

        return view('weekend-setups.form', [
            'setup' => $setup,
            'days' => self::DAYS,
        ]);
    }

    public function update(Request $request, int $weekend_setup)
    {
        $setup = DB::table('weekend_setups')->find($weekend_setup);
        abort_unless($setup, 404);
        $data = $this->validated($request, $setup->id);

        DB::table('weekend_setups')
            ->where('id', $setup->id)
            ->update([
                'title' => $data['title'],
                'days' => json_encode(array_values(array_unique($data['days']))),
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        return redirect()->route('weekend-setups.index')->with('success', 'Weekend setup updated successfully.');
    }

    public function destroy(int $weekend_setup)
    {
        $setup = DB::table('weekend_setups')->find($weekend_setup);
        abort_unless($setup, 404);

        if (DB::table('employees')->where('weekend_setup_id', $setup->id)->exists()) {
            return back()->with('error', 'This weekend setup is assigned to employees and cannot be deleted.');
        }

        DB::table('weekend_setups')->where('id', $setup->id)->delete();

        return back()->with('success', 'Weekend setup deleted successfully.');
    }

    private function validated(Request $request, ?int $setupId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:100', Rule::unique('weekend_setups', 'title')->ignore($setupId)],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['required', 'string', Rule::in(self::DAYS)],
            'status' => ['required', 'boolean'],
        ]);
    }
}
