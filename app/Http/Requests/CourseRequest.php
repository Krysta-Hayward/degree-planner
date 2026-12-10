<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'courseNumber' => [
                'required',
                'string',
                'regex:/^(?:[A-Z]{3} [0-9]{3}|[A-Z]{4}&[0-9]{3})$/',
                Rule::unique('courses', 'courseNumber')
                    ->ignore($this->route('course')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'numeric', 'min:0', 'max:5'],
            'description' => ['nullable', 'string', 'max:2000'],
            'quarterYears' => ['nullable', 'array'],
            'quarterYears.*' => [
                'string',
                Rule::in($this->availableQuarterYears()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'courseNumber.regex' => 'Course number must be in the format AAA 123 or AAA&123 (e.g., CIS 272 or CMST&210).',
        ];
    }

    public static function availableQuarterYears(): array
    {
        $seasons = ['Winter', 'Spring', 'Summer', 'Fall'];
        $years = range((int) date('Y'), (int) date('Y') + 4);

        $options = [];

        foreach ($years as $year) {
            foreach ($seasons as $season) {
                $options[] = "$season $year";
            }
        }

        return $options;
    }
}
