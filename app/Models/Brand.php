<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\TenancyTrait;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Brand extends Model
{
    use TenancyTrait, Auditable, HasTranslations;

    public $translatable = ['name'];

    protected $guarded = ['id'];
}
