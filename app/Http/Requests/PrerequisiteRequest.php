<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrerequisiteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $prereq = $this->route('prereq');

        $courseId = $prereq
            ? $prereq->course
            : $this->input('course');

        $rules = [
            'prereqs' => [
                'required',
                'array',
                'min:1',
            ],
            'prereqs.*' => [
                'required',
                'integer',
                'exists:courses,id',
                'distinct',
                Rule::notIn([$courseId]),
            ],
        ];

        if (! $prereq) {
            $rules['course'] = [
                'required',
                'integer',
                'exists:courses,id',
            ];
        }

        return $rules;
    }
}
