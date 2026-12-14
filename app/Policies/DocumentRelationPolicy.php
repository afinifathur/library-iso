<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\DocumentRelationProposal;
use App\Models\User;

class DocumentRelationPolicy
{
    public function viewOfficial(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director', 'admin', 'kabag', 'auditor', 'viewer']);
    }

    public function viewAnyProposal(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director', 'admin', 'kabag', 'auditor']);
    }

    public function viewProposal(User $user, DocumentRelationProposal $proposal): bool
    {
        if ($user->hasAnyRole(['mr', 'director', 'admin', 'auditor'])) {
            return true;
        }

        if ($user->hasRole('kabag')) {
            $deptIds = $user->accessibleDepartmentIds();
            $srcDept = $proposal->sourceDocument?->department_id;
            $tgtDept = $proposal->targetDocument?->department_id;

            return in_array($srcDept, $deptIds, true) || in_array($tgtDept, $deptIds, true);
        }

        return false;
    }

    public function createProposal(User $user, ?Document $sourceDocument = null): bool
    {
        if ($user->hasAnyRole(['mr', 'admin'])) {
            return true;
        }

        if ($user->hasRole('kabag')) {
            if ($sourceDocument === null) {
                return !empty($user->accessibleDepartmentIds());
            }

            return in_array($sourceDocument->department_id, $user->accessibleDepartmentIds(), true);
        }

        return false;
    }

    public function respondClarification(User $user, DocumentRelationProposal $proposal): bool
    {
        if ($user->hasAnyRole(['mr', 'admin'])) {
            return true;
        }

        if ($user->hasRole('kabag')) {
            $deptIds = $user->accessibleDepartmentIds();
            return in_array($proposal->sourceDocument?->department_id, $deptIds, true);
        }

        return false;
    }

    public function approve(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director']);
    }

    public function reject(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director']);
    }

    public function modify(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director']);
    }

    public function clarify(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director']);
    }

    public function archive(User $user): bool
    {
        return $user->hasAnyRole(['mr', 'director']);
    }
}
