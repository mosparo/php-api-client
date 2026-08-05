<?php

/**
 * The mosparo PHP Client
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 * @copyright 2021-2026 mosparo
 * @license MIT
 */

namespace Mosparo\ApiClient;

use DateTime;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use SplFileObject;

/**
 * The mosparo PHP client
 *
 * @author Matthias Zobrist <matthias.zobrist@zepi.net>
 */
class Client
{
    /**
     * @var string
     */
    protected string $host;

    /**
     * @var string
     */
    protected string $publicKey;

    /**
     * @var string
     */
    protected string $privateKey;

    /**
     * @var array
     */
    protected array $clientArguments;

    /**
     * @var int
     */
    protected int $totalBytes = 0;

    /**
     * Constructs the object
     *
     * @param string $host Host of the mosparo installation
     * @param string $publicKey Public key of the mosparo project
     * @param string $privateKey Private key of the mosparo project
     * @param array $clientArguments Guzzle client arguments
     */
    public function __construct(string $host, string $publicKey, string $privateKey, array $clientArguments = [])
    {
        $this->host = $host;
        $this->publicKey = $publicKey;
        $this->privateKey = $privateKey;
        $this->clientArguments = $clientArguments;
    }

    /**
     * Validates the given form data with the configured mosparo
     * instance. Returns a VerificationResult object which contains
     * all needed information.
     *
     * @param array $formData
     * @param string|null $submitToken
     * @param string|null $validationToken
     * @return VerificationResult
     *
     * @throws Exception An error occurred while sending the request to mosparo.
     */
    public function verifySubmission(array $formData, ?string $submitToken = null, ?string $validationToken = null): VerificationResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        if ($submitToken === null && isset($formData['_mosparo_submitToken'])) {
            $submitToken = $formData['_mosparo_submitToken'];
        }

        if ($validationToken === null && isset($formData['_mosparo_validationToken'])) {
            $validationToken = $formData['_mosparo_validationToken'];
        }

        if ($submitToken === null || $validationToken === null) {
            throw new Exception('Submit or validation token not available.');
        }

        // Create the signatures
        $formData = $requestHelper->prepareFormData($formData);
        $formSignature = $requestHelper->createFormDataHmacHash($formData);

        $validationSignature = $requestHelper->createHmacHash($validationToken);
        $verificationSignature = $requestHelper->createHmacHash($validationSignature . $formSignature);

        // Prepare the request
        $apiEndpoint = '/api/v1/verification/verify';
        $requestData = [
            'submitToken' => $submitToken,
            'validationSignature' => $validationSignature,
            'formSignature' => $formSignature,
            'formData' => $formData,
        ];
        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($requestData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'json' => $requestData
        ];

        $res = $this->sendRequest('POST', $apiEndpoint, $data);

        // Check if it is submittable
        $isSubmittable = false;
        $issues = $res['issues'] ?? [];
        $debugInformation = null;
        if (isset($res['valid']) && $res['valid'] && isset($res['verificationSignature']) && $res['verificationSignature'] === $verificationSignature) {
            $isSubmittable = true;
        } else if (isset($res['error']) && $res['error']) {
            $issues[] = [ 'message' => $res['errorMessage'] ];
            $debugInformation = $res['debugInformation'] ?? null;
        }

