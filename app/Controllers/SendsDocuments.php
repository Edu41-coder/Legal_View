<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;
use App\Models\Document;
use App\Services\DocumentExporter;
use App\Services\DocumentStorage;
use App\Services\UploadedFile;

/** Descarga de documentos, comun a los usuarios y al administrador. */
trait SendsDocuments
{
    /** @param array<string, mixed> $document */
    private function sendDocument(array $document, string $format): Response
    {
        if (!in_array($format, DocumentExporter::formats($document), true)) {
            throw new HttpException(404, 'Formato no disponible');
        }
        $fileName = DocumentExporter::fileName($document['name']) . ".$format";
        if (!Document::isEditable($document)) {
            return $this->file(DocumentStorage::file($document['file_path']), UploadedFile::TYPES[$format][0], $fileName);
        }

        return $this->attachment(DocumentExporter::export($document, $format), DocumentExporter::FORMATS[$format], $fileName);
    }
}
