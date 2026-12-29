<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasFactory;
    use HasRoles;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'institution',
        'position',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return filled($this->app_authentication_secret);
    }

    public function resetTwoFactor(): void
    {
        $this->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Author::class);
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Author::class);
    }

    public function assignedInsights(): HasMany
    {
        return $this->hasMany(Insight::class, 'assigned_editor_id');
    }

    public function assignedEditorialInsights()
    {
        return Insight::query()->where('assigned_editor_id', $this->getKey());
    }

    public function canAccessAssignedEditorialInsights(): bool
    {
        return $this->hasAnyRole(['editor', 'Editor'])
            || $this->can('view_assigned_editorial_insights')
            || $this->can('view_assigned_editorial_submissions');
    }

    public function editorialNotes(): HasMany
    {
        return $this->hasMany(InsightEditorialNote::class);
    }

    public function ensureProfile(): Author
    {
        $profile = $this->profile()->first();

        if (! $profile && filled($this->email)) {
            $profile = Author::query()
                ->where('email', $this->email)
                ->whereNull('user_id')
                ->oldest('id')
                ->first();
        }

        if (! $profile) {
            return Author::query()->create([
                'user_id' => $this->id,
                'name' => $this->name,
                'slug' => Author::uniqueSlugFor($this->name),
                'email' => $this->email,
                'institution' => $this->institution,
                'position' => $this->position,
                'profile_type' => 'team',
                'organization_group' => Author::inferOrganizationGroup($this->position, $this->name),
                'is_active' => $this->is_active !== false,
            ]);
        }

        $profile->forceFill([
            'user_id' => $this->id,
            'name' => $profile->name ?: $this->name,
            'slug' => $profile->slug ?: Author::uniqueSlugFor($profile->name ?: $this->name, $profile->id),
            'email' => $profile->email ?: $this->email,
            'institution' => $profile->institution ?: $this->institution,
            'position' => $profile->position ?: $this->position,
            'profile_type' => $profile->profile_type ?: 'team',
        ])->saveQuietly();

        return $profile->refresh();
    }
}
