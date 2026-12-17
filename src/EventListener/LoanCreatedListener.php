<?php 

namespace App\EventListener;

use App\Event\LoanCreatedEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
class LoanCreatedListener
{
    public function __construct(private LoggerInterface $logger) {}

    public function __invoke(LoanCreatedEvent $event): void
    {
        $loan = $event->getLoan();
        $this->logger->info('Loan created', [
            'loan_id' => $loan->getId(),
            'user'    => $loan->getUser()->getEmail(),
            'book'    => $loan->getBook()->getTitle(),
            'loan_date' => $loan->getLoanDate()->format('Y-m-d H:i:s'),
        ]);
    }
}