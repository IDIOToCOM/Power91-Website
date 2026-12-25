<?php

namespace App\Tests\Station;

use App\Station\ContactSpamGuard;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class ContactSpamGuardTest extends TestCase
{
    public function testASubmissionSentTooSoonIsRejected(): void
    {
        $guard = $this->guard(3, time());

        self::assertTrue($guard->isTooFast());
    }

    public function testASubmissionAfterTheWaitIsAccepted(): void
    {
        $guard = $this->guard(3, time() - 3);

        self::assertFalse($guard->isTooFast());
    }

    public function testAFilledTrapCountsAsABot(): void
    {
        $guard = $this->guard(3, time());

        self::assertTrue($guard->isHoneypotFilled('https://spam.example'));
        self::assertFalse($guard->isHoneypotFilled(''));
        self::assertFalse($guard->isHoneypotFilled(null));
    }

    private function guard(int $minSubmitSeconds, int $startedAt): ContactSpamGuard
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set('contact_form_started_at', $startedAt);

        $request = new Request();
        $request->setSession($session);

        $stack = new RequestStack();
        $stack->push($request);

        $limiter = $this->createStub(RateLimiterFactoryInterface::class);

        return new ContactSpamGuard($limiter, $limiter, $stack, $minSubmitSeconds);
    }
}
