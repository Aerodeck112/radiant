<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\App;
use Radiant\Content\Site;
use Radiant\Http\Request;
use Radiant\Http\Response;
use Radiant\HttpException;
use Radiant\View;

abstract class Controller
{
    public function __construct(protected readonly App $app, protected readonly Request $req)
    {
    }

    /** Randează o pagină publică în layout, cu meta SEO. */
    protected function page(string $template, array $data, array $meta): Response
    {
        $meta += ['title' => Site::brand(), 'description' => '', 'canonical' => $this->req->path, 'og_type' => 'website',
            'robots' => 'index, follow', 'jsonld' => [], 'og_image' => null];
        return Response::html(View::render($template, $data + ['meta' => $meta], 'layout/public'));
    }

    protected function notFound(): never
    {
        throw new HttpException(404, '', (new \Radiant\Kernel($this->app))->notFound($this->req));
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    protected function isPreview(): bool
    {
        if (!isset($this->req->query['previzualizare'])) {
            return false;
        }
        return \Radiant\Security\Auth::can('content');
    }
}
