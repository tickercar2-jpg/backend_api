<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /*
    |--------------------------------------------------------------------------
    | Attributs mass-assignable
    |--------------------------------------------------------------------------
    | Ces champs sont remplis automatiquement lors de la création ou mise
    | à jour d'un utilisateur via WorkOS.
    */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'workos_id',        // ID unique de l'utilisateur côté WorkOS
        'role',
        'password',           // Rôle assigné via WorkOS RBAC
        'company_id'
    ];

    /*
    |--------------------------------------------------------------------------
    | Attributs cachés à la sérialisation
    |--------------------------------------------------------------------------
    | Ces champs ne sont jamais exposés dans les réponses JSON.
    */
    protected $hidden = [
        'remember_token',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casts d'attributs
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires WorkOS
    |--------------------------------------------------------------------------*/

    /**
     * Retrouve ou crée un utilisateur à partir des données WorkOS.
     * Appelé dans AuthController::authenticate() après le callback.
     *
     * @param  array  $workosUser  Données brutes retournées par WorkOS
     * @return static
     */
    public static function findOrCreateFromWorkOS(array $workosUser): static
    {
        return static::updateOrCreate(
            [
                // Clé de recherche : l'identifiant WorkOS est unique
                'workos_id' => $workosUser['id'],
            ],
            [
                // Données mises à jour à chaque connexion
                'name'  => trim(($workosUser['first_name'] ?? '') . ' ' . ($workosUser['last_name'] ?? '')),
                'email' => $workosUser['email'],
                'avatar' => $workosUser['profile_picture_url'] ?? null,
            ]
        );
    }

    /**
     * Vérifie si l'utilisateur possède un rôle donné.
     * Les rôles sont définis dans le Dashboard WorkOS > Roles.
     *
     * @param  string  $role  Ex: 'admin', 'editor', 'viewer'
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Retourne l'initiale de l'utilisateur pour les avatars par défaut.
     */
    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

        public function company()
    {
        return $this->belongsTo(Companie::class);
    }

    public function client()
    {
        return $this->hasOne(Client::class);
    }

    public function staff()
    {
        return $this->hasOne(Staff::class);
    }
}
