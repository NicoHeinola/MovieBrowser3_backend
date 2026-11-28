<?php

namespace App\Rules;

use App\Enums\ValidationErrorCode;
use Closure;
use Illuminate\Support\Facades\DB;

class UniqueIgnoringCase extends CodedRule
{
    public function __construct(
        private string $table,
        private string $column,
        private ?int $ignoreId = null,
        /** @var array<string, mixed> Other columns that must match, such as a tag's type */
        private array $where = [],
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Non-string values are reported by the `string` rule.
        if (!is_string($value)) {
            return;
        }

        $taken = DB::table($this->table)
            ->whereRaw("lower({$this->column}) = ?", [mb_strtolower($value)])
            ->where($this->where)
            ->when($this->ignoreId !== null, fn ($query) => $query->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($taken) {
            $this->failWith($fail, ValidationErrorCode::UniqueIgnoringCase);
        }
    }
}
