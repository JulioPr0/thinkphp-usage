<?php
declare(strict_types=1);

namespace app\exception;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    private array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Periksa kembali isian formulir.');
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
