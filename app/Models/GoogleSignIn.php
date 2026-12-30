<?php

namespace App\Models;

use App\Support\SchemaReady;
use Illuminate\Database\Eloquent\Model;

/** The one row with the keys of the Google sign-in, typed by an admin. The secret is encrypted in the database. */
class GoogleSignIn extends Model
{
    protected $fillable = ['client_id', 'client_secret', 'is_active'];

    protected $hidden = ['client_secret'];

    protected function casts(): array
    {
        return ['client_secret' => 'encrypted', 'is_active' => 'boolean'];
    }

    /** False until an admin updates the database after this version is published */
    public static function installed(): bool
    {
        return SchemaReady::table('google_sign_ins') && SchemaReady::column('users', 'google_id');
    }

    public static function current(): self
    {
        return self::first() ?? new self(['is_active' => false]);
    }

    /** The settings when the button works, or null */
    public static function active(): ?self
    {
        $settings = self::installed() ? self::current() : null;

        return $settings?->is_active && $settings->client_id && $settings->getRawOriginal('client_secret') ? $settings : null;
    }
}
