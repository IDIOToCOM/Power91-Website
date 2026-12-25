<?php

namespace App\Station;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class ContactSpamGuard
{
    private const STARTED_AT = 'contact_form_started_at';

    public function __construct(
        #[Target('contact_inquiry_ip')]
        private readonly RateLimiterFactoryInterface $ipLimiter,
        #[Target('contact_inquiry_email')]
        private readonly RateLimiterFactoryInterface $emailLimiter,
        private readonly RequestStack $requestStack,
        #[Autowire('%contact.min_submit_seconds%')]
        private readonly int $minSubmitSeconds,
    ) {
    }

    public function markFormOpened(): void
    {
        $session = $this->requestStack->getSession();
        if (!$session->has(self::STARTED_AT)) {
            $session->set(self::STARTED_AT, time());
        }
    }

    public function clearFormOpened(): void
    {
        $this->requestStack->getSession()->remove(self::STARTED_AT);
    }

    public function isHoneypotFilled(mixed $website): bool
    {
        return \is_string($website) && '' !== trim($website);
    }

    public function isTooFast(): bool
    {
        if ($this->minSubmitSeconds <= 0) {
            return false;
        }

        $startedAt = $this->requestStack->getSession()->get(self::STARTED_AT);
        if (!\is_int($startedAt)) {
            return true;
        }

        return (time() - $startedAt) < $this->minSubmitSeconds;
    }

    public function noteBotAttempt(?string $ip): void
    {
        $this->ipLimiter->create($ip ?: 'unknown')->consume();
    }

    public function acceptSubmission(?string $ip, string $email): bool
    {
        $ipLimit = $this->ipLimiter->create($ip ?: 'unknown')->consume();
        if (!$ipLimit->isAccepted()) {
            return false;
        }

        return $this->emailLimiter->create(strtolower(trim($email)))->consume()->isAccepted();
    }
}
