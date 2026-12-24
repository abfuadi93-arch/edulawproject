<?php

namespace App\Policies;

class ProgramSubscriberPolicy extends ResourcePermissionPolicy
{
    protected ?string $viewAnyPermission = 'view programs';

    protected ?string $deletePermission = 'delete programs';
}
