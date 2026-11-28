<?php

namespace Comhon\CustomAction\Rules;

use Comhon\TemplateRenderer\Rules\Template;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Validation\Validator;

class HtmlTemplate
{
    /**
     * @param  list<string>  $parameters
     */
    public function validate(string $attribute, mixed $value, array $parameters, Validator $validator): bool
    {
        $valid = true;
        $validation = new Template;
        $validation->validate($attribute, $value, function (string $message) use (&$valid, $validator): PotentiallyTranslatedString {
            $valid = false;
            $validator->setFallbackMessages([RuleHelper::getRuleName('html_template') => $message]);

            return new PotentiallyTranslatedString($message, $validator->getTranslator());
        });

        return $valid;
    }
}
