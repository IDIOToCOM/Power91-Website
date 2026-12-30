<?php

namespace App\Tests\Station;

use PHPUnit\Framework\TestCase;

final class PlayerReconnectTest extends TestCase
{
    public function testPlayerAudioListensForDropAndStallEvents(): void
    {
        $template = (string) file_get_contents(dirname(__DIR__, 2).'/templates/station/_player.html.twig');

        self::assertStringContainsString('ended->player#ended', $template);
        self::assertStringContainsString('error->player#error', $template);
        self::assertStringContainsString('waiting->player#waiting', $template);
        self::assertStringContainsString('stalled->player#stalled', $template);
        self::assertStringContainsString('pause->player#paused', $template);
    }

    public function testPlayerKeepsTryingAfterTheStreamDrops(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/assets/controllers/player_controller.js');

        self::assertStringContainsString("window.addEventListener('offline'", $script);
        self::assertStringContainsString("window.addEventListener('online'", $script);
        self::assertStringContainsString('scheduleReconnect()', $script);
        self::assertStringContainsString('reconnectNow()', $script);
        self::assertStringContainsString("this.setStatus('Reconnecting')", $script);
        self::assertStringContainsString('this.shouldKeepTrying()', $script);
        self::assertMatchesRegularExpression('/error\(\) \{[\s\S]*scheduleReconnect\(\)/', $script);
        self::assertMatchesRegularExpression('/ended\(\) \{[\s\S]*scheduleReconnect\(\)/', $script);
        self::assertMatchesRegularExpression('/pause\(\) \{[\s\S]*stopReconnect\(\)/', $script);
        self::assertStringContainsString('this.hasPlayed', $script);
        self::assertStringContainsString('this.reconnectAttempt < 4', $script);
        self::assertStringContainsString('giveUpPlayback(', $script);
    }
}
