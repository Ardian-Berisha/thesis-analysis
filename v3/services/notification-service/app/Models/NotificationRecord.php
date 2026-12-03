<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class NotificationRecord extends Model
{
    protected $table = 'notifications';

    protected $guarded = [];
}
