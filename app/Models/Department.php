<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use TenancyTrait, Auditable;
    protected $guarded = ['id'];
}
