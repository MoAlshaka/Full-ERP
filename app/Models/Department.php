<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

use Spatie\Translatable\HasTranslations;

class Department extends Model
{
    use TenancyTrait, Auditable, HasTranslations;

    public $translatable = ['name'];

    protected $guarded = ['id'];

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
