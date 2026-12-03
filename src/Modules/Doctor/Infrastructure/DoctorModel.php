<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class DoctorModel extends Model
{
    public $timestamps = false;

    protected $table = 'doctors';

    protected $guarded = [];
}