        return new VerificationResult(
            $isSubmittable,
            $res['valid'] ?? false,
            $res['verifiedFields'] ?? [],
            $issues,
            $debugInformation
        );
    }

    /**
     * DEPRECATED: Use Client::verifySubmission() instead.
     *
     * Validates the given form data with the configured mosparo
     * instance. Returns a VerificationResult object which contains
     * all needed information.
     *
     * @param array $formData
     * @param string|null $submitToken
     * @param string|null $validationToken
     * @return VerificationResult
     *
     * @throws Exception An error occurred while sending the request to mosparo.
     * @deprecated 1.0.2 This method has the wrong method name. Please use Client::verifySubmission() instead.
     */
    public function validateSubmission(array $formData, ?string $submitToken = null, ?string $validationToken = null): VerificationResult
    {
        return $this->verifySubmission($formData, $submitToken, $validationToken);
    }

    /**
     * Stores the given metadata to the submission for the given submit and validation token.
     * The API returns true if everything worked as expected.
     *
     * @param string $submitToken
     * @param string $validationToken
     * @param array $metadata
     * @return bool
     *
     * @throws Exception Invalid response from the mosparo API.
     */
    public function storeMetadata(string $submitToken, string $validationToken, array $metadata): bool
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Create the signature
        $validationSignature = $requestHelper->createHmacHash($validationToken);

        // Prepare the request
        $apiEndpoint = '/api/v1/verification/store-metadata';
        $requestData = [
            'submitToken' => $submitToken,
            'validationSignature' => $validationSignature,
            'metadata' => json_encode($metadata),
        ];
        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($requestData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'json' => $requestData
        ];

        $res = $this->sendRequest('POST', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(sprintf('Invalid response from the mosparo API. %s', $res['errorMessage']));
        }

        return $res['result'];
    }

    /**
     * Retrieves the statistics data from mosparo for the given time range,
     * counted by date.
     *
     * @param int $range Time range in seconds (will be rounded up to a full day since mosparo v1.1)
     * @param DateTime|null $startDate The start date from which the statistics are to be returned (requires mosparo v1.1)
     * @return StatisticResult
     *
     * @throws Exception Response from API invalid.
     */
    public function getStatisticByDate(int $range = 0, ?DateTime $startDate = null): StatisticResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Prepare the request
        $apiEndpoint = '/api/v1/statistic/by-date';
        $queryData = [];
        if ($range > 0) {
            $queryData['range'] = $range;
        }

        if ($startDate !== null) {
            $queryData['startDate'] = $startDate->format('Y-m-d');
        }

        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($queryData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'query' => $queryData
        ];

        $res = $this->sendRequest('GET', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(
                $res['errorMessage'] ?? 'An error occurred in the connection to mosparo.',
                0,
                null,
                $res['debugInformation'] ?? null
            );
        }

        return new StatisticResult(
            $res['data']['numberOfValidSubmissions'],
            $res['data']['numberOfSpamSubmissions'],
            ($res['data']['lastSubmissionAt'] ?? false) ? new DateTime($res['data']['lastSubmissionAt']) : null,
            $res['data']['numbersByDate']
        );
    }

    /**
     * Streams the rule package hash index for the given rule package ID from the mosparo API to
     * the given target. Returns true if everything worked as expected. The progress callback
     * can be used to update the progress status.
     *
     * @param int $rulePackageId
     * @param SplFileObject $target
     * @param callable $progressCallback
     * @return bool
     *
     * @throws Exception Is thrown if something goes wrong.
     */
    public function streamRulePackageHashIndex(int $rulePackageId, SplFileObject $target, callable $progressCallback): bool
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        $offset = 0;
        $maxItems = 100000;

        while (true) {
            // Prepare the request
            $apiEndpoint = sprintf('/api/v1/rule-package/%d/hash-index', $rulePackageId);
            $queryData = [
                'offset' => strval($offset),
                'maxItems' => strval($maxItems)
            ];
            $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($queryData));

            $data = [
                'auth' => [$this->publicKey, $requestSignature],
                'headers' => [
                    'Accept' => 'application/json, text/plain'
                ],
                'query' => $queryData,
            ];

            $result = $this->streamRequest('GET', $apiEndpoint, $data, $target, $progressCallback);
            if (is_array($result) && isset($result['noCache']) && $result['noCache']) {
                return false;
            }

            if (!$result) {
                // If the return value is not true, we reached the end or an error occurred.
                break;
            }

            $offset += $maxItems;
        }

        return true;
    }

    /**
     * Returns the rules of the given rule package and page.
     *
     * @param int $rulePackageId
     * @param int $page
     * @param int $perPage
     * @return RulePackageRulesResult
     *
     * @throws Exception Is thrown if something goes wrong.
     */
    public function getRulePackageRules(int $rulePackageId, int $page, int $perPage = 1000): RulePackageRulesResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Prepare the request
        $apiEndpoint = sprintf('/api/v1/rule-package/%d/rules', $rulePackageId);
        $queryData = [
            'page' => $page,
            'perPage' => $perPage
        ];

        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($queryData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'query' => $queryData
        ];

        $res = $this->sendRequest('GET', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(
                $res['errorMessage'] ?? 'An error occurred in the connection to mosparo.',
                0,
                null,
                $res['debugInformation'] ?? null
            );
        }

        return new RulePackageRulesResult(
            $res['result'],
            $this->convertRules($res['rules']),
            $res['page'],
            $res['totalPages']
        );
    }

    /**
     * Returns the rule items for the given rule package, rule, and page.
     *
     * @param int $rulePackageId
     * @param int $rulePackageRuleId
     * @param int $page
     * @param int $perPage
     * @return RulePackageRulesRuleItemsResult
     *
     * @throws Exception Is thrown if something goes wrong.
     */
    public function getRulePackageRulesRuleItems(int $rulePackageId, int $rulePackageRuleId, int $page, int $perPage = 1000): RulePackageRulesRuleItemsResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Prepare the request
        $apiEndpoint = sprintf('/api/v1/rule-package/%d/rules/%d/rule-items', $rulePackageId, $rulePackageRuleId);
        $queryData = [
            'page' => $page,
            'perPage' => $perPage
        ];

        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($queryData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'query' => $queryData
        ];

        $res = $this->sendRequest('GET', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(
                $res['errorMessage'] ?? 'An error occurred in the connection to mosparo.',
                0,
                null,
                $res['debugInformation'] ?? null
            );
        }

        return new RulePackageRulesRuleItemsResult(
            $res['result'],
            $this->convertRuleItems($res['ruleItems']),
            $res['page'],
            $res['totalPages']
        );
    }

    /**
     * Stores the rule package content via the mosparo API in the given rule package.
     *
     * @param int $rulePackageId
     * @param string $rulePackageContent
     * @param string $rulePackageHash
     * @return RulePackageImportResult
     *
     * @throws Exception An error occurred while sending the request to mosparo.
     */
    public function storeRulePackage(int $rulePackageId, string $rulePackageContent, string $rulePackageHash): RulePackageImportResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Prepare the request
        $apiEndpoint = '/api/v1/rule-package/import';
        $requestData = [
            'rulePackageId' => $rulePackageId,
            'rulePackageContent' => $rulePackageContent,
            'rulePackageHash' => $rulePackageHash,
        ];
        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($requestData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'json' => $requestData
        ];

        $res = $this->sendRequest('POST', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(
                $res['errorMessage'] ?? 'An error occurred in the connection to mosparo.',
                0,
                null,
                $res['debugInformation'] ?? null
            );
        }

        return new RulePackageImportResult(
            $res['successful'] ?? false,
            $res['verifiedHash'] ?? false
        );
    }

    /**
     * Sends the given tasks to the mosparo API to update the given rule package.
     *
     * @param int $rulePackageId
     * @param array $tasks
     * @return RulePackageBatchResult
     *
     * @throws Exception Is thrown, in case something went wrong.
     */
    public function batchUpdateRulePackage(int $rulePackageId, array $tasks): RulePackageBatchResult
    {
        $requestHelper = new RequestHelper($this->publicKey, $this->privateKey);

        // Prepare the request
        $apiEndpoint = sprintf('/api/v1/rule-package/%d/batch', $rulePackageId);
        $requestData = [
            'tasks' => $tasks,
        ];
        $requestSignature = $requestHelper->createHmacHash($apiEndpoint . $requestHelper->toJson($requestData));

        $data = [
            'auth' => [$this->publicKey, $requestSignature],
            'headers' => [
                'Accept' => 'application/json'
            ],
            'json' => $requestData
        ];

        $res = $this->sendRequest('POST', $apiEndpoint, $data);

        if (isset($res['error'])) {
            throw new Exception(
                $res['errorMessage'] ?? 'An error occurred in the connection to mosparo.',
                0,
                null,
                $res['debugInformation'] ?? null
            );
        }

        return new RulePackageBatchResult(
            $res['result'] ?? false,
            $res['errors'] ?? []
        );
    }

    /**
     * Sends the method to mosparo and returns the response.
     *
     * @param string $method
     * @param string $url
     * @param array $data
     * @return array
     *
     * @throws Exception Response from API invalid.
     */
    protected function sendRequest(string $method, string $url, array $data): array
    {
        $args = array_merge([
            'base_uri' => $this->host,
        ], $this->clientArguments);

        $client = new GuzzleClient($args);

        try {
            $response = $client->request($method, $url, $data);
            $result = json_decode((string) $response->getBody(), true);
        } catch (GuzzleException $e) {
            throw new Exception('An error occurred while sending the request to mosparo.', 0, $e);
        }

        if (!$result) {
            throw new Exception('Response from API invalid.');
        }

        return $result;
    }

    /**
     * Sends the request to the mosparo API and streams the response to the given target.
     * This method is used for large responses like the rule package hash index response.
     * The return value is either true if the response was successfully streamed to the
     * target or an array with more information about the problem.
     *
     * @param string $method
     * @param string $url
     * @param array $data
     * @param SplFileObject $target
     * @param callable $progressCallback
     * @return array|bool
     *
     * @throws Exception Is thrown when anything goes wrong with the request.
     */
    protected function streamRequest(string $method, string $url, array $data, SplFileObject $target, callable $progressCallback): array|bool
    {
        $args = array_merge([
            'base_uri' => $this->host,
        ], $this->clientArguments);

        $client = new GuzzleClient($args);
        $data['stream'] = true;

        try {
            $response = $client->request($method, $url, $data);

            $body = $response->getBody();

            if ($response->getStatusCode() !== 200) {
                return json_decode($body->getContents(), true);
            }

            while (!$body->eof()) {
                $content = $body->read(1024 * 1024);

                if (str_contains($content, '###END')) {
                    return false;
                }

                $this->totalBytes += $target->fwrite($content);

                if (is_callable($progressCallback)) {
                    call_user_func($progressCallback, $this->totalBytes);
                }
            }

            return true;
        } catch (GuzzleException $e) {
            throw new Exception('An error occurred while sending the request to mosparo.', 0, $e);
        }
    }

    public function resetStreamedTotalBytes(): self
    {
        $this->totalBytes = 0;

        return $this;
    }

    /**
     * Converts the rule array from the API into RulePackageRule objects.
     *
     * @param array $rules
     * @return array
     */
    protected function convertRules(array $rules): array
    {
        $ruleObjs = [];
        foreach ($rules as $ruleData) {
            $ruleObjs[] = new RulePackageRule(
                $ruleData['id'],
                $ruleData['uuid'],
                $ruleData['type'],
                $ruleData['name'],
                $ruleData['description'],
                $ruleData['numberOfItems'],
                floatval($ruleData['spamRatingFactor']),
                ($ruleData['updatedAt']) ? new DateTime($ruleData['updatedAt']) : null,
                $ruleData['listRoute']
            );
        }

        return $ruleObjs;
    }

    /**
     * Converts the rule item array from the API into RulePackageRuleItem objects.
     *
     * @param array $ruleItemItems
     * @return array
     */
    protected function convertRuleItems(array $ruleItemItems): array
    {
        $ruleItemObjs = [];
        foreach ($ruleItemItems as $ruleItemData) {
            $ruleItemObjs[] = new RulePackageRuleItem(
                $ruleItemData['id'],
                $ruleItemData['uuid'],
                $ruleItemData['type'],
                $ruleItemData['value'],
                floatval($ruleItemData['rating'] ?? 1.0)
            );
        }

        return $ruleItemObjs;
    }
}