<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Tests;

use PHPUnit\Framework\TestCase;

final class CheckoutTest extends TestCase
{
    public function testTestKeyCannotRegisterACustomer(): void
    {
        require_once dirname(__DIR__) . '/examples/CheckoutController.php';
        $app = exampleApplication();
        \Avatcado\Laravel\Facades\Avatcado::fake()->vat('DE111111111');
        $controller = $app->make(\Avatcado\Example\CheckoutController::class);
        $request = \Illuminate\Http\Request::create('/checkout', 'POST', ['vat' => 'DE111111111']);
        $response = $controller($request);
        self::assertSame(409, $response->getStatusCode());
        self::assertSame('simulated', $response->getData()->status);
    }

    public function testServerSideFormatProblemRemainsAFormatProblem(): void
    {
        require_once dirname(__DIR__) . '/examples/CheckoutController.php';
        $app = exampleApplication();
        \Avatcado\Laravel\Facades\Avatcado::fake()->error(422, 'invalid_vat_format');
        $controller = $app->make(\Avatcado\Example\CheckoutController::class);
        $request = \Illuminate\Http\Request::create('/checkout', 'POST', ['vat' => 'DE111111111']);
        self::assertSame('format', $controller($request)->getData()->status);
    }

    public function testTheStandaloneApplication(): void
    {
        $this->expectOutputString(
            "200 registered\n422 unregistered\n422 format\n503 pending\n409 review\n409 simulated\n",
        );
        require dirname(__DIR__) . '/examples/demo.php';
    }
}
