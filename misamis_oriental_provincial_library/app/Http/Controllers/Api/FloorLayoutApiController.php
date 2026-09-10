<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse; // Add this line
use App\Models\Book;

class FloorLayoutApiController extends Controller
{
    public function show(Book $book): JsonResponse
    {
        $book->load('section.shelf');

        if (!$book->section || !$book->section->shelf) {
            return response()->json(['message' => 'This book is not currently assigned to a shelf.'], 404);
        }

        return response()->json([
            'floor_layout_id' => $book->section->shelf->floor_layout_id,
            'shelf_id'        => $book->section->shelf->id,
            'section_id'      => $book->section->id,
        ]);
    }
}