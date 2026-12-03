<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Slot extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'slots';

    protected $guarded = [];
}
