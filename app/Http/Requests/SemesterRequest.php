<?php

namespace App\Http\Requests;

use App\Actions\StartSemester;
use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SemesterRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'integer', Rule::in(array_keys(StartSemester::choices(Semester::current())))],
            'konfirmasi' => ['accepted'],
        ];
    }
}
