<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItemCopy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrderAction
{
    public function execute(User $borrower, array $data): Order
    {
        return DB::transaction(function () use ($borrower, $data) {
            if ($this->hasUnpaidLateFees($borrower)) {
                throw ValidationException::withMessages([
                    'order' => [__('messages.unpaid_late_fee')],
                ]);
            }

            $branch = Branch::query()
                ->active()
                ->whereHas('library', fn ($query) => $query->active())
                ->with('borrowingSetting')
                ->lockForUpdate()
                ->find($data['branch_id']);

            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch_id' => [__('messages.branch_unavailable')],
                ]);
            }

            $settings = $branch->borrowingSetting;
            $order = Order::create([
                'library_id' => $branch->library_id,
                'branch_id' => $branch->id,
                'borrower_id' => $borrower->id,
                'status' => OrderStatus::Pending,
                'late_fee_per_day_snapshot' => $settings?->late_fee_per_day ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $book = Book::query()
                    ->active()
                    ->where('library_id', $branch->library_id)
                    ->find($item['book_id']);

                if (! $book) {
                    throw ValidationException::withMessages([
                        'items' => [__('messages.book_unavailable')],
                    ]);
                }

                $available = BookCopy::query()
                    ->where('book_id', $book->id)
                    ->where('branch_id', $branch->id)
                    ->where('status', BookCopyStatus::Available)
                    ->lockForUpdate()
                    ->count();

                if ($available < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => [__('messages.not_enough_copies')],
                    ]);
                }

                $order->items()->create([
                    'library_id' => $branch->library_id,
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'borrow_days' => $item['borrow_days'],
                    'borrowing_fee_per_book_snapshot' => $settings?->borrowing_fee_per_book ?? 0,
                    'deposit_amount_per_copy_snapshot' => $book->price,
                ]);
            }

            return $order->load(['items.book.translations', 'branch.translations']);
        });
    }

    public function hasUnpaidLateFees(User $borrower): bool
    {
        return OrderItemCopy::query()
            ->where('late_fee_status', 'unpaid')
            ->whereHas('orderItem.order', fn ($query) => $query->where('borrower_id', $borrower->id))
            ->exists();
    }
}
