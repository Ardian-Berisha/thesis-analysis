<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Patient extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'patients';

    protected $guarded = [];
}
