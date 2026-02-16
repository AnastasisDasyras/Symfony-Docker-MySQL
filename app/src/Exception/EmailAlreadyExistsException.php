<?php

namespace App\Exception;

class EmailAlreadyExistsException extends ValidationException
{
    public function __construct()
    {
        parent::__construct(
            'User with this email already exists',
            [['field' => 'email', 'message' => 'Email already exists']],
        );
    }
}
