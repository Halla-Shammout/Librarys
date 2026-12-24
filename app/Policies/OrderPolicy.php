<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->isBranchStaff()
            ? Response::allow()
            : Response::deny(__('messages.unauthorized'));
    }

    public function view(User $user, Order $order): Response
    {
        return $this->belongsToStaffBranch($user, $order);
    }

    public function approve(User $user, Order $order): Response
    {
        return $this->belongsToStaffBranch($user, $order);
    }

    public function reject(User $user, Order $order): Response
    {
        return $this->belongsToStaffBranch($user, $order);
    }

    public function generateBarcodes(User $user, Order $order): Response
    {
        if (! $user->isBranchStaff()) {
            return Response::deny(__('messages.unauthorized'));
        }

        return $this->belongsToStaffBranch($user, $order);
    }

    public function viewBarcodes(User $user, Order $order): Response
    {
        return $order->borrower_id === $user->id
            ? Response::allow()
            : Response::deny(__('messages.cannot_access_barcodes'));
    }

    private function belongsToStaffBranch(User $user, Order $order): Response
    {
        $branch = $user->staffBranch();

        return $branch
            && $order->branch_id === $branch->id
            && $order->library_id === $branch->library_id
            ? Response::allow()
            : Response::deny(__('messages.cannot_access_order'));
    }
}
