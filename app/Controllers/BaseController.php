<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

abstract class BaseController
{
    protected Request $request;
    protected Response $response;
    protected Validator $validator;

    public function __construct()
    {
        $this->request = new Request();
        $this->response = new Response();
        $this->validator = new Validator();
    }

    protected function getJsonInput(): array
    {
        return $this->request->getJSON() ?? $this->request->getPost();
    }

    protected function validate(array $rules, array $messages = []): bool
    {
        return $this->validator->run($this->getJsonInput(), $rules, $messages);
    }
}
