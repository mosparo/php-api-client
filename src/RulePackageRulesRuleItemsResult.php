<?php

/**
 * Represent the rule package rule's rule items result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

/**
 * Represent the rule package rule's rule items result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class RulePackageRulesRuleItemsResult
{
    /**
     * @var bool
     */
    private bool $successful;

    /**
     * @var array
     */
    private array $ruleItems;

    /**
     * @var int
     */
    private int $page;

    /**
     * @var int
     */
    private int $totalPages;

    /**
     * Constructs the object
     *
     * @param bool $successful
     * @param array $ruleItems
     * @param int $page
     * @param int $totalPages
     */
    public function __construct(bool $successful, array $ruleItems, int $page, int $totalPages)
    {
        $this->successful = $successful;
        $this->ruleItems = $ruleItems;
        $this->page = $page;
        $this->totalPages = $totalPages;
    }

    /**
     * Returns true if the request was successful
     *
     * @return bool
     */
    public function isSuccessful(): bool
    {
        return ($this->successful);
    }

    /**
     * Returns the rule items of the result.
     *
     * @return array
     */
    public function getRuleItems(): array
    {
        return $this->ruleItems;
    }

    /**
     * Returns the page of the result.
     * 
     * @return int
     */
    public function getPage(): int
    {
        return $this->page;
    }

    /**
     * Returns the total number of pages of the rule package.
     *
     * @return int
     */
    public function getTotalPages(): int
    {
        return $this->totalPages;
    }
}