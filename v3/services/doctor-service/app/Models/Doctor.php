<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Doctor extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'doctors';

    protected $guarded = [];
}
