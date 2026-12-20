<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Tests;

use Avatcado\Client;
use Avatcado\Exception\AuthenticationException;
use Avatcado\Exception\NetworkException;
use Avatcado\Exception\RateLimitException;
use Avatcado\Exception\UpstreamException;
use Avatcado\Laravel\Facades\Avatcado;
use Avatcado\Laravel\Rules\EoriFormat;
use Avatcado\Laravel\Rules\RegisteredEori;
use Avatcado\Laravel\Rules\RegisteredVat;
use Avatcado\Laravel\Rules\VatFormat;
use Avatcado\Laravel\UnconfirmedRegistration;
use Avatcado\RegistrationStatus;
use Avatcado\Testing\FakeTransport;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidationTest extends TestCase
{
    private Application $app;
    private Factory $validation;

    protected function setUp(): void
    {
        $this->app = exampleApplication(['api_key' => '']);
        $this->validation = $this->app->make('validator');
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Application::setInstance(null);
    }

    private function check(mixed $value, object $rule): array
    {
        $validation = $this->validation->make(['tax' => $value], ['tax' => ['bail', 'required', $rule]]);
        return $validation->errors()->all();
    }

    public function testLocalFormatDoesNotResolveAClientOrClaimRegistration(): void
    {
        self::assertSame([], $this->check('DE000000000', new VatFormat()));
        self::assertSame([], $this->check('ABN 51 824 753 556', new VatFormat()));
        self::assertSame([], $this->check('NL111111111', new EoriFormat()));
        self::assertStringContainsString('format', $this->check('DE123', new VatFormat())[0]);
        self::assertStringContainsString('supported', $this->check('ZZ123', new VatFormat())[0]);
        self::assertStringContainsString('format', $this->check('GB123', new EoriFormat())[0]);
        self::assertStringContainsString('format', $this->check(['DE111111111'], new VatFormat())[0]);
        self::assertFalse($this->app->resolved(\Avatcado\Client::class));
    }

    public function testOptInRuleChecksFormatBeforeSendingAndPreservesFlags(): void
    {
        $fake = (new FakeTransport())
            ->respond(200, self::answer())
            ->respond(200, self::answer('DE000000000', false));
        $client = new Client('avat_live_fixture', $fake);
        $rule = new RegisteredVat($client, requesterVatNumber: 'NL111111111B01', cache: false);
        self::assertNotEmpty($this->check('DE123', $rule));
        self::assertCount(0, $fake->requests());
        self::assertSame([], $this->check('DE111111111', $rule));
        self::assertStringContainsString('registered', $this->check('DE000000000', $rule)[0]);
        self::assertStringEndsWith(
            '?vat_number=DE111111111&requester_vat_number=NL111111111B01&cache=false',
            $fake->requests()[0]->url,
        );
        $fake->assertDone();
    }

    public function testRemoteEoriHasIndependentMetadataAndCompanyIsOptional(): void
    {
        $fake = (new FakeTransport())->respond(200, [
            'data' => [
                'eori_number' => 'NL111111111',
                'valid' => true,
                'country_code' => 'NL',
                'requested_at' => '2026',
            ],
            'meta' => ['request_id' => 'offline', 'source_status' => 'live', 'source' => 'ec_eos',
                'stale' => false, 'cached' => false],
        ]);
        $this->app->instance(Client::class, new Client('avat_live_fixture', $fake));
        self::assertSame([], $this->check('NL111111111', $this->app->make(RegisteredEori::class)));
        self::assertStringContainsString('/eori/validate?', $fake->requests()[0]->url);
    }

    public function testMalformedServerResultRemainsDistinctFromRegistrationStatus(): void
    {
        $fake = Avatcado::fake()->error(422, 'invalid_vat_format');
        $rule = $this->app->make(RegisteredVat::class);
        self::assertStringContainsString('format', $this->check('DE111111111', $rule)[0]);
        $fake->assertDone();
    }

    public function testRequestConfigurationProblemsAreNotCustomerFailures(): void
    {
        Avatcado::fake()->error(400, 'invalid_requester');
        $this->expectException(\Avatcado\Exception\ValidationException::class);
        $this->check('DE111111111', $this->app->make(RegisteredVat::class));
    }

    public static function outages(): iterable
    {
        yield [503, UpstreamException::class];
        yield [429, RateLimitException::class];
        yield [401, AuthenticationException::class];
        yield [0, NetworkException::class];
    }

    #[DataProvider('outages')]
    public function testNoFailureBecomesARegistrationDecision(int $status, string $expected): void
    {
        $http = Avatcado::fake();
        $status === 0 ? $http->fail() : $http->error($status, 'unavailable');
        try {
            $this->check('DE111111111', $this->app->make(RegisteredVat::class));
            self::fail('A failed check cannot pass validation.');
        } catch (\Avatcado\Exception\AvatcadoException $error) {
            self::assertInstanceOf($expected, $error);
            self::assertStringNotContainsString('DE111111111', (string) $error);
        }
    }

    private static function answer(string $number = 'DE111111111', bool $valid = true, array $meta = []): array
    {
        return [
            'data' => [
                'vat_number' => $number, 'valid' => $valid, 'country_code' => 'DE', 'requested_at' => '2026',
            ],
            'meta' => $meta + [
                'request_id' => 'offline', 'source' => 'vies', 'source_status' => 'live',
                'cached' => false, 'stale' => false,
            ],
        ];
    }

    public function testSimulationCannotApproveOrRejectRegistration(): void
    {
        foreach ([true, false] as $valid) {
            $fake = Avatcado::fake()->vat('DE111111111', $valid);
            try {
                $this->check('DE111111111', $this->app->make(RegisteredVat::class));
                self::fail('A simulated registration cannot become a real decision.');
            } catch (UnconfirmedRegistration $error) {
                self::assertSame(RegistrationStatus::Simulated, $error->status);
                self::assertStringNotContainsString('DE111111111', (string) $error);
            }
            $fake->assertDone();
        }
    }

    public static function uncertain(): iterable
    {
        yield 'stale negative' => [self::answer(valid: false, meta: ['stale' => true])];
        yield 'fallback' => [self::answer(meta: ['source_status' => 'fallback'])];
        yield 'wrong registry' => [self::answer(meta: ['source' => 'ec_eos'])];
        yield 'wrong number' => [self::answer('DE222222222')];
        $cached = ['source_status' => 'cached', 'cached' => true, 'cached_at' => '2026-01-15T12:00:00Z'];
        yield 'requester disables default cache' => [self::answer(meta: $cached)];
        yield 'EORI number mismatch' => [[
            'data' => [
                'eori_number' => 'DE222222222', 'country_code' => 'DE', 'valid' => true, 'requested_at' => '2026',
            ],
            'meta' => self::answer(meta: ['source' => 'ec_eos'])['meta'],
        ], true];
    }

    #[DataProvider('uncertain')]
    public function testUncertainEvidenceRequiresReview(array $answer, bool $eori = false): void
    {
        $client = new Client('avat_live_fixture', (new FakeTransport())->respond(200, $answer));
        $rule = $eori ? new RegisteredEori($client) : new RegisteredVat($client, requesterVatNumber: 'NL111111111B01');
        try {
            $this->check('DE111111111', $rule);
            self::fail('A mismatched or uncertain response cannot prove registration.');
        } catch (UnconfirmedRegistration $error) {
            self::assertSame(RegistrationStatus::Review, $error->status);
        }
    }

    public static function ambiguousErrors(): iterable
    {
        yield 'requester also supplied' => [422, 'invalid_vat_format', 'bad'];
        yield 'different operation' => [422, 'invalid_eori_format', null];
        yield 'unrelated status' => [400, 'invalid_vat_format', null];
    }

    #[DataProvider('ambiguousErrors')]
    public function testAmbiguousErrorsCannotRejectACustomer(int $status, string $code, ?string $requester): void
    {
        Avatcado::fake()->error($status, $code);
        $this->expectException(\Avatcado\Exception\ValidationException::class);
        $this->check('DE111111111', new RegisteredVat(Avatcado::client(), $requester));
    }
}
