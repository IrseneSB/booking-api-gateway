<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use MichaelAChrisco\ReadOnly\ReadOnlyTrait;

/**
 * Reads booking-service's `users` table directly over the "booking"
 * connection (config/database.php) — same pattern as App\Models\Resource.
 * ReadOnlyTrait throws if anything ever tries to save/delete through this
 * model, since the gateway doesn't own this table; `Authenticatable`
 * (Laravel's trait, not the interface) is what lets AuthServiceProvider's
 * guard hand this straight to Auth::user().
 *
 * Unlike Resource/Booking, this table's exact shape is NOT standardized —
 * each booking-service fork defined its own users table in Week 4.
 * Adjust $table/columns below to match yours.
 *
 * @property int $id
 * @property string $email
 * @property string $password
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class User extends Model implements AuthenticatableContract
{
    use ReadOnlyTrait, Authenticatable;

    protected $connection = 'booking';

    protected $table = 'users';

    protected $hidden = [
        'password',
    ];
}
