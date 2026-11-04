<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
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

        $operator = self::query()->orderBy('id')->first()
            ?? self::query()->firstOrCreate(
                ['email' => 'pengelola@kantinku.local'],
                ['name' => 'Pengelola Kantin', 'password' => 'password'],
            );

        return (int) $operator->id;
    }
}
