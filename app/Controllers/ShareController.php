<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DocumentService;

final class ShareController extends Controller
{
    public function show(string $token): void
    {
        $document = DocumentService::findPublic($token);
        if (!$document) {
            abort(404, 'This shared document link is invalid or has been revoked.');
        }

        $stmt = db()->prepare('SELECT * FROM companies WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $document['company_id']]);
        $company = $stmt->fetch();
        if (!$company) {
            abort(404, 'This shared document is no longer available.');
        }

        $this->view('documents/print', [
            'title' => $document['number'] . ' · ' . $company['name'],
            'company' => $company,
            'document' => $document,
            'items' => DocumentService::items((int) $document['id']),
            'backUrl' => null,
            'isPublic' => true,
        ], 'print');
    }
}
