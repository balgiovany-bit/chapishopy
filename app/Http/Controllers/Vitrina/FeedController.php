<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Servicios\Vitrina\FeedCatalogo;
use Symfony\Component\HttpFoundation\Response;

/** Feed XML del catálogo de la tienda de la URL, para Google Merchant y otros canales. */
class FeedController extends Controller
{
    public function __invoke(FeedCatalogo $feed): Response
    {
        return response($feed->xml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }
}
