<?php

namespace App\Controller\Admin;

use App\Entity\Book;
use App\Entity\User;
use App\Form\BookType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\BookRepository;
use App\Security\BookPermission;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/books')]
class BookController extends AbstractController
{


    #[Route('', name: 'app_admin_book_index', methods: ['GET'])]
    public function index(BookRepository $bookRepository): Response
    {
        return $this->render('admin/book/index.html.twig', [
            'books' => $bookRepository->findAllWithAuthorsAndGenres(),
        ]);
    }



    #[Route('/new', name: 'app_admin_book_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_LIBRARIAN')]  
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $book = new Book();
        $canChangeAvailability = $this->isGranted(BookPermission::CHANGE_AVAILABILITY->value, $book);

        // Un livre créé par un non-libraire reste indisponible tant qu'un libraire ne l'a pas validé
        if (!$canChangeAvailability) {
            $book->setAvailable(false);
        }

        $form = $this->createForm(BookType::class, $book, [
            'can_change_availability' => $canChangeAvailability,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Le créateur devient propriétaire du livre (cf. BookVoter::canEditDetails)
            $user = $this->getUser();
            if ($user instanceof User) {
                $book->setAddedBy($user);
            }

            $em->persist($book);
            $em->flush();

            $this->addFlash('success', 'Book created.');

            return $this->redirectToRoute('app_admin_book_index');
        }

        return $this->render('admin/book/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_book_edit', methods: ['GET', 'POST'])]
    #[IsGranted(BookPermission::EDIT_DETAILS->value, subject: 'book')]  // propriétaire ou librarian
    public function edit(Request $request, Book $book, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(BookType::class, $book, [
            'can_change_availability' => $this->isGranted(BookPermission::CHANGE_AVAILABILITY->value, $book),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Entité déjà gérée par Doctrine : pas besoin de persist()
            $em->flush();

            $this->addFlash('success', 'Book updated.');

            return $this->redirectToRoute('app_admin_book_index');
        }

        return $this->render('admin/book/edit.html.twig', [
            'form' => $form,
            'book' => $book,
        ]);
    }
}
