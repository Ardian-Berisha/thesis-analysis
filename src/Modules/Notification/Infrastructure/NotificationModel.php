<?php

declare(strict_types=1);

namespace Src\Modules\Notification\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class NotificationModel extends Model
{
    protected $table = 'notifications';

    protected $guarded = [];
}
