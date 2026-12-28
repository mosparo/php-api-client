<?php

/**
 * Represent a rule of a rule package from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

use DateTime;

/**
 * Represent a rule of a rule package from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class RulePackageRule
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
    private string $name;

    /**
     * @var ?string
     */
    private ?string $description;

    /**
     * @var ?int
     */
    private ?int $numberOfItems;

    /**
     * @var float
     */
    private float $spamRatingFactor;

    /**
     * @var DateTime|null
     */
    private ?DateTime $updatedAt;

    /**
     * @var string
     */
    private string $listRoute;

    /**
     * Constructs the object
     *
     * @param int $id
     * @param string $uuid
     * @param string $type
     * @param string $name
     * @param ?string $description
     * @param ?int $numberOfItems
     * @param float $spamRatingFactor
     * @param DateTime|null $updatedAt
     * @param string $listRoute
     */
    public function __construct(int $id, string $uuid, string $type, string $name, ?string $description, ?int $numberOfItems, float $spamRatingFactor, ?DateTime $updatedAt, string $listRoute)
    {
        $this->id = $id;
        $this->uuid = $uuid;
        $this->type = $type;
        $this->name = $name;
        $this->description = $description;
        $this->numberOfItems = $numberOfItems;
        $this->spamRatingFactor = $spamRatingFactor;
        $this->updatedAt = $updatedAt;
        $this->listRoute = $listRoute;
    }

    /**
     * Returns the ID of the rule
     *
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Returns the UUID of the rule
     *
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * Returns the type of the rule
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Returns the name of the rule
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the description of the rule
     *
     * @return ?string
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Returns the number of items of the rule
     *
     * @return ?int
     */
    public function getNumberOfItems(): ?int
    {
        return $this->numberOfItems;
    }

    /**
     * Returns the spam rating factor of the rule
     *
     * @return float
     */
    public function getSpamRatingFactor(): float
    {
        return $this->spamRatingFactor;
    }

    /**
     * Returns the updated at timestamp of the rule
     *
     * @return DateTime|null
     */
    public function getUpdatedAt(): ?DateTime
    {
        return $this->updatedAt;
    }

    /**
     * Returns the list route of the rule to get the rule items
     *
     * @return string
     */
    public function getListRoute(): string
    {
        return $this->listRoute;
    }
}