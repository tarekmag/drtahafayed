<?php

namespace Tests\Feature\Livewire\Backend;

use App\Livewire\Backend\ClinicForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClinicFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_names_fill_the_slug_from_english(): void
    {
        Livewire::test(ClinicForm::class)
            ->set('name', ['ar' => 'عيادة المعادي', 'en' => 'Maadi Clinic'])
            ->assertSet('slug', 'maadi-clinic');
    }
}
