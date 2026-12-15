<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Services\PermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'permissions_custom',
        'actif',
        'notif_email',
        'notif_sms',
        'etablissement_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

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
            'role' => Role::class,
            'permissions_custom' => 'array',
            'actif' => 'boolean',
            'notif_email' => 'boolean',
            'notif_sms' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Établissement auquel appartient l'utilisateur (null pour un admin global).
     *
     * @return BelongsTo<Etablissement, $this>
     */
    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    /**
     * Fiche enseignant rattachée à cet utilisateur.
     *
     * @return HasOne<Enseignant, $this>
     */
    public function enseignant(): HasOne
    {
        return $this->hasOne(Enseignant::class, 'user_id');
    }

    /**
     * Fiche élève rattachée à cet utilisateur (pour le rôle eleve).
     *
     * @return HasOne<Eleve, $this>
     */
    public function eleve(): HasOne
    {
        return $this->hasOne(Eleve::class, 'user_id');
    }

    /**
     * Fiche parent d'élève rattachée à cet utilisateur.
     *
     * @return HasOne<ParentEleve, $this>
     */
    public function parent(): HasOne
    {
        return $this->hasOne(ParentEleve::class, 'user_id');
    }

    /**
     * Numéro de téléphone pour le canal SMS des notifications.
     */
    public function routeNotificationForSms(): ?string
    {
        return $this->parent?->telephone;
    }

    /**
     * Vérifie si l'utilisateur possède l'un des rôles fournis.
     */
    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Retourne la liste des permissions effectives de l'utilisateur.
     *
     * @return list<string>
     */
    public function effectivePermissions(): array
    {
        return app(PermissionService::class)->permissionsEffectives($this);
    }

    /**
     * Vérifie si l'utilisateur possède au moins une des permissions demandées.
     */
    public function hasPermission(Permission|string ...$permissions): bool
    {
        return app(PermissionService::class)->possedePermission($this, ...$permissions);
    }

    /**
     * Indique si la double authentification TOTP est activée et confirmée sur ce compte.
     */
    public function aDoubleAuthentificationActive(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }
}
