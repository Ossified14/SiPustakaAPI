<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_loan_endpoints(): void
    {
        $loan = Loan::factory()->create();

        $this->getJson('/api/loans')->assertUnauthorized();
        $this->getJson("/api/loans/{$loan->id}")->assertUnauthorized();
        $this->postJson('/api/loans', [])->assertUnauthorized();
        $this->putJson("/api/loans/{$loan->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/loans/{$loan->id}")->assertUnauthorized();
    }

    public function test_admin_sees_all_loans_while_user_sees_only_own_loans(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Loan::factory()->for($userA)->create();
        Loan::factory()->for($userB)->create();

        Sanctum::actingAs($userA);
        $this->getJson('/api/loans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_id', $userA->id);

        Sanctum::actingAs($admin);
        $this->getJson('/api/loans')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_store_loan_uses_authenticated_user_id_and_validates_input(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/loans', [
            'book_id' => 9999,
            'tanggal_pinjam' => 'not-a-date',
            'status' => 'Hilang',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id', 'tanggal_pinjam', 'status']);

        $response = $this->postJson('/api/loans', [
            'book_id' => $book->id,
            'user_id' => $otherUser->id,
            'tanggal_pinjam' => '2026-12-12',
            'status' => 'Dipinjam',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.book_id', $book->id)
            ->assertJsonPath('data.status', 'Dipinjam');
    }

    public function test_user_cannot_view_update_or_delete_another_users_loan(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $loan = Loan::factory()->for($owner)->create();

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/loans/{$loan->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Unauthorized');

        $this->putJson("/api/loans/{$loan->id}", ['status' => 'Dikembalikan'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Unauthorized');

        $this->deleteJson("/api/loans/{$loan->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Unauthorized');
    }

    public function test_returning_loan_auto_fills_tanggal_kembali_when_empty(): void
    {
        $owner = User::factory()->create();
        $loan = Loan::factory()->for($owner)->create([
            'status' => 'Dipinjam',
            'tanggal_kembali' => null,
        ]);

        Sanctum::actingAs($owner);

        $response = $this->putJson("/api/loans/{$loan->id}", [
            'status' => 'Dikembalikan',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'Dikembalikan')
            ->assertJsonPath('data.tanggal_kembali', now()->toDateString());
    }

    public function test_admin_can_view_update_and_delete_any_loan(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $loan = Loan::factory()->for($owner)->create([
            'status' => 'Dipinjam',
            'tanggal_kembali' => null,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson("/api/loans/{$loan->id}")->assertOk();

        $this->putJson("/api/loans/{$loan->id}", [
            'status' => 'Dikembalikan',
            'tanggal_kembali' => '2026-12-20',
        ])->assertOk()
            ->assertJsonPath('data.tanggal_kembali', '2026-12-20');

        $this->deleteJson("/api/loans/{$loan->id}")->assertOk();
        $this->assertDatabaseMissing('loans', ['id' => $loan->id]);
    }

    public function test_book_and_loan_eloquent_relationships_work(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $loan = Loan::factory()->for($user)->for($book)->create();

        $this->assertTrue($book->loans->contains($loan));
        $this->assertTrue($loan->book->is($book));
        $this->assertTrue($loan->user->is($user));
    }
}
