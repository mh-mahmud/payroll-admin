<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeShift extends Model
{
    protected $primaryKey = 'employee_shift_id';
    
    protected $fillable = [
        'employee_code',
        'employee_id',
        'department_id',
        'shift_id',
        'group_id',   // <-- was group_code, group_name
        'start_date',
        'end_date',
    ];

    // Relationships
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }
}