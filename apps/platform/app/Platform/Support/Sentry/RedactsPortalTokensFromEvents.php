<?php

declare(strict_types=1);

namespace App\Platform\Support\Sentry;

use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\Integration\IntegrationInterface;
use Sentry\State\Scope;

use function is_string;
use function preg_replace;

/**
 * Keep client portal magic-link tokens out of error reports.
 *
 * `send_default_pii` being off does not help here: Sentry treats the request
 * URL as non-personal and records it either way. The portal exchange route
 * carries the grant token in the path (`/portal/access/{token}`), so any
 * exception on that route would ship a live credential to a third party —
 * one that stays valid until the grant expires, up to 90 days later.
 *
 * The same value also reaches `transaction`, breadcrumbs, and — once tracing is
 * on — the trace context and span data, so every one of those is rewritten.
 */
final class RedactsPortalTokensFromEvents implements IntegrationInterface
{
    private const string TokenPathPattern = '#(/portal/access/)[A-Za-z0-9]+#';

    private const string Replacement = '$1[redacted]';

    public static function redact(Event $event): Event
    {
        // The whole request, not just its URL: a Referer header repeats it.
        $event->setRequest(self::scrubAll($event->getRequest()));

        $transaction = $event->getTransaction();

        if ($transaction !== null) {
            $event->setTransaction(self::scrub($transaction));
        }

        // sentry-laravel records the request path as `url` on the root span,
        // which a transaction event carries as its `trace` context.
        foreach ($event->getContexts() as $name => $context) {
            $event->setContext($name, self::scrubAll($context));
        }

        foreach ($event->getSpans() as $span) {
            $description = $span->getDescription();

            if ($description !== null) {
                $span->setDescription(self::scrub($description));
            }

            $span->setData(self::scrubAll($span->getData()));
        }

        // Breadcrumb::withMetadata() returns a clone, so the rewritten ones have
        // to be put back on the event rather than mutated in place.
        $event->setBreadcrumb(array_map(
            static function (Breadcrumb $breadcrumb): Breadcrumb {
                foreach (self::scrubAll($breadcrumb->getMetadata()) as $name => $value) {
                    $breadcrumb = $breadcrumb->withMetadata($name, $value);
                }

                return $breadcrumb;
            },
            $event->getBreadcrumbs(),
        ));

        return $event;
    }

    public function setupOnce(): void
    {
        Scope::addGlobalEventProcessor(self::redact(...));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function scrubAll(array $values): array
    {
        array_walk_recursive($values, static function (mixed &$value): void {
            if (is_string($value)) {
                $value = self::scrub($value);
            }
        });

        return $values;
    }

    private static function scrub(string $value): string
    {
        return (string) preg_replace(self::TokenPathPattern, self::Replacement, $value);
    }
}
