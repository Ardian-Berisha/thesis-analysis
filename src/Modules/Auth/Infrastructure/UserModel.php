<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Infrastructure;

use Illuminate\Database\Eloquent\Model;

final class UserModel extends Model
{
    public $timestamps = false;

    protected $table = 'users';

    protected $guarded = [];
}
