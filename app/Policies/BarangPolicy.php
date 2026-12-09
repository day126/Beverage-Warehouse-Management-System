<?php

namespace App\Policies;

use App\Models\Barang;
use App\Models\User;

class BarangPolicy
{
    public function delete(User $user, Barang $barang): bool
    {
        return $user->hasRole([User::ROLE_MANAJER, User::ROLE_HEAD_BAR]);
    }
}
