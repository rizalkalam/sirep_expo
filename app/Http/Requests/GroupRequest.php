<?php

namespace App\Http\Requests;

use App\Models\Group;
use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['angkatan' => Group::parseAngkatan($this->input('angkatan')) ?? $this->input('angkatan')]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $group = $this->route('group');

        $rules = [
            'mata_kuliah' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'angkatan' => ['required', 'integer', 'between:2000,2099'],
            'nama' => [
                'required', 'string', 'max:255',
                Rule::unique('groups')
                    ->where('semester_id', $group->semester_id ?? Semester::current()->id)
                    ->where('mata_kuliah', $this->input('mata_kuliah'))
                    ->where('kelas', $this->input('kelas'))
                    ->ignore($group),
            ],
        ];

        // Tidak divalidasi berarti tidak ikut di validated(), jadi tidak bisa diselipkan saat terkunci.
        if (! $group?->isRepresentativeLocked()) {
            $rules['perwakilan_nama'] = ['required', 'string', 'max:255'];
            $rules['perwakilan_nim'] = ['required', 'string', 'max:30'];
        }

        return $rules;
    }
}
