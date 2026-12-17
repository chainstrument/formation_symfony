<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use App\Entity\Book;
use App\Entity\Loan;
use App\Entity\User;
use App\Loan\LoanManager;
use App\Repository\LoanRepository;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class LoanController extends AbstractController
{
    #[Route('/loan', name: 'app_loan')]
    #[IsGranted('ROLE_USER')]
    public function index(LoanRepository $loanRepository, #[CurrentUser] User $user): Response
    {
        $loans = $loanRepository->findByUser($user);

        return $this->render('loan/index.html.twig', [
            'controller_name' => 'LoanController',
            'loans' => $loans,
        ]);
    }

    #[Route('/loan/new/{id}', name: 'app_loan_new', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Book $book, #[CurrentUser] User $user, LoanManager $loanManager): Response
    {
        try {
            $loan = $loanManager->createLoan($user, $book);

            $this->addFlash('success', sprintf(
                'You borrowed "%s". Please return it by %s.',
                $book->getTitle(),
                $loan->getDueDate()->format('Y-m-d'),
            ));
        } catch (\LogicException $e) {
            // Règle métier refusée par le LoanManager (ex : livre indisponible)
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_book_show', ['id' => $book->getId()]);
        }

        return $this->redirectToRoute('app_loan');
    }

    #[Route('/loan/{id}/return', name: 'app_loan_return', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function return(Loan $loan, #[CurrentUser] User $user, LoanManager $loanManager): Response
    {
       

        try {
            $loanManager->returnLoan($loan);

            $this->addFlash('success', sprintf('You returned "%s". Thank you!', $loan->getBook()?->getTitle()));
        } catch (\LogicException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_loan');
    }
}
