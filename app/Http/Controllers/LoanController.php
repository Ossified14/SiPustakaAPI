<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    /**
     * Display loans (all for admin, own loans for regular users).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $loans = Loan::with(['book', 'user'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->get();

        return response()->json([
            'data' => $loans,
        ]);
    }

    /**
     * Store a newly created loan for the authenticated user.
     */
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        if (($data['status'] ?? 'Dipinjam') === 'Dikembalikan' && empty($data['tanggal_kembali'])) {
            $data['tanggal_kembali'] = now()->toDateString();
        }

        $loan = Loan::create($data)->load(['book', 'user']);

        return response()->json([
            'message' => 'Loan created successfully.',
            'data' => $loan,
        ], 201);
    }

    /**
     * Display the specified loan if authorized.
     */
    public function show(Loan $loan): JsonResponse
    {
        Gate::authorize('view', $loan);

        $loan->load(['book', 'user']);

        return response()->json([
            'data' => $loan,
        ]);
    }

    /**
     * Update the specified loan if authorized.
     */
    public function update(UpdateLoanRequest $request, Loan $loan): JsonResponse
    {
        Gate::authorize('update', $loan);

        $data = $request->validated();

        if (($data['status'] ?? $loan->status) === 'Dikembalikan') {
            $hasIncomingReturnDate = ! empty($data['tanggal_kembali']);
            $isClearingReturnDate = array_key_exists('tanggal_kembali', $data) && $data['tanggal_kembali'] === null;

            if (! $hasIncomingReturnDate && ($loan->tanggal_kembali === null || $isClearingReturnDate)) {
                $data['tanggal_kembali'] = now()->toDateString();
            }
        }

        $loan->update($data);

        return response()->json([
            'message' => 'Loan updated successfully.',
            'data' => $loan->fresh(['book', 'user']),
        ]);
    }

    /**
     * Remove the specified loan if authorized.
     */
    public function destroy(Loan $loan): JsonResponse
    {
        Gate::authorize('delete', $loan);

        $loan->delete();

        return response()->json([
            'message' => 'Loan deleted successfully.',
        ]);
    }
}
