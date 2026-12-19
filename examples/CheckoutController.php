<?php

declare(strict_types=1);

namespace Avatcado\Example;

use Avatcado\Client;
use Avatcado\Exception\NetworkException;
use Avatcado\Exception\RateLimitException;
use Avatcado\Exception\UpstreamException;
use Avatcado\Exception\ValidationException;
use Avatcado\Laravel\Rules\VatFormat;
use Avatcado\RegistrationStatus;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class CheckoutController
{
    public function __construct(private Factory $validation, private Client $client)
    {
    }

    public function __invoke(#[\SensitiveParameter] Request $request): JsonResponse
    {
        $input = $request->only('vat');
        $local = $this->validation->make($input, ['vat' => ['bail', 'required', new VatFormat()]]);
        if ($local->fails()) {
            return new JsonResponse(['status' => 'format'], 422);
        }

        try {
            $result = $this->client->vat->validate($input['vat'], cache: false, fallback: false);
            $status = $this->client->registrationStatus($input['vat'], $result, allowCache: false);
            return new JsonResponse(['status' => $status->value], match ($status) {
                RegistrationStatus::Registered => 200,
                RegistrationStatus::Unregistered => 422,
                RegistrationStatus::Review, RegistrationStatus::Simulated => 409,
            });
        } catch (ValidationException $error) {
            if ($error->statusCode !== 422 || $error->errorCode !== 'invalid_vat_format') {
                throw $error;
            }
            return new JsonResponse(['status' => 'format'], 422);
        } catch (UpstreamException | NetworkException | RateLimitException) {
            return new JsonResponse(['status' => 'pending'], 503);
        }
    }
}
