<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

use App\Search\BookSearchCriteria;
use App\Search\BookSortColumn;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public const BOOKS_PER_PAGE = 5;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

//    /**
//     * @return Book[] Returns an array of Book objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Book
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Livres avec leurs auteurs et genres chargés en une seule requête (évite le N+1).
     *
     * @return Book[]
     */
    public function findAllWithAuthorsAndGenres(): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('authors', 'genres')
            ->leftJoin('b.authors', 'authors')
            ->leftJoin('b.genres', 'genres')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paginator<Book>
     */
    public function search(BookSearchCriteria $criteria): Paginator
    {
        $qb = $this->createQueryBuilder('b')
            // Chargés avec les livres : évite le N+1 dans le template
            ->addSelect('authors', 'genres')
            ->leftJoin('b.authors', 'authors')
            ->leftJoin('b.genres', 'genres')
            // Jointure séparée pour le filtre : on garde tous les co-auteurs affichés
            
            ->orderBy('b.title', 'ASC');

        if ($criteria->q) {
            $qb->andWhere('b.title LIKE :q')->setParameter('q', '%' . $criteria->q . '%');
        }

        if ($criteria->author) {
            $qb->andWhere('authors.name LIKE :author')->setParameter('author', '%' . $criteria->author . '%');
        }
 

        if ($criteria->sort) {
       
            $direction = strtolower($criteria->direction) === 'desc' ? 'DESC' : 'ASC';
       
            if ($criteria->sort === BookSortColumn::Author) {
                $qb->orderBy('authors.name', $direction);
            } elseif ($criteria->sort === BookSortColumn::PublicationDate) {
                $qb->orderBy('b.publicationDate', $direction);
            } else {
                $qb->orderBy('b.title', $direction);
            }
        }

        if ($criteria->genre) {
            $qb->andWhere('genres.id = :genre')->setParameter('genre', $criteria->genre);
        }
 
        $page = max(1, $criteria->page);
        $qb->setFirstResult(($page - 1) * self::BOOKS_PER_PAGE)
            ->setMaxResults(self::BOOKS_PER_PAGE);

       
        return new Paginator($qb->getQuery());
    }
}
