<?php

namespace App\Support;

use App\Models\Applicant;
use App\Models\Associate;
use App\Models\Client;
use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Fail-closed identity masking for applicants, associates, and clients.
 *
 * Without the matching permission, the real name is never returned.
 */
class IdentityMasker
{
    public const PERMISSION_APPLICANT = 'access-to-applicants';
    public const PERMISSION_ASSOCIATE = 'access-to-associates';
    public const PERMISSION_CLIENT = 'access-to-clients';

    public const TYPE_APPLICANT = 'applicant';
    public const TYPE_ASSOCIATE = 'associate';
    public const TYPE_CLIENT = 'client';

    private static array $canCache = [];

    public static function resetCache(): void
    {
        self::$canCache = [];
    }

    public static function canSee(string $type, $user = null): bool
    {
        $permission = self::permissionFor($type);
        if (!$permission) {
            return false;
        }

        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        $key = $user->id . ':' . $permission;
        if (!array_key_exists($key, self::$canCache)) {
            self::$canCache[$key] = $user->can($permission);
        }

        return self::$canCache[$key];
    }

    public static function permissionFor(string $type): ?string
    {
        return match ($type) {
            self::TYPE_APPLICANT => self::PERMISSION_APPLICANT,
            self::TYPE_ASSOCIATE => self::PERMISSION_ASSOCIATE,
            self::TYPE_CLIENT => self::PERMISSION_CLIENT,
            default => null,
        };
    }

    public static function prefixFor(string $type): string
    {
        return match ($type) {
            self::TYPE_APPLICANT => 'APP',
            self::TYPE_ASSOCIATE => 'ASC',
            self::TYPE_CLIENT => 'CLT',
            default => 'ID',
        };
    }

    public static function fallbackCode(string $type, $id = null): string
    {
        $prefix = self::prefixFor($type);
        if ($id === null || $id === '') {
            return $prefix . '-RESTRICTED';
        }

        return sprintf('%s-%06d', $prefix, (int) $id);
    }

    /**
     * Return the name if permitted, otherwise the code (never the real name).
     */
    public static function label(string $type, $name, $code = null, $id = null): string
    {
        if (self::canSee($type)) {
            $name = trim((string) ($name ?? ''));
            return $name !== '' ? $name : (string) ($code ?: self::fallbackCode($type, $id));
        }

        $code = trim((string) ($code ?? ''));
        if ($code !== '') {
            return $code;
        }

        return self::fallbackCode($type, $id);
    }

    public static function applicant($name, $code = null, $id = null): string
    {
        return self::label(self::TYPE_APPLICANT, $name, $code, $id);
    }

    public static function associate($name, $code = null, $id = null): string
    {
        return self::label(self::TYPE_ASSOCIATE, $name, $code, $id);
    }

    public static function client($name, $code = null, $id = null): string
    {
        return self::label(self::TYPE_CLIENT, $name, $code, $id);
    }

