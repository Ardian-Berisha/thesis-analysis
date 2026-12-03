<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Appointment extends Model
{
    protected $table = 'appointments';

    protected $guarded = [];
}
