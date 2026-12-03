<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class AppointmentModel extends Model
{
    protected $table = 'appointments';

    protected $guarded = [];
}
