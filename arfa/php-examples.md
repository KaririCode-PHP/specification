# PHP attribute examples for ARFA 1.3

Implementation notes for the [February 2026 text](ARFA-1.3-SPECIFICATION.md)
by Walmir Silva. Adapted from its user and notification examples under
[CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). These examples
use PHP 8.4 promoted properties and aliases supported by KaririCode.
The original processor lists describe intent. Passing a named processors
argument to the current attributes does not register those rules.

## Profile preparation

Use the sanitizer on the typed fields, validate the cleaned copy and
transform a valid date to an ISO 8601 string. Credentials belong to a
separate identity operation. Attributes alone do not execute processors
when PHP constructs an object.

```php
namespace Example\Profile;

use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Transformer\Attribute\Transform;
use KaririCode\Validator\Attribute\Validate;

final readonly class CreateUserDPO
{
    public function __construct(
        #[Sanitize('trim', 'strip_tags')]
        #[Validate('required', ['length', ['min' => 2, 'max' => 100]])]
        public string $name,
        #[Sanitize('trim')]
        #[Validate('required', 'email')]
        public string $email,
        #[Validate('required', ['date_format', ['format' => 'Y-m-d']])]
        #[Transform(['date_to_iso8601', ['from' => 'Y-m-d', 'timezone' => 'UTC']])]
        public string $birthDate,
    ) {}
}
```

## Notification preparation

Trim the fields before validation. The channel allowlist is a field
constraint. The caller must still authorize the tenant independently.

```php
namespace Example\Notification;

use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Validator\Attribute\Validate;

final readonly class CreateNotificationDPO
{
    public function __construct(
        #[Sanitize('trim')]
        #[Validate('required', 'uuid')]
        public string $tenantId,
        #[Sanitize('trim')]
        #[Validate('required', ['choice', ['choices' => ['email', 'sms', 'push', 'whatsapp']]])]
        public string $channel,
        #[Sanitize('trim', 'strip_tags')]
        #[Validate('required', ['length', ['min' => 1, 'max' => 500]])]
        public string $to,
        #[Validate('required', 'json')]
        public string $payload,
    ) {}
}
```

The [executable checks](../proposals/fluency/attributes-test.php)
exercise both declarations against the pinned libraries. Follow the
[lab setup](../proposals/fluency/evidence.md#reproduction) to repeat them.
