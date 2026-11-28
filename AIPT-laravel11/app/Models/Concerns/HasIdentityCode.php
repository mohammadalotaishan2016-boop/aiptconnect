<?php

namespace App\Models\Concerns;

use App\Support\IdentityMasker;

trait HasIdentityCode
{
    public static function bootHasIdentityCode(): void
    {
        static::created(function ($model) {
            if (!empty($model->code)) {
                return;
            }

            $prefix = $model->identityCodePrefix();
            $code = sprintf('%s-%06d', $prefix, (int) $model->id);

            $query = $model->newQuery()->where('code', $code);
            if ($query->exists()) {
                $code = $code . '-' . $model->id;
            }

            $model->newQuery()->whereKey($model->id)->update(['code' => $code]);
            $model->setAttribute('code', $code);
        });
    }

    public function identityCodePrefix(): string
    {
        return IdentityMasker::prefixFor($this->identityType());
    }

    abstract public function identityType(): string;

    public function displayName(): string
    {
        $nameField = $this->identityNameColumn();

        return IdentityMasker::label(
            $this->identityType(),
            $this->getAttribute($nameField),
            $this->code,
            $this->id
        );
    }

    abstract public function identityNameColumn(): string;
}
