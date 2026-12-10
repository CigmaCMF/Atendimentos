<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AgendaTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'request_id' => ['required', 'uuid'],
            'session' => ['required', 'string', 'max:80'],
            'operations' => ['required', 'array', 'min:1', 'max:50'],
            'operations.*.type' => ['required', Rule::in(['create', 'update', 'delete'])],
            'operations.*.id' => ['required', 'string', 'max:80', 'distinct'],
            'operations.*.request_version' => ['nullable', 'integer', 'min:0'],
            'operations.*.version' => ['nullable', 'integer', 'min:1'],
            'operations.*.data' => ['sometimes', 'array'],
            'operations.*.data.data' => ['sometimes', 'date_format:Y-m-d'],
            'operations.*.data.horario' => ['sometimes', 'regex:/^(0[89]|1[0-3]):00 - (09|1[0-4]):00$/'],
            'operations.*.data.codigo' => ['sometimes', 'string', 'max:80'],
            'operations.*.data.codigoFA' => ['sometimes', 'nullable', 'string', 'max:80'],
            'operations.*.data.canal' => ['sometimes', 'nullable', 'string', 'max:60'],
            'operations.*.data.reservaNome' => ['sometimes', 'nullable', 'string', 'max:160'],
            'operations.*.data.reservaContacto' => ['sometimes', 'nullable', 'string', 'max:60'],
            'operations.*.data.servico' => ['sometimes', 'nullable', 'string', 'max:100'],
            'operations.*.data.motivo' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'operations.*.data.grupo' => ['sometimes', 'nullable', 'string', 'max:80'],
            'operations.*.data.excecao' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'operations.*.data.bdp' => ['sometimes', 'nullable', 'boolean'],
            'operations.*.data.conditions_informed' => ['sometimes', 'boolean:strict'],
            ...collect(['nif' => 32, 'nome' => 255, 'telefone' => 40, 'email' => 255, 'morada' => 2000, 'freguesia' => 120, 'objetos' => 10000, 'obs' => 10000])->mapWithKeys(fn (int $max, string $key) => ['operations.*.data.'.$key => ['sometimes', 'nullable', 'string', 'max:'.$max]])->all(),
        ];
    }
}
