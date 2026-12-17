<?php 

namespace App\Security;

enum BookPermission: string {
    case EDIT_DETAILS = 'book.edit_details';
    cASE CHANGE_AVAILABILITY = 'book.change_availability';
}