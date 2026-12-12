<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LoanPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Loan $loan): Response
    {
        return $this->ownsLoanOrIsAdmin($user, $loan);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Loan $loan): Response
    {
        return $this->ownsLoanOrIsAdmin($user, $loan);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Loan $loan): Response
    {
        return $this->ownsLoanOrIsAdmin($user, $loan);
    }

    /**
     * Determine whether the user owns the loan or is an administrator.
     */
    private function ownsLoanOrIsAdmin(User $user, Loan $loan): Response
    {
        return $loan->user_id === $user->id || $user->role === 'admin'
            ? Response::allow()
            : Response::deny('Unauthorized');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Loan $loan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Loan $loan): bool
    {
        return false;
    }
}
