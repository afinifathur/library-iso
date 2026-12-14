<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'department_id',
    ];

    /**
     * The attributes that should be hidden for arrays / JSON serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attribute casting rules.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /**
     * Relationship to Department
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function managedDepartments()
    {
        return $this->hasMany(Department::class, 'manager_id');
    }

    /**
     * Department IDs within the user's scope (assigned department + managed departments).
     */
    public function accessibleDepartmentIds(): array
    {
        $ids = [];
        if (!empty($this->department_id)) {
            $ids[] = (int) $this->department_id;
        }

        $managed = $this->managedDepartments()->pluck('id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_unique(array_merge($ids, $managed)));
    }

    public function proposedRelations()
    {
        return $this->hasMany(DocumentRelationProposal::class, 'proposed_by');
    }

    public function reviewedRelations()
    {
        return $this->hasMany(DocumentRelationProposal::class, 'reviewed_by');
    }

    public function approvedRelations()
    {
        return $this->hasMany(DocumentRelation::class, 'approved_by');
    }
}
