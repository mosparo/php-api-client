<?php

/**
 * Represent the statistic result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

use DateTime;

/**
 * Represent the statistic result from the mosparo API.
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class StatisticResult
{
    /**
     * @var int
     */
    private int $numberOfValidSubmissions;

    /**
     * @var int
     */
    private int $numberOfSpamSubmissions;

    /**
     * @var DateTime|null
     */
    private ?DateTime $lastSubmissionAt;

    /**
     * @var array 
     */
    private array $numbersByDate;

    /**
     * Constructs the object
     *
     * @param int $numberOfValidSubmissions
     * @param int $numberOfSpamSubmissions
     * @param DateTime|null $lastSubmissionAt
     * @param array $numbersByDate
     */
    public function __construct(int $numberOfValidSubmissions, int $numberOfSpamSubmissions, ?DateTime $lastSubmissionAt, array $numbersByDate)
    {
        $this->numberOfValidSubmissions = $numberOfValidSubmissions;
        $this->numberOfSpamSubmissions = $numberOfSpamSubmissions;
        $this->lastSubmissionAt = $lastSubmissionAt;
        $this->numbersByDate = $numbersByDate;
    }

    /**
     * Returns the number of valid submissions
     *
     * @return int
     */
    public function getNumberOfValidSubmissions(): int
    {
        return $this->numberOfValidSubmissions;
    }

    /**
     * Returns the number of spam submissions
     * 
     * @return int
     */
    public function getNumberOfSpamSubmissions(): int
    {
        return $this->numberOfSpamSubmissions;
    }

    /**
     * Returns the DateTime of the last submission or null if no submission
     * was received in the requested time range.
     *
     * @return DateTime|null
     */
    public function getLastSubmissionAt(): ?DateTime
    {
        return $this->lastSubmissionAt;
    }

    /**
     * Get the numbers of submissions by date
     * 
     * @return array
     */
    public function getNumbersByDate(): array
    {
        return $this->numbersByDate;
    }
}