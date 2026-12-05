<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers\Api;

use App\Http\Controllers\Api\PersonnelController;
use App\Http\Controllers\StorageFileController;
use EmergencyForge\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Das hochgeladene Abzeichen muss dort landen, wo /storage/{area}/{file}
 * es auch ausliefert, sonst zeigt der Dienstgrad wieder ein kaputtes Bild.
 */
class PersonnelControllerRankBadgeTest extends TestCase
{
    #[Test]
    public function stores_the_badge_where_the_storage_route_serves_it(): void
    {
        $response = $this->upload(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        ));
        $body = json_decode($response->body, true);

        $this->assertSame(200, $response->status);
        $this->assertMatchesRegularExpression('~^storage/rank-badges/[0-9a-f]{32}\.png$~', $body['path']);
        $this->assertArrayHasKey('rank-badges', StorageFileController::AREAS);

        $file = dirname(__DIR__, 5) . '/' . $body['path'];
        $this->assertFileExists($file);
        unlink($file);
    }

    #[Test]
    public function rejects_svg(): void
    {
        $response = $this->upload('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->assertSame(400, $response->status);
        $this->assertFalse(json_decode($response->body, true)['success']);
    }

    private function upload(string $content): \EmergencyForge\Http\Response
    {
        $tmp = tempnam(sys_get_temp_dir(), 'badge');
        file_put_contents($tmp, $content);

        return $this->resolve(PersonnelController::class)->uploadRankBadge(new Request(
            method: 'POST',
            path: '/api/personnel/rank-badge',
            files: ['badge' => [
                'name'     => 'abzeichen.png',
                'type'     => 'image/png',
                'tmp_name' => $tmp,
                'error'    => UPLOAD_ERR_OK,
                'size'     => strlen($content),
            ]],
        ));
    }
}
