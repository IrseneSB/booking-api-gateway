<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use MichaelAChrisco\ReadOnly\ReadOnlyTrait;

/**
 * Reads booking-service's `resources` table directly over the "booking"
 * connection (config/database.php) instead of calling its REST API.
 * This is a read model, not a write model — Resource has no mutations
 * in this gateway, so there's no matching Service/NetworkHandler path for
 * it. ReadOnlyTrait throws if anything ever tries to save/delete through
 * this model, since the gateway doesn't own this table.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $type
 * @property int $capacity
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Resource extends Model
{
    use ReadOnlyTrait;

    protected $connection = 'booking';

    protected $table = 'resources';
}
