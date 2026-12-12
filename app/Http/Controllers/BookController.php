<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    private const COVER_DISK = 'local';

    private const COVER_DIRECTORY = 'covers';

    /**
     * Display a listing of all books (public).
     */
    public function index(): JsonResponse
    {
        $books = Book::query()->latest()->get();

        return response()->json([
            'data' => $books,
        ]);
    }

    /**
     * Store a newly created book in storage.
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            $filename = $request->file('cover')->hashName();
            $request->file('cover')->storeAs(self::COVER_DIRECTORY, $filename, self::COVER_DISK);
            $data['cover'] = $filename;
        }

        $book = Book::create($data);

        return response()->json([
            'message' => 'Book created successfully.',
            'data' => $book,
        ], 201);
    }

    /**
     * Display the specified book (public).
     */
    public function show(Book $book): JsonResponse
    {
        return response()->json([
            'data' => $book,
        ]);
    }

    /**
     * Update the specified book in storage.
     */
    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            $this->deleteCoverFile($book->cover);

            $filename = $request->file('cover')->hashName();
            $request->file('cover')->storeAs(self::COVER_DIRECTORY, $filename, self::COVER_DISK);
            $data['cover'] = $filename;
        } else {
            unset($data['cover']);
        }

        $book->update($data);

        return response()->json([
            'message' => 'Book updated successfully.',
            'data' => $book->fresh(),
        ]);
    }

    /**
     * Remove the specified book and its cover file from storage.
     */
    public function destroy(Book $book): JsonResponse
    {
        $this->deleteCoverFile($book->cover);
        $book->delete();

        return response()->json([
            'message' => 'Book deleted successfully.',
        ]);
    }

    /**
     * Stream the book cover image from private storage (public).
     */
    public function showCover(Book $book): StreamedResponse|JsonResponse
    {
        if (! $book->cover) {
            return response()->json([
                'message' => 'Cover not found.',
            ], 404);
        }

        $path = self::COVER_DIRECTORY.'/'.$book->cover;

        if (! Storage::disk(self::COVER_DISK)->exists($path)) {
            return response()->json([
                'message' => 'Cover not found.',
            ], 404);
        }

        return Storage::disk(self::COVER_DISK)->response($path);
    }

    /**
     * Delete a cover file from private storage if it exists.
     */
    private function deleteCoverFile(?string $filename): void
    {
        if (! $filename) {
            return;
        }

        $path = self::COVER_DIRECTORY.'/'.$filename;

        if (Storage::disk(self::COVER_DISK)->exists($path)) {
            Storage::disk(self::COVER_DISK)->delete($path);
        }
    }
}
