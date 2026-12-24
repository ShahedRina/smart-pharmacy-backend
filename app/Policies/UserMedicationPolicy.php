<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserMedication;

class UserMedicationPolicy
{
    private function canManage(User $user, UserMedication $medication): bool
    {
        // Medication must belong to the authenticated account
        if ($medication->account_id != $user->id) {
            return false;
        }

        // Personal medication
        if ($medication->family_member_id === null) {
            return true;
        }

        // Family medication: caregiver must own the family member
        return $medication->familyMember()
            ->where('caregiver_id', $user->id)
            ->exists();
    }

    public function update(User $user, UserMedication $medication): bool
    {
        return $this->canManage($user, $medication);
    }

    public function delete(User $user, UserMedication $medication): bool
    {
        return $this->canManage($user, $medication);
    }

    public function refill(User $user, UserMedication $medication): bool
    {
        return $this->canManage($user, $medication);
    }

    public function logDose(User $user, UserMedication $medication): bool
{
    return $this->canManage($user, $medication);
}
public function viewAdherence(User $user, UserMedication $medication): bool
{
    return $this->canManage($user, $medication);
}
}
