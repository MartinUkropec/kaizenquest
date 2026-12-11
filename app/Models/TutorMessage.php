<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $module_id
 * @property string $role
 * @property string $content
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['module_id', 'role', 'content'])]
class TutorMessage extends Model {}
