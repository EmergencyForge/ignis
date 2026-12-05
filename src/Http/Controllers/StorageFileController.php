<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\FileResponse;
use EmergencyForge\Http\Request;
use EmergencyForge\Http\Response;

/**
 * `GET /storage/{area}/{file}`: hochgeladene Dateien.
 *
 * Profilbilder, erzeugte Dokument-PDFs und Vorlagen-Bilder liegen unter
 * storage/ und wurden bisher vom Webserver direkt ausgeliefert. Mit dem
 * Docroot auf public/ übernimmt das diese Route, mit derselben
 * Endungs-Allowlist, die vorher in der nginx-Beispielkonfiguration stand.
 * Dazu kommen die Bilder aus Lexikon-Artikeln (kb-images).
 * Es gibt keine Unterordner: Dateinamen sind zufällig erzeugt bzw. die
 * Dokument-ID, ein Pfad mit Schrägstrich matcht die Route gar nicht.
 *
 * PDFs werden unter gleichem Namen neu erzeugt, deshalb dürfen Browser
 * sie nur mit Rückfrage (Last-Modified) aus dem Cache nehmen.
 */
final class StorageFileController
{
    /** @var array<string, array{0: list<string>, 1: string}> Ordner → [Endungen, Cache-Control] */
    public const AREAS = [
        'profile-pictures' => [['png', 'jpg', 'jpeg', 'webp'], 'public, max-age=604800'],
        'template-assets'  => [['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'], 'public, max-age=604800'],
        'kb-images'        => [['png', 'jpg', 'jpeg', 'gif', 'webp'], 'public, max-age=604800'],
        'documents'        => [['pdf'], 'private, no-cache'],
        // Kein SVG: eine hochgeladene SVG-Datei kann Skript tragen, das mit
        // Origin des System-Logos liefe (siehe FileUpload-Aufruf in
        // Api\SystemController::uploadLogo()).
        'branding'         => [['png', 'jpg', 'jpeg', 'webp'], 'public, max-age=604800'],
        'rank-badges'      => [['png', 'jpg', 'jpeg', 'webp', 'gif'], 'public, max-age=604800'],
    ];

    public function serve(Request $request, string $area, string $file): Response
    {
        if (!isset(self::AREAS[$area])) {
            return Response::text('Not Found', 404);
        }

        // Auch vor dem privaten Editor-Unterordner ausgestellte PDFs schützen.
        if ($area === 'documents' && preg_match('/^[0-9]{7}\.pdf$/iD', $file) === 1) {
            return Response::text('Not Found', 404);
        }
        [$extensions, $cacheControl] = self::AREAS[$area];
        $dir = dirname(__DIR__, 3) . '/storage/' . $area;

        return FileResponse::fromDirectory($request, $dir, $file, $extensions, $cacheControl)
            ?? Response::text('Not Found', 404);
    }
}
