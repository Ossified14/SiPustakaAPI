<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_and_view_books(): void
    {
        $book = Book::factory()->create(['judul' => 'Algoritma Pemrograman']);

        $this->getJson('/api/books')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Algoritma Pemrograman');

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $book->id);
    }

    public function test_unauthenticated_user_cannot_create_update_or_delete_books(): void
    {
        $book = Book::factory()->create();

        $this->postJson('/api/books', [])->assertUnauthorized();
        $this->putJson("/api/books/{$book->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/books/{$book->id}")->assertUnauthorized();
    }

    public function test_store_book_validates_fields_and_rejects_non_integer_stok_and_invalid_cover(): void
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/books', [
            'judul' => 'Struktur Data',
            'penulis' => 'Rinaldi Munir',
            'penerbit' => 'Informatika',
            'tahun_terbit' => 'bukan-angka',
            'stok' => 'sepuluh',
            'cover' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['tahun_terbit', 'stok', 'cover']);

        $this->postJson('/api/books', [
            'judul' => 'Struktur Data',
            'penulis' => 'Rinaldi Munir',
            'penerbit' => 'Informatika',
            'tahun_terbit' => 2024,
            'stok' => 3,
            'cover' => UploadedFile::fake()->image('oversize.jpg')->size(2049),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cover']);
    }

    public function test_authenticated_user_can_store_book_with_private_cover_and_public_can_stream_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $cover = UploadedFile::fake()->image('cover.jpg');

        $response = $this->post('/api/books', [
            'judul' => 'Pemrograman Laravel',
            'penulis' => 'Taylor Otwell',
            'penerbit' => 'Laravel Press',
            'tahun_terbit' => 2025,
            'stok' => 5,
            'cover' => $cover,
        ], ['Accept' => 'application/json']);

        $response->assertCreated();

        $book = Book::firstOrFail();
        $this->assertNotNull($book->cover);
        Storage::disk('local')->assertExists('covers/'.$book->cover);
        Storage::disk('public')->assertMissing('covers/'.$book->cover);

        $this->get("/api/books/{$book->id}/cover")
            ->assertOk();
    }

    public function test_updating_book_replaces_old_cover_in_private_storage(): void
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $oldCover = UploadedFile::fake()->image('old.png');
        $oldFilename = $oldCover->hashName();
        $oldCover->storeAs('covers', $oldFilename, 'local');

        $book = Book::factory()->create(['cover' => $oldFilename]);

        $newCover = UploadedFile::fake()->image('new.jpg');

        $response = $this->post("/api/books/{$book->id}", [
            '_method' => 'PUT',
            'judul' => 'Judul Baru',
            'penulis' => 'Penulis Baru',
            'penerbit' => 'Penerbit Baru',
            'tahun_terbit' => 2026,
            'stok' => 12,
            'cover' => $newCover,
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.judul', 'Judul Baru');

        $book->refresh();
        Storage::disk('local')->assertMissing('covers/'.$oldFilename);
        Storage::disk('local')->assertExists('covers/'.$book->cover);
    }

    public function test_deleting_book_also_deletes_cover_from_private_storage(): void
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $cover = UploadedFile::fake()->image('cover.jpg');
        $filename = $cover->hashName();
        $cover->storeAs('covers', $filename, 'local');

        $book = Book::factory()->create(['cover' => $filename]);

        $this->deleteJson("/api/books/{$book->id}")
            ->assertOk();

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('local')->assertMissing('covers/'.$filename);
    }

    public function test_show_cover_returns_404_when_book_has_no_cover(): void
    {
        $book = Book::factory()->create(['cover' => null]);

        $this->getJson("/api/books/{$book->id}/cover")
            ->assertNotFound();
    }
}
