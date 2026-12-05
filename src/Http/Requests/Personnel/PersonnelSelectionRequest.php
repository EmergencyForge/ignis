<?php

declare(strict_types=1);

namespace App\Http\Requests\Personnel;

use App\Http\Requests\FormRequest;
use Respect\Validation\Validatable;
use Respect\Validation\Validator as v;

/**
 * Aktionsleiste der Mitarbeiterliste: POST /personnel/bulk/rank, /archive
 * und /export schickt dasselbe Formular, nur `formaction` wechselt.
 *
 * Felder:
 *   - ids        (Liste, von der Aktionsleiste)
 *   - dienstgrad (optional, Ziel von /rank; prüft der Controller)
 *
 * `ids` in der Ausgabe ist ohne Doppelte und Nullen.
 */
class PersonnelSelectionRequest extends FormRequest
{
    protected static function rules(): Validatable
    {
        return v::keySet(
            v::key('ids',        v::arrayType(), false),
            v::key('dienstgrad', v::optional(v::intVal()), false),
        );
    }

    protected static function messages(): array
    {
        return [
            'ids'        => 'Die Auswahl muss als Liste kommen.',
            'dienstgrad' => 'Unbekannter Dienstgrad.',
            'keySet'     => 'Das Formular enthält unbekannte Felder.',
        ];
    }

    protected static function cast(array $input): array
    {
        $ids = array_map('intval', (array) ($input['ids'] ?? []));

        return [
            'ids'        => array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0))),
            'dienstgrad' => (int) ($input['dienstgrad'] ?? 0),
        ];
    }
}
