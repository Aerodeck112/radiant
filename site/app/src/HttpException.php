<?php
declare(strict_types=1);

namespace Radiant;

use Radiant\Http\Response;

final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '', public readonly ?Response $resp = null)
    {
        parent::__construct($message, $status);
    }

    public function response(): Response
    {
        if ($this->resp) {
            return $this->resp;
        }
        return Response::html(View::render('public/error', ['code' => $this->status, 'message' => $this->getMessage()]), $this->status);
    }
}