    /**
     * Recursively mask identity fields on view / JSON payloads.
     */
    public static function mask($data, array &$seen = [])
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = self::mask($value, $seen);
            }
            return $data;
        }

        if ($data instanceof Collection) {
            $data->transform(fn ($item) => self::mask($item, $seen));
            return $data;
        }

        if ($data instanceof PaginatorContract) {
            $items = $data->items();
            foreach ($items as $i => $item) {
                $items[$i] = self::mask($item, $seen);
            }
            if (method_exists($data, 'setCollection')) {
                $data->setCollection(collect($items));
            }
            return $data;
        }

        if (
            !is_object($data)
            || $data instanceof \Closure
            || $data instanceof \UnitEnum
            || $data instanceof \DateTimeInterface
            || $data instanceof \Illuminate\Http\Request
            || $data instanceof \Illuminate\Http\Response
            || $data instanceof \Illuminate\Http\UploadedFile
            || self::shouldSkipObject($data)
        ) {
            return $data;
        }

        $oid = spl_object_id($data);
        if (isset($seen[$oid])) {
            return $data;
        }
        $seen[$oid] = true;

        self::maskObject($data, $seen);

        if ($data instanceof Model) {
            foreach ($data->getRelations() as $relation) {
                self::mask($relation, $seen);
            }
        }

        return $data;
    }

    /**
     * Avoid magic __get on containers, views, builders, etc.
     */
    private static function shouldSkipObject(object $data): bool
    {
        if ($data instanceof Model || $data instanceof \stdClass) {
            return false;
        }

        $class = get_class($data);

        return $data instanceof \Illuminate\Contracts\Container\Container
            || str_starts_with($class, 'Illuminate\\')
            || str_starts_with($class, 'Psr\\')
            || str_starts_with($class, 'Symfony\\')
            || str_starts_with($class, 'Monolog\\')
            || str_starts_with($class, 'Carbon\\');
    }

    /**
     * Read a field without triggering Eloquent relations or container resolution.
     */
    private static function field(object $obj, string $key, $default = null)
    {
        if ($obj instanceof Model) {
            $attrs = $obj->getAttributes();
            return array_key_exists($key, $attrs) ? $attrs[$key] : $default;
        }

        $vars = get_object_vars($obj);
        return array_key_exists($key, $vars) ? $vars[$key] : $default;
    }

    private static function hasField(object $obj, string $key): bool
    {
        if ($obj instanceof Model) {
            return array_key_exists($key, $obj->getAttributes());
        }

        return array_key_exists($key, get_object_vars($obj));
    }

    public static function maskObject(object $obj, array &$seen = []): void
    {
        $isTicketLike = self::hasField($obj, 'aiptref')
            || self::hasField($obj, 'trademark_name')
            || self::hasField($obj, 'filing_no');

        $isApplicantMaster = $obj instanceof Applicant
            || (
                self::hasField($obj, 'name')
                && !$isTicketLike
                && (self::hasField($obj, 'code') || $obj instanceof Applicant)
                && !self::hasField($obj, 'client_name')
                && !self::hasField($obj, 'associate_name')
                && !self::hasField($obj, '_methode_name')
            );

        if ($isApplicantMaster && !self::canSee(self::TYPE_APPLICANT)) {
            self::write(
                $obj,
                'name',
                self::applicant(
                    self::field($obj, 'name'),
                    self::field($obj, 'code') ?? self::field($obj, 'applicant_code'),
                    self::field($obj, 'id') ?? self::field($obj, 'applicant_id')
                )
            );
        }

        $applicantValue = self::field($obj, 'applicant');
        if (self::hasField($obj, 'apname') || self::hasField($obj, 'applicant_name') || is_string($applicantValue)) {
            $code = self::field($obj, 'applicant_code');
            $id = self::field($obj, 'applicant_id');
            if (self::hasField($obj, 'apname')) {
                self::write($obj, 'apname', self::applicant(self::field($obj, 'apname'), $code, $id));
            }
            if (self::hasField($obj, 'applicant_name')) {
                self::write($obj, 'applicant_name', self::applicant(self::field($obj, 'applicant_name'), $code, $id));
            }
            if (is_string($applicantValue)) {
                self::write($obj, 'applicant', self::applicant($applicantValue, $code, $id));
            }
        }

        $associateValue = self::field($obj, 'associate');
        if ($obj instanceof Associate || self::hasField($obj, 'associate_name') || is_string($associateValue)) {
            $isAssociateMaster = $obj instanceof Associate
                || (self::hasField($obj, 'associate_name') && !self::hasField($obj, 'client_name') && !$isTicketLike);
            $code = self::field($obj, 'associate_code')
                ?? ($isAssociateMaster ? self::field($obj, 'code') : null);
            $id = self::field($obj, 'associate_id')
                ?? ($isAssociateMaster ? self::field($obj, 'id') : null);
            if (self::hasField($obj, 'associate_name')) {
                self::write($obj, 'associate_name', self::associate(self::field($obj, 'associate_name'), $code, $id));
            }
            if (is_string($associateValue)) {
                self::write($obj, 'associate', self::associate($associateValue, $code, $id));
            }
        }

        $clientValue = self::field($obj, 'client');
        if ($obj instanceof Client || self::hasField($obj, 'client_name') || is_string($clientValue)) {
            $isClientMaster = $obj instanceof Client
                || (self::hasField($obj, 'client_name') && !$isTicketLike);
            $code = self::field($obj, 'client_code')
                ?? ($isClientMaster ? self::field($obj, 'code') : null);
            $id = self::field($obj, 'client_id')
                ?? ($isClientMaster ? self::field($obj, 'id') : null);
            if (self::hasField($obj, 'client_name')) {
                self::write($obj, 'client_name', self::client(self::field($obj, 'client_name'), $code, $id));
            }
            if (is_string($clientValue)) {
                self::write($obj, 'client', self::client($clientValue, $code, $id));
            }
        }

        $entityType = strtolower((string) (self::field($obj, 'entity_type') ?? ''));
        if (in_array($entityType, [self::TYPE_CLIENT, self::TYPE_APPLICANT, self::TYPE_ASSOCIATE], true)) {
            $code = self::field($obj, 'aiptref')
                ?? self::field($obj, 'client_code')
                ?? self::field($obj, 'applicant_code')
                ?? self::field($obj, 'associate_code')
                ?? self::field($obj, 'code');
            $id = self::field($obj, 'trademark_id') ?? self::field($obj, 'id');
            $name = self::field($obj, 'comment') ?? self::field($obj, 'trademark_name');
            $label = self::label($entityType, $name, $code, $id);
            if (self::hasField($obj, 'comment')) {
                self::write($obj, 'comment', $label);
            }
            if (self::hasField($obj, 'trademark_name')) {
                self::write($obj, 'trademark_name', $label);
            }
        }
    }

    private static function write(object $obj, string $field, string $value): void
    {
        if ($obj instanceof Model) {
            $obj->setAttribute($field, $value);
            if (method_exists($obj, 'syncOriginalAttribute')) {
                $obj->syncOriginalAttribute($field);
            }
            return;
        }

        $obj->{$field} = $value;
    }

    /**
     * Fail-closed SQL search: name+code with permission, code only without it.
     */
    public static function appendCodeOrNameSearch(string &$sql, array &$bindings, string $search, string $type, string $nameColumn, string $codeColumn): void
    {
        if (self::canSee($type)) {
            $sql .= " AND ({$nameColumn} LIKE ? OR {$codeColumn} LIKE ?)";
            $bindings[] = '%' . $search . '%';
            $bindings[] = '%' . $search . '%';
            return;
        }

        $sql .= " AND {$codeColumn} LIKE ?";
        $bindings[] = '%' . $search . '%';
    }
}
