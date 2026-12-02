<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $guarded = [];

    // Employees assigned to this group (via employee_shifts)
    public function employeeShifts()
    {
        return $this->hasMany(EmployeeShift::class, 'group_id');
    }
}