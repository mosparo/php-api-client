<?php

/**
 * Represent the rule package batch result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

/**
 * Represent the rule package batch result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class RulePackageBatchResult
{
    /**
     * @var bool 
     */
    private bool $successful;

    /**
     * @var array
     */
    private array $errors;

    /**
     * Constructs the object
     * 
     * @param bool $successful
     * @param array $errors
     */
    public function __construct(bool $successful, array $errors)
    {
        $this->successful = $successful;
        $this->errors = $errors;
    }

    /**
     * Returns true if the import was successful
     *
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return ($this->successful);
    }

    /**
     * Returns the errors that occurred.
     * 
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}