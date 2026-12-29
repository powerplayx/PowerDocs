<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class HomeController extends Controller
{
    public function index(): void
    {
        if (auth_user() !== null) {
            if (current_company() !== null) {
                redirect('/dashboard');
            }
            redirect(is_platform_admin() ? '/admin/documents' : '/companies/create');
        }
        $this->view('home', [
            'title' => t('PowerDocs — Quotations, invoices & receipts for every company'),
            'metaDescription' => t('PowerDocs is a multi-company document workspace for quotations, invoices and receipts. Create, send, convert and get paid from one beautiful place.'),
            'bodyClass' => 'landing-body',
        ], 'public');
    }
}
