<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The super admin's own sign-in (/scopz-login). Other admins are refused here with the
 * usual "credentials do not match" message, and use /login instead. It stays open while
 * the site is locked, so a super admin can always get in to unlock it.
 */
class SuperAdminLogin extends Login
{
    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return $user instanceof User
            && $user->is_super_admin === true
            && parent::isUserAllowedToAccessPanel($user);
    }

    public function getHeading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getHeading() : 'Super admin sign in';
    }
}
