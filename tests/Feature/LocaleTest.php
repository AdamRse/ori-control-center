<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_app_uses_french_locale_and_paris_timezone(): void
    {
        $this->assertSame('fr', app()->getLocale());
        $this->assertSame('Europe/Paris', config('app.timezone'));
    }

    public function test_validation_messages_are_translated_to_french(): void
    {
        $validator = Validator::make(['email' => ''], ['email' => 'required']);

        $this->assertSame(
            'Le champ adresse e-mail est obligatoire.',
            $validator->errors()->first('email'),
        );
    }
}
