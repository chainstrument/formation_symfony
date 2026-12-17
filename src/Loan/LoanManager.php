<?php 

namespace App\Loan;

use App\Entity\Book;
use App\Entity\Loan;
use App\Entity\User;
use App\Event\LoanCreatedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class LoanManager
{

    private const DEFAULT_LOAN_DURATION_DAYS = 14;

  
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly EventDispatcherInterface $eventsDispatcher)
    {
    }

    public function createLoan(User $user, Book $book): Loan
    {

    //Check availability of the book
        if (!$book->isAvailable()) {
            throw new \LogicException('This book is not available for loan.');
        }


        $loan = new Loan();
        $loan->setUser($user);
        $loan->setBook($book);
        $loan->setLoanDate(new \DateTimeImmutable());
        $loan->setDueDate((new \DateTimeImmutable())->modify('+' . self::DEFAULT_LOAN_DURATION_DAYS . ' days'));
        $loan->setStatus(LoanStatus::Active);
        

        $book->setAvailable(false);   // le livre n'est plus empruntable

        //Side effect : persist the loan and update the book's availability
        $this->entityManager->persist($loan);
        $this->entityManager->flush();

        $this->eventsDispatcher->dispatch(new LoanCreatedEvent($loan));

        return $loan;
    }

    public function returnLoan(Loan $loan): void
    {
        if (null !== $loan->getReturnDate()) {
            throw new \LogicException('This loan has already been returned.');
        }

        $loan->setStatus(LoanStatus::Returned);
        $loan->setReturnDate(new \DateTimeImmutable());
        
        $loan->getBook()->setAvailable(true); // le livre est de nouveau empruntable
 
        $this->entityManager->flush();
    }
}