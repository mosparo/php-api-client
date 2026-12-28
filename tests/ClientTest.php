<?php

namespace Mosparo\ApiClient;

use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class ClientTest extends TestCase
{
    protected MockHandler $handler;

    protected HandlerStack $handlerStack;

    protected array $history = [];

    public function setUp(): void
    {
        $historyMiddleware = Middleware::history($this->history);

        $this->handler = new MockHandler();

        $this->handlerStack = HandlerStack::create($this->handler);
        $this->handlerStack->push($historyMiddleware);
    }

    public function testVerifySubmissionWithoutTokens()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Submit or validation token not available.');

        $apiClient = new Client('http://test.local', 'testPublicKey', 'testPrivateKey', new \GuzzleHttp\Client(['handler' => $this->handlerStack]));
        $apiClient->verifySubmission(['name' => 'John Example']);
    }

    public function testVerifySubmissionWithoutValidationTokens()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Submit or validation token not available.');

        $apiClient = new Client('http://test.local', 'testPublicKey', 'testPrivateKey', new \GuzzleHttp\Client(['handler' => $this->handlerStack]));
        $apiClient->verifySubmission(['name' => 'John Example', '_mosparo_submitToken' => 'submitToken']);
    }

    public function testVerifySubmissionFormTokensEmptyResponse()
    {
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([])));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Response from API invalid.');

        $apiClient = new Client('http://test.local', 'testPublicKey', 'testPrivateKey', new \GuzzleHttp\Client(['handler' => $this->handlerStack]));
        $apiClient->verifySubmission(['name' => 'John Example', '_mosparo_submitToken' => 'submitToken', '_mosparo_validationToken' => 'validationToken']);
    }

    public function testVerifySubmissionTokensAsArgumentEmptyResponse()
    {
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([])));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Response from API invalid.');

        $apiClient = new Client('http://test.local', 'testPublicKey', 'testPrivateKey', new \GuzzleHttp\Client(['handler' => $this->handlerStack]));
        $apiClient->verifySubmission(['name' => 'John Example'], 'submitToken', 'validationToken');
    }

    public function testVerifySubmissionConnectionError()
    {
        $this->handler->append(new RequestException('Error Communicating with Server', new Request('GET', 'test')));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('An error occurred while sending the request to mosparo.');

        $apiClient = new Client('http://test.local', 'testPublicKey', 'testPrivateKey', new \GuzzleHttp\Client(['handler' => $this->handlerStack]));
        $apiClient->verifySubmission(['name' => 'John Example'], 'submitToken', 'validationToken');
    }

    public function testVerifySubmissionIsValid()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $submitToken = 'submitToken';
        $validationToken = 'validationToken';
        $formData = ['name' => 'John Example'];

        // Prepare the test data
        $requestHelper = new RequestHelper($publicKey, $privateKey);

        $preparedFormData = $requestHelper->prepareFormData($formData);
        $formSignature = $requestHelper->createFormDataHmacHash($preparedFormData);

        $validationSignature = $requestHelper->createHmacHash($validationToken);
        $verificationSignature = $requestHelper->createHmacHash($validationSignature . $formSignature);

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'valid' => true,
            'verificationSignature' => $verificationSignature,
            'verifiedFields' => [ 'name' => VerificationResult::FIELD_VALID ],
            'issues' => []
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->verifySubmission($formData, $submitToken, $validationToken);

        // Check the result
        $this->assertInstanceOf(VerificationResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertTrue($result->isSubmittable());
        $this->assertTrue($result->isValid());
        $this->assertEquals(VerificationResult::FIELD_VALID, $result->getVerifiedField('name'));
        $this->assertFalse($result->hasIssues());

        $requestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($preparedFormData, $requestData['formData']);
        $this->assertEquals('submitToken', $requestData['submitToken']);
        $this->assertEquals($validationSignature, $requestData['validationSignature']);
        $this->assertEquals($formSignature, $requestData['formSignature']);
    }

    public function testVerifySubmissionIsNotValid()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $submitToken = 'submitToken';
        $validationToken = 'validationToken';
        $formData = ['name' => 'John Example'];

        // Prepare the test data
        $requestHelper = new RequestHelper($publicKey, $privateKey);

        $preparedFormData = $requestHelper->prepareFormData($formData);
        $formSignature = $requestHelper->createFormDataHmacHash($preparedFormData);

        $validationSignature = $requestHelper->createHmacHash($validationToken);

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode(['error' => true, 'errorMessage' => 'Validation failed.'])));

        // Start the test
        $apiClient = new Client('http://test.local', 'testPublicKey', $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->verifySubmission($formData, $submitToken, $validationToken);

        // Check the result
        $this->assertInstanceOf(VerificationResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertFalse($result->isSubmittable());
        $this->assertFalse($result->isValid());
        $this->assertTrue($result->hasIssues());
        $this->assertEquals('Validation failed.', $result->getIssues()[0]['message']);

        $requestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($preparedFormData, $requestData['formData']);
        $this->assertEquals('submitToken', $requestData['submitToken']);
        $this->assertEquals($validationSignature, $requestData['validationSignature']);
        $this->assertEquals($formSignature, $requestData['formSignature']);
    }

    public function testStoreMetadataSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $submitToken = 'submitToken';
        $validationToken = 'validationToken';
        $metadata = ['processingTime' => 0.43];

        // Prepare the test data
        $requestHelper = new RequestHelper($publicKey, $privateKey);

        $validationSignature = $requestHelper->createHmacHash($validationToken);

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->storeMetadata($submitToken, $validationToken, $metadata);

        // Check the result
        $this->assertTrue($result);
        $this->assertCount(1, $this->history);

        $requestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($submitToken, $requestData['submitToken']);
        $this->assertEquals($validationSignature, $requestData['validationSignature']);
        $this->assertEquals(json_encode($metadata), $requestData['metadata']);
    }

    public function testStoreMetadataWithError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid response from the mosparo API. Test Error');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $submitToken = 'submitTokenAlreadyUsed';
        $validationToken = 'validationToken';
        $metadata = ['processingTime' => 0.43];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'Test Error',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->storeMetadata($submitToken, $validationToken, $metadata);
    }

    public function testHandleErrorStatusCode()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('The request to mosparo returned an error. HTTP status code: 403, Error message: No project available for the sent public key.');

        $publicKey = 'testInvalidPublicKey';
        $privateKey = 'testPrivateKey';
        $submitToken = 'submitTokenAlreadyUsed';
        $validationToken = 'validationToken';
        $metadata = ['processingTime' => 0.43];

        // Set the response
        $this->handler->append(new Response(403, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'No project available for the sent public key.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->storeMetadata($submitToken, $validationToken, $metadata);
    }

    public function testGetStatisticByDateWithoutRange()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $numbersByDate = [
            '2021-04-29' => [
                'numberOfValidSubmissions' => 0,
                'numberOfSpamSubmissions' => 10
            ]
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'data' => [
                'numberOfValidSubmissions' => 0,
                'numberOfSpamSubmissions' => 10,
                'lastSubmissionAt' => null,
                'numbersByDate' => $numbersByDate
            ]
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->getStatisticByDate();

        // Check the result
        $this->assertInstanceOf(StatisticResult::class, $result);
        $this->assertCount(1, $this->history);

        $this->assertEquals(0, $result->getNumberOfValidSubmissions());
        $this->assertEquals(10, $result->getNumberOfSpamSubmissions());
        $this->assertEquals($numbersByDate, $result->getNumbersByDate());
    }

    public function testGetStatisticByDateWithRange()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $numbersByDate = [
            '2021-04-29' => [
                'numberOfValidSubmissions' => 2,
                'numberOfSpamSubmissions' => 5
            ]
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'data' => [
                'numberOfValidSubmissions' => 2,
                'numberOfSpamSubmissions' => 5,
                'lastSubmissionAt' => '2026-06-01T00:00:00+02:00',
                'numbersByDate' => $numbersByDate
            ]
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->getStatisticByDate(3600);

        // Check the result
        $this->assertInstanceOf(StatisticResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertEquals('range=3600', $this->history[0]['request']->getUri()->getQuery());

        $this->assertEquals(2, $result->getNumberOfValidSubmissions());
        $this->assertEquals(5, $result->getNumberOfSpamSubmissions());
        $this->assertEquals(new \DateTime('2026-06-01T00:00:00+02:00'), $result->getLastSubmissionAt());
        $this->assertEquals($numbersByDate, $result->getNumbersByDate());
    }

    public function testGetStatisticByDateWithStartDate()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $numbersByDate = [
            '2021-04-29' => [
                'numberOfValidSubmissions' => 2,
                'numberOfSpamSubmissions' => 5
            ]
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'data' => [
                'numberOfValidSubmissions' => 2,
                'numberOfSpamSubmissions' => 5,
                'lastSubmissionAt' => '2026-06-01T12:00:00+02:00',
                'numbersByDate' => $numbersByDate
            ]
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->getStatisticByDate(0, new \DateTime('2024-01-01'));

        // Check the result
        $this->assertInstanceOf(StatisticResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertEquals('startDate=2024-01-01', $this->history[0]['request']->getUri()->getQuery());

        $this->assertEquals(2, $result->getNumberOfValidSubmissions());
        $this->assertEquals(5, $result->getNumberOfSpamSubmissions());
        $this->assertEquals(new \DateTime('2026-06-01T12:00:00+02:00'), $result->getLastSubmissionAt());
        $this->assertEquals($numbersByDate, $result->getNumbersByDate());
    }

    public function testGetStatisticByDateReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Request not valid');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'Request not valid'
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->getStatisticByDate();
    }

    public function testStreamRulePackageHashIndexSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        $tmpFileName = sys_get_temp_dir() . '/' . uniqid();
        $temporaryFile = (new \SplFileInfo($tmpFileName))->openFile('w');
        $content = 'cf164449-ea85-4312-bec0-ae551de90891::r/3fed3c117b45765b8d3e57744d18d266/115' . PHP_EOL
                 . '2f51af01-eea7-4fe4-b7bb-5b41790b3a44::i/569bbb49eea5ca57dc109b5223fc210c/1552' . PHP_EOL
                 . '9cecd7ca-bc68-4c48-8a82-fa3af5778be7::i/e73b0046cc24782de57f953c6bc3801a/1553' . PHP_EOL
                 . '2f737ffe-ff20-4bcb-a3de-0a039b710b62::i/3fbf46288fd00219fb12b77ef39e46f8/1554' . PHP_EOL
                 . 'cc7e2cf4-6574-45fb-a9de-6beefd0d8180::i/846ee5b4b570c98b0da9d751cd14dba6/1555' . PHP_EOL
                 . '752b0bff-8cb9-42eb-87bd-c5529a709107::i/3b97a60179e9bdb4b86f4508f983e92f/1556' . PHP_EOL;
        $content2 = 'cf164449-ffff-4312-bec0-ae551de90891::r/3fed3c117b45765b8d3e57744d18d266/116' . PHP_EOL
                  . '2f51af01-ffff-4fe4-b7bb-5b41790b3a44::i/569bbb49eea5ca57dc109b5223fc210c/1562' . PHP_EOL
                  . '9cecd7ca-ffff-4c48-8a82-fa3af5778be7::i/e73b0046cc24782de57f953c6bc3801a/1563' . PHP_EOL
                  . '2f737ffe-ffff-4bcb-a3de-0a039b710b62::i/3fbf46288fd00219fb12b77ef39e46f8/1564' . PHP_EOL
                  . 'cc7e2cf4-ffff-45fb-a9de-6beefd0d8180::i/846ee5b4b570c98b0da9d751cd14dba6/1565' . PHP_EOL
                  . '752b0bff-ffff-42eb-87bd-c5529a709107::i/3b97a60179e9bdb4b86f4508f983e92f/1566' . PHP_EOL;

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], $content));
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], $content2));
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], '###END'));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $progressCallbackCalledCounter = 0;
        $apiClient->streamRulePackageHashIndex(1, $temporaryFile, function ($totalBytes) use (&$progressCallbackCalledCounter) {
            $this->assertGreaterThan(0, $totalBytes);
            $progressCallbackCalledCounter++;
        });

        // Check the result
        $this->assertEquals(2, $progressCallbackCalledCounter);
        $this->assertEquals($content . $content2, file_get_contents($tmpFileName));
    }

    public function testStreamRulePackageHashIndexSuccessfulWithBytesReset()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        $tmpFileName = sys_get_temp_dir() . '/' . uniqid();
        $temporaryFile = (new \SplFileInfo($tmpFileName))->openFile('w');
        $content = 'cf164449-ea85-4312-bec0-ae551de90891::r/3fed3c117b45765b8d3e57744d18d266/115' . PHP_EOL
                 . '2f51af01-eea7-4fe4-b7bb-5b41790b3a44::i/569bbb49eea5ca57dc109b5223fc210c/1552' . PHP_EOL
                 . '9cecd7ca-bc68-4c48-8a82-fa3af5778be7::i/e73b0046cc24782de57f953c6bc3801a/1553' . PHP_EOL
                 . '2f737ffe-ff20-4bcb-a3de-0a039b710b62::i/3fbf46288fd00219fb12b77ef39e46f8/1554' . PHP_EOL
                 . 'cc7e2cf4-6574-45fb-a9de-6beefd0d8180::i/846ee5b4b570c98b0da9d751cd14dba6/1555' . PHP_EOL
                 . '752b0bff-8cb9-42eb-87bd-c5529a709107::i/3b97a60179e9bdb4b86f4508f983e92f/1556' . PHP_EOL;
        $content2 = 'cf164449-ffff-4312-bec0-ae551de90891::r/3fed3c117b45765b8d3e57744d18d266/116' . PHP_EOL
                  . '2f51af01-ffff-4fe4-b7bb-5b41790b3a44::i/569bbb49eea5ca57dc109b5223fc210c/1562' . PHP_EOL;

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], $content));
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], '###END'));

        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], $content2));
        $this->handler->append(new Response(200, ['Content-Type' => 'text/plain'], '###END'));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $firstTotalBytes = 0;
        $apiClient->streamRulePackageHashIndex(1, $temporaryFile, function ($totalBytes) use (&$firstTotalBytes) {
            $firstTotalBytes += $totalBytes;
        });

        $apiClient->resetStreamedTotalBytes();
        $apiClient->streamRulePackageHashIndex(1, $temporaryFile, function ($totalBytes) use (&$firstTotalBytes) {
            $this->assertLessThan($firstTotalBytes, $totalBytes);
        });

        // Check the result
        $this->assertEquals($content . $content2, file_get_contents($tmpFileName));
    }

    public function testStreamRulePackageHashIndexSuccessfulNoCache()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $tmpFileName = sys_get_temp_dir() . '/' . uniqid();
        $temporaryFile = (new \SplFileInfo($tmpFileName))->openFile('w');

        // Set the response
        $this->handler->append(new Response(205, ['Content-Type' => 'application/json'], json_encode([
            'result' => false,
            'noCache' => true,
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $progressCallbackCalledCounter = 0;
        $result = $apiClient->streamRulePackageHashIndex(1, $temporaryFile, function ($totalBytes) use (&$progressCallbackCalledCounter) {
            $this->assertGreaterThan(0, $totalBytes);
            $progressCallbackCalledCounter++;
        });

        // Check the result
        $this->assertFalse($result);
        $this->assertEquals(0, $progressCallbackCalledCounter);
    }

    public function testStreamRulePackageHashIndexReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('The request to mosparo returned an error. HTTP status code: 404, Error message: Rule package not found.');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $tmpFileName = sys_get_temp_dir() . '/' . uniqid();
        $temporaryFile = (new \SplFileInfo($tmpFileName))->openFile('w');

        // Set the response
        $this->handler->append(new Response(404, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'Rule package not found.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->streamRulePackageHashIndex(1, $temporaryFile, function ($totalBytes) {});
    }

    public function testGetRulePackageRulesSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'rules' => [
                [
                    'id' => 1,
                    'uuid' => 'cf164449-ffff-4312-bec0-ae551de90891',
                    'type' => 'word',
                    'name' => 'Test rule 1',
                    'description' => '',
                    'numberOfItems' => 50,
                    'spamRatingFactor' => 1.5,
                    'updatedAt' => null,
                    'listRoute' => '/api/v1/rule-package/1/rules/1/rule-items',
                ],
                [
                    'id' => 2,
                    'uuid' => 'cf164449-ffff-4322-bec0-ae551de90891',
                    'type' => 'word',
                    'name' => 'Test rule 2',
                    'description' => '',
                    'numberOfItems' => 49,
                    'spamRatingFactor' => 1.5,
                    'updatedAt' => '2026-06-01T12:00:00+02:00',
                    'listRoute' => '/api/v1/rule-package/1/rules/2/rule-items',
                ],
            ],
            'page' => 1,
            'totalPages' => 5,
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->getRulePackageRules(1, 1, 50);

        // Check the result
        $this->assertInstanceOf(RulePackageRulesResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertEquals('page=1&perPage=50', $this->history[0]['request']->getUri()->getQuery());
        $this->assertCount(2, $result->getRules());
        $this->assertInstanceOf(RulePackageRule::class, $result->getRules()[0]);
        $this->assertNull($result->getRules()[0]->getUpdatedAt());
        $this->assertInstanceOf(RulePackageRule::class, $result->getRules()[1]);
        $this->assertInstanceOf(\DateTime::class, $result->getRules()[1]->getUpdatedAt());
        $this->assertEquals(1, $result->getPage());
        $this->assertEquals(5, $result->getTotalPages());
    }

    public function testGetRulePackageRulesReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('An error occurred in the connection to mosparo.');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'An error occurred in the connection to mosparo.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->getRulePackageRules(1, 1, 50);
    }

    public function testGetRulePackageRulesRuleItemsSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'ruleItems' => [
                [
                    'id' => 1,
                    'uuid' => 'cf164449-ffff-4312-bec0-ae551de90891',
                    'type' => 'text',
                    'value' => 'Test rule 1',
                    'rating' => 5.5,
                ],
                [
                    'id' => 2,
                    'uuid' => 'cf164449-ffff-4322-bec0-ae551de90891',
                    'type' => 'text',
                    'value' => 'Test rule 2',
                    'rating' => 6.5,
                ],
            ],
            'page' => 1,
            'totalPages' => 5,
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->getRulePackageRulesRuleItems(1, 1, 1, 50);

        // Check the result
        $this->assertInstanceOf(RulePackageRulesRuleItemsResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertEquals('page=1&perPage=50', $this->history[0]['request']->getUri()->getQuery());
        $this->assertCount(2, $result->getRuleItems());
        $this->assertInstanceOf(RulePackageRuleItem::class, $result->getRuleItems()[0]);
        $this->assertInstanceOf(RulePackageRuleItem::class, $result->getRuleItems()[1]);
        $this->assertEquals(1, $result->getPage());
        $this->assertEquals(5, $result->getTotalPages());
    }

    public function testGetRulePackageRulesRuleItemsReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('An error occurred in the connection to mosparo.');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'An error occurred in the connection to mosparo.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->getRulePackageRulesRuleItems(1, 1, 1, 50);
    }

    public function testStoreRulePackageSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $requestData = [
            'rulePackageId' => 1,
            'rulePackageContent' => '{"refreshInterval":60}',
            'rulePackageHash' => 'b037fdeafa4b5e179b3fddb84280a23c6a71c6b692eceef6c0a205a5a4f6bc16',
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'successful' => true,
            'verifiedHash' => false,
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->storeRulePackage(1, '{"refreshInterval":60}', 'b037fdeafa4b5e179b3fddb84280a23c6a71c6b692eceef6c0a205a5a4f6bc16');

        // Check the result
        $this->assertInstanceOf(RulePackageImportResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertTrue($result->isSuccessful());
        $this->assertFalse($result->isHashValidated());

        $sentRequestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($requestData, $sentRequestData);
    }

    public function testStoreRulePackageReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('An error occurred in the connection to mosparo.');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'An error occurred in the connection to mosparo.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->storeRulePackage(404, '{"refreshInterval":60}', 'b037fdeafa4b5e179b3fddb84280a23c6a71c6b692eceef6c0a205a5a4f6bc16');
    }

    public function testBatchUpdateRulePackageSuccessful()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $tasks = [
            ['type' => 'update_rule_package'],
        ];
        $requestData = [
            'tasks' => $tasks,
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'errors' => [],
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->batchUpdateRulePackage(1, $tasks);

        // Check the result
        $this->assertInstanceOf(RulePackageBatchResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertTrue($result->isSuccessful());
        $this->assertIsArray($result->getErrors());
        $this->assertEmpty($result->getErrors());

        $sentRequestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($requestData, $sentRequestData);
    }

    public function testBatchUpdateRulePackageSuccessfulWithErrors()
    {
        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $tasks = [
            ['type' => 'update_rule_package'],
        ];
        $requestData = [
            'tasks' => $tasks,
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'result' => true,
            'errors' => ['Rule item 404 not found.'],
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $result = $apiClient->batchUpdateRulePackage(1, $tasks);

        // Check the result
        $this->assertInstanceOf(RulePackageBatchResult::class, $result);
        $this->assertCount(1, $this->history);
        $this->assertTrue($result->isSuccessful());
        $this->assertIsArray($result->getErrors());
        $this->assertEquals(['Rule item 404 not found.'], $result->getErrors());

        $sentRequestData = json_decode((string) $this->history[0]['request']->getBody(), true);

        $this->assertEquals($requestData, $sentRequestData);
    }

    public function testBatchUpdateRulePackageReturnsError()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('An error occurred in the connection to mosparo.');

        $publicKey = 'testPublicKey';
        $privateKey = 'testPrivateKey';
        $tasks = [
            ['type' => 'update_rule_package'],
        ];

        // Set the response
        $this->handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'error' => true,
            'errorMessage' => 'An error occurred in the connection to mosparo.',
        ])));

        // Start the test
        $apiClient = new Client('http://test.local', $publicKey, $privateKey, new \GuzzleHttp\Client(['handler' => $this->handlerStack]));

        $apiClient->batchUpdateRulePackage(1, $tasks);
    }
}
