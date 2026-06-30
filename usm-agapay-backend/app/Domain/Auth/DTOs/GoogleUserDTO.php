<?php

namespace App\Domain\Auth\DTOs;

/**
 * GoogleUserDTO
 *
 * Immutable value object carrying the data we extract from the Socialite
 * Google user payload.  Only the fields USM Agapay cares about are kept.
 */
readonly class GoogleUserDTO
{
    public function __construct(
        public string  $googleId,
        public string  $name,
        public string  $email,
        public ?string $avatar = null,
    ) {}

    /**
     * Build from a raw Laravel Socialite AbstractUser.
     */
    public static function fromSocialite(\Laravel\Socialite\Contracts\User $socialiteUser): self
    {
        return new self(
            googleId: $socialiteUser->getId(),
            name:     $socialiteUser->getName(),
            email:    $socialiteUser->getEmail(),
            avatar:   $socialiteUser->getAvatar(),
        );
    }
}
