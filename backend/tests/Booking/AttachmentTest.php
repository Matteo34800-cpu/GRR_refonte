<?php

declare(strict_types=1);

namespace App\Tests\Booking;

use App\Tests\Planning\PlanningTestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AttachmentTest extends PlanningTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private int $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection->update('grr_area', ['access_file' => 1, 'user_right' => 2, 'upload_file' => 2], ['id' => $this->area]);
        $this->booking = $this->book('10:00', '11:00', ['create_by' => 'ALICE']);
    }

    public function testAttachesDownloadsAndDeletes(): void
    {
        self::assertSame(201, $this->attach('Plan d’accès/salle.png', self::PNG));
        $sheet = $this->getJson("/api/bookings/{$this->booking}");
        self::assertCount(1, $sheet['attachments']);
        $url = "/api/bookings/{$this->booking}/attachments/{$sheet['attachments'][0]['id']}";

        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/png');
        self::assertStringStartsWith('attachment;', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        $response = $this->client->getResponse();
        self::assertInstanceOf(BinaryFileResponse::class, $response);
        $path = $response->getFile()->getPathname();

        $this->client->request('DELETE', '/api/bookings/'.$this->book('11:00', '12:00').'/attachments/'.$sheet['attachments'][0]['id']);
        self::assertResponseStatusCodeSame(403);
        $this->connection->update('grr_entry', ['beneficiaire' => 'ALICE'], ['id' => $this->booking]);
        $this->client->request('DELETE', $url);
        self::assertResponseStatusCodeSame(204);
        self::assertFileDoesNotExist($path);
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(404);
    }

    public function testRefusesOtherTypes(): void
    {
        self::assertSame(422, $this->attach('script.php', base64_encode('<?php echo 1;')));
        self::assertSame(422, $this->attach('faux.png', base64_encode('<html></html>')));
        self::assertSame([], $this->getJson("/api/bookings/{$this->booking}")['attachments']);
    }

    public function testRequiresTheRights(): void
    {
        self::assertSame(201, $this->attach('salle.png', self::PNG));
        $id = $this->getJson("/api/bookings/{$this->booking}")['attachments'][0]['id'];

        $this->connection->update('grr_area', ['upload_file' => 4], ['id' => $this->area]);
        self::assertSame(403, $this->attach('salle.png', self::PNG));

        $this->connection->update('grr_area', ['user_right' => 4], ['id' => $this->area]);
        self::assertSame([], $this->getJson("/api/bookings/{$this->booking}")['attachments']);
        $this->client->request('GET', "/api/bookings/{$this->booking}/attachments/$id");
        self::assertResponseStatusCodeSame(403);
    }

    public function testRequiresAFile(): void
    {
        $this->client->request('POST', "/api/bookings/{$this->booking}/attachments", server: ['CONTENT_TYPE' => 'multipart/form-data']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('aucun fichier transmis', $this->responseJson()['error']);
    }

    private function attach(string $name, string $base64): int
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'grr');
        file_put_contents($path, base64_decode($base64, true));
        $this->client->request('POST', "/api/bookings/{$this->booking}/attachments", [], ['file' => new UploadedFile($path, $name, null, null, true)]);

        return $this->client->getResponse()->getStatusCode();
    }
}
