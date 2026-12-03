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
    /**
     * Abre el documento en el navegador; los textos, como PDF.
     *
     * @param array<string, mixed> $document
     */
    private function openDocument(array $document): Response
    {
        if (!DocumentExporter::isPrintable($document)) {
            throw new HttpException(404, 'Este documento no se puede abrir en el navegador');
        }
        $format = $document['file_format'];
        $fileName = DocumentExporter::fileName($document['name']);
        if (in_array($format, UploadedFile::VIEWABLE, true)) {
            return $this->file(
                DocumentStorage::file($document['file_path']),
                UploadedFile::TYPES[$format][0],
                "$fileName.$format",
                'inline'
            );
        }
        $pdf = Document::isEditable($document)
            ? DocumentExporter::export($document, 'pdf') : DocumentExporter::textToPdf($document);

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '.pdf"',
        ]);
    }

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
