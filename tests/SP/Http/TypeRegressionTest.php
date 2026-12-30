<?php

declare(strict_types=1);

namespace SP\Tests\Http;

use DI\Container;
use Klein\Request as KleinRequest;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use SP\Bootstrap;
use SP\DataModel\CustomFieldDefinitionData;
use SP\DataModel\ItemPreset\SessionTimeout;
use SP\Http\Request;
use SP\Util\Filter;

/**
 * Tests for values that had the wrong type or lost characters after the strict types refactor.
 */
#[Group('unit')]
class TypeRegressionTest extends TestCase
{
    private function request(array $post): Request
    {
        return new Request(new KleinRequest([], $post, [], ['REQUEST_METHOD' => 'POST', 'SERVER_PORT' => '443']));
    }

    public function testRawSecretKeepsEachCharacter(): void
    {
        // The value is not RSA data, thus the decrypt step fails and the request value is the result.
        $container = new Container();

        (new ReflectionProperty(Bootstrap::class, 'container'))->setValue(null, $container);

        $request = $this->request(['password' => ' pa<ss1> ']);

        try {
            $this->assertSame(' pa<ss1> ', $request->analyzeEncrypted('password'));
            $this->assertSame('', $request->analyzeEncrypted('missing'));
            $this->assertSame('', $this->request(['password' => ['x']])->analyzeEncrypted('password'));
        } finally {
            // The RSA service makes a key pair on its first use. Remove it.
            @unlink(CONFIG_PATH . DIRECTORY_SEPARATOR . 'key.pem');
            @unlink(CONFIG_PATH . DIRECTORY_SEPARATOR . 'pubkey.pem');
        }
    }

    public function testLegacySecretFallback(): void
    {
        $storedFromCleaned = fn(string $pass): bool => $pass === 'pa';
        $storedFromRaw = fn(string $pass): bool => $pass === 'pa<ss1';

        // A hash from before 4.1.0 matches only the cleaned form.
        $this->assertSame('pa', Filter::resolveLegacySecret('pa<ss1', $storedFromCleaned));
        // A new hash matches the password as typed.
        $this->assertSame('pa<ss1', Filter::resolveLegacySecret('pa<ss1', $storedFromRaw));
        // A wrong password stays as typed.
        $this->assertSame('wrong<x', Filter::resolveLegacySecret('wrong<x', $storedFromCleaned));
    }

    public function testForwardedHeadersFromUnknownClientAreIgnored(): void
    {
        $request = new Request(new KleinRequest([], [], [], [
            'REQUEST_METHOD' => 'GET',
            'REMOTE_ADDR' => '203.0.113.7',
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4',
            'HTTP_FORWARDED' => 'for=1.2.3.4;proto=https;host=evil;',
            'HTTP_X_FORWARDED_HOST' => 'evil',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]));

        $this->assertNull($request->getForwardedFor());
        $this->assertNull($request->getForwardedData());
        $this->assertNull($request->getXForwardedData());
    }

    public function testServerPortStringSetsHttps(): void
    {
        $this->assertTrue($this->request([])->isHttps());
    }

    public function testSessionTimeoutAcceptsCidr(): void
    {
        $sessionTimeout = new SessionTimeout('192.168.1.0/24', 3600);

        $this->assertSame('192.168.1.0', $sessionTimeout->getAddress());
        $this->assertSame('255.255.255.0', $sessionTimeout->getMask());
    }

    public function testCustomFieldEncryptedFlagFromBool(): void
    {
        $data = new CustomFieldDefinitionData();
        $data->setIsEncrypted((int) true);

        $this->assertSame(1, $data->getisEncrypted());
    }
}
