<?php

/**
 * Represent a rule item of a rule package rule from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

/**
 * Represent a rule item of a rule package rule from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class RulePackageRuleItem
{
    /**
     * @var int
     */
    private int $id;

    /**
     * @var string
     */
    private string $uuid;

    /**
     * @var string
     */
    private string $type;

    /**
     * @var string
     */
    private string $value;

    /**
     * @var float
     */
    private float $rating;

    /**
     * Constructs the object
     *
     * @param int $id
     * @param string $uuid
     * @param string $type
     * @param string $value
     * @param float $rating
     */
    public function __construct(int $id, string $uuid, string $type, string $value, float $rating)
    {
        $this->id = $id;
        $this->uuid = $uuid;
        $this->type = $type;
        $this->value = $value;
        $this->rating = $rating;
    }

    /**
     * Returns the ID of the rule item
     *
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Returns the UUID of the rule item
     *
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Returns the type of the rule item
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Returns the value of the rule item
     *
     * @return string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Returns the rating of the rule item
     *
     * @return float
     */
    public function getRating(): float
    {
        return $this->rating;
    }
}