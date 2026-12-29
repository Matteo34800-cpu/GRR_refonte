<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;

final class ConfirmationLetterTest extends PlanningTestCase
{
    public function testWritesAPdf(): void
    {
        $this->setting('pdf', '1');
        $id = $this->book('10:00', '11:00');

        self::assertTrue($this->getJson("/api/bookings/$id")['can']['writeConfirmation']);
        $this->client->request('POST', "/api/bookings/$id/confirmation-letter", ['name' => 'Zoé <b>', 'city' => 'Lyon']);

        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', (string) $this->client->getResponse()->getContent());
    }

    public function testIsRefusedWithoutTheSettingOrToVisitors(): void
    {
        $id = $this->book('10:00', '11:00');
        self::assertSame(403, $this->statusOf($id));

        $this->setting('pdf', '1');
        $this->createUser('EVE', ['statut' => 'visiteur']);
        $this->login('EVE');
        self::assertSame(403, $this->statusOf($id));
    }

    private function statusOf(int $id): int
    {
        $this->client->request('POST', "/api/bookings/$id/confirmation-letter");

        return $this->client->getResponse()->getStatusCode();
    }
}
