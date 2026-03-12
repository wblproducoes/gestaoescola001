<?php

    declare(strict_types=1);

    namespace App\Controllers;

    use App\Core\Request;
    use App\Core\Response;
    use App\Core\SessionManager;

    final class DashboardController extends BaseController
    {
        /**
         * GET /dashboard
         */
        public function index(Request $request): Response
        {
            return $this->render('dashboard/index.html.twig', [
                'user' => SessionManager::user(),
            ]);
        }
    }