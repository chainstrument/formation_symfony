<?php

namespace App\Controller;

use App\Entity\Book; 
use App\Repository\BookRepository;
use App\Repository\GenreRepository;
use App\Search\BookSearchCriteria;
use App\Search\BookSortColumn;
use App\Service\SearchService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/books')]
final class BookController extends AbstractController
{
    #[Route('', name: 'app_book_index', methods: ['GET'])]
    public function index( 
        BookRepository $bookRepository, 
    GenreRepository $genreRepository, 
    #[MapQueryString] BookSearchCriteria $criteria = new BookSearchCriteria()): Response
    {
     
        $books = $bookRepository->search($criteria);

        return $this->render('book/index.html.twig', [
            'books' => $books,
            // count() du Paginator = nombre total de résultats, toutes pages confondues
            'pages' => (int) ceil(count($books) / BookRepository::BOOKS_PER_PAGE),
            'genres' => $genreRepository->findAll(),
            'criteria' => $criteria,
            'sortColumns' => BookSortColumn::cases(),
        ]);
    }

    // Le EntityValueResolver charge le Book à partir de {id}, 404 automatique s'il n'existe pas
    #[Route('/{id}', name: 'app_book_show', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(Book $book): Response
    {
        return $this->render('book/show.html.twig', [
            'book' => $book,
        ]);
    }
 
}
