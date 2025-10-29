<?php

namespace App\EventSubscriber;

use App\Service\CurrencyRateSynchronizer;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

final class CurrencyRateUpdateSubscriber implements EventSubscriberInterface
{
    private bool $updateAttempted = false;

    public function __construct(
        private readonly CurrencyRateSynchronizer $synchronizer,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if ($this->updateAttempted) {
            return;
        }

        if (!$event->isMainRequest()) {
            return;
        }

        if ('cli' === PHP_SAPI) {
            return;
        }

        $this->updateAttempted = true;

        if (!$this->synchronizer->needsRefresh()) {
            return;
        }

        try {
            $count = $this->synchronizer->sync();
            $this->logger?->info(sprintf('Currency rates refreshed (%d entries).', $count));
        } catch (Throwable $exception) {
            $this->logger?->error('Currency rates refresh failed: ' . $exception->getMessage(), [
                'exception' => $exception,
            ]);
        }
    }
}

