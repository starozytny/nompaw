<?php

namespace App\Controller\Dav;

use App\Service\Drive\Dav\DriveDav;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DavController extends AbstractController
{
    // sabre/dav gère lui-même l'authentification (firewall « dav » sans sécurité Symfony).
    #[Route('/dav/{path}', name: 'dav', requirements: ['path' => '.*'], defaults: ['path' => ''], methods: ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS', 'PROPFIND', 'PROPPATCH', 'MKCOL', 'COPY', 'MOVE', 'LOCK', 'UNLOCK'])]
    public function __invoke(Request $request, DriveDav $dav): Response
    {
        return $dav->handle($request);
    }
}
