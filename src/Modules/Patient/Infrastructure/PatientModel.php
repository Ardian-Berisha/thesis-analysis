<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class PatientModel extends Model
{
    public $timestamps = false;

    protected $table = 'patients';

    protected $guarded = [];
}
