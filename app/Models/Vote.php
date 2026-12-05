<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $queue_item_id
 * @property int $patron_id
 * @property int $value
 */
#[Fillable(['queue_item_id', 'patron_id', 'value'])]
class Vote extends Model {}
