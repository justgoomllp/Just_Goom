<?php

namespace App\Support;

use Closure;
use Egulias\EmailValidator\EmailLexer;
use Egulias\EmailValidator\Result\Reason\UnableToGetDNSRecord;
use Egulias\EmailValidator\Validation\DNSCheckValidation;
use Illuminate\Support\Facades\Log;

/**
 * Stricter email check for places where an address is saved. Laravel's "email" rule
 * accepts any ending (name@gmail.commmm), so the domain ending must also be a real one.
 *
 * public/assets/js/email-check.js does the same check in the browser; both use the
 * official IANA list (resources/data/email-tlds.php). Update them together.
 */
class EmailAddress
{
    /** @var array<string, int>|null */
    private static ?array $endings = null;

    /** @var array<string, bool> Domains already looked up in this request. */
    private static array $domains = [];

    /**
     * Validation rules: strict format, no look-alike characters, a real domain ending,
     * and a domain that exists and can receive email. Put "unique" after these.
     *
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return [
            'bail',
            'string',
            'max:254',
            // The look-alike (spoof) check needs PHP's intl extension.
            extension_loaded('intl') ? 'email:strict,filter,spoof' : 'email:strict,filter',
            'lowercase',
            function (string $attribute, mixed $value, Closure $fail): void {
                $error = self::error((string) $value);
                if ($error === null && ! self::domainReceivesEmail((string) $value)) {
                    $error = 'This email domain does not exist or cannot receive emails. Please check the address.';
                }
                if ($error !== null) {
                    $fail($error);
                }
            },
        ];
    }

    /**
     * Same lookup as Laravel's "email:dns" rule, except that when the lookup itself
     * fails (DNS server down) the address is accepted, so sign-ups do not stop.
     */
    private static function domainReceivesEmail(string $email): bool
    {
        if (! extension_loaded('intl')) {
            return true;
        }

        $domain = substr((string) strrchr($email, '@'), 1);

        return self::$domains[$domain] ??= (function () use ($email, $domain): bool {
            $check = new DNSCheckValidation;
            if ($check->isValid($email, new EmailLexer)) {
                return true;
            }

            if ($check->getError()?->reason() instanceof UnableToGetDNSRecord) {
                Log::warning('Email domain lookup failed; address accepted without it.', ['domain' => $domain]);

                return true;
            }

            return false;
        })();
    }

    public static function error(string $email): ?string
    {
        $email = strtolower(trim($email));
        if (! preg_match('/^[^\s@]+@([^\s@]+)\.([^\s@.]+)$/', $email, $parts)) {
            return null; // Format errors are reported by the "email" rule.
        }

        [, $name, $ending] = $parts;

        if ($name === 'gmail' && $ending !== 'com') {
            return 'Gmail addresses must end with @gmail.com.';
        }

        self::$endings ??= array_flip(require resource_path('data/email-tlds.php'));

        return isset(self::$endings[$ending])
            ? null
            : 'Enter a valid email address. ".'.$ending.'" is not a valid domain ending.';
    }
}
