<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

#[Fillable(['name', 'email', 'password', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Resolve the user that records stock activity.
     *
     * The application does not require a login, so a default operator is created
     * when no authenticated user or existing user is available.
     */
    public static function resolveOperatorId(): int
    {
        if ($operatorId = auth()->id()) {
            return (int) $operatorId;
        }

        $operator = self::query()->orderBy('id')->first();

        if ($operator === null) {
            $operator = self::create([
                'name' => 'Pengelola Kantin',
                'email' => 'pengelola@kantinku.local',
                'password' => Hash::make('password'),
            ]);
        } elseif (! Hash::check('password', $operator->password) && $operator->email === 'pengelola@kantinku.local') {
            $operator->update(['password' => Hash::make('password')]);
        }

        return (int) $operator->id;
    }
}
