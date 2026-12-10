<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The admin's view of a user: the shared User shape plus links to the uploaded
 * documents. File paths are never exposed; the links go through an admin-only route.
 *
 * @mixin User
 */
class AdminUserResource extends UserResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $permitPath = $this->vendorProfile?->permit_path ?? $this->charityProfile?->permit_path;

        return [
            ...parent::toArray($request),
            'updated_at' => $this->updated_at,
            'documents' => [
                'id' => $this->picture_with_id
                    ? route('admin.users.documents.show', ['user' => $this->id, 'type' => 'id'])
                    : null,
                'permit' => $permitPath
                    ? route('admin.users.documents.show', ['user' => $this->id, 'type' => 'permit'])
                    : null,
            ],
        ];
    }
}
