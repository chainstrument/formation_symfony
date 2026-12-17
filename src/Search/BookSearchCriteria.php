<?php 

namespace App\Search;

use App\Search\BookSortColumn;

class BookSearchCriteria
{
    public function __construct(
        public ?string $q = null,
        public ?string $author = null,
        public ?int $genre = null, 
        public ?BookSortColumn $sort = null,
        public string $direction = 'asc',
        public int $page = 1,
    ) {
    }
}