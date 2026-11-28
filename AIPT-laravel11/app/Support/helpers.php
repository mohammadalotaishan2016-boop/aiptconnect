<?php

use App\Support\IdentityMasker;

if (!function_exists('identity_label')) {
    function identity_label(string $type, $name, $code = null, $id = null): string
    {
        return IdentityMasker::label($type, $name, $code, $id);
    }
}

if (!function_exists('can_see_applicant_names')) {
    function can_see_applicant_names(): bool
    {
        return IdentityMasker::canSee(IdentityMasker::TYPE_APPLICANT);
    }
}

if (!function_exists('can_see_associate_names')) {
    function can_see_associate_names(): bool
    {
        return IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE);
    }
}

if (!function_exists('can_see_client_names')) {
    function can_see_client_names(): bool
    {
        return IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT);
    }
}
